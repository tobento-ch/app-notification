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

namespace Tobento\App\Notification\Test\Placeholder;

use Closure;
use PHPUnit\Framework\TestCase;
use Tobento\App\Notification\Placeholder\GreetingPlaceholder;
use Tobento\App\Notification\Placeholder\PlaceholderInterface;

class GreetingPlaceholderTest extends TestCase
{
    public function testImplementsInterface()
    {
        $this->assertInstanceof(PlaceholderInterface::class, new GreetingPlaceholder());
    }
    
    public function testKeyMethod()
    {
        $this->assertSame('greeting', new GreetingPlaceholder()->key());
        $this->assertSame('custom', new GreetingPlaceholder(key: 'custom')->key());
    }
    
    public function testValueMethod()
    {
        $this->assertInstanceof(Closure::class, new GreetingPlaceholder()->value());
    }
    
    public function testActiveMethod()
    {
        $this->assertSame(true, new GreetingPlaceholder()->active());
        $this->assertSame(false, new GreetingPlaceholder(active: false)->active());
        $this->assertInstanceof(Closure::class, new GreetingPlaceholder(active: fn (): bool => false)->active());
    }
    
    public function testFallbackValueMethod()
    {
        $this->assertSame('', new GreetingPlaceholder()->fallbackValue());
        $this->assertSame('value', new GreetingPlaceholder(fallbackValue: 'value')->fallbackValue());
    }
    
    public function testDescriptionMethod()
    {
        $this->assertSame('Dear Mr. John Doe', new GreetingPlaceholder()->description());
        $this->assertSame('desc', new GreetingPlaceholder(description: 'desc')->description());
    }
}