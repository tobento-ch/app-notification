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

namespace Tobento\App\Notification\Test\Channel;

use PHPUnit\Framework\TestCase;
use Tobento\App\Notification\Channel\Channels;
use Tobento\App\Notification\Channel\ChannelsInterface;
use Tobento\App\Notification\Channel\Mail;
use Tobento\App\Notification\Channel\Sms;
use Tobento\App\Notification\Exception\ChannelNotFoundException;

class ChannelsTest extends TestCase
{
    public function testImplementsInterface()
    {
        $this->assertInstanceof(ChannelsInterface::class, new Channels());
    }

    public function testAddMethod()
    {
        $channels = new Channels();
        
        $mail = new Mail();
        $channels->add(channel: $mail);
        
        $this->assertTrue($mail === $channels->get('mail'));
    }
    
    public function testHasMethod()
    {
        $channels = new Channels(new Mail());
        
        $this->assertTrue($channels->has('mail'));
        $this->assertFalse($channels->has('sms'));
    }
    
    public function testGetMethod()
    {
        $mail = new Mail();
        $channels = new Channels($mail);
        
        $this->assertTrue($mail === $channels->get('mail'));
    }
    
    public function testGetMethodThrowsChannelNotFoundException()
    {
        $this->expectException(ChannelNotFoundException::class);
        
        new Channels()->get('mail');
    }
    
    public function testOnlyMethod()
    {
        $channels = new Channels();
        $newChannels = $channels->only();
        
        $this->assertFalse($channels === $newChannels);
            
        $this->assertSame([], new Channels()->only()->names());
        
        $this->assertSame(
            ['mail'],
            new Channels(new Mail(), new Sms())->only('mail')->names()
        );
        
        $this->assertSame(
            ['mail', 'sms'],
            new Channels(new Mail(), new Sms())->only('mail', 'sms')->names()
        );
        
        $this->assertSame([], new Channels(new Mail(), new Sms())->only()->names());
    }
    
    public function testExceptMethod()
    {
        $channels = new Channels();
        $newChannels = $channels->except();
        
        $this->assertFalse($channels === $newChannels);
            
        $this->assertSame([], new Channels()->except()->names());
        
        $this->assertSame(
            ['sms'],
            new Channels(new Mail(), new Sms())->except('mail')->names()
        );
        
        $this->assertSame(
            ['mail'],
            new Channels(new Mail())->except()->names()
        );
    }
    
    public function testAllMethod()
    {
        $this->assertSame([], new Channels()->all());
        
        $mail = new Mail();
        $sms = new Sms();
        
        $this->assertSame(
            ['mail' => $mail, 'sms' => $sms],
            new Channels($mail, $sms)->all()
        );
    }
    
    public function testNamesMethod()
    {
        $this->assertSame([], new Channels()->names());
        
        $this->assertSame(
            ['mail', 'sms'],
            new Channels(new Mail(), new Sms())->names()
        );
    }
    
    public function testTitlesMethod()
    {
        $this->assertSame([], new Channels()->titles());
        
        $this->assertSame(
            ['mail' => 'Mail', 'sms' => 'SMS'],
            new Channels(new Mail(), new Sms())->titles()
        );
    }
    
    public function testCountMethod()
    {
        $this->assertSame(0, new Channels()->count());
        $this->assertSame(2, new Channels(new Mail(), new Sms())->count());
    }
    
    public function testGetIteratorMethod()
    {
        $mail = new Mail();
        $sms = new Sms();
        $channels = [];
        
        foreach(new Channels($mail, $sms) as $name => $channel) {
            $channels[$name] = $channel;
        }
        
        $this->assertSame(['mail' => $mail, 'sms' => $sms], $channels);
    }
}