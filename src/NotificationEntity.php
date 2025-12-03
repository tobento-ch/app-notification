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

use Tobento\Service\Collection\Collection;

class NotificationEntity implements NotificationEntityInterface
{
    /**
     * @var Collection
     */
    protected Collection $attributes;
    
    /**
     * Create a new NotificationEntity instance.
     *
     * @param array $attributes
     */
    public function __construct(
        array $attributes = [],
    ) {
        $this->attributes = new Collection($attributes);
    }

    /**
     * Returns the id.
     *
     * @return int
     */
    public function id(): int
    {
        return (int)$this->get('id');
    }

    /**
     * Returns the app id.
     *
     * @return string
     */
    public function appId(): string
    {
        return $this->get('app_id', '');
    }
    
    /**
     * Returns the name.
     *
     * @return string
     */
    public function name(): string
    {
        return $this->get('name', '');
    }
    
    /**
     * Returns the type.
     *
     * @return string
     */
    public function type(): string
    {
        return $this->get('type', '');
    }

    /**
     * Returns the notification name which to replace or null none.
     *
     * @return null|string
     */
    public function replacesNotification(): null|string
    {
        $notifcation = $this->get('replaces_notification', '');
        
        return $notifcation === '' ? null : $notifcation; 
    }
    
    /**
     * Returns the channels the recipient gets notified.
     *
     * @return array<int, string> E.g. ['mail', 'sms']
     */
    public function notifyVia(): array
    {
        return $this->get('notify_via', []);
    }

    /**
     * Returns whether an attribute exists or not.
     *
     * @param string $name
     * @return bool
     */
    public function has(string $name): bool
    {
        return $this->attributes->has($name);
    }
    
    /**
     * Returns an attribute value by name.
     *
     * @param string $name
     * @param mixed $default
     * @return mixed
     */
    public function get(string $name, mixed $default = null): mixed
    {
        return $this->attributes->get($name, $default);
    }
    
    /**
     * Object to array.
     *
     * @return array
     */
    public function toArray(): array
    {
        return $this->attributes->toArray();
    }
}