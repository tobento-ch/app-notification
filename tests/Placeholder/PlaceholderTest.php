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
use Tobento\App\Notification\Placeholder\Placeholder;
use Tobento\App\Notification\Placeholder\PlaceholderInterface;

class PlaceholderTest extends TestCase
{
    public function testImplementsInterface()
    {
        $this->assertInstanceof(PlaceholderInterface::class, new Placeholder(key: 'foo', value: 'Foo'));
    }
    
    public function testKeyMethod()
    {
        $this->assertSame('foo', new Placeholder(key: 'foo', value: 'Foo')->key());
    }
    
    public function testValueMethod()
    {
        $this->assertSame('Foo', new Placeholder(key: 'foo', value: 'Foo')->value());      
        $this->assertInstanceof(Closure::class, new Placeholder(key: 'foo', value: fn (): string => 'value')->value());
    }
    
    public function testActiveMethod()
    {
        $this->assertSame(true, new Placeholder(key: 'foo', value: 'Foo')->active());
        $this->assertSame(false, new Placeholder(key: 'foo', value: 'Foo', active: false)->active());
        $this->assertInstanceof(Closure::class, new Placeholder(key: 'foo', value: 'Foo', active: fn (): bool => false)->active());
    }
    
    public function testFallbackValueMethod()
    {
        $this->assertSame('', new Placeholder(key: 'foo', value: 'Foo')->fallbackValue());
        $this->assertSame('value', new Placeholder(key: 'foo', value: 'Foo', fallbackValue: 'value')->fallbackValue());
    }
    
    public function testDescriptionMethod()
    {
        $this->assertSame('', new Placeholder(key: 'foo', value: 'Foo')->description());
        $this->assertSame('desc', new Placeholder(key: 'foo', value: 'Foo', description: 'desc')->description());
    }
}