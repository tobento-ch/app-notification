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

namespace Tobento\App\Notification\Test\Feature;

use Tobento\App\AppInterface;
use Tobento\App\Notification\Channel\ChannelsInterface;
use Tobento\App\Notification\Feature\Notifications;
use Tobento\App\Notification\Notification\CustomNotification;
use Tobento\App\Notification\Notification\ReplacingCustomNotification;
use Tobento\App\Notification\NotificationEntity;
use Tobento\App\Notification\NotificationTypesInterface;
use Tobento\App\RateLimiter\Middleware\RateLimitRequests;
use Tobento\App\Seeding\User\UserFactory;
use Tobento\App\User\Web\Notification\ResetPassword;
use Tobento\Service\Notifier\ChannelMessagesInterface;
use Tobento\Service\Notifier\Notification;
use Tobento\Service\Notifier\NotificationAdapterInterface;
use Tobento\Service\Notifier\Parameter\Queue;
use Tobento\Service\Notifier\Recipient;
use Tobento\Service\Seeder\SeedInterface;

class ReplacesCustomNotificationsTest extends \Tobento\App\Crud\Testing\AbstractCrudTestCase
{
    use \Tobento\App\Testing\Addon\LanguagesAddon;
    use \Tobento\App\Testing\Database\RefreshDatabases;
    
    public function createApp(): AppInterface
    {
        $app = $this->createTmpApp(rootDir: __DIR__.'/../..');
        $app->boot(\Tobento\App\User\Web\Boot\UserWeb::class);
        $app->boot(\Tobento\App\Notification\Boot\Notification::class);
        $app->boot(\Tobento\App\Seeding\Boot\Seeding::class);

        $app->on(NotificationTypesInterface::class, function(NotificationTypesInterface $types, ChannelsInterface $channels): void {
            $types->add(new \Tobento\App\Notification\Type\ResetPasswordNotification(
                channels: $channels->only('mail', 'sms'),
                supportedAppIds: ['frontend'],
                allowedExecutions: ['send', 'queue', 'skip'],
                defaultExecution: 'send',
                allowedQueueNames: ['file'],
            ));
            
            $types->add(new \Tobento\App\Notification\Test\Feature\App\CustomNotificationTypeNamedNotification(
                channels: $channels->only('mail', 'sms'),
                supportedAppIds: ['frontend'],
                allowedExecutions: ['send', 'queue', 'skip'],
                defaultExecution: 'send',
                allowedQueueNames: ['file'],
            ));
        });
        
        return $app;
    }
    
    protected function getCrudController(): string
    {
        return \Tobento\App\Notification\Controller\NotificationCrudController::class;
    }
    
    protected function getSeedDefinition(): null|\Closure
    {
        return function (SeedInterface $seed): array {
            return [
                'status' => 'active',
                'name' => 'Name',
                'notify_via' => ['mail', 'sms'],
                'app_id' => 'root',
                'type' => 'reset.password',
                'replaces_notification' => ResetPassword::class,
                'data' => [
                    'mail' => [
                        'subject' => ['en' => 'Subject', 'de' => 'Thema'],
                        'message' => [
                            [
                                'type' => 'text',
                                'editor' => 'mail',
                                'status' => 'active',
                                'id' => 1,
                                'translation' => ['en' => 'Lorem'],
                            ],
                        ],
                    ],
                    'sms' => [
                        'subject' => ['en' => 'SMS Subject', 'de' => 'SMS Thema'],
                    ],
                ],
            ];
        };
    }
    
    public function testNotificationIsReplaced()
    {
        $notifier = $this->fakeNotifier();
        $http = $this->fakeHttp();
        $http->withoutMiddleware(RateLimitRequests::class);
        
        $http->request(
            method: 'POST',
            uri: 'forgot-password',
            body: [
                'address' => ['name' => 'tom'],
                'user' => 'tom@example.com',
            ],
        );
        
        $app = $this->bootingApp();
        UserFactory::new(['locale' => 'en'])->withEmail('tom@example.com')->withAddress(['name' => 'tom'])->createOne();
        
        $this->getSeedFactory()->times(1)->create();
        
        $this->assertSame('', (string) $http->response()->response()->getBody());
        $http->response()->assertStatus(302);

        $notifier->assertSent(ResetPassword::class, function(ChannelMessagesInterface $messages): bool {
            $notification = $messages->notification();
            $recipient = $messages->recipient();

            $mail = $messages->get('mail')->message();
            $this->assertSame('Subject', $mail->getSubject());
            
            return $messages->successful()->channelNames() === ['mail']
                && $recipient->getAddressForChannel('mail', $notification)?->email() === 'tom@example.com';
        });
    }
    
    public function testNotificationIsReplacedInAnotherLocale()
    {
        $notifier = $this->fakeNotifier();
        $http = $this->fakeHttp();
        $http->withoutMiddleware(RateLimitRequests::class);
        
        $http->request(
            method: 'POST',
            uri: 'forgot-password',
            body: [
                'address' => ['name' => 'tom'],
                'user' => 'tom@example.com',
            ],
        );
        
        $this->withLanguages('en', 'de');
        $app = $this->bootingApp();
        UserFactory::new(['locale' => 'de'])->withEmail('tom@example.com')->withAddress(['name' => 'tom'])->createOne();
        
        $this->getSeedFactory()->times(1)->create();
        
        $this->assertSame('', (string) $http->response()->response()->getBody());
        $http->response()->assertStatus(302);

        $notifier->assertSent(ResetPassword::class, function(ChannelMessagesInterface $messages): bool {
            $notification = $messages->notification();
            $recipient = $messages->recipient();

            $mail = $messages->get('mail')->message();
            $this->assertSame('Thema', $mail->getSubject());
            
            return $messages->successful()->channelNames() === ['mail']
                && $recipient->getAddressForChannel('mail', $notification)?->email() === 'tom@example.com';
        });
    }
    
    public function testNotificationIsNotReplacedIfNotActiveStatus()
    {
        $notifier = $this->fakeNotifier();
        $http = $this->fakeHttp();
        $http->withoutMiddleware(RateLimitRequests::class);
        
        $http->request(
            method: 'POST',
            uri: 'forgot-password',
            body: [
                'address' => ['name' => 'tom'],
                'user' => 'tom@example.com',
            ],
        );
        
        $app = $this->bootingApp();
        UserFactory::new(['locale' => 'en'])->withEmail('tom@example.com')->withAddress(['name' => 'tom'])->createOne();
        
        $this->getSeedFactory(['status' => 'inactive'])->times(1)->create();
        
        $this->assertSame('', (string) $http->response()->response()->getBody());
        $http->response()->assertStatus(302);

        $notifier->assertSent(ResetPassword::class, function(ChannelMessagesInterface $messages): bool {
            $notification = $messages->notification();
            $recipient = $messages->recipient();

            $mail = $messages->get('mail')->message();
            $this->assertSame('Reset password', $mail->getSubject());
            
            return $messages->successful()->channelNames() === ['mail']
                && $recipient->getAddressForChannel('mail', $notification)?->email() === 'tom@example.com';
        });
    }
    
    public function testNotificationIsNotReplacedIfNotSameApp()
    {
        $notifier = $this->fakeNotifier();
        $http = $this->fakeHttp();
        $http->withoutMiddleware(RateLimitRequests::class);
        
        $http->request(
            method: 'POST',
            uri: 'forgot-password',
            body: [
                'address' => ['name' => 'tom'],
                'user' => 'tom@example.com',
            ],
        );
        
        $app = $this->bootingApp();
        UserFactory::new(['locale' => 'en'])->withEmail('tom@example.com')->withAddress(['name' => 'tom'])->createOne();
        
        $this->getSeedFactory(['app_id' => 'backend'])->times(1)->create();
        
        $this->assertSame('', (string) $http->response()->response()->getBody());
        $http->response()->assertStatus(302);

        $notifier->assertSent(ResetPassword::class, function(ChannelMessagesInterface $messages): bool {
            $notification = $messages->notification();
            $recipient = $messages->recipient();

            $mail = $messages->get('mail')->message();
            $this->assertSame('Reset password', $mail->getSubject());
            
            return $messages->successful()->channelNames() === ['mail']
                && $recipient->getAddressForChannel('mail', $notification)?->email() === 'tom@example.com';
        });
    }
    
    public function testNotificationIsNotSendingAnyMessagesIfSkippingExecution()
    {
        $notifier = $this->fakeNotifier();
        $http = $this->fakeHttp();
        $http->withoutMiddleware(RateLimitRequests::class);
        
        $http->request(
            method: 'POST',
            uri: 'forgot-password',
            body: [
                'address' => ['name' => 'tom'],
                'user' => 'tom@example.com',
            ],
        );
        
        $app = $this->bootingApp();
        UserFactory::new(['locale' => 'en'])->withEmail('tom@example.com')->withAddress(['name' => 'tom'])->createOne();
        
        $this->getSeedFactory(['options' => ['execution' => 'skip']])->times(1)->create();
        
        $this->assertSame('', (string) $http->response()->response()->getBody());
        $http->response()->assertStatus(302);

        $notifier->assertSent(ResetPassword::class, function(ChannelMessagesInterface $messages): bool {

            $this->assertSame(4, $messages->failed()->count());
            $this->assertSame(0, $messages->successful()->count());
            
            return true;
        });
    }
    
    public function testNotificationIsQueuedIfQueuedExecution()
    {
        $fakeQueue = $this->fakeQueue();
        $notifier = $this->fakeNotifier();
        $http = $this->fakeHttp();
        $http->withoutMiddleware(RateLimitRequests::class);
        
        $http->request(
            method: 'POST',
            uri: 'forgot-password',
            body: [
                'address' => ['name' => 'tom'],
                'user' => 'tom@example.com',
            ],
        );
        
        $app = $this->bootingApp();
        UserFactory::new(['locale' => 'en'])->withEmail('tom@example.com')->withAddress(['name' => 'tom'])->createOne();
        
        $this->getSeedFactory(['options' => ['execution' => 'queue', 'queue' => 'file']])->times(1)->create();
        
        $this->assertSame('', (string) $http->response()->response()->getBody());
        $http->response()->assertStatus(302);

        $fakeQueue->queue(name: 'file')
            ->assertPushed(\Tobento\Service\Notifier\Queue\NotificationJobHandler::class);
        
        $notifier->assertNotSent(ResetPassword::class);
    }
    
    public function testNotificationIsSendImmediatelyIfSendExecution()
    {
        $fakeQueue = $this->fakeQueue();
        $notifier = $this->fakeNotifier();
        
        $app = $this->bootingApp();
        $this->getSeedFactory([
            'type' => 'custom.named.notification',
            'replaces_notification' => 'welcome',
        ])->times(1)->create();

        $notification = new Notification(
            subject: 'Welcome',
            content: 'Welcome Content.',
            channels: ['mail', 'sms'],
        )
        ->name('welcome')
        ->parameter(new Queue(name: 'file'));

        $recipient = new Recipient(email: 'tom@example.com');
        
        $fakeQueue->queue(name: 'file')->assertNothingPushed();
        
        $notifier->notifier()->send($notification, $recipient);

        $notifier->assertSent(Notification::class);
    }
    
    public function testNamedNotificationIsReplaced()
    {
        $notifier = $this->fakeNotifier();
        
        $app = $this->bootingApp();
        $this->getSeedFactory([
            'type' => 'custom.named.notification',
            'replaces_notification' => 'welcome',
        ])->times(1)->create();

        $notification = new Notification(
            subject: 'Welcome',
            content: 'Welcome Content.',
            channels: ['mail', 'sms'],
        )->name('welcome');

        $recipient = new Recipient(email: 'tom@example.com');
        
        $notifier->notifier()->send($notification, $recipient);

        $notifier->assertSent(Notification::class, function(ChannelMessagesInterface $messages): bool {
            $notification = $messages->notification();
            $recipient = $messages->recipient();

            $mail = $messages->get('mail')->message();
            $this->assertSame('Subject', $mail->getSubject());
            $this->assertSame('custom.named.notification', $notification->getName());
            
            return $messages->successful()->channelNames() === ['mail']
                && $recipient->getAddressForChannel('mail', $notification)?->email() === 'tom@example.com';
        });
    }
    
    public function testReplacedNotificationIsAvailableAsAdaptedNotification()
    {
        $notifier = $this->fakeNotifier();
        
        $app = $this->bootingApp();
        $this->getSeedFactory([
            'type' => 'custom.named.notification',
            'replaces_notification' => 'welcome',
        ])->times(1)->create();

        $notification = new Notification(
            subject: 'Welcome',
            content: 'Welcome Content.',
            channels: ['mail', 'sms'],
        )->name('welcome');
        
        $notifier->notifier()->send($notification, new Recipient(email: 'tom@example.com'));

        $notifier->assertSent(Notification::class, function(ChannelMessagesInterface $messages) use ($notification): bool {
            $sent = $messages->notification();
            
            $this->assertInstanceOf(ReplacingCustomNotification::class, $sent);
            $this->assertInstanceOf(NotificationAdapterInterface::class, $sent);
            $this->assertSame($notification, $sent->adaptedNotification());
            $this->assertSame('custom.named.notification', $sent->getName());
            
            return true;
        });
    }
    
    public function testCreatedNotificationWithoutReplacedNotificationIsNotAnAdapter()
    {
        $app = $this->bootingApp();
        $type = $app->get(NotificationTypesInterface::class)->get('custom.named.notification');
        
        $notification = $type->createNotification(
            container: $app->container(),
            entity: new NotificationEntity(['id' => 1, 'type' => 'custom.named.notification']),
        );
        
        $this->assertInstanceOf(CustomNotification::class, $notification);
        $this->assertNotInstanceOf(NotificationAdapterInterface::class, $notification);
        $this->assertSame('custom.named.notification', $notification->getName());
    }
}