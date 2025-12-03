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

interface NotificationEntityInterface
{
    /**
     * Returns the id.
     *
     * @return int
     */
    public function id(): int;

    /**
     * Returns the app id.
     *
     * @return string
     */
    public function appId(): string;
    
    /**
     * Returns the name.
     *
     * @return string
     */
    public function name(): string;
    
    /**
     * Returns the type.
     *
     * @return string
     */
    public function type(): string;
    
    /**
     * Returns the notification name which to replace or null none.
     *
     * @return null|string
     */
    public function replacesNotification(): null|string;    
    
    /**
     * Returns the channels the recipient gets notified.
     *
     * @return array<int, string> E.g. ['mail', 'sms']
     */
    public function notifyVia(): array;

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