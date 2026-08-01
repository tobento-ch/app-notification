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
 
namespace Tobento\App\Notification\Task;

use Tobento\App\Crud\Action\ActionInterface;
use Tobento\App\Crud\Field;
use Tobento\App\Crud\Field\FieldInterface;
use Tobento\App\Crud\Field\FieldsInterface;
use Tobento\App\Task\Registry\Task;
use Tobento\App\Task\TaskEntityInterface;
use Tobento\Service\Schedule\ParameterInterface;
use Tobento\Service\Schedule\Task\CommandTask;
use Tobento\Service\Schedule\Task\AbstractTask;
use function Tobento\App\Translation\trans;

class SendNotificationRegistry extends Task
{
    /**
     * Create a new SendNotificationRegistry instance.
     *
     * @param string $name
     * @param array<array-key, string> $allowedStatuses
     * @param array<array-key, string> $allowedTypes
     * @param int $maxAllowedIntervalToSend
     * @param int $maxAllowedIntervalToQueue
     * @param array<array-key, string> $allowedQueueNames
     * @param array<array-key, ParameterInterface> $parameters
     * @param array<array-key, string> $supportedAppIds
     */
    public function __construct(
        protected string $name,
        protected array $allowedStatuses = ['active'],
        protected array $allowedTypes = ['newsletter'],
        protected int $maxAllowedIntervalToSend = 20,
        protected int $maxAllowedIntervalToQueue = 20000,
        protected array $allowedQueueNames = ['file'],
        protected array $parameters = [],
        protected array $supportedAppIds = ['root'],
    ) {}
    
    /**
     * Returns the configured fields.
     *
     * @param ActionInterface $action
     * @return iterable<FieldInterface>|FieldsInterface
     */
    public function configureFields(ActionInterface $action): iterable|FieldsInterface
    {
        $allowedStatuses = array_combine($this->allowedStatuses, $this->allowedStatuses);
        $allowedTypes = array_combine($this->allowedTypes, $this->allowedTypes);
        $allowedQueueNames = array_combine($this->allowedQueueNames, $this->allowedQueueNames);
        
        yield new Field\Checkboxes(name: 'data.notification.types', label: trans('Notification Types'))
            ->group(trans('Options'))
            ->options($allowedTypes)
            ->validate('required|minItems:1|maxItems:100')
            ->infoText(trans('Select the notification types you want to send.'));
        
        yield new Field\Select(name: 'data.notification.status', label: trans('Notification Status'))
            ->group(trans('Options'))
            ->options($allowedStatuses)
            ->validate('required')
            ->infoText(trans('Sends only the notfications with the selected status.'));
        
        yield new Field\Select(name: 'data.notification.queue', label: trans('Notification Queue'))
            ->group(trans('Options'))
            ->options($allowedQueueNames)
            ->emptyOption(value: '', label: '---')
            ->infoText(trans('Select the queue where to push notifications or leave empty if you want send notifications immediately.'));
                 
        $maxInterval = empty($action->getInput()->get('data.notification.queue', $action->entity()->get('data.notification.queue')))
            ? $this->maxAllowedIntervalToSend
            : $this->maxAllowedIntervalToQueue;
        
        yield new Field\Text(name: 'data.notification.interval', label: trans('Interval'))
            ->group(trans('Options'))
            ->type('number')
            ->defaultValue('20')
            ->applyValidationAttributes(false)
            ->validate(sprintf('required|numeric|minNum:1|maxNum:%d', $maxInterval))
            ->infoText(trans(
                'The number of notifications to send (max. :maxSend) or queue (max. :maxQueue) at intervals.',
                [':maxSend' => $this->maxAllowedIntervalToSend, ':maxQueue' => $this->maxAllowedIntervalToQueue],
            ));
        
        yield new Field\Text(name: 'data.notification.tries', label: trans('Job Tries - Queue'))
            ->group(trans('Options'))
            ->type('number')
            ->defaultValue('3')
            ->validate('required|numeric|minNum:1|maxNum:10')
            ->infoText(trans('The maximum number of times a job should be attempted.'));
        
        yield new Field\Text(name: 'data.notification.priority', label: trans('Job Priority - Queue'))
            ->group(trans('Options'))
            ->type('number')
            ->defaultValue('-100')
            ->validate('required|numeric|minNum:-10000|maxNum:10000')
            ->infoText(trans('Highest are first prioritized.'));
        
        yield new Field\Radios(name: 'data.notification.encrypt', label: trans('Job Encrypt - Queue'))
            ->group(trans('Options'))
            ->options(['0' => trans('No'), '1' => trans('Yes')])
            ->validate('required')
            ->selected(value: '0', action: 'edit')
            ->displayInline()
            ->infoText(trans('If to encrypt the job data.'));
        
        foreach(parent::configureFields($action) as $field) {
            yield $field;
        }
    }
    
    /**
     * Returns the task.
     *
     * @return AbstractTask
     */
    protected function getTask(): AbstractTask
    {
        $entity = $this->taskEntity();
                
        $input = [
            '--interval' => intval($entity->data('notification.interval')),
        ];
        
        if (!empty($status = $entity->data('notification.status', ''))) {
            $input['--status'] = $status;
        }

        if (!empty($types = $entity->data('notification.types', []))) {
            $input['--type'] = $types;
        }
        
        if (!empty($queue = $entity->data('notification.queue', ''))) {
            $input['--queue'] = $queue;
        }
        
        if (!empty($tries = $entity->data('notification.tries', ''))) {
            $input['--tries'] = $tries;
        }
        
        if (!empty($priority = $entity->data('notification.priority', ''))) {
            $input['--priority'] = $priority;
        }
        
        if ($entity->data('notification.priority')) {
            $input['--encrypt'] = null;
        }
        
        return new CommandTask(command: 'notifications:send', input: $input);
    }
}