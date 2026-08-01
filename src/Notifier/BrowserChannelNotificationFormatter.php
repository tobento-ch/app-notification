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
 
namespace Tobento\App\Notification\Notifier;

use Tobento\App\Notification\Notification\CustomNotification;
use Tobento\App\Notifier\Formatting\Notification;
use Tobento\App\Notifier\Formatting\NotificationFormatterInterface;

/**
 * Formats notification messages sent by the browser channel.
 */
class BrowserChannelNotificationFormatter implements NotificationFormatterInterface
{
    public function format(Notification $notification): Notification
    {
        // Format only custom notifications:
        if ($notification->name() !== CustomNotification::class) {
            return $notification;
        }
        
        // Stop further formatters to format notification:
        $notification->stopPropagation(true);
        
        // Retrieve specific message data:
        if ($message = $notification->get('data.message', '')) {
            $notification = $notification->withMessage($message);
        }
        
        $text = $notification->get('data.action_text', '');
        $url = $notification->get('data.action_url', '');
        
        if (empty($text) || empty($url)) {
            return $notification;
        }
        
        return $notification->withAddedAction(text: $text, url: $url);
    }
}