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

use Tobento\App\AppInterface;
use Tobento\App\Boot;
use Tobento\App\Crud\Boot\Crud;
use Tobento\App\Migration\Boot\Migration;
use Tobento\App\Notification\Controller\NotificationCrudController;
use Tobento\Service\Acl\AclInterface;
use Tobento\Service\Menu\MenusInterface;
use Tobento\Service\Routing\RouterInterface;
use function Tobento\App\Translation\trans;

class Notifications extends Boot
{
    public const INFO = [
        'boot' => [
            'CRUD notifications',
        ],
    ];

    public const BOOT = [
        \Tobento\App\User\Boot\User::class,
        \Tobento\App\User\Boot\HttpUserErrorHandler::class,
        \Tobento\App\Block\Boot\Block::class,
        Crud::class,
    ];
    
    /**
     * Create a new Notifications instance.
     *
     * @param null|string $menu The menu name or null if none.
     * @param string $menuLabel The menu label.
     * @param null|string $menuParent The menu parent or null if none.
     * @param bool $withAcl
     */
    public function __construct(
        protected null|string $menu = 'main',
        protected string $menuLabel = 'Notifications',
        protected null|string $menuParent = null,
        protected bool $withAcl = true,
    ) {}

    /**
     * Boot application services.
     *
     * @param AppInterface $app
     * @param Migration $migration
     * @param Crud $crud
     * @return void
     */
    public function boot(AppInterface $app, Migration $migration, Crud $crud): void
    {
        $migration->install(\Tobento\App\Notification\Migration\Notifications::class);
        
        $acl = $app->get(AclInterface::class);
        $acl->rule('notifications')->description('User can access notifications.');
        $acl->rule('notifications.create')->description('User can create notifications.');
        $acl->rule('notifications.edit')->description('User can edit notifications.');
        $acl->rule('notifications.delete')->description('User can delete notifications.');
        $acl->rule('notifications.send')->description('User can send notifications.');
        
        if ($this->withAcl === false) {
            $acl->addPermissions([
                'notifications', 'notifications.create', 'notifications.edit', 'notifications.delete', 'notifications.send',
            ]);
        }

        // Routes:
        $router = $app->get(RouterInterface::class);
        
        // Routes:
        $crud->routeController(
            NotificationCrudController::class,
            middleware: [
                [
                    \Tobento\App\User\Middleware\VerifyRoutePermission::class,
                    'permissions' => [
                        'notifications.index' => 'notifications',
                        'notifications.show' => 'notifications',
                        'notifications.create' => 'notifications.create',
                        'notifications.store' => 'notifications.create',
                        'notifications.edit' => 'notifications.edit',
                        'notifications.update' => 'notifications.edit',
                        'notifications.delete' => 'notifications.delete',
                        'notifications.bulk' => 'notifications.edit|notifications.delete',
                    ],
                ]
            ],
            except: ['copy', 'show'],
            localized: true,
        );
        
        $router->get(
            uri: '{?locale}/notifications/{id}/send',
            handler: [\Tobento\App\Notification\Controller\SendNotificationController::class, 'view'],
        )->name('notifications.send')
         ->middleware(['can', 'permission' => 'notifications.send']);
        
        $router->post(
            uri: '{?locale}/notifications/{id}/send',
            handler: [\Tobento\App\Notification\Controller\SendNotificationController::class, 'send'],
        )->name('notifications.sending')
         ->middleware(['can', 'permission' => 'notifications.send']);
        
        $router->get(
            uri: '{?locale}/notifications/{id}/preview',
            handler: \Tobento\App\Notification\Action\PreviewNotificationAction::class,
        )->name('notifications.preview')
         ->middleware(['can', 'permission' => 'notifications.edit']);
        
        $router->get(
            uri: '{?locale}/notifications/{id}/preview/{channel}',
            handler: \Tobento\App\Notification\Action\PreviewNotificationChannelAction::class,
        )->name('notifications.preview.channel')
         ->middleware(['can', 'permission' => 'notifications.edit']);
        
        $router->get(
            uri: '{?locale}/notifications/{id}/report',
            handler: \Tobento\App\Notification\Action\ReportNotificationAction::class,
        )->name('notifications.report')
         ->middleware(['can', 'permission' => 'notifications.edit']);
        
        // Menu:
        if ($this->menu) {
            $app->on(
                MenusInterface::class,
                function(MenusInterface $menus, AclInterface $acl, RouterInterface $router) {
                    if ($acl->can('notifications')) {
                        $menus->menu($this->menu)
                            ->link($router->url('notifications.index'), trans($this->menuLabel))
                            ->parent($this->menuParent)
                            ->id('notifications.index');
                    }
                }
            );
        }
    }
}