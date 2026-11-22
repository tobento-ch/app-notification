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

namespace Tobento\App\Notification\Notification;

use Tobento\App\Notification\NotificationEntityInterface;
use Tobento\Service\Notifier\NotificationAdapterInterface;
use Tobento\Service\Notifier\NotificationInterface;

/**
 * Custom notification replacing another notification.
 */
class ReplacingCustomNotification extends CustomNotification implements NotificationAdapterInterface
{
    /**
     * Create a new ReplacingCustomNotification.
     *
     * @param NotificationEntityInterface $entity
     * @param NotificationInterface $replacedNotification
     */
    public function __construct(
        NotificationEntityInterface $entity,
        protected NotificationInterface $replacedNotification,
    ) {
        parent::__construct(entity: $entity, notification: $replacedNotification);
    }
    
    /**
     * Returns the adapted notification.
     *
     * @return NotificationInterface
     */
    public function adaptedNotification(): NotificationInterface
    {
        return $this->replacedNotification;
    }
}