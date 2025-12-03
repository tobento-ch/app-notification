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
use Tobento\App\Notification\Event;
use Tobento\App\Notification\Feature;
use Tobento\App\Notification\Newsletter\SubscriberRepositoryInterface;
use Tobento\App\Notification\Newsletter\TopicsInterface;
use Tobento\App\Notification\Notification\NewsletterChannelVerificationNotification;
use Tobento\App\RateLimiter\Middleware\RateLimitRequests;
use Tobento\App\RateLimiter\Symfony\Registry\SlidingWindow;
use Tobento\App\Seeding\User\UserFactory;
use Tobento\App\Spam\Middleware\ProtectAgainstSpam;
use Tobento\Service\Clock\FrozenClock;
use Tobento\Service\Notifier\ChannelMessagesInterface;
use Tobento\Service\Routing\RouterInterface;
use Tobento\Service\Seeder\SeedInterface;
use Tobento\Service\View\ViewInterface;

class SubscribeNewsletterTest extends \Tobento\App\Testing\TestCase
{
    use \Tobento\App\Testing\Addon\LanguagesAddon;
    use \Tobento\App\Testing\Database\RefreshDatabases;
    use \Tobento\App\Testing\Http\RefreshSession;
    
    public function createApp(): AppInterface
    {
        $app = $this->createTmpApp(rootDir: __DIR__.'/../..');
        $app->boot(\Tobento\App\Notification\Boot\Notification::class);
        $app->boot(\Tobento\App\Seeding\Boot\Seeding::class);

        $app->on(RouterInterface::class, function(RouterInterface $router) {
            $router->get('', function(ViewInterface $view) {
                return $view->render('inc.messages').'<h1>HOME</h1>';
            })->name('home');
        });
        
        return $app;
    }
    
    public function testSubscribeScreenIsRendered()
    {
        $this->fakeConfig()->with('notification.features', [
            new Feature\SubscribeNewsletter(
                withAcl: false,
            ),
        ]);
        
        $http = $this->fakeHttp();
        $http->request(method: 'GET', uri: 'newsletter/subscribe');
        $http->response()
            ->assertStatus(200)
            ->assertBodyContains('Subscribe to Our Newsletter')
            ->assertBodyContains('E-Mail')
            ->assertBodyContains('Smartphone')
            ->assertBodyContains('Salutation')
            ->assertBodyContains('Firstname')
            ->assertBodyContains('Lastname')
            ->assertBodyNotContains('Topics');
    }
    
    public function testSubscribeScreenFailsWithoutPermission()
    {
        $http = $this->fakeHttp();
        $http->request(method: 'GET', uri: 'newsletter/subscribe');
        $http->response()
            ->assertStatus(403)
            ->assertBodyContains('You don\'t have a required "newsletter.subscribe" permission.');
    }
    
    public function testSubscribeScreenFailsIfAlreadySubscribedBeingRedirectedToPrevUri()
    {
        $this->fakeConfig()->with('notification.features', [
            new Feature\SubscribeNewsletter(
                withAcl: false,
            ),
        ]);
        
        $auth = $this->fakeAuth();
        $http = $this->fakeHttp();
        $http->previousUri('');
        $http->request(method: 'GET', uri: 'newsletter/subscribe');
        
        $app = $this->bootingApp();
        $user = UserFactory::new(['email' => 'tim@example.com', 'newsletter' => 1])->createOne();
        $auth->authenticatedAs($user);
        $app->get(SubscriberRepositoryInterface::class)->create(['email' => 'tim@example.com']);
        
        $http->response()->assertStatus(302)->assertLocation(uri: '');
        
        $http->followRedirects()
            ->assertStatus(200)
            ->assertBodyContains('You have already subscribed to our newsletter.');
    }    
    
    public function testSubscribeScreenIsRenderedWithTopicsIfDefined()
    {
        $this->fakeConfig()->with('notification.features', [
            new Feature\SubscribeNewsletter(
                withAcl: false,
            ),
        ]);
        
        $http = $this->fakeHttp();
        $http->request(method: 'GET', uri: 'newsletter/subscribe');
        
        $app = $this->getApp();
        
        $app->on(TopicsInterface::class, function(TopicsInterface $topics): TopicsInterface {
            $topics->add('products.new', 'New Products');
            return $topics;
        });
        
        $http->response()
            ->assertStatus(200)
            ->assertBodyContains('Topics')
            ->assertBodyContains('products.new')
            ->assertBodyContains('New Products');
    }
    
    public function testSubscribeScreenIsRenderedWithEmailOnly()
    {
        $this->fakeConfig()->with('notification.features', [
            new Feature\SubscribeNewsletter(
                supportedChannels: ['email'],
                withAcl: false,
            ),
        ]);
        
        $http = $this->fakeHttp();
        $http->request(method: 'GET', uri: 'newsletter/subscribe');
        $http->response()
            ->assertStatus(200)
            ->assertBodyContains('E-Mail')
            ->assertBodyNotContains('Smartphone');
    }
    
    public function testSubscribeScreenIsRenderedWithSmartphoneOnly()
    {
        $this->fakeConfig()->with('notification.features', [
            new Feature\SubscribeNewsletter(
                supportedChannels: ['smartphone'],
                withAcl: false,
            ),
        ]);
        
        $http = $this->fakeHttp();
        $http->request(method: 'GET', uri: 'newsletter/subscribe');
        $http->response()
            ->assertStatus(200)
            ->assertBodyNotContains('E-Mail')
            ->assertBodyContains('Smartphone');
    }
    
    public function testSubscribeScreenIsRenderedInAnotherLanguage()
    {
        $this->fakeConfig()->with('notification.features', [
            new Feature\SubscribeNewsletter(
                withAcl: false,
                localizeRoute: true,
            ),
        ]);
        
        $http = $this->fakeHttp();
        $http->request(method: 'GET', uri: 'de/newsletter/subscribe');
        
        $this->withLanguages('en', 'de');
        
        $http->response()
            ->assertStatus(200)
            ->assertBodyContains('Newsletter abonnieren')
            ->assertBodyContains('E-Mail')
            ->assertBodyContains('Smartphone')
            ->assertBodyContains('Anrede')
            ->assertBodyContains('Vorname')
            ->assertBodyContains('Nachname')
            ->assertBodyNotContains('Themen');
    }
    
    public function testSubscribeScreenFailsIfOnlySubscribeStoreRoute()
    {
        $this->fakeConfig()->with('notification.features', [
            new Feature\SubscribeNewsletter(
                withAcl: false,
                onlySubscribeStoreRoute: true,
            ),
        ]);
        
        $http = $this->fakeHttp();
        $http->request(method: 'GET', uri: 'de/newsletter/subscribe');
        $http->response()->assertStatus(404);
    }    
    
    public function testCanSubscribe()
    {
        $this->fakeConfig()->with('notification.features', [
            new Feature\SubscribeNewsletter(
                withAcl: false,
            ),
        ]);
        
        $events = $this->fakeEvents();
        $http = $this->fakeHttp();
        $http->withoutMiddleware(RateLimitRequests::class);
        $http->withoutMiddleware(ProtectAgainstSpam::class);
        $http->request(
            method: 'POST',
            uri: 'newsletter/subscribe',
            body: [
                'email' => 'tom@example.com',
                'smartphone' => '999333666',
            ],
        );

        $app = $this->bootingApp();
        $this->assertSame(0, $app->get(SubscriberRepositoryInterface::class)->count());
        
        $http->response()->assertStatus(302)->assertRedirectToRoute(name: 'home');
        
        $http->followRedirects()
            ->assertStatus(200)
            ->assertBodyContains('Thank you for subscribing to our newsletter - we are excited to have you with us!');
        
        $this->assertNotNull($app->get(SubscriberRepositoryInterface::class)->findByIdentity(email: 'tom@example.com'));
        
        $events->assertDispatched(Event\NewsletterSubscribed::class, static function(Event\NewsletterSubscribed $event): bool {
            $subscriber = $event->subscriber();
            return $subscriber->get('email') === 'tom@example.com'
                && $subscriber->get('smartphone') === '999333666'
                && $subscriber->get('status') === 'unconfirmed';
        });
        
        $events->assertNotDispatched(Event\NewsletterSubscribeFailed::class);
    }
    
    public function testCanSubscribeWithEmailOnly()
    {
        $this->fakeConfig()->with('notification.features', [
            new Feature\SubscribeNewsletter(
                withAcl: false,
                supportedChannels: ['email'],
            ),
        ]);
        
        $events = $this->fakeEvents();
        $http = $this->fakeHttp();
        $http->withoutMiddleware(RateLimitRequests::class);
        $http->withoutMiddleware(ProtectAgainstSpam::class);
        $http->request(
            method: 'POST',
            uri: 'newsletter/subscribe',
            body: [
                'email' => 'tom@example.com',
                'smartphone' => '999333666',
            ],
        );

        $app = $this->bootingApp();
        $this->assertSame(0, $app->get(SubscriberRepositoryInterface::class)->count());
        
        $http->response()->assertStatus(302)->assertRedirectToRoute(name: 'home');
        
        $this->assertNotNull($app->get(SubscriberRepositoryInterface::class)->findByIdentity(email: 'tom@example.com'));
        
        $events->assertDispatched(Event\NewsletterSubscribed::class, static function(Event\NewsletterSubscribed $event): bool {
            $subscriber = $event->subscriber();
            return $subscriber->get('email') === 'tom@example.com'
                && $subscriber->get('smartphone') === null
                && $subscriber->get('status') === 'unconfirmed';
        });
    }
    
    public function testCanSubscribeWithSmartphoneOnly()
    {
        $this->fakeConfig()->with('notification.features', [
            new Feature\SubscribeNewsletter(
                withAcl: false,
                supportedChannels: ['smartphone'],
            ),
        ]);
        
        $events = $this->fakeEvents();
        $http = $this->fakeHttp();
        $http->withoutMiddleware(RateLimitRequests::class);
        $http->withoutMiddleware(ProtectAgainstSpam::class);
        $http->request(
            method: 'POST',
            uri: 'newsletter/subscribe',
            body: [
                'email' => 'tom@example.com',
                'smartphone' => '999333666',
            ],
        );

        $app = $this->bootingApp();
        $this->assertSame(0, $app->get(SubscriberRepositoryInterface::class)->count());
        
        $http->response()->assertStatus(302)->assertRedirectToRoute(name: 'home');
        
        $this->assertNotNull($app->get(SubscriberRepositoryInterface::class)->findByIdentity(smartphone: '999333666'));
        
        $events->assertDispatched(Event\NewsletterSubscribed::class, static function(Event\NewsletterSubscribed $event): bool {
            $subscriber = $event->subscriber();
            return $subscriber->get('email') === null
                && $subscriber->get('smartphone') === '999333666'
                && $subscriber->get('status') === 'unconfirmed';
        });
    }
    
    public function testCanSubscribeWithPersonalizedAttributes()
    {
        $this->fakeConfig()->with('notification.features', [
            new Feature\SubscribeNewsletter(
                withAcl: false,
            ),
        ]);
        
        $events = $this->fakeEvents();
        $http = $this->fakeHttp();
        $http->withoutMiddleware(RateLimitRequests::class);
        $http->withoutMiddleware(ProtectAgainstSpam::class);
        $http->request(
            method: 'POST',
            uri: 'newsletter/subscribe',
            body: [
                'email' => 'tom@example.com',
                'salutation' => 'mr',
                'firstname' => 'John',
                'lastname' => 'Doe',
                'topics' => ['products.new'],
            ],
        );

        $app = $this->bootingApp();
        $app->on(TopicsInterface::class, function(TopicsInterface $topics): TopicsInterface {
            $topics->add('products.new', 'New Products');
            return $topics;
        });
        
        $this->assertSame(0, $app->get(SubscriberRepositoryInterface::class)->count());
        
        $http->response()->assertStatus(302)->assertRedirectToRoute(name: 'home');
        
        $subscriber = $app->get(SubscriberRepositoryInterface::class)->findByIdentity(email: 'tom@example.com');
        
        $this->assertSame('mr', $subscriber->get('salutation'));
        $this->assertSame('John', $subscriber->get('firstname'));
        $this->assertSame('Doe', $subscriber->get('lastname'));
        $this->assertSame(['products.new'], $subscriber->get('topics'));
    }
    
    public function testCanSubscribeWithCustomStatus()
    {
        $this->fakeConfig()->with('notification.features', [
            new Feature\SubscribeNewsletter(
                withAcl: false,
                subscriberStatus: 'active',
            ),
        ]);
        
        $events = $this->fakeEvents();
        $http = $this->fakeHttp();
        $http->withoutMiddleware(RateLimitRequests::class);
        $http->withoutMiddleware(ProtectAgainstSpam::class);
        $http->request(
            method: 'POST',
            uri: 'newsletter/subscribe',
            body: [
                'email' => 'tom@example.com',
            ],
        );

        $app = $this->bootingApp();
        $this->assertSame(0, $app->get(SubscriberRepositoryInterface::class)->count());
        
        $http->response()->assertStatus(302)->assertRedirectToRoute(name: 'home');
        
        $subscriber = $app->get(SubscriberRepositoryInterface::class)->findByIdentity(email: 'tom@example.com');
        
        $this->assertSame('active', $subscriber->get('status'));
    }
    
    public function testCanSubscribeWithChannelVerification()
    {
        $this->fakeConfig()->with('notification.features', [
            new Feature\SubscribeNewsletter(
                withAcl: false,
                successMessage: 'You are almost there! We have sent a confirmation email ...',
                channelVerification: true,
            ),
        ]);
        
        $notifier = $this->fakeNotifier();
        $events = $this->fakeEvents();
        $http = $this->fakeHttp();
        $http->withoutMiddleware(RateLimitRequests::class);
        $http->withoutMiddleware(ProtectAgainstSpam::class);
        $http->request(
            method: 'POST',
            uri: 'newsletter/subscribe',
            body: [
                'email' => 'tom@example.com',
            ],
        );

        $clock = new FrozenClock();
        $app = $this->bootingApp();
        $app->set(ClockInterface::class, $clock);
        $router = $app->get(RouterInterface::class);
        $subscriberRepo = $app->get(SubscriberRepositoryInterface::class);
        
        $this->assertSame(0, $subscriberRepo->count());
        
        $http->response()->assertStatus(302)->assertRedirectToRoute(name: 'home');
        
        $http->followRedirects()
            ->assertStatus(200)
            ->assertBodyContains('You are almost there! We have sent a confirmation email');
        
        $subscriber = $subscriberRepo->findByIdentity(email: 'tom@example.com');
        
        $this->assertSame('unconfirmed', $subscriber->get('status'));
        $this->assertSame([], $subscriber->get('verified', []));
        
        $notifier->assertSent(
            NewsletterChannelVerificationNotification::class,
            function(ChannelMessagesInterface $messages) use ($http, $router, $subscriberRepo, $clock): bool {

                $http->request(
                    method: 'GET',
                    uri: (string)$router->url('newsletter.confirm', ['id' => 1, 'channel' => 'email'])->sign(),
                );

                $http->response()
                    ->assertStatus(302)
                    ->assertRedirectToRoute(name: 'home');
                
                $subscriber = $subscriberRepo->findByIdentity(email: 'tom@example.com');

                $this->assertSame('unconfirmed', $subscriber->get('status'));
                $this->assertSame(['email' => $clock->now()->format('Y-m-d H:i:s')], $subscriber->get('verified', []));
                
                $http->followRedirects()
                    ->assertStatus(200)
                    ->assertBodyContains('Your newsletter subscription has been successfully confirmed.');

                return true;
            }
        );
    }
    
    public function testCanSubscribeWithChannelVerificationChangesStatusIfAllVerified()
    {
        $this->fakeConfig()->with('notification.features', [
            new Feature\SubscribeNewsletter(
                withAcl: false,
                channelVerification: true,
                supportedChannels: ['email'],
            ),
        ]);
        
        $notifier = $this->fakeNotifier();
        $events = $this->fakeEvents();
        $http = $this->fakeHttp();
        $http->withoutMiddleware(RateLimitRequests::class);
        $http->withoutMiddleware(ProtectAgainstSpam::class);
        $http->request(
            method: 'POST',
            uri: 'newsletter/subscribe',
            body: [
                'email' => 'tom@example.com',
            ],
        );

        $app = $this->bootingApp();
        $router = $app->get(RouterInterface::class);
        $subscriberRepo = $app->get(SubscriberRepositoryInterface::class);
        
        $http->response()->assertStatus(302)->assertRedirectToRoute(name: 'home');
        
        $subscriber = $subscriberRepo->findByIdentity(email: 'tom@example.com');
        
        $this->assertSame('unconfirmed', $subscriber->get('status'));
        $this->assertSame([], $subscriber->get('verified', []));
        
        $notifier->assertSent(
            NewsletterChannelVerificationNotification::class,
            function(ChannelMessagesInterface $messages) use ($http, $router, $subscriberRepo): bool {

                $http->request(
                    method: 'GET',
                    uri: (string)$router->url('newsletter.confirm', ['id' => 1, 'channel' => 'email'])->sign(),
                );

                $http->response()->assertStatus(302);
                
                $subscriber = $subscriberRepo->findByIdentity(email: 'tom@example.com');

                $this->assertSame('active', $subscriber->get('status'));
                
                $http->followRedirects()->assertStatus(200);

                return true;
            }
        );
    }    
    
    public function testSubscribeFailsIfEmailExists()
    {
        $this->fakeConfig()->with('notification.features', [
            new Feature\SubscribeNewsletter(
                withAcl: false,
            ),
        ]);
        
        $events = $this->fakeEvents();
        $http = $this->fakeHttp();
        $http->withoutMiddleware(RateLimitRequests::class);
        $http->withoutMiddleware(ProtectAgainstSpam::class);
        $http->request(
            method: 'POST',
            uri: 'newsletter/subscribe',
            body: [
                'email' => 'tom@example.com',
            ],
        );

        $app = $this->bootingApp();
        $app->get(SubscriberRepositoryInterface::class)->create(['email' => 'tom@example.com']);
        
        $http->response()->assertStatus(302)->assertRedirectToRoute(name: 'newsletter.subscribe');
        
        $http->followRedirects()
            ->assertStatus(200)
            ->assertBodyContains('This E-Mail address is already on our list.');
        
        $events->assertDispatched(Event\NewsletterSubscribeFailed::class);
    }
    
    public function testSubscribeFailsIfSmartphoneExists()
    {
        $this->fakeConfig()->with('notification.features', [
            new Feature\SubscribeNewsletter(
                withAcl: false,
            ),
        ]);
        
        $events = $this->fakeEvents();
        $http = $this->fakeHttp();
        $http->withoutMiddleware(RateLimitRequests::class);
        $http->withoutMiddleware(ProtectAgainstSpam::class);
        $http->request(
            method: 'POST',
            uri: 'newsletter/subscribe',
            body: [
                'smartphone' => '999666333',
            ],
        );

        $app = $this->bootingApp();
        $app->get(SubscriberRepositoryInterface::class)->create(['smartphone' => '999666333']);
        
        $http->response()->assertStatus(302)->assertRedirectToRoute(name: 'newsletter.subscribe');
        
        $http->followRedirects()
            ->assertStatus(200)
            ->assertBodyContains('This smartphone number is already on our list.');
        
        $events->assertDispatched(Event\NewsletterSubscribeFailed::class);
    }
    
    public function testSubscribeIsRateLimited()
    {
        $this->fakeConfig()
            ->with('middleware.replace', [
                RateLimitRequests::class => [
                    RateLimitRequests::class,
                    'registry' => new SlidingWindow(limit: 1, interval: '1 Seconds')
                ],
            ])
            ->with('notification.features', [
                new Feature\SubscribeNewsletter(
                    withAcl: false,
                ),
            ]);
        
        $request = [
            'method' => 'POST',
            'uri' => 'newsletter/subscribe',
            'server' => ['REMOTE_ADDR' => '127.0.0.1'],
            'body' => [
                'email' => 'tom@example.com',
            ],
        ];
        
        $http = $this->fakeHttp();
        $http->withoutMiddleware(ProtectAgainstSpam::class);
        $http->request(...$request);
        $http->response()->assertStatus(302);
        
        $http->request(...$request);
        $http->followRedirects()->assertStatus(429);
    }
    
    public function testSubscribeIsSpamProtected()
    {
        $this->fakeConfig()->with('notification.features', [
            new Feature\SubscribeNewsletter(
                withAcl: false,
            ),
        ]);
        
        $http = $this->fakeHttp();
        $http->withoutMiddleware(RateLimitRequests::class);
        $http->request(
            method: 'POST',
            uri: 'newsletter/subscribe',
            body: [
                'email' => 'tom@example.com',
            ],
        );
        $http->response()->assertStatus(422);
    }
}