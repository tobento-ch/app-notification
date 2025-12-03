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

use Tobento\Service\Repository\Storage\EntityFactory;

class NotificationEntityFactory extends EntityFactory
{
    /**
     * Create an entity from array.
     *
     * @param array $attributes
     * @return NotificationEntityInterface
     * @throws \Throwable If cannot create entity
     */
    public function createEntityFromArray(array $attributes): NotificationEntityInterface
    {
        // Process the columns reading:
        $attributes = $this->columns->processReading($attributes);

        return new NotificationEntity($attributes);
    }
}