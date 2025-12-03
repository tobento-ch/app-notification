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
 
namespace Tobento\App\Notification\Feature;

use Tobento\App\AppInterface;
use Tobento\App\Boot;
use Tobento\App\Notification\NotificationRepositoryInterface;
use Tobento\App\Notification\NotificationTypesInterface;
use Tobento\App\Notifier\NotificationsInterface;
use Tobento\Service\Notifier\NotificationInterface;

class ReplacesCustomNotifications extends Boot
{
    public const INFO = [
        'boot' => [
            'Replaces custom notifications',
        ],
    ];

    public const BOOT = [
        //
    ];

    /**
     * Boot application services.
     *
     * @param AppInterface $app
     * @return void
     */
    public function boot(AppInterface $app): void
    {
        $app->on(
            NotificationsInterface::class,
            static function(NotificationsInterface $notifications, NotificationTypesInterface $types) use ($app): void {
                
                foreach($types as $type) {
                    
                    $name = $type->replacesNotification();
                    
                    if (is_null($name)) {
                        continue;
                    }
                    
                    $notifications->add(
                        name: $name,
                        notification: static function(
                            NotificationInterface $notification,
                            NotificationRepositoryInterface $repository
                        ) use ($type, $app): NotificationInterface {
                            
                            $entity = $repository->findOne(where: [
                                'status' => 'active',
                                'app_id' => $app->id(),
                                'replaces_notification' => $type->replacesNotification(),
                            ]);

                            if (is_null($entity)) {
                                return $notification;
                            }
                            
                            return $type->createNotification(
                                container: $app->container(),
                                entity: $entity,
                                notification: $notification,
                            );
                        }
                    );
                }
            }
        );
    }
}