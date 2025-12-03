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

namespace Tobento\App\Notification\Test\Newsletter;

use PHPUnit\Framework\TestCase;
use Tobento\App\Notification\Newsletter\Topics;
use Tobento\App\Notification\Newsletter\TopicsInterface;

class TopicsTest extends TestCase
{
    public function testImplementsInterface()
    {
        $this->assertInstanceof(TopicsInterface::class, new Topics());
    }

    public function testAddMethod()
    {
        $topics = new Topics();
        
        $topics->add(name: 'articles', title: 'Articles');
        
        $this->assertSame('Articles', $topics->titleFor('articles'));
    }
    
    public function testHasMethod()
    {
        $topics = new Topics(['articles' => 'Articles']);
        
        $this->assertTrue($topics->has('articles'));
        $this->assertFalse($topics->has('products'));
    }
    
    public function testTitleForMethod()
    {
        $topics = new Topics(['articles' => 'Articles']);
        
        $this->assertSame('Articles', $topics->titleFor(topic: 'articles'));
        $this->assertSame(null, $topics->titleFor(topic: 'products'));
    }
    
    public function testWithTitleMethod()
    {
        $topics = new Topics(['articles' => 'Articles']);
        $newTopics = $topics->withTitle(topic: 'articles', title: 'Foo');
        
        $this->assertFalse($topics === $newTopics);
        $this->assertSame('Foo', $newTopics->titleFor(topic: 'articles'));
    }
    
    public function testAllMethod()
    {
        $this->assertSame([], new Topics()->all());
        
        $this->assertSame(
            ['foo' => 'Foo', 'bar' => 'Bar'],
            new Topics(['foo' => 'Foo', 'bar' => 'Bar'])->all()
        );
    }
    
    public function testNamesMethod()
    {
        $this->assertSame([], new Topics([])->names());
        
        $this->assertSame(
            ['foo', 'bar'],
            new Topics(['foo' => 'Foo', 'bar' => 'Bar'])->names()
        );
    }
    
    public function testTitlesMethod()
    {
        $this->assertSame([], new Topics()->titles());
        
        $this->assertSame(
            ['Foo', 'Bar'],
            new Topics(['foo' => 'Foo', 'bar' => 'Bar'])->titles()
        );
    }
    
    public function testTitlesToStringMethod()
    {
        $this->assertSame('', new Topics()->titlesToString());
        
        $this->assertSame(
            'Foo, Bar',
            new Topics(['foo' => 'Foo', 'bar' => 'Bar'])->titlesToString()
        );
        
        $this->assertSame(
            'Foo / Bar',
            new Topics(['foo' => 'Foo', 'bar' => 'Bar'])->titlesToString(separator: ' / ')
        );
    }
    
    public function testOnlyMethod()
    {
        $topics = new Topics();
        $newTopics = $topics->only([]);
        
        $this->assertFalse($topics === $newTopics);
            
        $this->assertSame([], new Topics()->only([])->names());
        
        $this->assertSame(
            ['foo', 'baz'],
            new Topics(['foo' => 'Foo', 'bar' => 'Bar', 'baz' => 'Baz'])->only(['foo', 'baz'])->names()
        );
        
        $this->assertSame([], new Topics(['foo' => 'Foo', 'bar' => 'Bar'])->only([])->names());
    }
    
    public function testExceptMethod()
    {
        $topics = new Topics();
        $newTopics = $topics->except([]);
        
        $this->assertFalse($topics === $newTopics);
            
        $this->assertSame([], new Topics([])->except([])->names());
        
        $this->assertSame(
            ['bar'],
            new Topics(['foo' => 'Foo', 'bar' => 'Bar', 'baz' => 'Baz'])->except(['foo', 'baz'])->names()
        );
        
        $this->assertSame(
            ['foo'],
            new Topics(['foo' => 'Foo'])->except([])->names()
        );
    }
    
    public function testMapMethod()
    {
        $topics = new Topics();
        $newTopics = $topics->map(fn($title, $name) => strtoupper($title));
        
        $this->assertFalse($topics === $newTopics);
            
        $this->assertSame(
            [],
            new Topics()
                ->map(fn($title, $name) => strtoupper($title))
                ->titles()
        );
        
        $this->assertSame(
            ['FOO'],
            new Topics(['foo' => 'Foo'])
                ->map(fn($title, $name) => strtoupper($title))
                ->titles()
        );
    }
    
    public function testSortByNameMethod()
    {
        $topics = new Topics();
        $newTopics = $topics->sortByName();
        
        $this->assertFalse($topics === $newTopics);
        
        $this->assertSame(
            ['bar', 'baz', 'foo'],
            new Topics(['foo' => 'Foo', 'bar' => 'Bar', 'baz' => 'Baz'])->sortByName()->names()
        );
    }
    
    public function testSortByTitleMethod()
    {
        $topics = new Topics();
        $newTopics = $topics->sortByTitle();
        
        $this->assertFalse($topics === $newTopics);
        
        $this->assertSame(
            ['Bar', 'Baz', 'Foo'],
            new Topics(['foo' => 'Foo', 'bar' => 'Bar', 'baz' => 'Baz'])->sortByTitle()->titles()
        );
        
        $this->assertSame(
            ['A', 'Bar', 'Foo'],
            new Topics(['foo' => 'Foo', 'bar' => 'Bar', 'baz' => 'Baz'])
                ->withTitle('baz', 'A')
                ->sortByTitle()
                ->titles()
        );
    }
    
    public function testCountMethod()
    {
        $this->assertSame(0, new Topics()->count());
        $this->assertSame(2, new Topics(['foo' => 'Foo', 'bar' => 'Bar'])->count());
    }
    
    public function testGetIteratorMethod()
    {
        $topics = [];
        
        foreach(new Topics(['foo' => 'Foo', 'bar' => 'Bar']) as $name => $title) {
            $topics[$name] = $title;
        }
        
        $this->assertSame(['foo' => 'Foo', 'bar' => 'Bar'], $topics);
    }
}