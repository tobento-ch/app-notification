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

namespace Tobento\App\Notification\Tracking;

use Tobento\Service\Collection\Collection;
use Tobento\Service\Database\PdoDatabase;
use Tobento\Service\Repository\Storage\Column\ColumnInterface;
use Tobento\Service\Repository\Storage\Column\ColumnsInterface;
use Tobento\Service\Repository\Storage\Column;
use Tobento\Service\Repository\Storage\EntityFactory;
use Tobento\Service\Repository\Storage\StorageEntityFactoryInterface;
use Tobento\Service\Repository\Storage\StorageRepository;
use Tobento\Service\Storage\PdoAwareInterface;
use Tobento\Service\Storage\StorageInterface;
use Tobento\Service\Support\Arrayable;

class EventStorageRepository extends StorageRepository implements EventRepositoryInterface
{
    /**
     * Create a new instance.
     *
     * @param StorageInterface $storage
     * @param string $table
     * @param ClickRepositoryInterface $clickRepository
     * @param null|iterable<ColumnInterface>|ColumnsInterface $columns
     * @param null|StorageEntityFactoryInterface $entityFactory
     */
    public function __construct(
        protected StorageInterface $storage,
        protected string $table,
        protected ClickRepositoryInterface $clickRepository,
        null|iterable|ColumnsInterface $columns = null,
        null|StorageEntityFactoryInterface $entityFactory = null,
    ) {
        $this->columns = $this->processColumns($columns);
        $this->entityFactory = $entityFactory ?: new EntityFactory();
        $this->entityFactory->setColumns($this->columns);
    }
    
    /**
     * Returns the configured columns.
     *
     * @return iterable<ColumnInterface>|ColumnsInterface
     */
    protected function configureColumns(): iterable|ColumnsInterface
    {
        return [
            new Column\Id(name: 'id', type: 'bigPrimary'),
            new Column\Text('name'),
            new Column\Integer(name: 'click_id'),
            new Column\Integer(name: 'notification_id'),
            new Column\Text(name: 'channel'),
            new Column\Text(name: 'recipient_id')->type(length: 21),
            new Column\Text(name: 'recipient_type'),
            new Column\Text('locale', type: 'char')->type(length: 5),
            new Column\Text('clicked_uri'),
            new Column\Json('meta'),
            new Column\Datetime(name: 'created_at', type: 'timestamp')->autoCreate(),
        ];
    }
    
    /**
     * Create an event from the specified parameters.
     *
     * @param int|string $clickId
     * @param string $name
     * @param array<string, mixed> $meta
     * @return null|object The created entity or null.
     */
    public function createFromClickId(int|string $clickId, string $name, array $meta = []): null|object
    {
        $entity = $this->clickRepository->findById($clickId);
        
        if (is_null($entity) && !$entity instanceof Arrayable) {
            return null;
        }
        
        $data = new Collection($entity->toArray());
        
        return $this->create([
            'click_id' => $clickId,
            'name' => $name,
            'notification_id' => $data->get('notification_id'),
            'channel' => $data->get('channel', ''),
            'recipient_id' => $data->get('recipient_id'),
            'recipient_type' => $data->get('recipient_type', ''),
            'locale' => $data->get('locale', 'en'),
            'clicked_uri' => $data->get('clicked_uri', ''),
            'meta' => $meta,
        ]);
    }

    /**
     * Returns the most tracked events for the specified parameters.
     *
     * @param int $notificationId
     * @param null|string $channel
     * @param int $limit
     * @return iterable<string, int> ['orders' => 100 (total)]
     * @psalm-suppress UndefinedInterfaceMethod
     */
    public function findMostTrackedEvents(int $notificationId, null|string $channel = null, int $limit = 10): iterable
    {
        if (! $this->storage() instanceof PdoAwareInterface) {
            return [];
        }
        
        $db = new PdoDatabase(pdo: $this->storage()->pdo(), name: 'name');
        
        // we use order by 1 as sqlite does not support order by total like mysql does.
        
        if ($channel) {
            $items = $db->execute(
                statement: sprintf('
                    select count(name) as total, name
                    from %s
                    where notification_id = ? and channel = ?
                    group by name
                    order by 1 desc
                    limit %d
                ', $this->table(), $limit),
                bindings: [$notificationId, $channel]
            )->fetchAll();
        } else {
            $items = $db->execute(
                statement: sprintf('
                    select count(name) as total, name
                    from %s
                    where notification_id = ?
                    group by name
                    order by 1 desc
                    limit %d
                ', $this->table(), $limit),
                bindings: [$notificationId]
            )->fetchAll();            
        }
        
        foreach($items as $item) {
            yield $item['name'] => $item['total'];
        }
    }
}