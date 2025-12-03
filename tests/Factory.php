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

namespace Tobento\App\Notification\Test;

use Nyholm\Psr7\Factory\Psr17Factory;
use Psr\Clock\ClockInterface;
use Psr\Container\ContainerInterface;
use Tobento\App\Notification\Tracking\TokenFactory;
use Tobento\App\Notification\Tracking\TokenRepositoryInterface;
use Tobento\App\Notification\Tracking\TokenStorageRepository;
use Tobento\App\Notification\Tracking\Tracker;
use Tobento\Service\Clock\FrozenClock;
use Tobento\Service\Container\Container;
use Tobento\Service\Dir\Dir;
use Tobento\Service\Dir\Dirs;
use Tobento\Service\Routing\Constrainer\Constrainer;
use Tobento\Service\Routing\MatchedRouteHandler;
use Tobento\Service\Routing\RequestData;
use Tobento\Service\Routing\RouteDispatcher;
use Tobento\Service\Routing\RouteFactory;
use Tobento\Service\Routing\RouteHandler;
use Tobento\Service\Routing\Router;
use Tobento\Service\Routing\RouterInterface;
use Tobento\Service\Routing\RouteResponseParser;
use Tobento\Service\Routing\UrlGenerator;
use Tobento\Service\Storage\InMemoryStorage;
use Tobento\Service\Translation;
use Tobento\Service\View\Assets;
use Tobento\Service\View\Data;
use Tobento\Service\View\PhpRenderer;
use Tobento\Service\View\View;
use Tobento\Service\View\ViewInterface;

class Factory
{
    public static function createContainer(array $bindings = []): ContainerInterface
    {
        $container = new Container();
        $container->set(ViewInterface::class, static::createView());
        
        foreach($bindings as $name => $value) {
            $container->set($name, $value);
        }
        
        return $container;
    }
    
    public static function createTrackingTokenRepository(): TokenRepositoryInterface
    {
        return new TokenStorageRepository(
            storage: new InMemoryStorage([]),
            table: 'tokens',
            entityFactory: new TokenFactory(),
        );
    }
    
    public static function createTracker(
        array $payload = [],
        null|TokenRepositoryInterface $tokenRepository = null,
        null|ClockInterface $clock = null
    ): Tracker {
        if (is_null($tokenRepository)) {
            $tokenRepository = static::createTrackingTokenRepository();
        }
        
        $router = static::createRouter();
        $router->get(
            uri: 'nft/{token}',
            handler: [\Tobento\App\Notification\Feature\Tracking::class, 'tracking'],
        )->name('notification.tracking');
        
        return new Tracker(
            tokenRepository: $tokenRepository,
            clock: $clock ?: new FrozenClock(),
            uriFactory: new Psr17Factory(),
            router: $router,
            payload: $payload,
        );
    }
    
    public static function createView(): ViewInterface
    {
        $view = new View(
            new PhpRenderer(
                new Dirs(
                    new Dir(realpath(__DIR__.'/../resources/views/')),
                )
            ),
            new Data(),
            new Assets('public/assets/', 'https://www.example.com/assets/')
        );
        
        $view->addMacro('trans', function(string $message) {
            return $message;
        });
        
        $view->addMacro('sanitizeHtml', function(string $html) {
            return $html;
        });
        
        return $view;
    }
    
    public static function createRouter(string $method = 'GET', string $uri = '', string $domain = 'example.com'): RouterInterface
    {
        $container = static::createContainer();
        $router = new Router(
            new RequestData($method, $uri, $domain),
            new UrlGenerator(
                'https://example.com',
                'a-random-32-character-secret-signature-key',
            ),
            new RouteFactory(),
            new RouteDispatcher($container, new Constrainer()),
            new RouteHandler($container),
            new MatchedRouteHandler($container),
            new RouteResponseParser(),
        );
        $container->set(RouterInterface::class, $router);
        return $router;
    }
    
    public static function createTranslator(): Translation\TranslatorInterface
    {
        return new Translation\Translator(
            new Translation\FilesResources(
                dirs: new Dirs(new Dir(__DIR__.'/../resources/trans/')),
            ),
            new Translation\Modifiers(
                new Translation\Modifier\Pluralization(),
                new Translation\Modifier\ParameterReplacer(),
            ),
            new Translation\MissingTranslationHandler(),
            'en',
        );
    }
}