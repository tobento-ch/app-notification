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

use ArrayIterator;
use Psr\Container\ContainerInterface;
use Tobento\Service\Autowire\Autowire;
use Traversable;

class Placeholders implements PlaceholdersInterface
{
    /**
     * @var array<array-key, PlaceholderInterface>
     */
    protected array $placeholders = [];
    
    /**
     * Create a new Placeholders instance.
     *
     * @param PlaceholderInterface ...$placeholder
     */
    public function __construct(
        PlaceholderInterface ...$placeholder,
    ) {
        $this->placeholders = $placeholder;
    }
    
    /**
     * Returns a new instance with the placeholders sorted.
     *
     * @param null|callable $callback If null, it sorts by key.
     * @return static
     */
    public function sort(null|callable $callback = null): static
    {
        if (is_null($callback)) {
            $callback = fn(PlaceholderInterface $a, PlaceholderInterface $b): int
                => $a->key() <=> $b->key();
        }
        
        $new = clone $this;
        uasort($new->placeholders, $callback);
        return $new;
    }

    /**
     * Returns a new instance with the (in)active placeholders only.
     *
     * @param ContainerInterface $container
     * @param bool $active
     * @return static
     */
    public function active(ContainerInterface $container, bool $active = true): static
    {
        $autowire = new Autowire($container);
        
        $callback = static function(PlaceholderInterface $placeholder) use ($autowire, $active): bool {
            $placeholderActive = $placeholder->active();

            if (is_callable($placeholderActive)) {
                $placeholderActive = $autowire->call($placeholderActive);
            }

            return $placeholderActive === $active;
        };
        
        $new = clone $this;
        $new->placeholders = array_filter($this->placeholders, $callback);
        return $new;
    }
    
    /**
     * Returns all placeholders.
     *
     * @return array<array-key, PlaceholderInterface>
     */
    public function all(): array
    {
        return $this->placeholders;
    }
    
    /**
     * Returns the number of placeholders.
     *
     * @return int
     */
    public function count(): int
    {
        return count($this->all());
    }
    
    /**
     * Get iterator.
     *
     * @return Traversable<array-key, PlaceholderInterface>
     */
    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->all());
    }
}