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

use PHPUnit\Framework\TestCase;
use Tobento\App\Notification\Placeholder\Placeholder;
use Tobento\App\Notification\Placeholder\PlaceholderInterface;
use Tobento\App\Notification\Placeholder\Placeholders;
use Tobento\App\Notification\Placeholder\PlaceholdersInterface;
use Tobento\App\Notification\Test\Factory;

class PlaceholdersTest extends TestCase
{
    public function testImplementsInterface()
    {
        $this->assertInstanceof(PlaceholdersInterface::class, new Placeholders());
    }
    
    public function testSortMethodSortByKeyAsDefault()
    {
        $placeholders = new Placeholders();
        $newPlaceholders = $placeholders->sort();
        
        $this->assertFalse($placeholders === $newPlaceholders);
        
        $placeholders = new Placeholders(
            new Placeholder(key: 'foo', value: 'Foo'),
            new Placeholder(key: 'bar', value: 'Bar'),
        );
        
        $this->assertSame(
            ['bar', 'foo'],
            array_values(array_map(fn (Placeholder $p): string => $p->key(), $placeholders->sort()->all()))
        );
    }
    
    public function testSortMethodUsingCallback()
    {
        $placeholders = new Placeholders();
        $newPlaceholders = $placeholders->sort();
        
        $this->assertFalse($placeholders === $newPlaceholders);
        
        $placeholders = new Placeholders(
            new Placeholder(key: 'foo', value: 'Foo'),
            new Placeholder(key: 'bar', value: 'Bar'),
        );
        
        $placeholders = $placeholders->sort(
            fn(PlaceholderInterface $a, PlaceholderInterface $b): int => $a->key() <=> $b->key()
        );
        
        $this->assertSame(
            ['bar', 'foo'],
            array_values(array_map(fn (Placeholder $p): string => $p->key(), $placeholders->all()))
        );
    }
    
    public function testActiveMethod()
    {
        $placeholders = new Placeholders();
        $newPlaceholders = $placeholders->active(container: Factory::createContainer());
        
        $this->assertFalse($placeholders === $newPlaceholders);
        
        $placeholders = new Placeholders(
            new Placeholder(key: 'foo', value: 'Foo', active: true),
            new Placeholder(key: 'bar', value: 'Bar', active: false),
        );
        
        $placeholdersActive = $placeholders->active(container: Factory::createContainer(), active: true);
        
        $placeholdersInactive = $placeholders->active(container: Factory::createContainer(), active: false);
        
        $this->assertSame(
            ['foo'],
            array_values(array_map(fn (Placeholder $p): string => $p->key(), $placeholdersActive->all()))
        );
        
        $this->assertSame(
            ['bar'],
            array_values(array_map(fn (Placeholder $p): string => $p->key(), $placeholdersInactive->all()))
        );
    }

    public function testActiveMethodWithClosure()
    {
        $placeholders = new Placeholders(
            new Placeholder(key: 'foo', value: 'Foo', active: fn (ActivePlaceholder $p): bool => $p->active),
            new Placeholder(key: 'bar', value: 'Bar', active: fn (): bool => false),
        );
        
        $placeholdersActive = $placeholders->active(container: Factory::createContainer(), active: true);
        
        $this->assertSame(
            ['foo'],
            array_values(array_map(fn (Placeholder $p): string => $p->key(), $placeholdersActive->all()))
        );
    }
    
    public function testAllMethod()
    {
        $this->assertSame([], new Placeholders()->all());
        
        $foo = new Placeholder(key: 'foo', value: 'Foo');
        $bar = new Placeholder(key: 'bar', value: 'Bar');
        
        $this->assertSame(
            [$foo, $bar],
            new Placeholders($foo, $bar)->all()
        );
    }
    
    public function testCountMethod()
    {
        $this->assertSame(0, new Placeholders()->count());
        $this->assertSame(1, new Placeholders(new Placeholder(key: 'foo', value: 'Foo'))->count());
    }
    
    public function testGetIteratorMethod()
    {
        $foo = new Placeholder(key: 'foo', value: 'Foo');
        $bar = new Placeholder(key: 'bar', value: 'Bar');        
        $placeholders = [];
        
        foreach(new Placeholders($foo, $bar) as $p) {
            $placeholders[] = $p;
        }
        
        $this->assertSame([$foo, $bar], $placeholders);
    }
}

class ActivePlaceholder
{
    public $active = true;
}