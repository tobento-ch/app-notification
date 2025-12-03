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

namespace Tobento\App\Notification\Test\Console;

use PHPUnit\Framework\TestCase;
use Psr\Clock\ClockInterface;
use Psr\Container\ContainerInterface;
use Tobento\App\Notification\Console\PurgeTrackingTokensCommand;
use Tobento\App\Notification\Tracking\TokenFactory;
use Tobento\App\Notification\Tracking\TokenRepositoryInterface;
use Tobento\App\Notification\Tracking\TokenStorageRepository;
use Tobento\Service\Console\Test\TestCommand;
use Tobento\Service\Clock\FrozenClock;
use Tobento\Service\Container\Container;
use Tobento\Service\Storage\InMemoryStorage;

class PurgeTrackingTokensCommandTest extends TestCase
{
    protected function createContainer(): ContainerInterface
    {
        $container = new Container();
        
        $container->set(TokenRepositoryInterface::class, static function () {
            return new TokenStorageRepository(
                storage: new InMemoryStorage([]),
                table: 'tokens',
                entityFactory: new TokenFactory(),
            );
        });
        
        $container->set(ClockInterface::class, new FrozenClock());
        
        return $container;
    }

    public function testPurgesTokensOlderThanTheDefault30Days()
    {
        $container = $this->createContainer();
        $container->set(ClockInterface::class, new FrozenClock());
        $repo = $container->get(TokenRepositoryInterface::class);
        
        $repo->create(['expires_at' => new FrozenClock()->modify('-31 days')->now()->getTimestamp()]);
        $repo->create(['expires_at' => new FrozenClock()->modify('-31 days')->now()->getTimestamp()]);
        $repo->create(['expires_at' => new FrozenClock()->modify('-30 days')->now()->getTimestamp()]);
        $repo->create(['expires_at' => new FrozenClock()->modify('-31 days')->now()->getTimestamp()]);
        
        new TestCommand(command: PurgeTrackingTokensCommand::class)
            ->expectsOutput('3 tracking tokens that were expired longer than 30 days ago have been deleted successfully.')
            ->expectsExitCode(0)
            ->execute($container);
    }
    
    public function testPurgesTokensWithSpecificDays()
    {
        $container = $this->createContainer();
        $container->set(ClockInterface::class, new FrozenClock());
        $repo = $container->get(TokenRepositoryInterface::class);
        
        $repo->create(['expires_at' => new FrozenClock()->modify('-11 days')->now()->getTimestamp()]);
        $repo->create(['expires_at' => new FrozenClock()->modify('-11 days')->now()->getTimestamp()]);
        $repo->create(['expires_at' => new FrozenClock()->modify('-10 days')->now()->getTimestamp()]);
        
        new TestCommand(command: PurgeTrackingTokensCommand::class, input: ['--days' => '10'])
            ->expectsOutput('2 tracking tokens that were expired longer than 10 days ago have been deleted successfully.')
            ->expectsExitCode(0)
            ->execute($container);
    }
    
    public function testNoTokensArePurged()
    {
        $container = $this->createContainer();
        
        (new TestCommand(command: PurgeTrackingTokensCommand::class))
            ->expectsOutput('0 tracking tokens that were expired longer than 30 days ago have been deleted successfully.')
            ->expectsExitCode(0)
            ->execute($container);
    }
}