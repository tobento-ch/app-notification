<?php

/**
 * TOBENTO
 *
 * @copyright   Tobias Strub, TOBENTO
 * @license     MIT License, see LICENSE file distributed with this source code.
 * @author      Tobias Strub
 * @link        https://www.tobento.ch
 */

declare(strict_types=1);
 
namespace Tobento\App\Notification\Channel;

use DateInterval;
use Generator;
use Stringable;
use Psr\Container\ContainerInterface;
use Psr\Http\Message\ResponseInterface;
use Tobento\App\Block\Crud\Field\BlockEditor;
use Tobento\App\Crud\Action\ActionInterface;
use Tobento\App\Crud\Action\ActionsInterface;
use Tobento\App\Crud\Field;
use Tobento\App\Crud\Field\FieldInterface;
use Tobento\App\Crud\Field\FieldsInterface;
use Tobento\App\Http\Exception\HttpException;
use Tobento\App\Http\Exception\NotFoundException;
use Tobento\App\Notification\Channel\Traits\ResolvesMessageLanguage;
use Tobento\App\Notification\NotificationEntityInterface;
use Tobento\Service\Notifier\NotificationInterface;
use Tobento\App\Notification\NotificationTypeInterface;
use Tobento\App\Notification\NotificationTypesInterface;
use Tobento\App\Notification\Placeholder\Replacer;
use Tobento\App\Notification\Tracking\TrackerInterface;
use Tobento\App\Notification\Validation\RequiredIfNotifyViaRule;
use Tobento\Service\Notifier\AddressRecipient;
use Tobento\Service\Notifier\RecipientInterface;
use Tobento\Service\Notifier\Message;
use Tobento\Service\Support\HtmlString;
use Tobento\Service\User\Address;
use Tobento\Service\View\ViewInterface;
use function Tobento\App\Translation\trans;

class Storage implements ChannelInterface, StorageMessageInterface
{
    use ResolvesMessageLanguage;
    
    /**
     * Create a new instance.
     *
     * @param string $name
     * @param string $title
     */
    public function __construct(
        protected string $name = 'storage',
        protected string $title = 'Account',        
    ) {
        if ((bool) preg_match('/^[a-z-_]+$/u', $name) === false) {
            throw new \InvalidArgumentException(
                sprintf('The name %s must only contain [a-z-_] characters', $name)
            );
        }
    }
    
    /**
     * Returns the name.
     *
     * @return string
     */
    public function name(): string
    {
        return $this->name;
    }
    
    /**
     * Returns the title.
     *
     * @return string
     */
    public function title(): string
    {
        return trans($this->title);
    }
    
    /**
     * Returns the storage message.
     *
     * @param RecipientInterface $recipient
     * @param string $channel The channel name.
     * @param NotificationTypeInterface $type
     * @param NotificationEntityInterface $entity
     * @param null|NotificationInterface $notification
     * @param ContainerInterface $container
     * @return Message\StorageInterface
     */
    public function toStorageMessage(
        RecipientInterface $recipient,
        string $channel,
        NotificationTypeInterface $type,
        NotificationEntityInterface $entity,
        null|NotificationInterface $notification,
        ContainerInterface $container,
    ): Message\StorageInterface {

        $placeholders = $type->configurePlaceholders();
        
        $replacer = new Replacer(
            placeholders: $placeholders,
            container: $container,
            entity: $entity,
            recipient: $recipient,
            notification: $notification,
        );
        
        // The language the message is sent in, which may be a fallback language:
        $language = $this->messageLanguage(recipient: $recipient, type: $type, entity: $entity, container: $container);
        $locale = $language->key();
        
        $message = (string)$entity->get(sprintf('data.%s.message.%s', $this->name(), $locale));
        
        $message = $replacer->replace($message);
        
        $text = (string)$entity->get(sprintf('data.%s.action_text.%s', $this->name(), $locale));
        $url = (string)$entity->get(sprintf('data.%s.action_url.%s', $this->name(), $locale));
        
        if ($entity->get('options.tracking.enabled') && $container->has(TrackerInterface::class)) {
            
            $tracker = $container->get(TrackerInterface::class);
            $tracker = $tracker->withPayload([
                'channel' => $channel,
                'notification_id' => $entity->id(),
                'recipient_id' => $recipient->getId(),
                'recipient_type' => $recipient->getType(),
                'locale' => $locale,
            ]);
            
            $tracker = $tracker->withExpiresAfter(new DateInterval($entity->get('options.tracking.expires', 'P14D')));
            
            $message = $tracker->injectTokens(html: $message);
            
            if (!empty($text) && !empty($url)) {
                $token = $tracker->createToken(payload: ['target_uri' => $url]);
                $url = (string)$tracker->createUri(token: $token);
            }
        }
        
        $data = [
            'message' => $message,
        ];
        
        if (!empty($text) && !empty($url)) {
            $data['action_text'] = $text;
            $data['action_url'] = $url;
        }
        
        return new Message\Storage($data);
    }
    
    /**
     * Returns the created preview content.
     *
     * @param ContainerInterface $container
     * @param NotificationEntityInterface $entity
     * @param string $locale
     * @return string|Stringable
     */
    public function renderPreview(
        ContainerInterface $container,
        NotificationEntityInterface $entity,
        string $locale = 'en'
    ): string|Stringable {
        $types = $container->get(NotificationTypesInterface::class);
        $type = $types->get($entity->type());
        
        $recipient = new AddressRecipient(new Address(
            key: 'primary',
            salutation: 'mr',
            name: 'John Doe',
            email: 'john.doe@example.com',
            locale: $locale,
        ));
        
        $placeholders = $type->configurePlaceholders();
        
        $replacer = new Replacer(
            placeholders: $placeholders,
            container: $container,
            entity: $entity,
            recipient: $recipient,
            notification: $type->createPreviewNotification(
                container: $container,
                entity: $entity,
            ),
        );
        
        $message = (string)$entity->get(sprintf('data.%s.message.%s', $this->name(), $locale));
        $message = $replacer->replace($message);
        
        $text = (string)$entity->get(sprintf('data.%s.action_text.%s', $this->name(), $locale));
        $url = (string)$entity->get(sprintf('data.%s.action_url.%s', $this->name(), $locale));
        
        return new HtmlString($container->get(ViewInterface::class)->render(
            view: 'notification/preview/storage',
            data: [
                'channelName' => $this->name(),
                'message' => $message,
                'actionText' => $text,
                'actionUrl' => $url,
                'notification' => $entity,
                'locale' => $locale,
            ],
        ));
    }
    
    /**
     * Create a HTTP response that represents a preview notification.
     *
     * @param ContainerInterface $container
     * @param NotificationEntityInterface $entity
     * @param string $locale
     * @return ResponseInterface
     * @throws HttpException
     */
    public function toPreviewResponse(
        ContainerInterface $container,
        NotificationEntityInterface $entity,
        string $locale = 'en'
    ): ResponseInterface {
        throw new NotFoundException();
    }
    
    /**
     * Configure fields.
     *
     * @param ActionInterface $action
     * @return Generator<FieldInterface>
     */
    public function configureFields(ActionInterface $action): Generator
    {
        yield new Field\Textarea(name: sprintf('data.%s.message', $this->name()), label: trans('Message'))
            ->group($this->title())
            ->translatable()
            ->validate([
                'string|htmlclean|maxLen:500',
                new RequiredIfNotifyViaRule(channel: $this->name()),
            ])
            ->requiredText(trans('Required when notifying by :channel', [':channel' => $this->title()]))
            ->optionalText('')
            ->attributes(['rows' => '5', 'data-notification' => 'placeholder']);
        
        yield new Field\Text(name: sprintf('data.%s.action_text', $this->name()), label: trans('Action Text'))
            ->group($this->title())
            ->translatable()
            ->validate('string|htmlclean|maxLen:30');
        
        yield new Field\Text(name: sprintf('data.%s.action_url', $this->name()), label: trans('Action Url'))
            ->group($this->title())
            ->translatable()
            ->validate('string|url|maxLen:150');
    }
    
    /**
     * Configure actions.
     *
     * @param ActionsInterface $actions
     * @return void
     */
    public function configureActions(ActionsInterface $actions): void
    {
        //
    }
}