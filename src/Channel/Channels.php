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

use ArrayIterator;
use Tobento\App\Notification\Exception\ChannelNotFoundException;
use Traversable;

class Channels implements ChannelsInterface
{
    /**
     * @var array<string, ChannelInterface>
     */
    protected array $channels = [];
    
    /**
     * Create a new Channels instance.
     *
     * @param ChannelInterface ...$channels
     */
    public function __construct(
        ChannelInterface ...$channels,
    ) {
        foreach($channels as $channel) {
            $this->add($channel);
        }
    }
    
    /**
     * Adds a channel.
     *
     * @param ChannelInterface $channel
     * @return static $this
     */
    public function add(ChannelInterface $channel): static
    {
        $this->channels[$channel->name()] = $channel;
        return $this;
    }
    
    /**
     * Returns true if channel exists, otherwise false.
     *
     * @param string $channel
     * @return bool
     */
    public function has(string $channel): bool
    {
        return isset($this->channels[$channel]);
    }
    
    /**
     * Returns the resource channel.
     *
     * @param string $channel
     * @return ChannelInterface
     * @throws ChannelNotFoundException
     */
    public function get(string $channel): ChannelInterface
    {
        if (! $this->has($channel)) {
            throw new ChannelNotFoundException(channel: $channel);
        }
        
        return $this->channels[$channel];
    }
    
    /**
     * Returns a new instance with with only the channels specified.
     *
     * @param string ...$channels
     * @return static
     */
    public function only(string ...$channels): static
    {
        return $this->filter(
            fn(string $channel): bool => in_array($channel, $channels)
        );
    }
    
    /**
     * Returns a new instance with the channels except those specified.
     *
     * @param string ...$channels
     * @return static
     */
    public function except(string ...$channels): static
    {
        return $this->filter(
            fn(string $channel): bool => !in_array($channel, $channels)
        );
    }
    
    /**
     * Returns all channels.
     *
     * @return array<string, ChannelInterface>
     */
    public function all(): array
    {
        return $this->channels;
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
        
        foreach($this->all() as $channel) {
            $titles[$channel->name()] = $channel->title();
        }
        
        return $titles;
    }
    
    /**
     * Returns the number of channels.
     *
     * @return int
     */
    public function count(): int
    {
        return count($this->channels);
    }
    
    /**
     * Get iterator.
     *
     * @return Traversable<string, ChannelInterface>
     */
    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->all());
    }
    
    /**
     * Returns a new instance with the filtered channels.
     *
     * @param callable $callback
     * @param int $mode
     * @return static
     */
    protected function filter(callable $callback, int $mode = ARRAY_FILTER_USE_KEY): static
    {
        $new = clone $this;
        $new->channels = array_filter($this->channels, $callback, $mode);
        return $new;
    }
}