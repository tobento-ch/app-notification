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
use Tobento\App\Notification\Feature;
use Tobento\App\Notification\Newsletter\SubscriberRepositoryInterface;
use Tobento\App\Notification\Tracking\ClickRepositoryInterface;
use Tobento\App\Notification\Tracking\EventRepositoryInterface;
use Tobento\Service\Routing\RouterInterface;
use Tobento\Service\Session\SessionInterface;
use Tobento\Service\View\ViewInterface;

class UnsubscribeNewsletterTest extends \Tobento\App\Testing\TestCase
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
            $router->get('{?locale}/', function(ViewInterface $view) {
                return $view->render('inc.messages').'<h1>HOME</h1>';
            })->name('home');
        });

        return $app;
    }

    public function testCanUnsubscribe()
    {
        $this->fakeConfig()->with('notification.features', [
            new Feature\UnsubscribeNewsletter(),
        ]);
        
        $http = $this->fakeHttp();
        $http->request(method: 'GET', uri: '');

        $app = $this->bootingApp();
        $app->get(SubscriberRepositoryInterface::class)->create(['email' => 'tim@example.com']);
        
        $this->assertSame(1, $app->get(SubscriberRepositoryInterface::class)->count());
        
        $router = $app->get(RouterInterface::class);
        $unsubscibeUrl = (string) $router->url('newsletter.unsubscribe', ['id' => 1])->sign();
        
        $http->response()->assertStatus(200);
        
        $http->request(method: 'GET', uri: $unsubscibeUrl);
        
        $http->response()->assertStatus(302)->assertRedirectToRoute(name: 'home');
        
        $http->followRedirects()
            ->assertStatus(200)
            ->assertBodyContains('Your newsletter subscription has been successfully cancelled.');
        
        $this->assertSame(0, $app->get(SubscriberRepositoryInterface::class)->count());
    }
    
    public function testCanUnsubscribeInAnotherLanguage()
    {
        $this->fakeConfig()->with('notification.features', [
            new Feature\UnsubscribeNewsletter(
                localizeRoute: true,
            ),
        ]);
        
        $http = $this->fakeHttp();
        $http->request(method: 'GET', uri: '');
        
        $app = $this->bootingApp();
        $app->get(SubscriberRepositoryInterface::class)->create(['email' => 'tim@example.com']);
        
        $this->assertSame(1, $app->get(SubscriberRepositoryInterface::class)->count());
        
        $router = $app->get(RouterInterface::class);
        $unsubscibeUrl = (string) $router->url('newsletter.unsubscribe', ['id' => 1, 'locale' => 'de'])->sign();
        
        $http->response()->assertStatus(200);
        
        $http->request(method: 'GET', uri: $unsubscibeUrl);
        
        $this->withLanguages('en', 'de');
        
        $http->response()->assertStatus(302)->assertRedirectToRoute(name: 'home');
        
        $http->followRedirects()
            ->assertStatus(200)
            ->assertBodyContains('Ihr Newsletter-Abonnement wurde erfolgreich gekündigt.');
        
        $this->assertSame(0, $app->get(SubscriberRepositoryInterface::class)->count());
    }
    
    public function testUnsubscribeFailsIfSubscriberNotExists()
    {
        $this->fakeConfig()->with('notification.features', [
            new Feature\UnsubscribeNewsletter(),
        ]);
        
        $http = $this->fakeHttp();
        $http->request(method: 'GET', uri: '');
        
        $app = $this->bootingApp();
        $router = $app->get(RouterInterface::class);
        $unsubscibeUrl = (string) $router->url('newsletter.unsubscribe', ['id' => 1])->sign();
        
        $http->response()->assertStatus(200);
        
        $http->request(method: 'GET', uri: $unsubscibeUrl);
        
        $http->response()->assertStatus(302)->assertRedirectToRoute(name: 'home');
        
        $http->followRedirects()
            ->assertStatus(200)
            ->assertBodyContains('Your newsletter subscription has already been cancelled.');
    }
    
    public function testUnsubscribeFailsIfInvalidId()
    {
        $this->fakeConfig()->with('notification.features', [
            new Feature\UnsubscribeNewsletter(),
        ]);
        
        $http = $this->fakeHttp();
        $http->request(method: 'GET', uri: 'newsletter/unsubscribe/543645364536');
        
        $http->response()->assertStatus(403);
    }
    
    public function testTracksUnsubscribeEvent()
    {
        $this->fakeConfig()->with('notification.features', [
            new Feature\UnsubscribeNewsletter(),
        ]);
        
        $http = $this->fakeHttp();
        $http->request(method: 'GET', uri: '');

        $app = $this->bootingApp();
        $app->get(SubscriberRepositoryInterface::class)->create(['email' => 'tim@example.com']);
        $app->get(ClickRepositoryInterface::class)->create(['notification_id' => 1]);
        $app->get(SessionInterface::class)->set('notification_tracking_click_id', 1);
        
        $this->assertSame(0, $app->get(EventRepositoryInterface::class)->count());
        
        $router = $app->get(RouterInterface::class);
        $unsubscibeUrl = (string) $router->url('newsletter.unsubscribe', ['id' => 1])->sign();
        
        $http->response()->assertStatus(200);
        
        $http->request(method: 'GET', uri: $unsubscibeUrl);
        
        $http->followRedirects()->assertStatus(200);
        
        $this->assertSame(1, $app->get(EventRepositoryInterface::class)->count());
    }    
}