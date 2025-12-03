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

use ArrayIterator;
use Traversable;

class Topics implements TopicsInterface
{
    /**
     * Create a new instance.
     *
     * @param array<string, string> $topics
     */
    public function __construct(
        protected array $topics = [],
    ) {}
    
    /**
     * Adds a topic.
     *
     * @param string $name
     * @param string $title
     * @return static $this
     */
    public function add(string $name, string $title): static
    {
        $this->topics[$name] = $title;
        return $this;
    }
    
    /**
     * Returns true if topic exists, otherwise false.
     *
     * @param string $topic
     * @return bool
     */
    public function has(string $topic): bool
    {
        return isset($this->topics[$topic]);
    }
    
    /**
     * Returns the topic title if exists, otherwise null.
     *
     * @param string $topic
     * @return null|string
     */
    public function titleFor(string $topic): null|string
    {
        return $this->topics[$topic] ?? null;
    }
    
    /**
     * Returns a new instance with the added topic title if the topic exists.
     *
     * @param string $topic
     * @param string $title
     * @return static
     */
    public function withTitle(string $topic, string $title): static
    {
        $new = clone $this;
        
        if ($new->has($topic)) {
            $new->topics[$topic] = $title;
        }
        
        return $new;
    }
    
    /**
     * Returns all topics.
     *
     * @return array<string, string>
     */
    public function all(): array
    {
        return $this->topics;
    }

    /**
     * Returns the topic names.
     *
     * @return array<int, string>
     */
    public function names(): array
    {
        return array_keys($this->topics);
    }
    
    /**
     * Returns the topic titles.
     *
     * @return array<int, string>
     */
    public function titles(): array
    {
        return array_values($this->topics);
    }
    
    /**
     * Returns the topic titles as string.
     *
     * @param string $separator
     * @return string
     */
    public function titlesToString(string $separator = ', '): string
    {
        return implode($separator, $this->titles());
    }
    
    /**
     * Returns a new instance with with only the topics specified.
     *
     * @param array $topics
     * @return static
     */
    public function only(array $topics): static
    {
        return $this->filter(
            fn(string $topic): bool => in_array($topic, $topics)
        );
    }
    
    /**
     * Returns a new instance with the topics except those specified.
     *
     * @param array $topics
     * @return static
     */
    public function except(array $topics): static
    {
        return $this->filter(
            fn(string $topic): bool => !in_array($topic, $topics)
        );
    }
    
    /**
     * Returns a new instance with the topics mapped.
     *
     * @param callable $callback
     * @return static
     */
    public function map(callable $callback): static
    {
        $keys = array_keys($this->all());
        $titles = array_map($callback, $this->all(), $keys);
        
        $new = clone $this;
        $new->topics = array_combine($keys, $titles);
        return $new;
    }

    /**
     * Returns a new instance with the topics sorted by its name.
     *
     * @return static
     */
    public function sortByName(): static
    {
        $new = clone $this;
        ksort($new->topics);
        return $new;
    }
    
    /**
     * Returns a new instance with the topics sorted by its title.
     *
     * @return static
     */
    public function sortByTitle(): static
    {
        $new = clone $this;
        asort($new->topics);
        return $new;
    }
    
    /**
     * Returns the number of topics.
     *
     * @return int
     */
    public function count(): int
    {
        return count($this->topics);
    }
    
    /**
     * Returns the iterator. 
     *
     * @return Traversable<string, string>
     */
    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->topics);
    }
    
    /**
     * Returns a new instance with the filtered topics.
     *
     * @param callable $callback
     * @param int $mode
     * @return static
     */
    protected function filter(callable $callback, int $mode = ARRAY_FILTER_USE_KEY): static
    {
        $new = clone $this;
        $new->topics = array_filter($this->topics, $callback, $mode);
        return $new;
    }
}