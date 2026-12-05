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
use Tobento\App\Crud\Action\ActionInterface;
use Tobento\App\Crud\Action\ActionsInterface;
use Tobento\App\Crud\Field;
use Tobento\App\Crud\Field\FieldInterface;
use Tobento\App\Crud\Field\FieldsInterface;
use Tobento\App\Crud\Html;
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
use Tobento\Service\Notifier\GuestRecipient;
use Tobento\Service\Notifier\RecipientInterface;
use Tobento\Service\Notifier\Message;
use Tobento\Service\Support\HtmlString;
use Tobento\Service\User\Address;
use Tobento\Service\View\ViewInterface;
use function Tobento\App\Translation\trans;

/**
 * Browser Channel
 */
class Browser implements ChannelInterface, BrowserMessageInterface
{
    use ResolvesMessageLanguage;
    
    /**
     * Create a new instance.
     *
     * @param string $name
     * @param string $title
     */
    public function __construct(
        protected string $name = 'browser',
        protected string $title = 'Browser',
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
     * Returns the browser message.
     *
     * @param RecipientInterface $recipient
     * @param string $channel The channel name.
     * @param NotificationTypeInterface $type
     * @param NotificationEntityInterface $entity
     * @param null|NotificationInterface $notification
     * @param ContainerInterface $container
     * @return Message\BrowserInterface
     */
    public function toBrowserMessage(
        RecipientInterface $recipient,
        string $channel,
        NotificationTypeInterface $type,
        NotificationEntityInterface $entity,
        null|NotificationInterface $notification,
        ContainerInterface $container,
    ): Message\BrowserInterface {
        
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

        // Translatable fields
        $title = $replacer->replace(
            (string)$entity->get(sprintf('data.%s.title.%s', $this->name(), $locale))
        );

        $message = $replacer->replace(
            (string)$entity->get(sprintf('data.%s.message.%s', $this->name(), $locale))
        );

        $actionText = (string)$entity->get(sprintf('data.%s.action_text.%s', $this->name(), $locale));
        $actionUrl  = (string)$entity->get(sprintf('data.%s.action_url.%s', $this->name(), $locale));

        // Tracking integration (same as Storage)
        if ($entity->get('options.tracking.enabled') && $container->has(TrackerInterface::class)) {

            $tracker = $container->get(TrackerInterface::class);
            $tracker = $tracker->withPayload([
                'channel' => $channel,
                'notification_id' => $entity->id(),
                'recipient_id' => $recipient->getId(),
                'recipient_type' => $recipient->getType(),
                'locale' => $locale,
            ]);

            $tracker = $tracker->withExpiresAfter(
                new DateInterval($entity->get('options.tracking.expires', 'P14D'))
            );

            $message = $tracker->injectTokens(html: $message);

            if (!empty($actionText) && !empty($actionUrl)) {
                $token = $tracker->createToken(payload: ['target_uri' => $actionUrl]);
                $actionUrl = (string)$tracker->createUri(token: $token);
            }
        }

        // Non-translatable fields
        $status = (string)$entity->get(sprintf('data.%s.status', $this->name()));
        $autotimeout = (string)$entity->get(sprintf('data.%s.autotimeout', $this->name()));
        $showClose = (string)$entity->get(sprintf('data.%s.showCloseButton', $this->name()));

        return new Message\Browser([
            'title' => $title,
            'message' => $message,
            'action_text' => $actionText,
            'action_url' => $actionUrl,
            'status' => $status,
            'autotimeout' => (int)$autotimeout,
            'showCloseButton'=> $showClose === '1',
        ]);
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

        // Fetch translated fields
        $title = (string)$entity->get(sprintf('data.%s.title.%s', $this->name(), $locale));
        $title = $replacer->replace($title);

        $message = (string)$entity->get(sprintf('data.%s.message.%s', $this->name(), $locale));
        $message = $replacer->replace($message);

        $actionText = (string)$entity->get(sprintf('data.%s.action_text.%s', $this->name(), $locale));
        $actionUrl  = (string)$entity->get(sprintf('data.%s.action_url.%s', $this->name(), $locale));

        // Non-translatable fields
        $status = (string)$entity->get(sprintf('data.%s.status', $this->name()));
        $autotimeout = (string)$entity->get(sprintf('data.%s.autotimeout', $this->name()));
        $showClose = (string)$entity->get(sprintf('data.%s.showCloseButton', $this->name()));
        $expiresAt = (string)$entity->get(sprintf('data.%s.expires_at', $this->name()));

        return new HtmlString(
            $container->get(ViewInterface::class)->render(
                view: 'notification/preview/browser',
                data: [
                    'channelName' => $this->name(),
                    'title' => $title,
                    'message' => $message,
                    'actionText' => $actionText,
                    'actionUrl' => $actionUrl,
                    'status' => $status,
                    'autotimeout' => $autotimeout,
                    'showClose' => $showClose,
                    'expiresAt' => $expiresAt,
                    'notification' => $entity,
                    'locale' => $locale,
                ],
            )
        );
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
        yield new Field\Text(
            name: sprintf('data.%s.expires_at', $this->name()),
            label: trans('Expires At (Guest recipients only)')
        )
            ->group($this->title())
            ->type('datetime-local')
            ->validate([
                'date',
                new RequiredIfNotifyViaRule(channel: $this->name()),
            ])
            ->requiredText(trans('Required when notifying by :channel', [':channel' => $this->title()]))
            ->optionalText('')
            ->infoText(new Html\Message(
                text: trans(
                    'Guest notifications disappear after the configured expiration time. Because guest users are anonymous and do not have persistent accounts, very long expiration periods should be avoided - visitors who have not yet seen the notification may encounter outdated content when returning. User notifications remain until they are read or deleted by the user.'
                ),
                warning: true,
                attributes: ['class' => 'mt-s'],
            ));
        
        // Title
        yield new Field\Text(name: sprintf('data.%s.title', $this->name()), label: trans('Title'))
            ->group($this->title())
            ->translatable()
            ->validate('string|htmlclean|maxLen:100')
            ->attributes(['data-notification' => 'placeholder']);

        // Message (required)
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
     
        // Action Text and Url
        yield new Field\Text(name: sprintf('data.%s.action_text', $this->name()), label: trans('Action Text'))
            ->group($this->title())
            ->translatable()
            ->validate('string|htmlclean|maxLen:30');

        yield new Field\Text(name: sprintf('data.%s.action_url', $this->name()), label: trans('Action Url'))
            ->group($this->title())
            ->translatable()
            ->validate('string|url|maxLen:150');
        
        // Status (success, warning, error, info)
        yield new Field\Select(name: sprintf('data.%s.status', $this->name()), label: trans('Status'))
            ->group($this->title())
            ->options([
                'success' => trans('Success'),
                'warning' => trans('Warning'),
                'error' => trans('Error'),
                'info' => trans('Info'),
            ])
            ->emptyOption(value: 'none', label: '---')
            ->infoText(trans('Choose how the notification should be styled. Select a status for colored highlights, or "---" for a neutral message.'));

        // Autotimeout
        yield new Field\Text(name: sprintf('data.%s.autotimeout', $this->name()), label: trans('Autotimeout (ms)'))
            ->group($this->title())
            ->type('number')
            ->validate('minNum:0')
            ->infoText(trans('How long the notification stays visible in the browser before it fades out. This only affects the popup, not how long the notification remains available.'));

        // Show close button
        yield new Field\Radios(name: sprintf('data.%s.showCloseButton', $this->name()), label: trans('Show Close Button'))
            ->group($this->title())
            ->options(['0' => trans('No'), '1' => trans('Yes')])
            ->selected(value: '1', action: 'edit')
            ->displayInline();
    }

    /**
     * Configure actions.
     *
     * @param ActionsInterface $actions
     * @return void
     */
    public function configureActions(ActionsInterface $actions): void
    {
        // Browser notifications have no special actions
    }
}