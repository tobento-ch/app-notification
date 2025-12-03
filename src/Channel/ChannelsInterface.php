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
 
namespace Tobento\App\Notification\Channel;

use Countable;
use IteratorAggregate;
use Tobento\App\Notification\Exception\ChannelNotFoundException;

/**
 * @extends IteratorAggregate<string, ChannelInterface>
 */
interface ChannelsInterface extends Countable, IteratorAggregate
{
    /**
     * Adds a channel.
     *
     * @param ChannelInterface $channel
     * @return static $this
     */
    public function add(ChannelInterface $channel): static;
    
    /**
     * Returns true if channel exists, otherwise false.
     *
     * @param string $channel
     * @return bool
     */
    public function has(string $channel): bool;
    
    /**
     * Returns the resource channel.
     *
     * @param string $channel
     * @return ChannelInterface
     * @throws ChannelNotFoundException
     */
    public function get(string $channel): ChannelInterface;
    
    /**
     * Returns a new instance with with only the channels specified.
     *
     * @param string ...$channels
     * @return static
     */
    public function only(string ...$channels): static;
    
    /**
     * Returns a new instance with the channels except those specified.
     *
     * @param string ...$channels
     * @return static
     */
    public function except(string ...$channels): static;    
    
    /**
     * Returns all channels.
     *
     * @return array<string, ChannelInterface>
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
}