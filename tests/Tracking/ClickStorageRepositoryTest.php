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
use Tobento\App\Notification\Tracking\Token;
use Tobento\Service\Database\PdoDatabase;
use Tobento\Service\Database\Processor\PdoSqliteProcessor;
use Tobento\Service\Database\Storage\StorageDatabase;
use Tobento\Service\Database\Storage\StorageDatabaseProcessor;
use Tobento\Service\Database\Schema\Table;
use Tobento\Service\Iterable\Iter;
use Tobento\Service\Repository\Storage\Database\SchemaTableFactory;
use Tobento\Service\Storage\PdoSqliteStorage;

class ClickStorageRepositoryTest extends TestCase
{
    protected null|ClickStorageRepository $repository = null;
    
    public function setUp(): void
    {
        $pdo = new PDO(
            dsn: 'sqlite::memory:',
            options: [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_EMULATE_PREPARES => false,
            ],
        );
        
        $this->repository = new ClickStorageRepository(
            storage: new PdoSqliteStorage($pdo),
            table: 'clicks',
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
    
    public function testCreateFromTokenMethod()
    {
        $entity = $this->repository->createFromToken(new Token(
            id: 'ID',
            payload: [
                'notification_id' => 2,
                'channel' => 'mail',
                'recipient_id' => '12',
                'recipient_type' => 'type',
                'locale' => 'de',
                'target_uri' => 'uri',
            ],
            issuedAt: new DateTimeImmutable(),
            expiresAt: new DateTimeImmutable(),
        ));
        
        $this->assertSame(1, $entity->get('id'));
        $this->assertSame(2, $entity->get('notification_id'));
        $this->assertSame('mail', $entity->get('channel'));
        $this->assertSame('12', $entity->get('recipient_id'));
        $this->assertSame('type', $entity->get('recipient_type'));
        $this->assertSame('de', $entity->get('locale'));
        $this->assertSame('uri', $entity->get('clicked_uri'));
    }
    
    public function testFindMostClickedLinksMethod()
    {
        $repo = $this->repository;
        
        $links = $repo->findMostClickedLinks(notificationId: 1);
        
        $this->assertSame([], Iter::toArray(iterable: $links));
        
        $links = $repo->findMostClickedLinks(notificationId: 1);
        
        $repo->create(['notification_id' => 1, 'clicked_uri' => 'foo', 'channel' => 'mail']);
        $repo->create(['notification_id' => 1, 'clicked_uri' => 'foo', 'channel' => 'sms']);
        $repo->create(['notification_id' => 1, 'clicked_uri' => 'bar', 'channel' => 'mail']);
        $repo->create(['notification_id' => 2, 'clicked_uri' => 'bar', 'channel' => 'mail']);
        
        $this->assertSame(['foo' => 2, 'bar' => 1], Iter::toArray(iterable: $links));
        
        $links = $repo->findMostClickedLinks(notificationId: 1, channel: 'sms');
        
        $this->assertSame(['foo' => 1], Iter::toArray(iterable: $links));
        
        $links = $repo->findMostClickedLinks(notificationId: 1, limit: 1);
        
        $this->assertSame(['foo' => 2], Iter::toArray(iterable: $links));
    }
    
    public function testCountRecipientsClickedByChannelsMethod()
    {
        $repo = $this->repository;
        
        $channels = $repo->countRecipientsClickedByChannels(notificationId: 1);
        
        $this->assertSame([], Iter::toArray(iterable: $channels));
        
        $channels = $repo->countRecipientsClickedByChannels(notificationId: 1);
        
        $repo->create(['notification_id' => 1, 'recipient_id' => 2, 'clicked_uri' => 'foo', 'channel' => 'mail']);
        $repo->create(['notification_id' => 1, 'recipient_id' => 2, 'clicked_uri' => 'foo', 'channel' => 'sms']);
        $repo->create(['notification_id' => 1, 'recipient_id' => 1, 'clicked_uri' => 'bar', 'channel' => 'mail']);
        $repo->create(['notification_id' => 2, 'recipient_id' => 1, 'clicked_uri' => 'bar', 'channel' => 'mail']);
        
        $this->assertSame(['mail' => 2, 'sms' => 1], Iter::toArray(iterable: $channels));
    }
}