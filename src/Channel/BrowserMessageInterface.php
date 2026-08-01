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

use Psr\Container\ContainerInterface;
use Tobento\App\Notification\NotificationEntityInterface;
use Tobento\App\Notification\NotificationTypeInterface;
use Tobento\Service\Notifier\Message;
use Tobento\Service\Notifier\NotificationInterface;
use Tobento\Service\Notifier\RecipientInterface;

/**
 * BrowserMessageInterface
 */
interface BrowserMessageInterface
{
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
    ): Message\BrowserInterface;
}