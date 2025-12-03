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
use Tobento\App\Notification\NotificationTypesInterface;
use Tobento\Service\Notifier\ChannelMessagesInterface;
use Tobento\Service\Seeder\SeedInterface;

class CustomNotificationsTest extends \Tobento\App\Crud\Testing\AbstractCrudTestCase
{
    use \Tobento\App\Testing\Addon\LanguagesAddon;
    use \Tobento\App\Testing\Database\RefreshDatabases;
    
    public function createApp(): AppInterface
    {
        $app = $this->createTmpApp(rootDir: __DIR__.'/../..');
        $app->boot(\Tobento\App\Notification\Boot\Notification::class);

        $app->on(NotificationTypesInterface::class, function(NotificationTypesInterface $types, ChannelsInterface $channels): void {
            $types->add(new \Tobento\App\Notification\Type\ResetPasswordNotification(
                channels: $channels->only('mail', 'sms'),
                supportedAppIds: ['frontend'],
                allowedExecutions: ['send', 'queue', 'skip'],
                defaultExecution: 'send',
                allowedQueueNames: ['file'],
            ));
            
            $types->add(new \Tobento\App\Notification\Test\Feature\App\CustomNotificationTypeWithoutPreview(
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
                'status' => 'inactive',
                'name' => 'Name',
                'notify_via' => ['mail', 'sms'],
                'type' => 'reset.password',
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
    
    public function testStoreAction()
    {
        $this->fakeConfig()->with('notification.features', [
            new Notifications(withAcl: false),
        ]);
        
        $http = $this->fakeHttp();
        $http->previousUri($this->generateCreateUri());
        $http->request(method: 'POST', uri: $this->generateStoreUri())->body([
            'name' => 'Foo',
            'type' => 'reset.password',
        ]);
        
        $http->response()
            ->assertStatus(302)
            ->assertLocation($this->generateIndexUri());
        
        $http->followRedirects()
            ->assertStatus(200)
            ->assertCrudIndexEntityCount(1);

        $this->assertSame(1, $this->getCrudRepository()->count());
        
        $this->assertSame('Foo', $this->getCrudRepository()->findById(1)->name());
    }

    public function testEditAction()
    {
        $this->fakeConfig()->with('notification.features', [
            new Notifications(withAcl: false),
        ]);
        
        $http = $this->fakeHttp();
        $http->request(method: 'GET', uri: $this->generateEditUri(id: 1));
        
        $this->getSeedFactory()->times(1)->create();
        
        $http->response()
            ->assertStatus(200)
            ->assertBodyContains('Edit Notification')
            ->assertCrudFormFieldExists(field: 'status')
            ->assertCrudFormFieldExists(field: 'name')
            ->assertCrudFormFieldExists(field: 'notify_via')
            ->assertCrudFormFieldExists(field: 'data.mail.subject')
            ->assertCrudFormFieldExists(field: 'data.mail.message')
            ->assertCrudFormFieldExists(field: 'data.mail.attachments')
            ->assertCrudFormFieldExists(field: 'data.sms.subject')
            ->assertCrudFormFieldExists(field: 'options.execution')
            ->assertCrudFormFieldExists(field: 'options.queue')
            ->assertCrudFormFieldExists(field: 'options.tries')
            ->assertCrudFormFieldExists(field: 'options.priority')
            ->assertCrudFormFieldExists(field: 'options.encrypt')
            ->assertCrudFormFieldExists(field: 'options.tracking.enabled')
            ->assertCrudFormFieldExists(field: 'options.tracking.expires')
            ->assertBodyContains('Placeholders');
    }
    
    public function testUpdateAction()
    {
        $this->fakeConfig()->with('notification.features', [
            new Notifications(withAcl: false),
        ]);
        
        $http = $this->fakeHttp();
        $http->previousUri($this->generateIndexUri());
        $http->request(method: 'PATCH', uri: $this->generateUpdateUri(id: 1))->body([
            'name' => 'Foo',
            'status' => 'active',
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
        ]);
        
        $this->getSeedFactory()->times(1)->create();
        
        $http->response()
            ->assertStatus(302)
            ->assertLocation($this->generateIndexUri());

        $http->followRedirects()
            ->assertStatus(200)
            ->assertCrudIndexEntityCount(1);
        
        $this->assertSame('Foo', $this->getCrudRepository()->findById(1)->name());
    }
    
    public function testDeleteAction()
    {
        $this->fakeConfig()->with('notification.features', [
            new Notifications(withAcl: false),
        ]);
        
        $http = $this->fakeHttp();
        $http->request(method: 'DELETE', uri: $this->generateDeleteUri(id: 1));

        $this->getSeedFactory()->times(2)->create();

        $http->response()
            ->assertStatus(302)
            ->assertLocation($this->generateIndexUri());

        $http->followRedirects()
            ->assertStatus(200)
            ->assertCrudIndexEntityCount(1);

        $this->assertSame(1, $this->getCrudRepository()->count());
    }
    
    public function testSendViewAction()
    {
        $this->fakeConfig()->with('notification.features', [
            new Notifications(withAcl: false),
        ]);
        
        $http = $this->fakeHttp();
        $http->request(method: 'GET', uri: 'notifications/1/send');
        
        $this->getSeedFactory()->times(1)->create();
        
        $http->response()
            ->assertStatus(200)
            ->assertBodyContains('Send For Review')
            ->assertBodyContains('Languages')
            ->assertBodyContains('Salutation')
            ->assertBodyContains('Name')
            ->assertBodyContains('Email')
            ->assertBodyContains('Smartphone');
    }
    
    public function testSendAction()
    {
        $this->fakeConfig()->with('notification.features', [
            new Notifications(withAcl: false),
        ]);
        
        $notifier = $this->fakeNotifier();
        $http = $this->fakeHttp();
        $http->request(method: 'POST', uri: 'notifications/1/send')->body([
            'locales' => ['en'],
            'salutation' => 'mr',
            'name' => 'John Doe',
            'email' => 'info@example.com',
        ]);
        
        $this->getSeedFactory(['notify_via' => ['mail']])->times(1)->create();

        $http->response()->assertStatus(302)->assertLocation($this->generateIndexUri());
        $http->followRedirects()->assertStatus(200);
        
        $notifier
            ->assertSent(CustomNotification::class, function(ChannelMessagesInterface $messages): bool {
                $notification = $messages->notification();
                $recipient = $messages->recipient();
                
                $mail = $messages->get('mail')->message();
                $this->assertSame('Subject', $mail->getSubject());

                return $messages->successful()->channelNames() === ['mail']
                    && $recipient->getAddressForChannel('mail', $notification)?->email() === 'info@example.com';
            })
            ->assertSentTimes(CustomNotification::class, 1);
    }
    
    public function testSendActionInAnotherLanguage()
    {
        $this->fakeConfig()->with('notification.features', [
            new Notifications(withAcl: false),
        ]);
        
        $notifier = $this->fakeNotifier();
        $http = $this->fakeHttp();
        $http->request(method: 'POST', uri: 'notifications/1/send')->body([
            'locales' => ['de'],
            'salutation' => 'mr',
            'name' => 'John Doe',
            'email' => 'info@example.com',
        ]);
        
        $this->withLanguages('en', 'de');
        
        $this->getSeedFactory(['notify_via' => ['mail']])->times(1)->create();
        
        $http->response()->assertStatus(302)->assertLocation($this->generateIndexUri());
        $http->followRedirects()->assertStatus(200);
        
        $notifier
            ->assertSent(CustomNotification::class, function(ChannelMessagesInterface $messages): bool {
                $notification = $messages->notification();
                $recipient = $messages->recipient();
                
                $mail = $messages->get('mail')->message();
                $this->assertSame('Thema', $mail->getSubject());

                return $messages->successful()->channelNames() === ['mail']
                    && $recipient->getAddressForChannel('mail', $notification)?->email() === 'info@example.com';
            })
            ->assertSentTimes(CustomNotification::class, 1);
    }
    
    public function testSendActionMultipleLanguages()
    {
        $this->fakeConfig()->with('notification.features', [
            new Notifications(withAcl: false),
        ]);
        
        $notifier = $this->fakeNotifier();
        $http = $this->fakeHttp();
        $http->request(method: 'POST', uri: 'notifications/1/send')->body([
            'locales' => ['en', 'de'],
            'salutation' => 'mr',
            'name' => 'John Doe',
            'email' => 'info@example.com',
        ]);
        
        $this->withLanguages('en', 'de');
        
        $this->getSeedFactory(['notify_via' => ['mail']])->times(1)->create();
        
        $http->response()->assertStatus(302)->assertLocation($this->generateIndexUri());
        $http->followRedirects()->assertStatus(200);
        
        $notifier->assertSentTimes(CustomNotification::class, 2);
    }
    
    public function testSendActionFailsIfUnsupported()
    {
        $this->fakeConfig()->with('notification.features', [
            new Notifications(withAcl: false),
        ]);
        
        $notifier = $this->fakeNotifier();
        $http = $this->fakeHttp();
        $http->request(method: 'POST', uri: 'notifications/1/send')->body([
            'locales' => ['en', 'de'],
            'salutation' => 'mr',
            'name' => 'John Doe',
            'email' => 'info@example.com',
        ]);
        
        $this->getSeedFactory(['type' => 'custom.without.preview', 'notify_via' => ['mail']])->times(1)->create();
        
        $http->response()->assertStatus(404);
        
        $notifier->assertSentTimes(CustomNotification::class, 0);
    }
    
    public function testPreviewAction()
    {
        $this->fakeConfig()->with('notification.features', [
            new Notifications(withAcl: false),
        ]);
        
        $http = $this->fakeHttp();
        $http->request(method: 'GET', uri: 'notifications/1/preview');
        
        $this->getSeedFactory()->times(1)->create();
        
        $http->response()
            ->assertStatus(200)
            ->assertBodyContains('Mail')
            ->assertBodyContains('Subject')
            ->assertBodyContains('SMS')
            ->assertBodyContains('SMS Subject');
    }
    
    public function testPreviewActionInAnotherLanguage()
    {
        $this->fakeConfig()->with('notification.features', [
            new Notifications(withAcl: false),
        ]);
        
        $http = $this->fakeHttp();
        $http->request(method: 'GET', uri: 'notifications/1/preview', query: ['language' => 'de']);
        
        $this->withLanguages('en', 'de');
        $this->getSeedFactory()->times(1)->create();
        
        $http->response()
            ->assertStatus(200)
            ->assertBodyContains('Mail')
            ->assertBodyContains('Thema')
            ->assertBodyContains('SMS')
            ->assertBodyContains('SMS Thema');
    }
    
    public function testPreviewActionFailsIfUnsupported()
    {
        $this->fakeConfig()->with('notification.features', [
            new Notifications(withAcl: false),
        ]);
        
        $http = $this->fakeHttp();
        $http->request(method: 'GET', uri: 'notifications/1/preview');
        
        $this->getSeedFactory(['type' => 'custom.without.preview'])->times(1)->create();
        
        $http->response()->assertStatus(404);
    }
    
    public function testReportActionFailsAsNotSupported()
    {
        $this->fakeConfig()->with('notification.features', [
            new Notifications(withAcl: false),
        ]);
        
        $http = $this->fakeHttp();
        $http->request(method: 'GET', uri: 'notifications/1/report');
        
        $this->getSeedFactory()->times(1)->create();
        
        $http->response()->assertStatus(404);
    }
}