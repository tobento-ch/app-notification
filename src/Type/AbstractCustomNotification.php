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

use Psr\Container\ContainerInterface;
use Tobento\App\Block\Crud\Field\BlockEditor;
use Tobento\App\Crud\Action\ActionInterface;
use Tobento\App\Crud\Action\ActionsInterface;
use Tobento\App\Crud\Button;
use Tobento\App\Crud\Entity\EntityInterface;
use Tobento\App\Crud\Field;
use Tobento\App\Crud\Field\FieldInterface;
use Tobento\App\Crud\Field\FieldsInterface;
use Tobento\App\Language\ContentLanguagesInterface;
use Tobento\App\Notification\Channel\ChannelsInterface;
use Tobento\App\Notification\Crud\PlaceholdersField;
use Tobento\App\Notification\Notification\CustomNotification;
use Tobento\App\Notification\Notification\ReplacingCustomNotification;
use Tobento\App\Notification\Notification\NullNotification;
use Tobento\App\Notification\NotificationEntityInterface;
use Tobento\App\Notification\NotificationTypeInterface;
use Tobento\App\Notification\Placeholder\Placeholder;
use Tobento\App\Notification\Placeholder\Placeholders;
use Tobento\App\Notification\Placeholder\PlaceholdersInterface;
use Tobento\Service\Language\LanguagesInterface;
use Tobento\Service\Notifier\NotificationInterface;
use Tobento\Service\Notifier\NotifierInterface;
use Tobento\Service\Notifier\Parameter\Queue;
use Tobento\Service\Notifier\RecipientInterface;
use Tobento\Service\Repository\ReadRepositoryInterface;
use Tobento\Service\View\ViewInterface;
use function Tobento\App\Translation\trans;

abstract class AbstractCustomNotification implements NotificationTypeInterface
{
    /**
     * Returns the name.
     *
     * @return string
     */
    abstract public function name(): string;
    
    /**
     * Returns the title.
     *
     * @return string
     */
    abstract public function title(): string;
    
    /**
     * Returns the description.
     *
     * @return string
     */
    abstract public function description(): string;

    /**
     * Returns the notification name which to replace or null if not supported.
     *
     * @return null|string
     */
    abstract public function replacesNotification(): null|string;
    
    /**
     * Returns true if a preview notification exists, otherwise false.
     *
     * @return bool
     */
    abstract public function hasPreviewNotification(): bool;
    
    /**
     * Returns true if a preview notification can be sent, otherwise false.
     *
     * @return bool
     */
    abstract public function canSendPreviewNotification(): bool;
    
    /**
     * Create a preview notification.
     *
     * @param ContainerInterface $container
     * @param NotificationEntityInterface $entity
     * @return null|NotificationInterface
     */
    abstract public function createPreviewNotification(
        ContainerInterface $container,
        NotificationEntityInterface $entity,
    ): null|NotificationInterface;
    
    /**
     * Create a new CustomNotification instance.
     *
     * @param ChannelsInterface $channels
     * @param array<array-key, string> $supportedAppIds
     * @param array<array-key, string> $allowedExecutions
     * @param string $defaultExecution
     * @param array<array-key, string> $allowedQueueNames
     * @param bool $trackingOptions
     * @param string $blockEditorName
     * @param class-string<LanguagesInterface>|array<string, class-string<LanguagesInterface>> $languages
     *        The languages of the recipients, resolved from the container. A class-string for all apps,
     *        or keyed by app id if the recipients of the supported apps have different languages.
     */
    final public function __construct(
        protected ChannelsInterface $channels,
        protected array $supportedAppIds,
        protected array $allowedExecutions = ['send', 'queue', 'skip'],
        protected string $defaultExecution = 'send',
        protected array $allowedQueueNames = ['file'],
        protected bool $trackingOptions = true,
        protected string $blockEditorName = 'mail',
        protected string|array $languages = ContentLanguagesInterface::class,
    ) {}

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
     * Returns the supported app ids.
     *
     * @return array<string, string>
     */
    public function supportedAppIds(): array
    {
        return array_combine($this->supportedAppIds, $this->supportedAppIds);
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
        return null;
    }
    
    /**
     * Returns the languages the notification is written and sent in,
     * usually the languages of the recipients.
     *
     * If the languages are keyed by app id, the languages of the app the notification
     * is used in, falling back to the first supported app id if no app id is stored yet,
     * and to the content languages if no languages are set for the app id.
     *
     * @param ContainerInterface $container
     * @param NotificationEntityInterface $entity
     * @return LanguagesInterface
     */
    public function languages(ContainerInterface $container, NotificationEntityInterface $entity): LanguagesInterface
    {
        $languages = $this->languages;
        
        if (is_array($languages)) {
            $appId = $entity->appId();
            
            if ($appId === '') {
                $appId = $this->supportedAppIds[array_key_first($this->supportedAppIds)] ?? '';
            }
            
            $languages = $languages[$appId] ?? ContentLanguagesInterface::class;
        }
        
        return $container->get($languages);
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
        return [];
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
        return new Placeholders();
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
        
        // Only a notification replacing another one is an adapter,
        // so listeners never mistake a preview for the replaced notification:
        if (is_null($notification)) {
            $notification = new CustomNotification(
                entity: $entity,
                notification: $this->createPreviewNotification(container: $container, entity: $entity),
            );
        } else {
            $notification = new ReplacingCustomNotification(entity: $entity, replacedNotification: $notification);
        }
        
        // Keep the type name, as it is used to replace and format notifications:
        $notification->name($this->name());
        
        $execution = $entity->get('options.execution', $this->defaultExecution);
        
        if (!in_array($execution, $this->allowedExecutions)) {
            $execution = $this->defaultExecution;
        }
        
        switch ($execution) {
            case 'send':
                $notification->parameters()->remove(Queue::class);
                break;
            case 'queue':
                $notification->parameters()->remove(Queue::class);

                $notification->parameter(new Queue(
                    name: $entity->get('options.queue', 'file'),
                    retry: intval($entity->get('options.tries', '3')),
                    priority: intval($entity->get('options.priority', '100')),
                    encrypt: (bool)$entity->get('options.encrypt', '0'),
                ));
                
                break;
            case 'skip':
                return new NullNotification();
        }
        
        return $notification;
    }
    
    /**
     * Configure fields.
     *
     * @param ActionInterface $action
     * @return iterable<FieldInterface>|FieldsInterface
     */
    public function configureFields(ActionInterface $action): iterable|FieldsInterface
    {
        yield new Field\PrimaryId('id');
        
        yield new Field\Select(name: 'status', label: trans('Status'))
            ->group(trans('Notification'))
            ->options([
                'active' => trans('active'),
                'inactive' => trans('inactive'),
            ])
            ->validate('sometimes|required');
        
        yield new Field\Text(name: 'name', label: trans('Name'))
            ->group(trans('Notification'))
            ->validate('sometimes|required|string|htmlclean|maxLen:200');
        
        yield new Field\Select(name: 'app_id', label: trans('App ID'))
            ->group(trans('Notification'))
            ->options($this->supportedAppIds())
            ->infoText(trans('The app ID in which the custom notification should be used. The messages are written in the languages of this app. After changing it, save to write the messages in the languages of the new app.'));
        
        yield new Field\Checkboxes(name: 'notify_via', label: trans('Notify via'))
            ->group(trans('Notification'))
            ->options($this->channels->titles())
            ->validate('sometimes|required|minItems:1');
        
        foreach($this->channels as $channel) {
            foreach($channel->configureFields($action) as $field) {
                if ($field instanceof BlockEditor) {
                    $field->editor(name: $this->blockEditorName());
                }
                yield $field;
            }
        }
        
        $executions = [
            'send' => trans('send immediately'),
            'queue' => trans('as job onto queue'),
            'skip' => trans('skip execution'),
        ];
        
        $executions = array_filter($executions, fn ($k) => in_array($k, $this->allowedExecutions), ARRAY_FILTER_USE_KEY);
        
        yield new Field\Select(name: 'options.execution', label: trans('Notification Execution'))
            ->group(trans('Options'))
            ->options($executions)
            ->validate('sometimes|required')
            ->selected(value: $this->defaultExecution, action: 'edit');
        
        $allowedQueueNames = array_combine($this->allowedQueueNames, $this->allowedQueueNames);
        
        if (in_array('queue', $this->allowedExecutions)) {
            
            yield new Field\Select(name: 'options.queue', label: trans('Notification Queue'))
                ->group(trans('Options'))
                ->options($allowedQueueNames)
                ->infoText(trans('Select the used queue if queuing notification.'));

            yield new Field\Text(name: 'options.tries', label: trans('Job Tries - Queue'))
                ->group(trans('Options'))
                ->type('number')
                ->defaultValue('3')
                ->validate('sometimes|required|numeric|minNum:1|maxNum:10')
                ->infoText(trans('The maximum number of times a job should be attempted.'));

            yield new Field\Text(name: 'options.priority', label: trans('Job Priority - Queue'))
                ->group(trans('Options'))
                ->type('number')
                ->defaultValue('100')
                ->validate('sometimes|required|numeric|minNum:-10000|maxNum:10000')
                ->infoText(trans('Highest are first prioritized.'));

            yield new Field\Radios(name: 'options.encrypt', label: trans('Job Encrypt - Queue'))
                ->group(trans('Options'))
                ->options(['0' => trans('No'), '1' => trans('Yes')])
                ->validate('sometimes|required')
                ->selected(value: '0', action: 'edit')
                ->displayInline()
                ->infoText(trans('If to encrypt the job data.'));
        }
        
        if ($this->trackingOptions) {
            yield new Field\Radios(name: 'options.tracking.enabled', label: trans('Tracking Enabled'))
                ->group(trans('Tracking'))
                ->options(['0' => trans('No'), '1' => trans('Yes')])
                ->validate('sometimes|required')
                ->selected(value: '0', action: 'edit')
                ->displayInline();

            yield new Field\Select(name: 'options.tracking.expires', label: trans('Tracking Expires After'))
                ->group(trans('Tracking'))
                ->options($this->configureTrackingExpiresOptions())
                ->validate('sometimes|required')
                ->selected(value: 'P14D', action: 'edit');
        }
        
        yield new PlaceholdersField(name: 'placeholders', label: trans('Placeholders'))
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
     * Configure the options for the tracking expires field.
     *
     * @return array<string, string>
     */
    protected function configureTrackingExpiresOptions(): array
    {
        return [
            'PT5M' => trans(':num Minute(s)', [':num' => 5]),
            'PT10M' => trans(':num Minute(s)', [':num' => 10]),
            'PT30M' => trans(':num Minute(s)', [':num' => 30]),
            'PT1H' => trans(':num Hour(s)', [':num' => 1]),
            'PT3H' => trans(':num Hour(s)', [':num' => 3]),
            'P1D' => trans(':num Day(s)', [':num' => 1]),
            'P3D' => trans(':num Day(s)', [':num' => 3]),
            'P7D' => trans(':num Day(s)', [':num' => 7]),
            'P14D' => trans(':num Day(s)', [':num' => 14]),
            'P1M' => trans(':num Month(s)', [':num' => 1]),
            'P2M' => trans(':num Month(s)', [':num' => 2]),
            'P3M' => trans(':num Month(s)', [':num' => 3]),
        ];
    }
}