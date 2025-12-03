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

use DateInterval;
use Tobento\App\AppInterface;
use Tobento\App\Notification\Feature;
use Tobento\App\Notification\Newsletter\SubscriberRepositoryInterface;
use Tobento\App\Notification\Tracking\ClickRepositoryInterface;
use Tobento\App\Notification\Tracking\TokenRepositoryInterface;
use Tobento\App\Notification\Tracking\TrackerInterface;
use Tobento\App\Testing\Logging\LogEntry;
use Tobento\Service\Routing\RouterInterface;
use Tobento\Service\Session\SessionInterface;
use Tobento\Service\View\ViewInterface;

class TrackingTest extends \Tobento\App\Testing\TestCase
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
            
            $router->get('{?locale}/target/{name}', function(string $name, ViewInterface $view) {
                return $view->render('inc.messages').'<h1>'.$name.'</h1>';
            })->name('target');
        });
        
        return $app;
    }

    public function testTrackingSavesClickAndStoresToSession()
    {
        $this->fakeConfig()->with('notification.features', [
            new Feature\Tracking(),
        ]);
        
        $http = $this->fakeHttp();
        $http->request(method: 'GET', uri: '');

        $app = $this->bootingApp();
        $router = $app->get(RouterInterface::class);
        $targetUri = (string) $router->url('target', ['name' => 'foo']);
        $tracker = $app->get(TrackerInterface::class);
        $tracker = $tracker->withPayload([
            'channel' => 'mail',
            'notification_id' => 1,
            'recipient_id' => 1,
            'recipient_type' => 'subscriber',
            'locale' => 'en',
            'target_uri' => $targetUri,
        ]);
        
        $app->get(SubscriberRepositoryInterface::class)->create(['email' => 'tim@example.com']);
        
        $this->assertSame(0, $app->get(ClickRepositoryInterface::class)->count());
        
        $trackingUri = $tracker->createUri(token: $tracker->createToken());
        
        $http->response()->assertStatus(200)->assertSessionMissing(key: 'notification_tracking_click_id');
        
        $http->request(method: 'GET', uri: (string)$trackingUri);
        
        $http->response()->assertStatus(302)->assertLocation($targetUri);
        
        $http->followRedirects()
            ->assertStatus(200)
            ->assertBodyContains('foo')
            ->assertHasSession(key: 'notification_tracking_click_id', value: 1);
        
        $this->assertSame(1, $app->get(ClickRepositoryInterface::class)->count());
    }
    
    public function testTrackingSavesClickAndStoresToSessionInAnotherLanguage()
    {
        $this->fakeConfig()->with('notification.features', [
            new Feature\Tracking(),
        ]);
        
        $http = $this->fakeHttp();
        $http->request(method: 'GET', uri: '');

        $app = $this->bootingApp();
        $router = $app->get(RouterInterface::class);
        $targetUri = (string) $router->url('target', ['name' => 'foo', 'locale' => 'de']);
        $tracker = $app->get(TrackerInterface::class);
        $tracker = $tracker->withPayload([
            'channel' => 'mail',
            'notification_id' => 1,
            'recipient_id' => 1,
            'recipient_type' => 'subscriber',
            'locale' => 'de',
            'target_uri' => $targetUri,
        ]);
        
        $app->get(SubscriberRepositoryInterface::class)->create(['email' => 'tim@example.com']);
        
        $this->assertSame(0, $app->get(ClickRepositoryInterface::class)->count());
        
        $trackingUri = $tracker->createUri(token: $tracker->createToken());
        
        $http->response()->assertStatus(200)->assertSessionMissing(key: 'notification_tracking_click_id');
        
        $http->request(method: 'GET', uri: (string)$trackingUri);
        
        $http->response()->assertStatus(302)->assertLocation($targetUri);
        
        $http->followRedirects()
            ->assertStatus(200)
            ->assertBodyContains('foo')
            ->assertHasSession(key: 'notification_tracking_click_id', value: 1);
        
        $this->assertSame(1, $app->get(ClickRepositoryInterface::class)->count());
    }
    
    public function testTrackingFailsIfExpiredToken()
    {
        $this->fakeConfig()->with('notification.features', [
            new Feature\Tracking(),
        ]);
        
        $http = $this->fakeHttp();
        $http->request(method: 'GET', uri: '');

        $app = $this->bootingApp();
        $router = $app->get(RouterInterface::class);
        $targetUri = (string) $router->url('target', ['name' => 'foo']);
        $tracker = $app->get(TrackerInterface::class);
        $tracker = $tracker->withPayload([
            'channel' => 'mail',
            'notification_id' => 1,
            'recipient_id' => 1,
            'recipient_type' => 'subscriber',
            'locale' => 'en',
            'target_uri' => $targetUri,
        ]);
        
        $app->get(SubscriberRepositoryInterface::class)->create(['email' => 'tim@example.com']);
        
        $trackingUri = $tracker->createUri(token: $tracker->createToken(expiresAfter: -300));
        
        $http->response()->assertStatus(200)->assertSessionMissing(key: 'notification_tracking_click_id');
        
        $http->request(method: 'GET', uri: (string)$trackingUri);
        
        $fakeLogging = $this->fakeLogging();
        
        $http->response()->assertStatus(302)->assertRedirectToRoute(name: 'home', parameters: ['locale' => 'en']);
        
        $fakeLogging->logger()
            ->assertLogged(fn (LogEntry $log): bool =>
                $log->level === 'info'
                && $log->message === 'Notification tracking token has been expired' 
            );
        
        $http->followRedirects()
            ->assertStatus(200)
            ->assertBodyContains('The link you used is either expired or invalid, so you\'ve been redirected to this page.', true);
        
        $this->assertSame(0, $app->get(ClickRepositoryInterface::class)->count());
    }
    
    public function testTrackingFailsIfTokenNotFound()
    {
        $this->fakeConfig()->with('notification.features', [
            new Feature\Tracking(),
        ]);
        
        $http = $this->fakeHttp();
        $http->request(method: 'GET', uri: '');

        $app = $this->bootingApp();
        $router = $app->get(RouterInterface::class);
        $targetUri = (string) $router->url('target', ['name' => 'foo']);
        $tracker = $app->get(TrackerInterface::class);
        $tracker = $tracker->withPayload([
            'channel' => 'mail',
            'notification_id' => 1,
            'recipient_id' => 1,
            'recipient_type' => 'subscriber',
            'locale' => 'en',
            'target_uri' => $targetUri,
        ]);
        
        $app->get(SubscriberRepositoryInterface::class)->create(['email' => 'tim@example.com']);
        
        $trackingUri = $tracker->createUri(token: $tracker->createToken());
        
        $http->response()->assertStatus(200)->assertSessionMissing(key: 'notification_tracking_click_id');
        
        $http->request(method: 'GET', uri: (string)$trackingUri);
        
        $fakeLogging = $this->fakeLogging();
        $app->get(TokenRepositoryInterface::class)->delete(where: []);
        
        $http->response()->assertStatus(302)->assertRedirectToRoute(name: 'home');
        
        $fakeLogging->logger()
            ->assertLogged(fn (LogEntry $log): bool =>
                $log->level === 'info'
                && $log->message === 'Tracking token exception' 
            );
        
        $http->followRedirects()
            ->assertStatus(200)
            ->assertBodyContains('The link you used is either expired or invalid, so you\'ve been redirected to this page.', true);
        
        $this->assertSame(0, $app->get(ClickRepositoryInterface::class)->count());
    }
    
    public function testTrackingRedirectsToIfMissingTargetUri()
    {
        $this->fakeConfig()->with('notification.features', [
            new Feature\Tracking(),
        ]);
        
        $http = $this->fakeHttp();
        $http->request(method: 'GET', uri: '');

        $app = $this->bootingApp();
        $router = $app->get(RouterInterface::class);
        $tracker = $app->get(TrackerInterface::class);
        $tracker = $tracker->withPayload([
            'channel' => 'mail',
            'notification_id' => 1,
            'recipient_id' => 1,
            'recipient_type' => 'subscriber',
            'locale' => 'en',
        ]);
        
        $app->get(SubscriberRepositoryInterface::class)->create(['email' => 'tim@example.com']);
        
        $trackingUri = $tracker->createUri(token: $tracker->createToken());
        
        $http->response()->assertStatus(200)->assertSessionMissing(key: 'notification_tracking_click_id');
        
        $http->request(method: 'GET', uri: (string)$trackingUri);
        
        $fakeLogging = $this->fakeLogging();
        
        $http->response()->assertStatus(302)->assertRedirectToRoute(name: 'home', parameters: ['locale' => 'en']);
        
        $fakeLogging->logger()
            ->assertLogged(fn (LogEntry $log): bool =>
                $log->level === 'warning'
                && $log->message === 'Unable to redirect tracking link as the "target_uri" parameter token payload is missing' 
            );
        
        $http->followRedirects()
            ->assertStatus(200)
            ->assertBodyContains('The link you used is either expired or invalid, so you\'ve been redirected to this page.', true);
        
        $this->assertSame(1, $app->get(ClickRepositoryInterface::class)->count());
    }
}