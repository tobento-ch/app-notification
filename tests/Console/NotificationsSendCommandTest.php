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
use Tobento\App\Notification\Channel;
use Tobento\App\Notification\Console\NotificationsSendCommand;
use Tobento\App\Notification\Newsletter;
use Tobento\App\Notification\NotificationEntityFactory;
use Tobento\App\Notification\NotificationRepositoryInterface;
use Tobento\App\Notification\NotificationStorageRepository;
use Tobento\App\Notification\NotificationTypes;
use Tobento\App\Notification\NotificationTypesInterface;
use Tobento\App\Notification\Type;
use Tobento\App\Seeding\FactoryInterface;
use Tobento\App\Seeding\Repository\RepositoryFactory;
use Tobento\Service\Console\Test\TestCommand;
use Tobento\Service\Container\Container;
use Tobento\Service\HelperFunction\Functions;
use Tobento\Service\Notifier;
use Tobento\Service\Notifier\NotifierInterface;
use Tobento\Service\Storage\InMemoryStorage;
use Tobento\Service\Seeder;
use Tobento\Service\Seeder\SeedInterface;

class NotificationsSendCommandTest extends TestCase
{
    protected function createContainer(): ContainerInterface
    {
        $container = new Container();
        
        $container->set(
            NotificationTypesInterface::class,
            static function(Channel\ChannelsInterface $channels): NotificationTypesInterface {
                return new NotificationTypes(
                    new \Tobento\App\Notification\Type\NewsletterNotification(
                        channels: $channels,
                    ),
                    new \Tobento\App\Notification\Type\ResetPasswordNotification(
                        channels: $channels,
                        supportedAppIds: ['root'],
                        allowedExecutions: ['send', 'queue', 'skip']
                    ),
                );
            }
        );
        
        $container->set(
            Channel\ChannelsInterface::class,
            static function(): Channel\ChannelsInterface {
                return new Channel\Channels(
                    new Channel\Mail(),
                    new Channel\Sms(),
                );
            }
        );
        
        $container->set(NotificationRepositoryInterface::class, static function () {
            return new NotificationStorageRepository(
                storage: new InMemoryStorage([]),
                table: 'notifications',
                entityFactory: new NotificationEntityFactory(),
            );
        });
        
        $container->set(Newsletter\SubscriberRepositoryInterface::class, static function(): Newsletter\SubscriberRepositoryInterface {
            return new Newsletter\SubscriberStorageRepository(
                storage: new InMemoryStorage([]),
                table: 'newsletter_subscribers',
                entityFactory: new Newsletter\SubscriberEntityFactory(),
            );
        });
        
        $container->set(NotifierInterface::class, static function () {
            return new Notifier\Notifier(channels: new Notifier\Channels(
                new Notifier\NullChannel(),
            ));
        });
        
        $container->set(SeedInterface::class, static function () {
            $seed = new Seeder\Seed(new Seeder\Resources());
            $seed->addSeeder('resource', new Seeder\ResourceSeeder($seed));
            $seed->addSeeder('user', new Seeder\UserSeeder($seed));
            return $seed;
        });
        
        $functions = new Functions();
        $functions->set(ContainerInterface::class, $container);
        
        return $container;
    }
    
    protected function getSubscriberSeedFactory(): FactoryInterface
    {
        return RepositoryFactory::new(
            repository: Newsletter\SubscriberRepositoryInterface::class,
            definition: static function (SeedInterface $seed): array {
                return [
                    'status' => 'active',
                    'salutation' => 'mr',
                    'firstname' => 'Joe',
                    'lastname' => 'Doe',
                    'email' => 'joe@example.com',
                    'locale' => 'en',
                ];
            }
        );
    }
    
    public function testNothingToSentIfEmptyNotifications()
    {
        new TestCommand(
            command: NotificationsSendCommand::class,
        )
        ->expectsOutput('No notification to send.')
        ->expectsExitCode(0)
        ->execute($this->createContainer());
    }
    
    public function testTypeNotFound()
    {
        $container = $this->createContainer();
        $repo = $container->get(NotificationRepositoryInterface::class);
        
        $repo->create(['name' => 'Newsletter', 'status' => 'active', 'type' => 'unknown']);

        new TestCommand(
            command: NotificationsSendCommand::class,
        )
        ->expectsOutput('Notification type unknown not found.')
        ->expectsExitCode(0)
        ->execute($container);
    }
    
    public function testCannotSendNotificationWithoutRecipient()
    {
        $container = $this->createContainer();
        $repo = $container->get(NotificationRepositoryInterface::class);
        
        $repo->create(['name' => 'Newsletter', 'status' => 'active', 'type' => 'reset.password']);

        new TestCommand(
            command: NotificationsSendCommand::class,
        )
        ->expectsOutput('Notification type reset.password does not support sending notification.')
        ->expectsExitCode(0)
        ->execute($container);
    }
    
    public function testSendsOnlyWithDefinedStatus()
    {
        $container = $this->createContainer();
        $repo = $container->get(NotificationRepositoryInterface::class);
        
        $repo->create(['name' => 'Newsletter', 'status' => 'inactive', 'type' => 'newsletter']);
        $repo->create(['name' => 'Unknown', 'status' => 'active', 'type' => 'unknown']);
        
        $this->getSubscriberSeedFactory()->times(1)->create();
        
        new TestCommand(
            command: NotificationsSendCommand::class,
            input: ['--status' => 'inactive'],
        )
        ->expectsOutput('1 recipients has been sent the "Newsletter" notification successfully.')
        ->doesntExpectOutput('Notification type unknown not found.')
        ->expectsExitCode(0)
        ->execute($container);
    }
    
    public function testSendsOnlyWithDefinedTypes()
    {
        $container = $this->createContainer();
        $repo = $container->get(NotificationRepositoryInterface::class);
        
        $repo->create(['name' => 'Newsletter', 'status' => 'active', 'type' => 'newsletter']);
        $repo->create(['name' => 'Unknown', 'status' => 'active', 'type' => 'unknown']);
        
        $this->getSubscriberSeedFactory()->times(1)->create();
        
        new TestCommand(
            command: NotificationsSendCommand::class,
            input: ['--type' => ['newsletter']],
        )
        ->expectsOutput('1 recipients has been sent the "Newsletter" notification successfully.')
        ->doesntExpectOutput('Notification type unknown not found.')
        ->expectsExitCode(0)
        ->execute($container);
    }
    
    public function testSendsNotification()
    {
        $container = $this->createContainer();
        $repo = $container->get(NotificationRepositoryInterface::class);
        
        $repo->create(['name' => 'Newsletter', 'status' => 'active', 'type' => 'newsletter']);
        
        $this->getSubscriberSeedFactory()->times(1)->create();
        
        new TestCommand(
            command: NotificationsSendCommand::class,
        )
        ->expectsOutput('1 recipients has been sent the "Newsletter" notification successfully.')
        ->expectsExitCode(0)
        ->execute($container);
    }
    
    public function testSendsNotificationUsingQueue()
    {
        $container = $this->createContainer();
        $repo = $container->get(NotificationRepositoryInterface::class);
        
        $repo->create(['name' => 'Newsletter', 'status' => 'active', 'type' => 'newsletter']);
        
        $this->getSubscriberSeedFactory()->times(1)->create();
        
        new TestCommand(
            command: NotificationsSendCommand::class,
            input: ['--queue' => 'file'],
        )
        ->expectsOutput('The "Newsletter" notification has been queued for 1 recipients.')
        ->expectsExitCode(0)
        ->execute($container);
    }
    
    public function testSendsNotificationUsingInterval()
    {
        $container = $this->createContainer();
        $repo = $container->get(NotificationRepositoryInterface::class);
        
        $repo->create(['name' => 'Newsletter', 'status' => 'active', 'type' => 'newsletter']);
        
        $this->getSubscriberSeedFactory()->times(7)->create();
        
        // 1. run:
        new TestCommand(
            command: NotificationsSendCommand::class,
            input: ['--interval' => '3'],
        )
        ->expectsOutput('3 recipients has been sent the "Newsletter" notification successfully.')
        ->expectsExitCode(0)
        ->execute($container);
        
        $entity = $repo->findById(id: 1);
        $this->assertSame(['total' => 7, 'offset' => 3, 'interval' => 3, 'sent' => 3], $entity->get('meta'));
        $this->assertSame('active', $entity->get('status'));
        
        // 2. run:
        new TestCommand(
            command: NotificationsSendCommand::class,
            input: ['--interval' => '3'],
        )
        ->expectsOutput('3 recipients has been sent the "Newsletter" notification successfully.')
        ->expectsExitCode(0)
        ->execute($container);
        
        $entity = $repo->findById(id: 1);
        $this->assertSame(['total' => 7, 'offset' => 6, 'interval' => 3, 'sent' => 6], $entity->get('meta'));
        $this->assertSame('active', $entity->get('status'));
        
        // 3. run:
        new TestCommand(
            command: NotificationsSendCommand::class,
            input: ['--interval' => '3'],
        )
        ->expectsOutput('1 recipients has been sent the "Newsletter" notification successfully.')
        ->expectsExitCode(0)
        ->execute($container);
        
        $entity = $repo->findById(id: 1);
        $this->assertSame(['total' => 7, 'offset' => 0, 'interval' => 3, 'sent' => 7], $entity->get('meta'));
        $this->assertSame('sent', $entity->get('status'));
    }
}