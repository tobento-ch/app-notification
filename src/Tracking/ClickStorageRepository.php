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
use Tobento\Service\Repository\Storage\StorageRepository;
use Tobento\Service\Storage\PdoAwareInterface;

class ClickStorageRepository extends StorageRepository implements ClickRepositoryInterface
{
    /**
     * Returns the configured columns.
     *
     * @return iterable<ColumnInterface>|ColumnsInterface
     */
    protected function configureColumns(): iterable|ColumnsInterface
    {
        return [
            new Column\Id(name: 'id', type: 'bigPrimary'),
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
     * Create a click entity from the given token.
     *
     * @param TokenInterface $token
     * @return object The created entity.
     */
    public function createFromToken(TokenInterface $token): object
    {
        $data = new Collection($token->payload());
        
        return $this->create([
            'notification_id' => $data->get('notification_id'),
            'channel' => $data->get('channel', ''),
            'recipient_id' => $data->get('recipient_id'),
            'recipient_type' => $data->get('recipient_type', ''),
            'locale' => $data->get('locale', 'en'),
            'clicked_uri' => $data->get('target_uri', ''),
        ]);
    }
    
    /**
     * Returns the most found links for the specified parameters.
     *
     * @param int $notificationId
     * @param null|string $channel
     * @param int $limit
     * @return iterable<string, int> ['link' => 100 (total)]
     * @psalm-suppress UndefinedInterfaceMethod
     */
    public function findMostClickedLinks(int $notificationId, null|string $channel = null, int $limit = 10): iterable
    {
        if (! $this->storage() instanceof PdoAwareInterface) {
            return [];
        }
        
        $db = new PdoDatabase(pdo: $this->storage()->pdo(), name: 'name');
        
        // we use order by 1 as sqlite does not support order by total like mysql does.
        
        if ($channel) {
            $items = $db->execute(
                statement: sprintf('
                    select count(clicked_uri) as total, clicked_uri
                    from %s
                    where notification_id = ? and channel = ?
                    group by clicked_uri
                    order by 1 desc
                    limit %d
                ', $this->table(), $limit),
                bindings: [$notificationId, $channel]
            )->fetchAll();
        } else {
            $items = $db->execute(
                statement: sprintf('
                    select count(clicked_uri) as total, clicked_uri
                    from %s
                    where notification_id = ?
                    group by clicked_uri
                    order by 1 desc
                    limit %d
                ', $this->table(), $limit),
                bindings: [$notificationId]
            )->fetchAll();            
        }
        
        foreach($items as $item) {
            yield $item['clicked_uri'] => $item['total'];
        }
    }

    /**
     * Returns the recipient count who clicked for the specified notification grouped by channels.
     *
     * @param int $notificationId
     * @return iterable
     */
    public function countRecipientsClickedByChannels(int $notificationId): iterable
    {
        if (! $this->storage()->supportsRawStatements()) {
            return [];
        }
        
        $items = $this->query()
            ->selectRaw('count(distinct recipient_id) as total, channel')
            ->where('notification_id', '=', $notificationId)
            ->groupBy('channel')
            ->get();
                
        foreach($items as $item) {
            yield $item['channel'] => $item['total'];
        }
    }
}