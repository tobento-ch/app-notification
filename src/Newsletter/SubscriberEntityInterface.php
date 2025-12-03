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

use Tobento\Service\Notifier\RecipientInterface;

interface SubscriberEntityInterface extends RecipientInterface
{
    /**
     * Returns the id.
     *
     * @return int
     */
    public function id(): int;
    
    /**
     * Returns the user id.
     *
     * @return int
     */
    public function userId(): int;
    
    /**
     * Returns whether an attribute exists or not.
     *
     * @param string $name
     * @return bool
     */
    public function has(string $name): bool;
    
    /**
     * Returns an attribute value by name.
     *
     * @param string $name
     * @param mixed $default
     * @return mixed
     */
    public function get(string $name, mixed $default = null): mixed;
    
    /**
     * Object to array.
     *
     * @return array
     */
    public function toArray(): array;
}