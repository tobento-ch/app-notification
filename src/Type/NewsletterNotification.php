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
 
namespace Tobento\App\Notification\Type;

use Generator;
use Psr\Container\ContainerInterface;
use Tobento\App\AppInterface;
use Tobento\App\Block\Crud\Field\BlockEditor;
use Tobento\App\Card\Card;
use Tobento\App\Card\Cards;
use Tobento\App\Card\CardsInterface;
use Tobento\App\Crud\Action\ActionInterface;
use Tobento\App\Crud\Action\ActionsInterface;
use Tobento\App\Crud\Button;
use Tobento\App\Crud\Entity\EntityInterface;
use Tobento\App\Crud\Field;
use Tobento\App\Crud\Field\FieldInterface;
use Tobento\App\Crud\Field\FieldsInterface;
use Tobento\App\Language\ContentLanguagesInterface;
use Tobento\App\Notification\Channel\ChannelsInterface;
use Tobento\App\Notification\Card\MostClickedLinksCard;
use Tobento\App\Notification\Card\MostTrackedEventsCard;
use Tobento\App\Notification\Card\RecipientsClickCountCard;
use Tobento\App\Notification\Crud\PlaceholdersField;
use Tobento\App\Notification\Newsletter\SubscriberRepositoryInterface;
use Tobento\App\Notification\Newsletter\TopicsInterface;
use Tobento\App\Notification\Notification\CustomNotification;
use Tobento\App\Notification\NotificationTypeInterface;
use Tobento\App\Notification\Placeholder\GreetingPlaceholder;
use Tobento\App\Notification\Placeholder\Placeholder;
use Tobento\App\Notification\Placeholder\Placeholders;
use Tobento\App\Notification\Placeholder\PlaceholdersInterface;
use Tobento\App\Notification\ReportAwareInterface;
use Tobento\App\Notification\Tracking\ClickRepositoryInterface;
use Tobento\App\Notification\NotificationEntityInterface;
use Tobento\Service\Dater\Dater;
use Tobento\Service\Language\LanguagesInterface;
use Tobento\Service\Notifier\Notification;
use Tobento\Service\Notifier\NotificationInterface;
use Tobento\Service\Notifier\NotifierInterface;
use Tobento\Service\Notifier\RecipientInterface;
use Tobento\Service\Repository\ReadRepositoryInterface;
use Tobento\Service\Routing\RouterInterface;
use Tobento\Service\View\ViewInterface;
use function Tobento\App\Translation\trans;

class NewsletterNotification implements NotificationTypeInterface, ReportAwareInterface
{
    /**
     * Create a new instance.
     *
     * @param ChannelsInterface $channels
     * @param null|TopicsInterface $topics
     * @param bool $trackingOptions
     * @param string $blockEditorName
     * @param int $unsubscribeLinkExpiresInDays
     * @param class-string<LanguagesInterface> $languages The languages of the recipients, resolved from the container.
     */
    public function __construct(
        protected ChannelsInterface $channels,
        protected null|TopicsInterface $topics = null,
        protected bool $trackingOptions = true,
        protected string $blockEditorName = 'mail',
        protected int $unsubscribeLinkExpiresInDays = 30,
        protected string $languages = ContentLanguagesInterface::class,
    ) {}
    
    /**
     * Returns the name.
     *
     * @return string
     */
    public function name(): string
    {
        return 'newsletter';
    }
    
    /**
     * Returns the title.
     *
     * @return string
     */
    public function title(): string
    {
        return trans('Newsletter');
    }

    /**
     * Returns the description.
     *
     * @return string
     */
    public function description(): string
    {
        return trans('Send newsletters using selected channels and topics.');
    }
    
    /**
     * Returns the channels.
     *
     * @return ChannelsInterface
     */
    public function channels(): ChannelsInterface
    {
        return $this->channels;
    }
    
    /**
     * Returns the block editor name.
     *
     * @return string
     */
    public function blockEditorName(): string
    {
        return $this->blockEditorName;
    }
    
    /**
     * Returns the notification name which to replace or null if not supported.
     *
     * @return null|string
     */
    public function replacesNotification(): null|string
    {
        return null;
    }
    
    /**
     * Returns true if a preview notification exists, otherwise false.
     *
     * @return bool
     */
    public function hasPreviewNotification(): bool
    {
        return true;
    }
    
    /**
     * Returns true if a preview notification can be sent, otherwise false.
     *
     * @return bool
     */
    public function canSendPreviewNotification(): bool
    {
        return true;
    }
    
    /**
     * Create a preview notification.
     *
     * @param ContainerInterface $container
     * @param NotificationEntityInterface $entity
     * @return null|NotificationInterface
     */
    public function createPreviewNotification(
        ContainerInterface $container,
        NotificationEntityInterface $entity,
    ): null|NotificationInterface {
        return $this->createNotification(container: $container, entity: $entity);
    }
    
    /**
     * Returns the recipient repository to send the notification to
     * or null if not supported.
     * MUST return entities implementing \Tobento\Service\Notifier\RecipientInterface
     *
     * @param ContainerInterface $container
     * @param NotificationEntityInterface $entity
     * @return null|ReadRepositoryInterface
     */
    public function recipientRepository(
        ContainerInterface $container,
        NotificationEntityInterface $entity
    ): null|ReadRepositoryInterface {
        
        if ($container->has(SubscriberRepositoryInterface::class)) {
            return $container->get(SubscriberRepositoryInterface::class);
        }
        
        return null;
    }
    
    /**
     * Returns the languages the notification is written and sent in,
     * usually the languages of the recipients.
     *
     * @param ContainerInterface $container
     * @param NotificationEntityInterface $entity
     * @return LanguagesInterface
     */
    public function languages(ContainerInterface $container, NotificationEntityInterface $entity): LanguagesInterface
    {
        return $container->get($this->languages);
    }
    
    /**
     * Modify recipients queried from the recipient repository.
     *
     * @param iterable<object> $recipients
     * @param NotificationEntityInterface $entity
     * @return iterable<int|string, RecipientInterface>
     */
    public function modifyRepositoryRecipients(iterable $recipients, NotificationEntityInterface $entity): iterable
    {
        return $recipients;
    }
    
    /**
     * Returns the where parameters used to query the recipients.
     *
     * @param NotificationEntityInterface $entity
     * @return array
     */
    public function getWhereParameters(NotificationEntityInterface $entity): array
    {
        $where = [
            'status' => 'active',
        ];
        
        $topics = $entity->get('options.topics', []);
        
        if (!empty($topics)) {
            $where['topics'] = ['contains one of' => $topics];
        }
        
        return $where;
    }
    
    /**
     * Resolves the notifier to be used for sending the notification.
     *
     * @param NotifierInterface $notifier The current app's notifier.
     * @param ContainerInterface $container The current app container.
     * @param NotificationEntityInterface $entity The notification entity.
     * @return NotifierInterface The resolved notifier to use for sending.
     */
    public function resolveNotifier(
        NotifierInterface $notifier,
        ContainerInterface $container,
        NotificationEntityInterface $entity,
    ): NotifierInterface {
        return $notifier;
    }
    
    /**
     * Returns the configured placeholders.
     *
     * @return PlaceholdersInterface
     */
    public function configurePlaceholders(): PlaceholdersInterface
    {
        $days = $this->unsubscribeLinkExpiresInDays;
        
        return new Placeholders(
            new Placeholder(
                key: 'unsubscribe.link',
                value: static function(RecipientInterface $recipient, RouterInterface $router) use ($days) {
                    return (string)$router->url('newsletter.unsubscribe', ['id' => $recipient->getId(), 'locale' => $recipient->getLocale()])
                        ->sign(new Dater()->addDays($days));
                },
                active: fn (RouterInterface $router): bool => !is_null($router->getRoute('newsletter.unsubscribe')),
            ),
            new GreetingPlaceholder(),
        );
    }
    
    /**
     * Create notification for the given entity and notification.
     *
     * @param ContainerInterface $container
     * @param NotificationEntityInterface $entity
     * @param null|NotificationInterface $notification
     * @return NotificationInterface
     */
    public function createNotification(
        ContainerInterface $container,
        NotificationEntityInterface $entity,
        null|NotificationInterface $notification = null,
    ): NotificationInterface {
        return new CustomNotification(entity: $entity, notification: $notification);
    }
    
    /**
     * Configure fields.
     *
     * @param ActionInterface $action
     * @return Generator<FieldInterface>
     */
    public function configureFields(ActionInterface $action): Generator
    {
        yield new Field\PrimaryId('id');

        yield new Field\Select(name: 'status', label: trans('Status'))
            ->group(trans('Notification'))
            ->options([
                'active' => trans('active'),
                'inactive' => trans('inactive'),
                'sent' => trans('sent'),
            ])
            ->validate('sometimes|required');

        yield new Field\Text(name: 'name', label: trans('Name'))
            ->group(trans('Notification'))
            ->validate('sometimes|required|string|htmlclean|maxLen:200');

        yield new Field\Checkboxes(name: 'notify_via', label: trans('Notify via'))
            ->group(trans('Notification'))
            ->options($this->channels->titles())
            ->validate('sometimes|required|minItems:1');
        
        if ($this->topics && $this->topics->count() > 0) {
            yield new Field\Checkboxes(name: 'options.topics', label: trans('Topics'))
                ->group(trans('Notification'))
                ->options($this->topics->all())
                ->selected(value: $this->topics->names(), action: 'create')
                ->infoText(trans('You can choose the topics your newsletter covers. If selected, only subscribers interested in those topics will receive it.'));
        }

        foreach($this->channels as $channel) {
            foreach($channel->configureFields($action) as $field) {
                if ($field instanceof BlockEditor) {
                    $field->editor(name: $this->blockEditorName());
                }
                yield $field;
            }
        }

        if ($this->trackingOptions) {
            yield new Field\Radios(name: 'options.tracking.enabled', label: trans('Tracking Enabled'))
                ->group(trans('Tracking'))
                ->options(['0' => trans('No'), '1' => trans('Yes')])
                ->validate('sometimes|required')
                ->selected(value: '1', action: 'edit')
                ->displayInline();

            yield new Field\Select(name: 'options.tracking.expires', label: trans('Tracking Expires After'))
                ->group(trans('Tracking'))
                ->options($this->configureTrackingExpiresOptions())
                ->validate('sometimes|required')
                ->selected(value: 'P14D', action: 'edit');
        }
        
        yield new PlaceholdersField(name: 'placeholders')
            ->group(trans('Placeholders'));
    }
    
    /**
     * Configure actions.
     *
     * @param ActionsInterface $actions
     * @return void
     */
    public function configureActions(ActionsInterface $actions): void
    {
        foreach($this->channels as $channel) {
            $channel->configureActions($actions);
        }
    }
    
    /**
     * Configure report cards.
     *
     * @param AppInterface $app
     * @param NotificationEntityInterface $entity
     * @return CardsInterface
     */
    public function configureReportCards(AppInterface $app, NotificationEntityInterface $entity): CardsInterface
    {
        $cards = new Cards(container: $app->container());
        
        $cards->add(name: 'summary', card: new Card\Table(
            view: $app->get(ViewInterface::class),
            rows: [
                [$entity->get('meta.total', 0), trans('Total To Send')],
                [$entity->get('meta.sent', 0), trans('Current Sent')],
            ],
            title: trans('Summary'),
            group: 'main',
            priority: 1000,
        ));
        
        $cards->add(
            name: 'recipients-click-count',
            card: $app->make(RecipientsClickCountCard::class, ['entity' => $entity]),
        );
        
        $cards->add(
            name: 'most-clicked-links',
            card: $app->make(MostClickedLinksCard::class, ['entity' => $entity]),
        );
        
        $cards->add(
            name: 'most-tracked-events',
            card: $app->make(MostTrackedEventsCard::class, ['entity' => $entity]),
        );
        
        return $cards;
    }
    
    /**
     * Configure the options for the tracking expires field.
     *
     * @return array<string, string>
     */
    protected function configureTrackingExpiresOptions(): array
    {
        return [
            'P3D' => trans(':num Day(s)', [':num' => 3]),
            'P7D' => trans(':num Day(s)', [':num' => 7]),
            'P14D' => trans(':num Day(s)', [':num' => 14]),
            'P1M' => trans(':num Month(s)', [':num' => 1]),
            'P2M' => trans(':num Month(s)', [':num' => 2]),
            'P3M' => trans(':num Month(s)', [':num' => 3]),
        ];
    }
}