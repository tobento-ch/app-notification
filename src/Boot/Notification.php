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
 
namespace Tobento\App\Notification\Boot;

use Tobento\App\AppInterface;
use Tobento\App\Boot;
use Tobento\App\Boot\Config;
use Tobento\App\Migration\Boot\Migration;
use Tobento\App\Notification\Tracking\TrackingHashKey;
use Tobento\Service\Console\ConsoleInterface;

class Notification extends Boot
{
    public const INFO = [
        'boot' => [
            'installs and loads notification config',
            'implements notification interfaces',
            'boots features and console commands',
        ],
    ];

    public const BOOT = [
        Config::class,
        Migration::class,
        \Tobento\App\Database\Boot\Database::class,
        \Tobento\App\Notifier\Boot\Notifier::class,
        \Tobento\App\Card\Boot\Card::class,
    ];

    /**
     * Boot application services.
     *
     * @param Config $config
     * @param Migration $migration
     * @return void
     */
    public function boot(
        Config $config,
        Migration $migration,
    ): void {
        // Migration:
        $migration->install(\Tobento\App\Notification\Migration\Notification::class);
        
        // Load the config:
        $config = $config->load('notification.php');
        
        // Interfaces:
        foreach($config['interfaces'] ?? [] as $interface => $implementation) {
            $this->app->set($interface, $implementation);
        }
        
        // Migrate repositories:
        $migration->install(\Tobento\App\Notification\Migration\NotificationRepositories::class);
        
        // Features:
        foreach($config['features'] ?? [] as $feature) {
            if (is_string($feature)) {
                $feature = $this->app->make($feature);
            }
            
            $this->app->boot($feature);
        }
        
        // Console commands:
        $commands = $config['commands'] ?? [];
        
        if (!empty($commands)) {
            $this->app->on(
                ConsoleInterface::class,
                static function(ConsoleInterface $console) use ($commands): void {
                    foreach($commands as $command) {
                        $console->addCommand($command);
                    }
                }
            );            
        }
    }
}