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

use Tobento\Service\Collection\Collection;
use Tobento\Service\Notifier\Address;
use Tobento\Service\Notifier\NotificationInterface;
use Tobento\Service\User\AddressFactory;
use Tobento\Service\User\AddressInterface;

class SubscriberEntity implements SubscriberEntityInterface
{
    /**
     * @var Collection
     */
    protected Collection $attributes;
    
    /**
     * Create a new SubscriberEntity instance.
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
     * Returns the user id.
     *
     * @return int
     */
    public function userId(): int
    {
        return (int)$this->get('user_id');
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
     * Returns the address for the specified channel or null if none.
     *
     * @param string $name The channel name.
     * @param NotificationInterface $notification
     * @return mixed
     */
    public function getAddressForChannel(string $name, NotificationInterface $notification): mixed
    {
        return match (true) {
            str_starts_with($name, 'mail') && $this->get('email', '') => new Address\Email(
                email: $this->get('email'),
            ),
            str_starts_with($name, 'sms') && $this->get('smartphone', '') => new Address\Phone(
                phone: $this->get('smartphone'),
            ),
            default => null,
        };
    }
    
    /**
     * Returns the channels the recipient wants to be notified.
     *
     * @param NotificationInterface $notification
     * @return array<int, string> ['mail', 'sms']
     */
    public function getChannels(NotificationInterface $notification): array
    {
        return [];
    }
    
    /**
     * Returns the recipient locale.
     *
     * @return string
     */
    public function getLocale(): string
    {
        return $this->get('locale', 'en');
    }
    
    /**
     * Returns the recipient id.
     *
     * @return null|int|string
     */
    public function getId(): null|int|string
    {
        return $this->id();
    }
    
    /**
     * Returns the recipient type.
     *
     * @return string
     */
    public function getType(): string
    {
        return static::class;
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

    /**
     * Create an address that represents the object.
     *
     * @return AddressInterface
     */
    public function toAddress(): AddressInterface
    {
        return (new AddressFactory())->createAddressFromArray($this->toArray());
    }
}