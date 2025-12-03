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

use Psr\Clock\ClockInterface;
use Tobento\App\AppInterface;
use Tobento\App\Notification\Newsletter\SubscriberRepositoryInterface;
use Tobento\App\RateLimiter\Middleware\RateLimitRequests;
use Tobento\App\Seeding\User\UserFactory;
use Tobento\App\Spam\Middleware\ProtectAgainstSpam;
use Tobento\App\User\Web\Event\VerifiedChannel;
use Tobento\Service\Clock\FrozenClock;
use Tobento\Service\Event\EventsInterface;

class ListenerUserNewsletterSubscriberTest extends \Tobento\App\Testing\TestCase
{
    use \Tobento\App\Testing\Database\RefreshDatabases;
    
    public function createApp(): AppInterface
    {
        $app = $this->createTmpApp(rootDir: __DIR__.'/../..');
        $app->boot(\Tobento\App\User\Web\Boot\UserWeb::class);
        $app->boot(\Tobento\App\Notification\Boot\Notification::class);
        $app->boot(\Tobento\App\Seeding\Boot\Seeding::class);
        
        $app->on(EventsInterface::class, static function(EventsInterface $events): void {
            $events->listen(\Tobento\App\Notification\Listener\UserNewsletterSubscriber::class);
        });
        
        return $app;
    }
    
    public function testUserIsSubscribedAfterRegisterIfWantsNewsletter()
    {
        $http = $this->fakeHttp();
        $http->withoutMiddleware(RateLimitRequests::class);
        $http->withoutMiddleware(ProtectAgainstSpam::class);
        $http->request(
            method: 'POST',
            uri: 'register',
            body: [
                'address' => ['name' => 'Tom'],
                'email' => 'tom@example.com',
                'password' => '12345678',
                'password_confirmation' => '12345678',
                'newsletter' => 1,
            ],
        );
        
        $app = $this->bootingApp();
        
        $http->followRedirects()->assertStatus(200);
        
        $subscriber = $app->get(SubscriberRepositoryInterface::class)->findById(id: 1);

        $this->assertSame('tom@example.com', $subscriber->get('email'));
        $this->assertSame('active', $subscriber->get('status'));
    }
    
    public function testUserIsNotSubscribedAfterRegisterIfDoesntWantsNewsletter()
    {
        $http = $this->fakeHttp();
        $http->withoutMiddleware(RateLimitRequests::class);
        $http->withoutMiddleware(ProtectAgainstSpam::class);
        $http->request(
            method: 'POST',
            uri: 'register',
            body: [
                'address' => ['name' => 'Tom'],
                'email' => 'tom@example.com',
                'password' => '12345678',
                'password_confirmation' => '12345678',
                'newsletter' => 0,
            ],
        );
        
        $app = $this->bootingApp();
        
        $http->followRedirects()->assertStatus(200);

        $this->assertSame(0, $app->get(SubscriberRepositoryInterface::class)->count());
    }
    
    public function testUserIsSubscribedAfterProfileUpdateIfWantsNewsletter()
    {
        $auth = $this->fakeAuth();
        $http = $this->fakeHttp();
        $http->request(
            method: 'PATCH',
            uri: 'profile',
            body: [
                'address' => ['name' => 'Tom'],
                'email' => 'tim@example.com',
            ],
        );
        
        $app = $this->bootingApp();
        $user = UserFactory::new([
            'email' => 'tim@example.com',
            'newsletter' => 1,
            'verified' => ['email' => '2025-11-10 12:35:52'],
        ])->createOne();
        
        $auth->authenticatedAs($user);
        $repo = $app->get(SubscriberRepositoryInterface::class);
        
        $http->followRedirects()->assertStatus(200);
        
        $subscriber = $repo->findById(id: 1);
        
        $this->assertSame(1, $repo->count());
        $this->assertSame('tim@example.com', $subscriber->get('email'));
        $this->assertSame('active', $subscriber->get('status'));
        $this->assertSame(['email' => '2025-11-10 12:35:52'], $subscriber->get('verified'));
    }
    
    public function testUserSubscriptionIsUpdatedAfterProfileUpdateIfWantsNewsletter()
    {
        $auth = $this->fakeAuth();
        $http = $this->fakeHttp();
        $http->request(
            method: 'PATCH',
            uri: 'profile',
            body: [
                'address' => ['name' => 'Tom'],
                'email' => 'tom@example.com',
            ],
        );
        
        $app = $this->bootingApp();
        $user = UserFactory::new([
            'email' => 'tim@example.com',
            'newsletter' => 1,
            'verified' => ['email' => '2025-11-10 12:35:52'],
        ])->createOne();
        
        $auth->authenticatedAs($user);
        $repo = $app->get(SubscriberRepositoryInterface::class);
        $repo->create(['email' => 'tim@example.com']);
        
        $http->followRedirects()->assertStatus(200);
        
        $subscriber = $repo->findById(id: 1);
        
        $this->assertSame(1, $repo->count());
        $this->assertSame('tom@example.com', $subscriber->get('email'));
        $this->assertSame('active', $subscriber->get('status'));
        $this->assertSame([], $subscriber->get('verified')); // is reset as email changed!
    }
    
    public function testUserIsUnsubscibedAfterProfileUpdateIfDoesntWantsNewsletter()
    {
        $auth = $this->fakeAuth();
        $http = $this->fakeHttp();
        $http->request(
            method: 'PATCH',
            uri: 'profile',
            body: [
                'address' => ['name' => 'Tom'],
                'email' => 'tom@example.com',
            ],
        );
        
        $app = $this->bootingApp();
        $user = UserFactory::new(['email' => 'tim@example.com', 'newsletter' => 0])->createOne();
        $auth->authenticatedAs($user);
        $repo = $app->get(SubscriberRepositoryInterface::class);
        $repo->create(['email' => 'tim@example.com']);
        
        $this->assertSame(1, $repo->count());
        
        $http->followRedirects()->assertStatus(200);
        
        $subscriber = $repo->findById(id: 1);
        
        $this->assertSame(0, $repo->count());
    }
    
    public function testUserIsSubscribedAfterProfileSettingsUpdateIfWantsNewsletter()
    {
        $auth = $this->fakeAuth();
        $http = $this->fakeHttp();
        $http->request(
            method: 'PATCH',
            uri: 'profile/settings',
            body: [
                'locale' => 'en',
                'newsletter' => 1,
            ],
        );

        $app = $this->bootingApp();
        $user = UserFactory::new(replaces: ['settings' => ['foo' => 'Foo']])->withEmail('tom@example.com')->createOne();
        $auth->authenticatedAs($user);
        $repo = $app->get(SubscriberRepositoryInterface::class);
        
        $http->followRedirects()->assertStatus(200);

        $subscriber = $repo->findById(id: 1);
        
        $this->assertSame(1, $repo->count());
        $this->assertSame('tom@example.com', $subscriber->get('email'));
        $this->assertSame('active', $subscriber->get('status'));
    }
    
    public function testUserIsUnsubscribedAfterProfileSettingsUpdateIfDoesntWantsNewsletter()
    {
        $auth = $this->fakeAuth();
        $http = $this->fakeHttp();
        $http->request(
            method: 'PATCH',
            uri: 'profile/settings',
            body: [
                'locale' => 'en',
                'newsletter' => 0,
            ],
        );

        $app = $this->bootingApp();
        $user = UserFactory::new(replaces: ['settings' => ['foo' => 'Foo']])->withEmail('tom@example.com')->createOne();
        $auth->authenticatedAs($user);
        $repo = $app->get(SubscriberRepositoryInterface::class);
        
        $repo->create(['email' => 'tom@example.com']);
        
        $this->assertSame(1, $repo->count());
        
        $http->followRedirects()->assertStatus(200);
        
        $this->assertSame(0, $repo->count());
    }
    
    public function testUserIsUnsubscribedAfterProfileDeletion()
    {
        $auth = $this->fakeAuth();
        $http = $this->fakeHttp();
        $http->request(
            method: 'DELETE',
            uri: 'profile',
            body: [
                'delete_password' => 'password',
            ],
        );

        $app = $this->bootingApp();
        $user = UserFactory::new()->withPassword('password')->withEmail('tom@example.com')->createOne();
        $auth->authenticatedAs($user);
        $repo = $app->get(SubscriberRepositoryInterface::class);
        
        $repo->create(['email' => 'tom@example.com']);
        
        $this->assertSame(1, $repo->count());
        
        $http->followRedirects()->assertStatus(200);
        
        $this->assertSame(0, $repo->count());
    }

    public function testVerifiedChannelUpdatesVerifiedSubscriberChannel()
    {
        $events = $this->fakeEvents();
        $clock = new FrozenClock();
        $app = $this->bootingApp();
        $app->set(ClockInterface::class, $clock);
        
        $repo = $app->get(SubscriberRepositoryInterface::class);
        $repo->create(['email' => 'tom@example.com', 'user_id' => 1]);
        
        $user = UserFactory::new(replaces: ['newsletter' => 1])->withEmail('tom@example.com')->createOne();
        
        $events->dispatch(new VerifiedChannel(
            user: $user,
            channel: 'email',            
        ));
        
        $subscriber = $repo->findById(id: 1);
        
        $this->assertSame(1, $repo->count());
        $this->assertSame('tom@example.com', $subscriber->get('email'));
        $this->assertSame(['email' => $clock->now()->format('Y-m-d H:i:s')], $subscriber->get('verified'));
    }
}