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

use IteratorAggregate;
use Tobento\App\Notification\Exception\NotificationTypeNotFoundException;

/**
 * @extends IteratorAggregate<string, NotificationTypeInterface>
 */
interface NotificationTypesInterface extends IteratorAggregate
{
    /**
     * Adds a resource type.
     *
     * @param NotificationTypeInterface $type
     * @return static $this
     */
    public function add(NotificationTypeInterface $type): static;
    
    /**
     * Returns true if type exists, otherwise false.
     *
     * @param string $type
     * @return bool
     */
    public function has(string $type): bool;
    
    /**
     * Returns the resource type.
     *
     * @param string $type
     * @return NotificationTypeInterface
     * @throws NotificationTypeNotFoundException
     */
    public function get(string $type): NotificationTypeInterface;
    
    /**
     * Returns all types.
     *
     * @return array<string, NotificationTypeInterface>
     */
    public function all(): array;

    /**
     * Returns all names.
     *
     * @return array<int, string>
     */
    public function names(): array;
    
    /**
     * Returns all titles keyed by name.
     *
     * @return array<string, string>
     */
    public function titles(): array;
    
    /**
     * Returns all descriptions keyed by title.
     *
     * @return array<string, string>
     */
    public function descriptions(): array;
    
    /**
     * Returns all supported app ids.
     *
     * @return array<string, string>
     */
    public function supportedAppIds(): array;
}