<?php

/**
 * TOBENTO
 *
 * @copyright    Tobias Strub, TOBENTO
 * @license     MIT License, see LICENSE file distributed with this source code.
 * @author      Tobias Strub
 * @link        https://www.tobento.ch
 */

declare(strict_types=1);

namespace Tobento\App\Notification\Test\Tracking;

use DateTimeImmutable;
use PDO;
use PHPUnit\Framework\TestCase;
use Tobento\App\Notification\Tracking\ClickStorageRepository;
use Tobento\App\Notification\Tracking\EventStorageRepository;
use Tobento\Service\Database\PdoDatabase;
use Tobento\Service\Database\Processor\PdoSqliteProcessor;
use Tobento\Service\Database\Storage\StorageDatabase;
use Tobento\Service\Database\Storage\StorageDatabaseProcessor;
use Tobento\Service\Database\Schema\Table;
use Tobento\Service\Iterable\Iter;
use Tobento\Service\Repository\Storage\Database\SchemaTableFactory;
use Tobento\Service\Storage\InMemoryStorage;
use Tobento\Service\Storage\PdoSqliteStorage;

class EventStorageRepositoryTest extends TestCase
{
    protected null|EventStorageRepository $repository = null;
    
    public function setUp(): void
    {
        $pdo = new PDO(
            dsn: 'sqlite::memory:',
            options: [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_EMULATE_PREPARES => false,
            ],
        );
        
        $this->repository = new EventStorageRepository(
            storage: new PdoSqliteStorage($pdo),
            table: 'events',
            clickRepository: new ClickStorageRepository(
                storage: new InMemoryStorage([
                    'clicks' => [
                        1 => ['id' => 1, 'notification_id' => 2, 'recipient_id' => '3', 'clicked_uri' => 'bar', 'channel' => 'mail'],
                    ],
                ]),
                table: 'clicks',
            ),
        );
        
        new StorageDatabaseProcessor()->process(
            table: new SchemaTableFactory()->createTableFromColumns(
                tableName: $this->repository->table(),
                columns: $this->repository->columns(),
            ),
            database: new StorageDatabase($this->repository->storage()),
        );
    }

    public function tearDown(): void
    {
        if (is_null($this->repository)) {
            return;
        }
        
        $table = new SchemaTableFactory()->createTableFromColumns(
            tableName: $this->repository->table(),
            columns: $this->repository->columns(),
        );
        
        $table->dropTable();
        
        new PdoSqliteProcessor()->process(
            table: $table,
            database: new PdoDatabase(pdo: $this->repository->storage()->pdo(), name: 'name'),
        );
    }

    public function testCreateFromClickIdMethod()
    {
        $repo = $this->repository;
        
        $event = $repo->createFromClickId(clickId: 1, name: 'foo', meta: [
            'order_id' => 1,
        ]);
        
        $this->assertSame('foo', $event->get('name'));
        $this->assertSame(1, $event->get('click_id'));
        $this->assertSame(2, $event->get('notification_id'));
        $this->assertSame('mail', $event->get('channel'));
        $this->assertSame('3', $event->get('recipient_id'));
        $this->assertSame('', $event->get('recipient_type'));
        $this->assertSame('en', $event->get('locale'));
        $this->assertSame('bar', $event->get('clicked_uri'));
        $this->assertSame(['order_id' => 1], $event->get('meta'));
    }
    
    public function testCreateFromClickIdMethodReturnsNullIfClickIdNotExists()
    {
        $repo = $this->repository;
        
        $event = $repo->createFromClickId(clickId: 55, name: 'foo', meta: [
            'order_id' => 1,
        ]);
        
        $this->assertSame(null, $event);
    }
    
    public function testFindMostTrackedEventsMethod()
    {
        $repo = $this->repository;
        
        $events = $repo->findMostTrackedEvents(notificationId: 1);
        
        $this->assertSame([], Iter::toArray(iterable: $events));
        
        $events = $repo->findMostTrackedEvents(notificationId: 1);
        
        $repo->create(['notification_id' => 1, 'name' => 'foo', 'channel' => 'mail']);
        $repo->create(['notification_id' => 1, 'name' => 'foo', 'channel' => 'sms']);
        $repo->create(['notification_id' => 1, 'name' => 'bar', 'channel' => 'mail']);
        $repo->create(['notification_id' => 2, 'name' => 'bar', 'channel' => 'mail']);
        
        $this->assertSame(['foo' => 2, 'bar' => 1], Iter::toArray(iterable: $events));
        
        $events = $repo->findMostTrackedEvents(notificationId: 1, channel: 'sms');
        
        $this->assertSame(['foo' => 1], Iter::toArray(iterable: $events));
        
        $events = $repo->findMostTrackedEvents(notificationId: 1, limit: 1);
        
        $this->assertSame(['foo' => 2], Iter::toArray(iterable: $events));
    }
}