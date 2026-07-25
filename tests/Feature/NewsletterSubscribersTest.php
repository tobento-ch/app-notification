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
use Tobento\App\Notification\Feature\NewsletterSubscribers;
use Tobento\App\Notification\Newsletter;
use Tobento\App\Notification\Newsletter\SubscriberRepositoryInterface;
use Tobento\App\Seeding\User\UserFactory;
use Tobento\Service\Seeder\SeedInterface;

class NewsletterSubscribersTest extends \Tobento\App\Crud\Testing\AbstractCrudTestCase
{
    //use \Tobento\App\Testing\Addon\LanguagesAddon;
    use \Tobento\App\Testing\Database\RefreshDatabases;
    
    public function createApp(): AppInterface
    {
        $app = $this->createTmpApp(rootDir: __DIR__.'/../..');
        $app->boot(\Tobento\App\Notification\Boot\Notification::class);
        return $app;
    }
    
    protected function getCrudController(): string
    {
        return \Tobento\App\Notification\Controller\NewsletterSubscriberCrudController::class;
    }
    
    protected function getSeedDefinition(): null|\Closure
    {
        return function (SeedInterface $seed): array {
            return [
                'status' => 'inactive',
                'email' => 'tom@example.com',
                'locale' => 'en',
            ];
        };
    }
    
    public function testIndexAction()
    {
        $this->fakeConfig()->with('notification.features', [
            new NewsletterSubscribers(withAcl: false),
        ]);
        
        $http = $this->fakeHttp();
        $http->request(method: 'GET', uri: $this->generateIndexUri());
        
        $this->getSeedFactory()->times(2)->create();
        
        $http->response()
            ->assertStatus(200)
            ->assertBodyContains('Newsletter Subscribers')
            ->assertCrudIndexHeaderColumnsExists(columns: [
                'email', 'smartphone', 'salutation', 'firstname', 'lastname', 'status', 'actions',
            ])
            ->assertCrudIndexEntityCount(2);
    }
    
    public function testIndexActionFailsWithoutPermission()
    {
        $http = $this->fakeHttp();
        $http->request(method: 'GET', uri: $this->generateIndexUri());

        $http->response()
            ->assertStatus(403)
            ->assertBodyContains('You don\'t have a required "newsletter-subscribers" permission.');
    }
    
    public function testCreateAction()
    {
        $this->fakeConfig()->with('notification.features', [
            new NewsletterSubscribers(withAcl: false),
        ]);
        
        $http = $this->fakeHttp();
        $http->request(method: 'GET', uri: $this->generateCreateUri());
        
        $http->response()
            ->assertStatus(200)
            ->assertBodyContains('New Subscriber')
            ->assertCrudFormFieldExists(field: 'status')
            ->assertCrudFormFieldExists(field: 'email')
            ->assertCrudFormFieldExists(field: 'smartphone')
            ->assertCrudFormFieldExists(field: 'salutation')
            ->assertCrudFormFieldExists(field: 'firstname')
            ->assertCrudFormFieldExists(field: 'lastname')
            ->assertCrudFormFieldExists(field: 'locale')
            ->assertCrudFormFieldExists(field: 'verified.email')
            ->assertCrudFormFieldExists(field: 'verified.smartphone');
    }
    
    public function testCreateActionFailsWithoutPermission()
    {
        $http = $this->fakeHttp();
        $http->request(method: 'GET', uri: $this->generateCreateUri());
        
        $http->response()
            ->assertStatus(403)
            ->assertBodyContains('You don\'t have a required "newsletter-subscribers.create" permission.');
    }
    
    public function testStoreAction()
    {
        $this->fakeConfig()->with('notification.features', [
            new NewsletterSubscribers(withAcl: false),
        ]);
        
        $http = $this->fakeHttp();
        $http->previousUri($this->generateCreateUri());
        $http->request(method: 'POST', uri: $this->generateStoreUri())->body([
            'email' => 'tim@example.com',
            'status' => 'active',
        ]);

        $http->response()
            ->assertStatus(302)
            ->assertLocation($this->generateIndexUri());

        $http->followRedirects()
            ->assertStatus(200)
            ->assertCrudIndexEntityCount(1);

        $this->assertSame(1, $this->getCrudRepository()->count());
        
        $subscriber = $this->getCrudRepository()->findById(1);
        
        $this->assertSame('tim@example.com', $subscriber->get('email'));
        $this->assertSame('active', $subscriber->get('status'));
    }
    
    public function testStoreActionFailsWithoutPermission()
    {
        $http = $this->fakeHttp();
        $http->previousUri($this->generateCreateUri());
        $http->request(method: 'POST', uri: $this->generateStoreUri())->body([
            'email' => 'tim@example.com',
            'status' => 'active',
        ]);

        $http->response()
            ->assertStatus(403)
            ->assertBodyContains('You don\'t have a required "newsletter-subscribers.create" permission.');
    }

    public function testEditAction()
    {
        $this->fakeConfig()->with('notification.features', [
            new NewsletterSubscribers(withAcl: false),
        ]);
        
        $http = $this->fakeHttp();
        $http->request(method: 'GET', uri: $this->generateEditUri(id: 1));
        
        $this->getSeedFactory()->times(1)->create();
        
        $http->response()
            ->assertStatus(200)
            ->assertBodyContains('Edit Subscriber')
            ->assertCrudFormFieldExists(field: 'status')
            ->assertCrudFormFieldExists(field: 'email')
            ->assertCrudFormFieldExists(field: 'smartphone')
            ->assertCrudFormFieldExists(field: 'salutation')
            ->assertCrudFormFieldExists(field: 'firstname')
            ->assertCrudFormFieldExists(field: 'lastname')
            ->assertCrudFormFieldExists(field: 'locale')
            ->assertCrudFormFieldExists(field: 'verified.email')
            ->assertCrudFormFieldExists(field: 'verified.smartphone');
    }
    
    public function testEditActionWithTopics()
    {
        $this->fakeConfig()->with('notification.features', [
            new NewsletterSubscribers(withAcl: false),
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
            ->assertCrudFormFieldExists(field: 'topics')
            ->assertBodyContains('New products');
    }
    
    public function testEditActionFailsWithoutPermission()
    {
        $http = $this->fakeHttp();
        $http->request(method: 'GET', uri: $this->generateEditUri(id: 1));
        
        $this->getSeedFactory()->times(1)->create();
        
        $http->response()
            ->assertStatus(403)
            ->assertBodyContains('You don\'t have a required "newsletter-subscribers.edit" permission.');
    }
    
    public function testEditActionOwnerFieldVisibleWithPermission()
    {
        $this->fakeConfig()->with('notification.features', [
            new NewsletterSubscribers(withAcl: false),
        ]);

        $http = $this->fakeHttp();
        $http->request(method: 'GET', uri: $this->generateEditUri(id: 1));

        $app = $this->bootingApp();

        // Register owner repository
        $app->set(
            Newsletter\SubscriberOwnerRepositoryInterface::class,
            function (\Tobento\App\User\UserRepositoryInterface $repo) {
                return new Newsletter\SubscriberOwnerRepositoryAdapter(
                    repository: $repo,
                    userIdAttribute: 'id',
                    userNameAttribute: 'username',
                );
                return $repo;
            }
        );

        // Register owner context
        $app->set(Newsletter\SubscriberOwnerContextInterface::class, function () {
            return new Newsletter\SubscriberOwnerContext(
                label: 'Owner',
                permission: 'newsletter-subscribers',
                route: null,
            );
        });

        // Create subscriber with user_id
        $this->getSeedFactory(['user_id' => 1])->times(1)->create();
        UserFactory::new()->withUsername('Tom')->createOne();
        
        $http->response()
            ->assertStatus(200)
            ->assertBodyContains('Tom'); // resolved owner name
    }
    
    public function testEditActionOwnerFieldNotVisibleWithoutPermission()
    {
        $this->fakeConfig()->with('notification.features', [
            new NewsletterSubscribers(withAcl: false),
        ]);

        $http = $this->fakeHttp();
        $http->request(method: 'GET', uri: $this->generateEditUri(id: 1));

        $app = $this->bootingApp();

        // Register owner repository + context
        $app->set(
            Newsletter\SubscriberOwnerRepositoryInterface::class,
            fn() => new Newsletter\SubscriberOwnerRepositoryAdapter(
                repository: $app->get(\Tobento\App\User\UserRepositoryInterface::class),
                userIdAttribute: 'id',
                userNameAttribute: 'username',
            )
        );

        $app->set(Newsletter\SubscriberOwnerContextInterface::class, fn() => new Newsletter\SubscriberOwnerContext(
            label: 'Owner',
            permission: 'owner.view',
            route: null,
        ));

        $this->getSeedFactory(['user_id' => 1])->times(1)->create();
        UserFactory::new()->withUsername('Tom')->createOne();
        
        $http->response()
            ->assertStatus(200)
            ->assertBodyNotContains('Tom'); // owner field hidden
    }
    
    public function testUpdateAction()
    {
        $this->fakeConfig()->with('notification.features', [
            new NewsletterSubscribers(withAcl: false),
        ]);
        
        $http = $this->fakeHttp();
        $http->previousUri($this->generateIndexUri());
        $http->request(method: 'PATCH', uri: $this->generateUpdateUri(id: 1))->body([
            'email' => 'tim@example.com',
            'status' => 'active',
        ]);
        
        $this->getSeedFactory()->times(1)->create();
        
        $http->response()
            ->assertStatus(302)
            ->assertLocation($this->generateIndexUri());

        $http->followRedirects()
            ->assertStatus(200)
            ->assertCrudIndexEntityCount(1);
        
        $subscriber = $this->getCrudRepository()->findById(1);
        
        $this->assertSame('tim@example.com', $subscriber->get('email'));
        $this->assertSame('active', $subscriber->get('status'));
    }
    
    public function testUpdateActionFailsWithoutPermission()
    {
        $http = $this->fakeHttp();
        $http->previousUri($this->generateIndexUri());
        $http->request(method: 'PATCH', uri: $this->generateUpdateUri(id: 1))->body([
            'email' => 'tim@example.com',
        ]);
        
        $this->getSeedFactory()->times(1)->create();
        
        $http->response()
            ->assertStatus(403)
            ->assertBodyContains('You don\'t have a required "newsletter-subscribers.edit" permission.');
    }
    
    public function testShowAction()
    {
        $this->fakeConfig()->with('notification.features', [
            new NewsletterSubscribers(withAcl: false),
        ]);
        
        $http = $this->fakeHttp();
        $http->request(method: 'GET', uri: $this->generateShowUri(id: 1));
        
        $this->getSeedFactory()->times(1)->create();
        
        $http->response()
            ->assertStatus(200)
            ->assertBodyContains('Show Subscriber')
            ->assertCrudFormFieldExists(field: 'status')
            ->assertCrudFormFieldExists(field: 'email')
            ->assertCrudFormFieldExists(field: 'smartphone')
            ->assertCrudFormFieldExists(field: 'salutation')
            ->assertCrudFormFieldExists(field: 'firstname')
            ->assertCrudFormFieldExists(field: 'lastname')
            ->assertCrudFormFieldExists(field: 'locale')
            ->assertCrudFormFieldExists(field: 'verified.email')
            ->assertCrudFormFieldExists(field: 'verified.smartphone');
    }
    
    public function testShowActionFailsWithoutPermission()
    {
        $http = $this->fakeHttp();
        $http->request(method: 'GET', uri: $this->generateShowUri(id: 1));
        
        $http->response()
            ->assertStatus(403)
            ->assertBodyContains('You don\'t have a required "newsletter-subscribers" permission.');
    }
    
    public function testCopyActionIsDisabled()
    {
        $this->fakeConfig()->with('notification.features', [
            new NewsletterSubscribers(withAcl: false),
        ]);
        
        $http = $this->fakeHttp();
        $http->request(method: 'GET', uri: $this->generateCopyUri(id: 1));
        
        $this->getSeedFactory()->times(1)->create();
        
        $http->response()->assertStatus(404);
    }
    
    public function testDeleteAction()
    {
        $this->fakeConfig()->with('notification.features', [
            new NewsletterSubscribers(withAcl: false),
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
    
    public function testDeleteActionFailsWithoutPermission()
    {
        $http = $this->fakeHttp();
        $http->request(method: 'DELETE', uri: $this->generateDeleteUri(id: 1));

        $this->getSeedFactory()->times(2)->create();

        $http->response()
            ->assertStatus(403)
            ->assertBodyContains('You don\'t have a required "newsletter-subscribers.delete" permission.');
    }
    
    public function testBulkDeleteAction()
    {
        $this->fakeConfig()->with('notification.features', [
            new NewsletterSubscribers(withAcl: false),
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
            ->assertBodyContains('You don\'t have a required "newsletter-subscribers.edit|newsletter-subscribers.delete" permission.');
    }
    
    public function testBulkEditStatusAction()
    {
        $this->fakeConfig()->with('notification.features', [
            new NewsletterSubscribers(withAcl: false),
        ]);
        
        $http = $this->fakeHttp();
        $http->previousUri($this->generateIndexUri());
        $http->request(method: 'POST', uri: $this->generateBulkUri(action: 'edit-status'))->body([
            'ids' => [2, 3, 5],
            'status' => 'active',
        ]);
        
        $app = $this->bootingApp();
        $this->getSeedFactory(['status' => 'inactive'])->times(4)->create();
        
        $http->response()
            ->assertStatus(302)
            ->assertLocation($this->generateIndexUri());

        $http->followRedirects()->assertStatus(200)->assertCrudIndexEntityCount(4);
        
        $this->assertSame(2, $app->get(SubscriberRepositoryInterface::class)->count(where: ['status' => 'active']));
    }
    
    public function testImportExportActionsAvailable()
    {
        $this->fakeConfig()->with('notification.features', [
            new NewsletterSubscribers(withAcl: false),
        ]);

        $http = $this->fakeHttp();
        $http->request(method: 'GET', uri: $this->generateIndexUri());

        $this->getSeedFactory()->times(1)->create();

        $http->response()
            ->assertStatus(200)
            ->assertCrudIndexBulkActionsExists(actions: ['import', 'export']);
    }
    
    public function testImportExportActionsNotAvailableWithoutPermission()
    {
        $http = $this->fakeHttp();
        $http->request(method: 'GET', uri: $this->generateIndexUri());

        $this->getSeedFactory()->times(1)->create();

        $app = $this->bootingApp();
        $app->get(\Tobento\Service\Acl\AclInterface::class)->addPermissions([
            'newsletter-subscribers',
        ]);
        
        $http->response()
            ->assertStatus(200)
            ->assertCrudIndexBulkActionsMissing(actions: ['import', 'export']);
    }
}