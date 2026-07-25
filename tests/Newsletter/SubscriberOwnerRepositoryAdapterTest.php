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

namespace Tobento\App\Notification\Test\Newsletter;

use JsonSerializable;
use PHPUnit\Framework\TestCase;
use Tobento\App\Notification\Newsletter\SubscriberOwnerRepositoryAdapter;
use Tobento\App\Notification\Newsletter\SubscriberOwnerRepositoryInterface;
use Tobento\Service\Repository\ReadRepositoryInterface;
use Tobento\Service\Support\Arrayable;

class SubscriberOwnerRepositoryAdapterTest extends TestCase
{
    protected function createFakeRepo(mixed $result): ReadRepositoryInterface
    {
        return new class($result) implements ReadRepositoryInterface {
            public function __construct(private mixed $result) {}

            public function findById(int|string $id): ?object
            {
                return $this->result;
            }

            public function findByIds(int|string ...$ids): iterable
            {
                return [$this->result];
            }

            public function findOne(array $where = []): ?object
            {
                return $this->result;
            }

            public function findAll(array $where = [], array $orderBy = [], null|int|array $limit = null): iterable
            {
                return [$this->result];
            }

            public function findColumn(
                string $column,
                ?string $key = null,
                array $where = [],
                array $orderBy = [],
                null|int|array $limit = null
            ): array {
                return [];
            }

            public function count(array $where = []): int
            {
                return $this->result ? 1 : 0;
            }
        };
    }

    public function testImplementsInterface()
    {
        $repo = $this->createFakeRepo(null);

        $adapter = new SubscriberOwnerRepositoryAdapter(
            repository: $repo,
            userIdAttribute: 'id',
            userNameAttribute: 'username'
        );

        $this->assertInstanceOf(
            SubscriberOwnerRepositoryInterface::class,
            $adapter
        );
    }
    
    public function testReturnsNullIfOwnerNotFound()
    {
        $repo = $this->createFakeRepo(null);

        $adapter = new SubscriberOwnerRepositoryAdapter(
            repository: $repo,
            userIdAttribute: 'id',
            userNameAttribute: 'username'
        );

        $this->assertNull($adapter->findOwnerName(1));
    }

    public function testResolvesNameFromArrayable()
    {
        $owner = new class(['id' => 1, 'username' => 'Tom']) implements Arrayable {
            public function __construct(private array $data) {}
            public function toArray(): array { return $this->data; }
        };

        $repo = $this->createFakeRepo($owner);

        $adapter = new SubscriberOwnerRepositoryAdapter(
            repository: $repo,
            userIdAttribute: 'id',
            userNameAttribute: 'username'
        );

        $this->assertSame('Tom', $adapter->findOwnerName(1));
    }

    public function testResolvesNameFromJsonSerializable()
    {
        $owner = new class(['id' => 1, 'username' => 'Tom']) implements JsonSerializable {
            public function __construct(private array $data) {}
            public function jsonSerialize(): array { return $this->data; }
        };

        $repo = $this->createFakeRepo($owner);

        $adapter = new SubscriberOwnerRepositoryAdapter(
            repository: $repo,
            userIdAttribute: 'id',
            userNameAttribute: 'username'
        );

        $this->assertSame('Tom', $adapter->findOwnerName(1));
    }

    public function testReturnsNullIfNameAttributeMissing()
    {
        $owner = new class(['id' => 1]) implements Arrayable {
            public function __construct(private array $data) {}
            public function toArray(): array { return $this->data; }
        };

        $repo = $this->createFakeRepo($owner);

        $adapter = new SubscriberOwnerRepositoryAdapter(
            repository: $repo,
            userIdAttribute: 'id',
            userNameAttribute: 'username'
        );

        $this->assertNull($adapter->findOwnerName(1));
    }
}