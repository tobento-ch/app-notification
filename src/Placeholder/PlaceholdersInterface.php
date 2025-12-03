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
 
namespace Tobento\App\Notification\Placeholder;

use Countable;
use IteratorAggregate;
use Psr\Container\ContainerInterface;

/**
 * @extends IteratorAggregate<array-key, PlaceholderInterface>
 */
interface PlaceholdersInterface extends IteratorAggregate, Countable
{
    /**
     * Returns a new instance with the placeholders sorted.
     *
     * @param null|callable $callback If null, it sorts by key.
     * @return static
     */
    public function sort(null|callable $callback = null): static;

    /**
     * Returns a new instance with the (in)active placeholders only.
     *
     * @param ContainerInterface $container
     * @param bool $active
     * @return static
     */
    public function active(ContainerInterface $container, bool $active = true): static;
    
    /**
     * Returns all placeholders.
     *
     * @return array<array-key, PlaceholderInterface>
     */
    public function all(): array;
}