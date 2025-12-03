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
use Tobento\App\Language\RouteLocalizerInterface;
use Tobento\App\Notification\Newsletter\SubscriberRepositoryInterface;
use Tobento\App\Notification\Tracking\EventRepositoryInterface;
use Tobento\Service\Responser\ResponserInterface;
use Tobento\Service\Routing\RouterInterface;
use Tobento\Service\Session\SessionInterface;
use function Tobento\App\Translation\trans;

class UnsubscribeNewsletter extends Boot
{
    public const INFO = [
        'boot' => [
            'Unsubscribe newsletter feature',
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
        
        // VIEW:
        \Tobento\App\View\Boot\View::class,
        \Tobento\App\View\Boot\Messages::class,
    ];
    
    /**
     * Create a new instance.
     *
     * @param null|string $successMessage
     * @param null|string $failedMessage
     * @param string $redirectRoute
     * @param bool $localizeRoute
     */
    public function __construct(
        protected null|string $successMessage = 'Your newsletter subscription has been successfully cancelled.',
        protected null|string $failedMessage = 'Your newsletter subscription has already been cancelled.',
        protected string $redirectRoute = 'home',
        protected bool $localizeRoute = false,
    ) {}

    /**
     * Boot application services.
     *
     * @param AppInterface $app
     * @return void
     */
    public function boot(AppInterface $app): void
    {
        $router = $app->get(RouterInterface::class);

        $route = $router->get(
            uri: $this->localizeRoute ? '{?locale}/newsletter/unsubscribe/{id}' : 'newsletter/unsubscribe/{id}',
            handler: [$this, 'unsubscribe'],
        )->signed('newsletter.unsubscribe');
        
        if ($this->localizeRoute) {
            $app->get(RouteLocalizerInterface::class)->localizeRoute($route);
        }
    }
    
    /**
     * Unsubscribes a newsletter subscription.
     *
     * @param string $id The subscriber id
     * @param SubscriberRepositoryInterface $subscriberRepository
     * @param EventRepositoryInterface $eventRepository
     * @param RouterInterface $router
     * @param SessionInterface $session
     * @param ResponserInterface $responser
     * @return ResponseInterface
     */
    public function unsubscribe(
        string $id,
        SubscriberRepositoryInterface $subscriberRepository,
        EventRepositoryInterface $eventRepository,        
        RouterInterface $router,
        SessionInterface $session,
        ResponserInterface $responser,
    ): ResponseInterface {
        
        if ($subscriber = $subscriberRepository->findById(id: $id)) {
            
            $subscriberRepository->deleteById(id: $subscriber->id());
            
            if ($clickId = $session->get('notification_tracking_click_id')) {
                $eventRepository->createFromClickId(clickId: $clickId, name: 'unsubscribed');
            }
            
            if ($this->successMessage) {
                $responser->messages()->add(
                    level: 'success',
                    message: $this->successMessage,
                );
            }
            
            return $responser->redirect($router->url($this->redirectRoute));
        }
        
        if ($this->failedMessage) {
            $responser->messages()->add(
                level: 'info',
                message: $this->failedMessage,
            );
        }
        
        return $responser->redirect($router->url($this->redirectRoute));
    }
}