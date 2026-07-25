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

use ArrayIterator;
use Tobento\App\Notification\Exception\NotificationTypeNotFoundException;
use Tobento\App\Notification\Type\AbstractCustomNotification;
use Traversable;

class NotificationTypes implements NotificationTypesInterface
{
    /**
     * @var array<string, NotificationTypeInterface>
     */
    protected array $types = [];
    
    /**
     * Create a new NotificationTypes instance.
     *
     * @param NotificationTypeInterface ...$types
     */
    public function __construct(
        NotificationTypeInterface ...$types,
    ) {
        foreach($types as $type) {
            $this->add($type);
        }
    }
    
    /**
     * Adds a resource type.
     *
     * @param NotificationTypeInterface $type
     * @return static $this
     */
    public function add(NotificationTypeInterface $type): static
    {
        $this->types[$type->name()] = $type;
        return $this;
    }
    
    /**
     * Returns true if type exists, otherwise false.
     *
     * @param string $type
     * @return bool
     */
    public function has(string $type): bool
    {
        return isset($this->types[$type]);
    }
    
    /**
     * Returns the resource type.
     *
     * @param string $type
     * @return NotificationTypeInterface
     * @throws NotificationTypeNotFoundException
     */
    public function get(string $type): NotificationTypeInterface
    {
        if (! $this->has($type)) {
            throw new NotificationTypeNotFoundException(type: $type);
        }
        
        return $this->types[$type];
    }
    
    /**
     * Returns all types.
     *
     * @return array<string, NotificationTypeInterface>
     */
    public function all(): array
    {
        return $this->types;
    }

    /**
     * Returns all names.
     *
     * @return array<int, string>
     */
    public function names(): array
    {
        return array_keys($this->all());
    }
    
    /**
     * Returns all titles keyed by name.
     *
     * @return array<string, string>
     */
    public function titles(): array
    {
        $titles = [];
        
        foreach($this->all() as $type) {
            $titles[$type->name()] = $type->title();
        }
        
        return $titles;
    }
    
    /**
     * Returns all descriptions keyed by title.
     *
     * @return array<string, string>
     */
    public function descriptions(): array
    {
        $descriptions = [];
        
        foreach($this->all() as $type) {
            $descriptions[$type->title()] = $type->description();
        }
        
        return $descriptions;
    }
    
    /**
     * Returns all supported app ids.
     *
     * @return array<string, string>
     */
    public function supportedAppIds(): array
    {
        $ids = [];
        
        foreach($this->all() as $type) {
            if ($type instanceof AbstractCustomNotification) {
                $ids = array_merge($ids, $type->supportedAppIds());
            }
        }
        
        return array_unique($ids);
    }
    
    /**
     * Get iterator.
     *
     * @return Traversable<string, NotificationTypeInterface>
     */
    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->all());
    }
}