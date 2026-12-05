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
use Tobento\App\Block\EditorsInterface;
use Tobento\App\Crud\Action\ActionInterface;
use Tobento\App\Crud\Action\ActionsInterface;
use Tobento\App\Crud\Field;
use Tobento\App\Crud\Field\FieldInterface;
use Tobento\App\Crud\Field\FieldsInterface;
use Tobento\App\Http\Exception\HttpException;
use Tobento\App\Mail\TemplatedMessage;
use Tobento\App\Notification\Block\MailBlock;
use Tobento\App\Notification\Channel\Traits\ResolvesMessageLanguage;
use Tobento\App\Notification\NotificationEntityInterface;
use Tobento\Service\Notifier\NotificationInterface;
use Tobento\App\Notification\NotificationTypeInterface;
use Tobento\App\Notification\NotificationTypesInterface;
use Tobento\App\Notification\Placeholder\Replacer;
use Tobento\App\Notification\Tracking\TrackerInterface;
use Tobento\App\Notification\Validation\RequiredIfNotifyViaRule;
use Tobento\Service\FileStorage\FileNotFoundException;
use Tobento\Service\FileStorage\StoragesInterface;
use Tobento\Service\Mail\MessageInterface;
use Tobento\Service\Mail\Parameter\StreamFile;
use Tobento\Service\Mail\RendererInterface;
use Tobento\Service\Notifier\AddressRecipient;
use Tobento\Service\Notifier\RecipientInterface;
use Tobento\Service\Responser\ResponserInterface;
use Tobento\Service\Support\HtmlString;
use Tobento\Service\Support\Str;
use Tobento\Service\User\Address;
use Tobento\Service\View\ViewInterface;
use function Tobento\App\Translation\trans;

class Mail implements ChannelInterface, MailMessageInterface
{
    use ResolvesMessageLanguage;
    
    /**
     * Create a new instance.
     *
     * @param string $blockEditorName
     * @param array<array-key, string> $allowedAttachmentsExtensions
     * @param string $name
     * @param string $title
     */
    public function __construct(
        protected string $blockEditorName = 'mail',
        protected array $allowedAttachmentsExtensions = ['jpg'],
        protected string $name = 'mail',
        protected string $title = 'Mail',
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
     * Returns the mail message.
     *
     * @param RecipientInterface $recipient
     * @param string $channel The channel name.
     * @param NotificationTypeInterface $type
     * @param NotificationEntityInterface $entity
     * @param null|NotificationInterface $notification
     * @param ContainerInterface $container
     * @return MessageInterface
     */
    public function toMailMessage(
        RecipientInterface $recipient,
        string $channel,
        NotificationTypeInterface $type,
        NotificationEntityInterface $entity,
        null|NotificationInterface $notification,
        ContainerInterface $container,
    ): MessageInterface {
        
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
        
        $subject = (string)$entity->get(sprintf('data.%s.subject.%s', $this->name(), $locale));
        
        $subject = $replacer->replace($subject);
        
        $tracker = null;
        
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
        }
        
        $message = new TemplatedMessage(locale: $locale)->subject($subject);
        
        $editor = $container->get(EditorsInterface::class)->get($type->blockEditorName());
        
        foreach($entity->get(sprintf('data.%s.message', $this->name()), []) as $block) {
            $block['editable'] = false;
            $block['locale'] = $locale;
            $blockEntity = $editor->getBlockRepository()->createEntity($block);
            $block = $editor->getBlockFactory()->createBlockFromEntity($blockEntity);
            $message->block(new MailBlock($block, $replacer, $tracker));
        }
        
        // Attachments:
        $storages = $container->get(StoragesInterface::class);
        
        foreach($entity->get(sprintf('data.%s.attachments', $this->name()), []) as $file) {
            
            $storageName = $file['storage'] ?? '';
            $src = $file['src'][$locale] ?? '';
            
            if (! $storages->has($storageName) || empty($src)) {
                continue;
            }
            
            $storage = $storages->get($storageName);
            
            try {
                $file = $storage->with('stream', 'mimeType')->file(path: $src);
            } catch (FileNotFoundException $e) {
                continue;
            }
            
            $message->parameter(new StreamFile(
                stream: $file->stream(),
                filename: $file->name(),
                mimeType: $file->mimeType(),
            ));
        }

        return $message;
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
        
        $replacer = new Replacer(
            placeholders: $type->configurePlaceholders(),
            container: $container,
            entity: $entity,
            recipient: $recipient,
            notification: $type->createPreviewNotification(
                container: $container,
                entity: $entity,
            ),
        );
        
        $subject = $entity->get(sprintf('data.%s.subject.%s', $this->name(), $locale), '');
        
        $subject = $replacer->replace($subject);

        return new HtmlString($container->get(ViewInterface::class)->render(
            view: 'notification/preview/mail',
            data: [
                'channelName' => $this->name(),
                'subject' => $subject,
                'from' => '',
                'to' => 'john.doe@example.com',
                'notification' => $entity,
                'attachments' => $entity->get(sprintf('data.%s.attachments', $this->name()), []),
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
        
        $types = $container->get(NotificationTypesInterface::class);
        $type = $types->get($entity->type());

        $recipient = new AddressRecipient(new Address(
            key: 'primary',
            salutation: 'mr',
            name: 'John Doe',
            email: 'info@example.com',
            locale: $locale,
        ));
        
        $replacer = new Replacer(
            placeholders: $type->configurePlaceholders(),
            container: $container,
            entity: $entity,
            recipient: $recipient,
            notification: $type->createPreviewNotification(
                container: $container,
                entity: $entity,
            ),
        );
        
        $locale = $recipient->getLocale();
        
        $subject = $entity->get(sprintf('data.%s.subject.%s', $this->name(), $locale), '');
        
        $subject = $replacer->replace($subject);
        
        $message = new TemplatedMessage(locale: $locale)->subject($subject);
        
        $editor = $container->get(EditorsInterface::class)->get($type->blockEditorName());
        
        foreach($entity->get(sprintf('data.%s.message', $this->name()), []) as $block) {
            $block['editable'] = false;
            $block['locale'] = $locale;
            $entity = $editor->getBlockRepository()->createEntity($block);
            $block = $editor->getBlockFactory()->createBlockFromEntity($entity);
            $message->block(new MailBlock($block, $replacer));
        }
        
        $renderer = $container->get(RendererInterface::class);
        
        $html = $renderer->renderTemplate(
            template: $message->getHtml(),
            withInlineCssStyles: false,
        );

        return $container->get(ResponserInterface::class)->html(html: $html);
    }
    
    /**
     * Configure fields.
     *
     * @param ActionInterface $action
     * @return Generator<FieldInterface>
     */
    public function configureFields(ActionInterface $action): Generator
    {
        yield new Field\Text(name: sprintf('data.%s.subject', $this->name()), label: trans('Subject'))
            ->group($this->title())
            ->translatable()
            ->validate([
                'string|htmlclean',
                new RequiredIfNotifyViaRule(channel: $this->name()),
            ])
            ->requiredText(trans('Required when notifying by :channel', [':channel' => $this->title()]))
            ->optionalText('')
            ->attributes(['data-notification' => 'placeholder']);

        yield new BlockEditor(name: sprintf('data.%s.message', $this->name()), label: trans('Message'))
            ->group($this->title())
            ->editor(name: $this->blockEditorName)
            ->attributes(['data-notification' => 'placeholder']);
        
        yield new Field\Files(name: sprintf('data.%s.attachments', $this->name()), label: trans('Attachments'))
            ->group($this->title())
            ->translatable()
            ->file(function(Field\File $file): void {
                $file->translatable();
                $file->fileSource(function(Field\FileSource $fs): void {
                    $fs->allowedExtensions(...$this->allowedAttachmentsExtensions);
                });
            })
            ->numberOfFiles(max: 30);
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