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

namespace Tobento\App\Notification\Test\Notifier;

use Tobento\App\AppInterface;
use Tobento\App\Notification\Notification\CustomNotification;
use Tobento\App\Notification\NotificationTypesInterface;
use Tobento\App\Notification\Notifier\BrowserChannelNotificationFormatter;
use Tobento\App\Notification\Notifier\StorageChannelNotificationFormatter;
use Tobento\App\Notifier\Formatting\Notification;
use Tobento\App\Notifier\Formatting\NotificationFormatterInterface;

class ChannelNotificationFormattersTest extends \Tobento\App\Testing\TestCase
{
    public function createApp(): AppInterface
    {
        $app = $this->createTmpApp(rootDir: __DIR__.'/../..');
        $app->boot(\Tobento\App\Notification\Boot\Notification::class);
        return $app;
    }
    
    /**
     * @return array<int, NotificationFormatterInterface>
     */
    protected function formatters(null|NotificationTypesInterface $types): array
    {
        return [
            new StorageChannelNotificationFormatter(types: $types),
            new BrowserChannelNotificationFormatter(types: $types),
        ];
    }
    
    protected function notification(string $name): Notification
    {
        return new Notification([
            'name' => $name,
            'data' => [
                'message' => 'Your order has been shipped.',
                'action_text' => 'View order',
                'action_url' => 'https://example.com/orders/1',
            ],
        ]);
    }
    
    public function testCustomNotificationIsFormatted()
    {
        $app = $this->bootingApp();
        
        foreach ($this->formatters($app->get(NotificationTypesInterface::class)) as $formatter) {
            $notification = $formatter->format($this->notification(CustomNotification::class));
            
            $this->assertTrue($notification->isPropagationStopped());
            $this->assertSame('Your order has been shipped.', $notification->message());
            $this->assertSame('View order', $notification->actions()[0]->text());
            $this->assertSame('https://example.com/orders/1', $notification->actions()[0]->url());
        }
    }
    
    public function testReplacingCustomNotificationNamedByItsTypeIsFormatted()
    {
        $app = $this->bootingApp();
        
        foreach ($this->formatters($app->get(NotificationTypesInterface::class)) as $formatter) {
            $notification = $formatter->format($this->notification('reset.password'));
            
            $this->assertTrue($notification->isPropagationStopped());
            $this->assertSame('View order', $notification->actions()[0]->text());
            $this->assertSame('https://example.com/orders/1', $notification->actions()[0]->url());
        }
    }
    
    public function testOtherNotificationIsNotFormatted()
    {
        $app = $this->bootingApp();
        
        foreach ($this->formatters($app->get(NotificationTypesInterface::class)) as $formatter) {
            $notification = $formatter->format($this->notification('unknown'));
            
            $this->assertFalse($notification->isPropagationStopped());
            $this->assertSame([], $notification->actions());
        }
    }
    
    public function testReplacingCustomNotificationIsNotFormattedWithoutTypes()
    {
        foreach ($this->formatters(null) as $formatter) {
            $notification = $formatter->format($this->notification('reset.password'));
            
            $this->assertFalse($notification->isPropagationStopped());
            $this->assertSame([], $notification->actions());
        }
    }
}