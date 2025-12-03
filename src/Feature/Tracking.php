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
 
namespace Tobento\App\Notification\Feature;

use Psr\Http\Message\ResponseInterface;
use Tobento\App\AppInterface;
use Tobento\App\Boot;
use Tobento\App\Http\Exception\NotFoundException;
use Tobento\App\Logging\LoggerTrait;
use Tobento\App\Migration\Boot\Migration;
use Tobento\App\Notification\Exception\TrackingTokenException;
use Tobento\App\Notification\Exception\TrackingTokenExpiredException;
use Tobento\App\Notification\Tracking\ClickRepositoryInterface;
use Tobento\App\Notification\Tracking\TrackerInterface;
use Tobento\Service\Responser\ResponserInterface;
use Tobento\Service\Routing\RouterInterface;
use Tobento\Service\Session\SessionInterface;

class Tracking extends Boot
{
    use LoggerTrait;
    
    public const INFO = [
        'boot' => [
            'Tracking feature',
        ],
    ];

    public const BOOT = [
        \Tobento\App\Message\Boot\Message::class,
        
        // HTTP:
        \Tobento\App\Http\Boot\ErrorHandler::class,
        \Tobento\App\Http\Boot\Routing::class,
        \Tobento\App\Http\Boot\Session::class,
        \Tobento\App\Http\Boot\RequesterResponser::class,
        
        // I18n:
        \Tobento\App\Language\Boot\Language::class,
        \Tobento\App\Translation\Boot\Translation::class,
        \Tobento\App\Logging\Boot\Logging::class,
        
        // VIEW:
        \Tobento\App\View\Boot\View::class,
        \Tobento\App\View\Boot\Messages::class,
    ];
    
    /**
     * Create a new Tracking instance.
     *
     * @param string $failedMessage
     * @param string $failedRedirectRoute
     * @param bool $logTrackingTokenExpiredException
     * @param bool $logTrackingTokenExceptions
     * @param string $routePrefix
     */
    public function __construct(
        protected string $failedMessage = 'The link you used is either expired or invalid, so you\'ve been redirected to this page.',
        protected string $failedRedirectRoute = 'home',
        protected bool $logTrackingTokenExpiredException = true,
        protected bool $logTrackingTokenExceptions = true,
        protected string $routePrefix = 'nft',
    ) {}

    /**
     * Boot application services.
     *
     * @param AppInterface $app
     * @param Migration $migration
     * @return void
     */
    public function boot(AppInterface $app, Migration $migration): void
    {
        $migration->install(\Tobento\App\Notification\Migration\Tracking::class);
        
        // Routes:
        $router = $app->get(RouterInterface::class);
        
        $router->get(
            uri: sprintf('%s/{token}', $this->routePrefix),
            handler: [$this, 'tracking'],
        )->name('notification.tracking');
    }
    
    /**
     * Handle an incoming tracking request.
     *
     * @param string $token
     * @param TrackerInterface $tracker
     * @param ClickRepositoryInterface $clickRepository
     * @param RouterInterface $router
     * @param SessionInterface $session
     * @param ResponserInterface $responser
     * @return ResponseInterface
     */
    public function tracking(
        string $token,
        TrackerInterface $tracker,
        ClickRepositoryInterface $clickRepository,
        RouterInterface $router,
        SessionInterface $session,
        ResponserInterface $responser,
    ): ResponseInterface {
        try {
            $token = $tracker->verifyToken($token);
        } catch (TrackingTokenExpiredException $e) {
            
            if ($this->logTrackingTokenExpiredException) {
                $this->getLogger()->info(
                    message: 'Notification tracking token has been expired',
                    context: ['token' => $e->token()->toArray()],
                );
            }
            
            if ($this->failedMessage) {
                $responser->messages()->add(level: 'info', message: $this->failedMessage);
            }
            
            $locale = $e->token()->payload()['locale'] ?? 'en';
            
            return $responser->redirect($router->url($this->failedRedirectRoute, ['locale' => $locale]));
            
        } catch (TrackingTokenException $e) {

            if ($this->logTrackingTokenExceptions) {
                $this->getLogger()->info(
                    message: 'Tracking token exception',
                    context: ['exception' => $e],
                );
            }
            
            if ($this->failedMessage) {
                $responser->messages()->add(level: 'info', message: $this->failedMessage);
            }
            
            return $responser->redirect($router->url($this->failedRedirectRoute));
        }
        
        // Store to click repository:
        $clickEntity = $clickRepository->createFromToken($token);
        
        // Set the click ID to session for events tracking:
        $session->set('notification_tracking_click_id', $clickEntity->get('id'));
        
        // Redirect to target uri:
        $uri = $token->payload()['target_uri'] ?? '';
        
        if ($uri === '') {
            $this->getLogger()->warning(
                message: 'Unable to redirect tracking link as the "target_uri" parameter token payload is missing',
                context: ['token' => $token->toArray()],
            );
                        
            if ($this->failedMessage) {
                $responser->messages()->add(level: 'info', message: $this->failedMessage);
            }
            
            $locale = $token->payload()['locale'] ?? 'en';
            
            return $responser->redirect($router->url($this->failedRedirectRoute, ['locale' => $locale]));
        }
        
        return $responser->redirect(uri: $uri);
    }
}