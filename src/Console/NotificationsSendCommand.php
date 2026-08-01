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
 
namespace Tobento\App\Notification\Console;

use Psr\Container\ContainerInterface;
use Tobento\App\Notification\NotificationRepositoryInterface;
use Tobento\App\Notification\NotificationTypesInterface;
use Tobento\Service\Console\AbstractCommand;
use Tobento\Service\Console\InteractorInterface;
use Tobento\Service\Notifier\Parameter\Queue;
use Tobento\Service\Notifier\NotifierInterface;

class NotificationsSendCommand extends AbstractCommand
{
    /**
     * The signature of the console command.
     */
    public const SIGNATURE = '
        notifications:send | Send notifications.
        {--interval=20 : The number of notifications to send or queue.}
        {--queue= : Define the queue name if you want to queue the notification, otherwise notifcation will be sent immediately.}
        {--type[] : Send only specific types.}
        {--status=active : Sends notfication with the status.}
        {--tries=3 : The maximum number of times a job should be attempted.}
        {--priority=-100 : The priority when queueing, highest are first prioritized.}
        {--encrypt : If set notification will be encrypted when queueing.}
    ';

    /**
     * Handle the command.
     *
     * @param InteractorInterface $io
     * @param NotificationRepositoryInterface $notificationRepository
     * @param NotificationTypesInterface $types
     * @param NotifierInterface $notifier
     * @param ContainerInterface $container
     * @return int The exit status code: 
     *     0 SUCCESS
     *     1 FAILURE If some error happened during the execution
     *     2 INVALID To indicate incorrect command usage e.g. invalid options
     */
    public function handle(
        InteractorInterface $io,
        NotificationRepositoryInterface $notificationRepository,
        NotificationTypesInterface $types,
        NotifierInterface $notifier,
        ContainerInterface $container,
    ): int {
        $where = [];

        if ($status = $io->option(name: 'status')) {
            $where['status'] = $status;
        }
        
        if ($type = $io->option(name: 'type')) {
            $where['type'] = ['in' => $type];
        }
        
        $interval = intval($io->option(name: 'interval'));
        
        $entities = $notificationRepository->findAll(where: $where, limit: $interval);
        $entitiesCount = iterator_count($entities);

        if ($entitiesCount === 0) {
            $io->info('No notification to send.');
            return static::SUCCESS;
        }

        // recalculate interval based on entities:
        $interval = (int) round($interval/$entitiesCount);
        
        foreach($entities as $entity) {
            
            if (! $types->has($entity->type())) {
                $io->info(sprintf('Notification type %s not found.', $entity->type()));
                continue;
            }
            
            $type = $types->get($entity->type());
            
            $notification = $type->createNotification(container: $container, entity: $entity);

            if ($io->option(name: 'queue')) {
                $notification->parameter(new Queue(
                    name: $io->option(name: 'queue'),
                    retry: intval($io->option(name: 'tries')),
                    priority: intval($io->option(name: 'priority')),
                    encrypt: $io->option(name: 'encrypt') ? true : false,
                ));
            }
            
            $recipientRepository = $type->recipientRepository(container: $container, entity: $entity);
            
            if (is_null($recipientRepository)) {
                $io->info(sprintf('Notification type %s does not support sending notification.', $entity->type()));
                continue;
            }

            $whereRecipients = $type->getWhereParameters($entity);

            if (! $entity->get('meta.total')) {
                // first time running job:
                $total = $recipientRepository->count(where: $whereRecipients);
                $offset = 0;
            } else {
                $total = $entity->get('meta.total', 0);
                $offset = $entity->get('meta.offset', 0);
            }
            
            // Update notification data before sending or queueing
            // as not to loose data if failing for some reason,
            // otherwise some notification may be sent more than once.
            $attributes = [];
            $attributes['meta'] = $entity->get('meta', []);
            $attributes['meta']['total'] = $total;
            $attributes['meta']['offset'] = $offset+$interval;
            $attributes['meta']['interval'] = $interval;
            $attributes['meta']['sent'] = $offset+$interval;
            
            if ($offset+$interval >= $total) {
                $attributes['meta']['offset'] = 0;
                $attributes['meta']['sent'] = $total;
                $attributes['status'] = 'sent';
            }
            
            $notificationRepository->updateById(id: $entity->id(), attributes: $attributes);

            $recipients = $recipientRepository->findAll(
                where: $whereRecipients,
                limit: [$interval, $offset]
            );
            
            $recipients = $type->modifyRepositoryRecipients($recipients, $entity);
            
            $notifier = $type->resolveNotifier(
                notifier: $notifier,
                container: $container,
                entity: $entity,
            );
            
            $channelMessages = $notifier->send($notification, ...$recipients);

            if ($io->option(name: 'queue')) {
                $io->success(sprintf(
                    'The "%s" notification has been queued for %d recipients.',
                    $entity->name(),
                    is_array($recipients) ? count($recipients) : iterator_count($recipients),
                ));
                
                continue;
            }

            $io->success(sprintf(
                '%d recipients has been sent the "%s" notification successfully.',
                is_array($channelMessages) ? count($channelMessages) : iterator_count($channelMessages),
                $entity->name(),
            ));
        }
        
        return static::SUCCESS;
    }
}