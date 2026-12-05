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
use Tobento\App\Notification\Feature\Notifications;
use Tobento\App\Notification\Newsletter;
use Tobento\App\Notification\Notification\CustomNotification;
use Tobento\App\Notification\Tracking;
use Tobento\Service\Notifier\ChannelMessagesInterface;
use Tobento\Service\Seeder\SeedInterface;

class NotificationsTest extends \Tobento\App\Crud\Testing\AbstractCrudTestCase
{
    use \Tobento\App\Testing\Addon\LanguagesAddon;
    use \Tobento\App\Testing\Database\RefreshDatabases;
    
    public function createApp(): AppInterface
    {
        $app = $this->createTmpApp(rootDir: __DIR__.'/../..');
        $app->boot(\Tobento\App\Notification\Boot\Notification::class);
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
                'type' => 'newsletter',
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
    
    public function testIndexAction()
    {
        $this->fakeConfig()->with('notification.features', [
            new Notifications(withAcl: false),
        ]);
        
        $http = $this->fakeHttp();
        $http->request(method: 'GET', uri: $this->generateIndexUri());
        
        $this->getSeedFactory()->times(2)->create();
        
        $http->response()
            ->assertStatus(200)
            ->assertBodyContains('Notifications')
            ->assertCrudIndexHeaderColumnsExists(columns: [
                'name', 'type', 'status', 'actions',
            ])
            ->assertCrudIndexEntityCount(2);
    }
    
    public function testIndexActionFailsWithoutPermission()
    {
        $http = $this->fakeHttp();
        $http->request(method: 'GET', uri: $this->generateIndexUri());

        $http->response()
            ->assertStatus(403)
            ->assertBodyContains('You don\'t have a required "notifications" permission.');
    }
    
    public function testCreateAction()
    {
        $this->fakeConfig()->with('notification.features', [
            new Notifications(withAcl: false),
        ]);
        
        $http = $this->fakeHttp();
        $http->request(method: 'GET', uri: $this->generateCreateUri());
        
        $http->response()
            ->assertStatus(200)
            ->assertBodyContains('New Notification')
            ->assertCrudFormFieldExists(field: 'name')
            ->assertCrudFormFieldExists(field: 'type');
    }
    
    public function testCreateActionFailsWithoutPermission()
    {
        $http = $this->fakeHttp();
        $http->request(method: 'GET', uri: $this->generateCreateUri());
        
        $http->response()
            ->assertStatus(403)
            ->assertBodyContains('You don\'t have a required "notifications.create" permission.');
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
            'type' => 'newsletter',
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
    
    public function testStoreActionFailsIfTypeNotExists()
    {
        $this->fakeConfig()->with('notification.features', [
            new Notifications(withAcl: false),
        ]);
        
        $http = $this->fakeHttp();
        $http->previousUri($this->generateCreateUri());
        $http->request(method: 'POST', uri: $this->generateStoreUri())->body([
            'name' => 'Foo',
            'type' => 'unknown',
        ]);

        $http->followRedirects()
            ->assertStatus(200)
            ->assertCrudFormFieldExists(field: 'type', errorText: 'The Notification Type items are invalid.');
    }
    
    public function testStoreActionFailsWithoutPermission()
    {
        $http = $this->fakeHttp();
        $http->previousUri($this->generateCreateUri());
        $http->request(method: 'POST', uri: $this->generateStoreUri())->body([
            'name' => 'Foo',
            'type' => 'newsletter',
        ]);

        $http->response()
            ->assertStatus(403)
            ->assertBodyContains('You don\'t have a required "notifications.create" permission.');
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
            ->assertCrudFormFieldExists(field: 'options.tracking.enabled')
            ->assertCrudFormFieldExists(field: 'options.tracking.expires')
            ->assertBodyContains('Placeholders');
    }
    
    public function testEditActionWithTopics()
    {
        $this->fakeConfig()->with('notification.features', [
            new Notifications(withAcl: false),
        ]);
        
        $http = $this->fakeHttp();
        $http->request(method: 'GET', uri: $this->generateEditUri(id: 1));
        
        $app = $this->getApp();
        $app->on(Newsletter\TopicsInterface::class, static function(): Newsletter\TopicsInterface {
            return new Newsletter\Topics([
                'products.new' => 'New products',
            ]);
        });
        
        $this->getSeedFactory()->times(1)->create();
        
        $http->response()
            ->assertStatus(200)
            ->assertCrudFormFieldExists(field: 'options.topics')
            ->assertBodyContains('New products');
    }
    
    public function testEditActionFailsWithoutPermission()
    {
        $http = $this->fakeHttp();
        $http->request(method: 'GET', uri: $this->generateEditUri(id: 1));
        
        $this->getSeedFactory()->times(1)->create();
        
        $http->response()
            ->assertStatus(403)
            ->assertBodyContains('You don\'t have a required "notifications.edit" permission.');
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
    
    public function testUpdateActionFailsWithoutPermission()
    {
        $http = $this->fakeHttp();
        $http->previousUri($this->generateIndexUri());
        $http->request(method: 'PATCH', uri: $this->generateUpdateUri(id: 1))->body([
            'name' => 'Foo',
        ]);
        
        $this->getSeedFactory()->times(1)->create();
        
        $http->response()
            ->assertStatus(403)
            ->assertBodyContains('You don\'t have a required "notifications.edit" permission.');
    }
    
    public function testShowActionIsDisabled()
    {
        $this->fakeConfig()->with('notification.features', [
            new Notifications(withAcl: false),
        ]);
        
        $http = $this->fakeHttp();
        $http->request(method: 'GET', uri: $this->generateShowUri(id: 1));
        
        $this->getSeedFactory()->times(1)->create();
        
        $http->response()->assertStatus(404);
    }
    
    public function testCopyActionIsDisabled()
    {
        $this->fakeConfig()->with('notification.features', [
            new Notifications(withAcl: false),
        ]);
        
        $http = $this->fakeHttp();
        $http->request(method: 'GET', uri: $this->generateCopyUri(id: 1));
        
        $this->getSeedFactory()->times(1)->create();
        
        $http->response()->assertStatus(404);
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
    
    public function testDeleteActionDeletesTrackingData()
    {
        $this->fakeConfig()->with('notification.features', [
            new Notifications(withAcl: false),
        ]);
        
        $http = $this->fakeHttp();
        $http->request(method: 'DELETE', uri: $this->generateDeleteUri(id: 1));
        
        $app = $this->bootingApp();
        $clickRepo = $app->get(Tracking\ClickRepositoryInterface::class);
        $clickRepo->create(['notification_id' => 1, 'channel' => 'mail']);
        $clickRepo->create(['notification_id' => 2, 'channel' => 'mail']);
        $eventRepo = $app->get(Tracking\EventRepositoryInterface::class);
        $eventRepo->create(['notification_id' => 1, 'click_id' => 1, 'channel' => 'mail']);
        $eventRepo->create(['notification_id' => 2, 'click_id' => 2, 'channel' => 'mail']);
        
        $this->assertSame(2, $clickRepo->count());
        $this->assertSame(2, $eventRepo->count());
        
        $this->getSeedFactory()->times(2)->create();

        $http->response()
            ->assertStatus(302)
            ->assertLocation($this->generateIndexUri());

        $http->followRedirects()
            ->assertStatus(200)
            ->assertCrudIndexEntityCount(1);

        $this->assertSame(1, $this->getCrudRepository()->count());
        $this->assertSame(1, $clickRepo->count());
        $this->assertSame(1, $eventRepo->count());
    }    
    
    public function testDeleteActionFailsWithoutPermission()
    {
        $http = $this->fakeHttp();
        $http->request(method: 'DELETE', uri: $this->generateDeleteUri(id: 1));

        $this->getSeedFactory()->times(2)->create();

        $http->response()
            ->assertStatus(403)
            ->assertBodyContains('You don\'t have a required "notifications.delete" permission.');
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
    
    public function testSendViewActionFailsIfNotFound()
    {
        $this->fakeConfig()->with('notification.features', [
            new Notifications(withAcl: false),
        ]);
        
        $http = $this->fakeHttp();
        $http->request(method: 'GET', uri: 'notifications/1/send');
        
        $http->response()->assertStatus(404);
    }
    
    public function testSendViewActionFailsWithoutPermission()
    {
        $this->fakeConfig()->with('notification.features', [
            new Notifications(withAcl: true),
        ]);
        
        $http = $this->fakeHttp();
        $http->request(method: 'GET', uri: 'notifications/1/send');
        
        $this->getSeedFactory()->times(1)->create();
        
        $http->response()
            ->assertStatus(403)
            ->assertBodyContains('You don\'t have a required "notifications.send" permission.');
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
    
    public function testSendActionFailsWithoutPermission()
    {
        $this->fakeConfig()->with('notification.features', [
            new Notifications(withAcl: true),
        ]);
        
        $http = $this->fakeHttp();
        $http->request(method: 'POST', uri: 'notifications/1/send');
        
        $this->getSeedFactory()->times(1)->create();
        
        $http->response()
            ->assertStatus(403)
            ->assertBodyContains('You don\'t have a required "notifications.send" permission.');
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
    
    public function testPreviewActionFailsWithoutPermission()
    {
        $this->fakeConfig()->with('notification.features', [
            new Notifications(withAcl: true),
        ]);
        
        $fakeQueue = $this->fakeQueue();
        $http = $this->fakeHttp();
        $http->request(method: 'GET', uri: 'notifications/1/preview');
        
        $this->getSeedFactory()->times(1)->create();
        
        $http->response()
            ->assertStatus(403)
            ->assertBodyContains('You don\'t have a required "notifications.edit" permission.');
    }
    
    public function testReportAction()
    {
        $this->fakeConfig()->with('notification.features', [
            new Notifications(withAcl: false),
        ]);
        
        $http = $this->fakeHttp();
        $http->request(method: 'GET', uri: 'notifications/1/report');
        
        $this->getSeedFactory()->times(1)->create();
        
        $http->response()
            ->assertStatus(200)
            ->assertBodyContains('Report')
            ->assertBodyContains('Summary');
    }
    
    public function testReportActionFailsWithoutPermission()
    {
        $this->fakeConfig()->with('notification.features', [
            new Notifications(withAcl: true),
        ]);
        
        $http = $this->fakeHttp();
        $http->request(method: 'GET', uri: 'notifications/1/report');
        
        $this->getSeedFactory()->times(1)->create();
        
        $http->response()
            ->assertStatus(403)
            ->assertBodyContains('You don\'t have a required "notifications.edit" permission.');
    }
    
    public function testBulkDeleteAction()
    {
        $this->fakeConfig()->with('notification.features', [
            new Notifications(withAcl: false),
        ]);
        
        $http = $this->fakeHttp();
        $http->previousUri($this->generateIndexUri());
        $http->request(method: 'POST', uri: $this->generateBulkUri(action: 'bulk-delete'))->body([
            'ids' => [2, 3, 5],
        ]);
        
        $this->getSeedFactory()->times(4)->create();
        
        $http->response()
            ->assertStatus(302)
            ->assertLocation($this->generateIndexUri());

        $http->followRedirects()
            ->assertStatus(200)
            ->assertCrudIndexEntityCount(2);
    }
    
    public function testBulkDeleteActionWithoutPermission()
    {
        $http = $this->fakeHttp();
        $http->previousUri($this->generateIndexUri());
        $http->request(method: 'POST', uri: $this->generateBulkUri(action: 'bulk-delete'))->body([
            'ids' => [2, 5],
        ]);
        
        $this->getSeedFactory()->times(4)->create();
        
        $http->response()
            ->assertStatus(403)
            ->assertBodyContains('You don\'t have a required "notifications.edit|notifications.delete" permission.');
    }
}