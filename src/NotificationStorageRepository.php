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
 
namespace Tobento\App\Notification;

use Tobento\Service\Repository\Storage\Column\ColumnsInterface;
use Tobento\Service\Repository\Storage\Column\ColumnInterface;
use Tobento\Service\Repository\Storage\Column;
use Tobento\Service\Repository\Storage\StorageEntityFactoryInterface;
use Tobento\Service\Repository\Storage\StorageRepository;
use Throwable;

class NotificationStorageRepository extends StorageRepository implements NotificationRepositoryInterface
{
    /**
     * Returns the configured columns.
     *
     * @return iterable<ColumnInterface>|ColumnsInterface
     */
    protected function configureColumns(): iterable|ColumnsInterface
    {
        return [
            new Column\Id(),
            new Column\Text('status')->type(length: 100),
            new Column\Text('type'),
            new Column\Text('name'),
            new Column\Text('app_id'),
            new Column\Text('replaces_notification'),
            new Column\Json('notify_via'),
            new Column\Json('options'),
            new Column\Json('data'),
            new Column\Json('meta'),
            new Column\Datetime(name: 'created_at', type: 'timestamp')->autoCreate(),
        ];
    }
}