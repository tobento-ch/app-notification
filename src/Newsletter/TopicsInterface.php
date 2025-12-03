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

use IteratorAggregate;
use Countable;

/**
 * The available topics.
 *
 * @extends IteratorAggregate<string, string>
 */
interface TopicsInterface extends Countable, IteratorAggregate
{
    /**
     * Adds a topic.
     *
     * @param string $name
     * @param string $title
     * @return static $this
     */
    public function add(string $name, string $title): static;
    
    /**
     * Returns true if topic exists, otherwise false.
     *
     * @param string $topic
     * @return bool
     */
    public function has(string $topic): bool;
    
    /**
     * Returns the topic title if exists, otherwise null.
     *
     * @param string $topic
     * @return null|string
     */
    public function titleFor(string $topic): null|string;
    
    /**
     * Returns a new instance with the added topic title if the topic exists.
     *
     * @param string $topic
     * @param string $title
     * @return static
     */
    public function withTitle(string $topic, string $title): static;
    
    /**
     * Returns all topics.
     *
     * @return array<string, string>
     */
    public function all(): array;

    /**
     * Returns the topic names.
     *
     * @return array<int, string>
     */
    public function names(): array;
    
    /**
     * Returns the topic titles.
     *
     * @return array<int, string>
     */
    public function titles(): array;
    
    /**
     * Returns the topic titles as string.
     *
     * @param string $separator
     * @return string
     */
    public function titlesToString(string $separator = ', '): string;
    
    /**
     * Returns a new instance with with only the topics specified.
     *
     * @param array $topics
     * @return static
     */
    public function only(array $topics): static;
    
    /**
     * Returns a new instance with the topics except those specified.
     *
     * @param array $topics
     * @return static
     */
    public function except(array $topics): static;
    
    /**
     * Returns a new instance with the topics mapped.
     *
     * @param callable $callback
     * @return static
     */
    public function map(callable $callback): static;

    /**
     * Returns a new instance with the topics sorted by its name.
     *
     * @return static
     */
    public function sortByName(): static;
    
    /**
     * Returns a new instance with the topics sorted by its title.
     *
     * @return static
     */
    public function sortByTitle(): static;
}