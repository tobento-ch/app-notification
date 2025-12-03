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

interface ClickRepositoryInterface extends RepositoryInterface
{
    /**
     * Create a click from the given token.
     *
     * @param TokenInterface $token
     * @return object The created entity.
     */
    public function createFromToken(TokenInterface $token): object;
    
    /**
     * Returns the most found links for the specified parameters.
     *
     * @param int $notificationId
     * @param null|string $channel
     * @param int $limit
     * @return iterable<string, int> ['link' => 100 (total)]
     */
    public function findMostClickedLinks(int $notificationId, null|string $channel = null, int $limit = 10): iterable;
    
    /**
     * Returns the recipient count who clicked for the specified notification grouped by channels.
     *
     * @param int $notificationId
     * @return iterable
     */
    public function countRecipientsClickedByChannels(int $notificationId): iterable;
}