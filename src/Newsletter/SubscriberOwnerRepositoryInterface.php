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
 
namespace Tobento\App\Notification\Newsletter;

/**
 * Resolves the displayable name of a subscriber's owner
 * based on the subscriber's user_id.
 */
interface SubscriberOwnerRepositoryInterface
{
    /**
     * Returns the owner's name for the given user_id.
     *
     * @param int|string $userId The identifier stored on the subscriber.
     * @return null|string The owner's name or null if no owner exists.
     */
    public function findOwnerName(int|string $userId): null|string;
}