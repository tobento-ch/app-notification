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

use Tobento\Service\Repository\RepositoryInterface;

interface EventRepositoryInterface extends RepositoryInterface
{
    /**
     * Create an event from the specified parameters.
     *
     * @param int|string $clickId
     * @param string $name
     * @param array<string, mixed> $meta
     * @return null|object The created entity or null.
     */
    public function createFromClickId(int|string $clickId, string $name, array $meta = []): null|object;
    
    /**
     * Returns the most tracked events for the specified parameters.
     *
     * @param int $notificationId
     * @param null|string $channel
     * @param int $limit
     * @return iterable<string, int> ['orders' => 100 (total)]
     */
    public function findMostTrackedEvents(int $notificationId, null|string $channel = null, int $limit = 10): iterable;
}