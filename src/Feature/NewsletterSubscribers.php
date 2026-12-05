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

use Psr\Container\ContainerInterface;
use Tobento\App\AppInterface;
use Tobento\App\Boot;
use Tobento\App\Crud\Boot\Crud;
use Tobento\App\Language\ContentLanguagesInterface;
use Tobento\App\Notification\Controller\NewsletterSubscriberCrudController;
use Tobento\Service\Acl\AclInterface;
use Tobento\Service\Autowire\Autowire;
use Tobento\Service\Language\LanguagesInterface;
use Tobento\Service\Menu\MenusInterface;
use Tobento\Service\Routing\RouterInterface;
use function Tobento\App\Translation\trans;

class NewsletterSubscribers extends Boot
{
    public const INFO = [
        'boot' => [
            'Newsletter Subscribers',
        ],
    ];

    public const BOOT = [
        \Tobento\App\User\Boot\Acl::class,
        \Tobento\App\User\Boot\User::class,
        \Tobento\App\User\Boot\HttpUserErrorHandler::class,
        Crud::class,
        \Tobento\App\ImportExport\Boot\HttpErrorHandler::class,
        \Tobento\App\ImportExport\Boot\ImportExport::class,
    ];
    
    /**
     * Create a new Notifications instance.
     *
     * @param null|string $menu The menu name or null if none.
     * @param string $menuLabel The menu label.
     * @param null|string $menuParent The menu parent or null if none.
     * @param bool $withAcl
     * @param class-string<LanguagesInterface> $languages The languages of the subscribers, e.g. the "Preferred Language" options, resolved from the container.
     */
    public function __construct(
        protected null|string $menu = 'main',
        protected string $menuLabel = 'Newsletter Subscribers',
        protected null|string $menuParent = null,
        protected bool $withAcl = true,
        protected string $languages = ContentLanguagesInterface::class,
    ) {}

    /**
     * Boot application services.
     *
     * @param AppInterface $app
     * @param Crud $crud
     * @return void
     */
    public function boot(AppInterface $app, Crud $crud): void
    {
        $acl = $app->get(AclInterface::class);
        $acl->rule('newsletter-subscribers')->description('User can access newsletter subscribers.');
        $acl->rule('newsletter-subscribers.create')->description('User can access newsletter subscribers.');
        $acl->rule('newsletter-subscribers.edit')->description('User can access newsletter subscribers.');
        $acl->rule('newsletter-subscribers.delete')->description('User can access newsletter subscribers.');
        $acl->rule('newsletter-subscribers.export')->description('User can export newsletter subscribers.');
        $acl->rule('newsletter-subscribers.import')->description('User can import newsletter subscribers.');
        
        if ($this->withAcl === false) {
            $acl->addPermissions([
                'newsletter-subscribers', 'newsletter-subscribers.create',
                'newsletter-subscribers.edit', 'newsletter-subscribers.delete',
                'newsletter-subscribers.export', 'newsletter-subscribers.import',
            ]);
        }

        // The languages are resolved when the controller is created, not at boot,
        // so changes to the languages by other boots are applied (e.g. by app-language-web).
        // Autowire is used, as making the controller using the container would be detected
        // as circular dependency while resolving it:
        $languages = $this->languages;
        
        $app->set(
            NewsletterSubscriberCrudController::class,
            static function (ContainerInterface $container) use ($languages): object {
                return new Autowire($container)->resolve(
                    NewsletterSubscriberCrudController::class,
                    ['languages' => $container->get($languages)],
                );
            }
        );
        
        // Routes:
        $crud->routeController(
            NewsletterSubscriberCrudController::class,
            middleware: [
                [
                    \Tobento\App\User\Middleware\VerifyRoutePermission::class,
                    'permissions' => [
                        'newsletter-subscribers.index' => 'newsletter-subscribers',
                        'newsletter-subscribers.show' => 'newsletter-subscribers',
                        'newsletter-subscribers.create' => 'newsletter-subscribers.create',
                        'newsletter-subscribers.store' => 'newsletter-subscribers.create',
                        'newsletter-subscribers.copy' => 'newsletter-subscribers.create',
                        'newsletter-subscribers.edit' => 'newsletter-subscribers.edit',
                        'newsletter-subscribers.update' => 'newsletter-subscribers.edit',
                        'newsletter-subscribers.delete' => 'newsletter-subscribers.delete',
                        'newsletter-subscribers.bulk' => 'newsletter-subscribers.edit|newsletter-subscribers.delete',
                    ],
                ]
            ],
            except: ['copy'],
            localized: true,
        );
        
        // Menu:
        if ($this->menu) {
            $app->on(
                MenusInterface::class,
                function(MenusInterface $menus, AclInterface $acl, RouterInterface $router) {
                    if ($acl->can('newsletter-subscribers')) {
                        $menus->menu($this->menu)
                            ->link($router->url('newsletter-subscribers.index'), trans($this->menuLabel))
                            ->parent($this->menuParent)
                            ->id('newsletter-subscribers.index');
                    }
                }
            );
        }
    }
}