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

namespace Tobento\App\Notification\Test\Tracking;

use PHPUnit\Framework\TestCase;
use Tobento\App\Notification\Exception\TrackingTokenException;
use Tobento\App\Notification\Exception\TrackingTokenExpiredException;
use Tobento\App\Notification\Tracking\TrackerInterface;
use Tobento\App\Notification\Test\Factory;
use Tobento\Service\Clock\FrozenClock;

class TrackerTest extends TestCase
{
    public function testImplementsInterface()
    {
        $this->assertInstanceof(TrackerInterface::class, Factory::createTracker());
    }

    public function testPayloadMethod()
    {
        $this->assertSame([], Factory::createTracker()->payload());
        $this->assertSame(['foo' => 'Foo'], Factory::createTracker(payload: ['foo' => 'Foo'])->payload());
    }
    
    public function testWithPayloadMethod()
    {
        $tracker = Factory::createTracker();
        
        $trackerNew = $tracker->withPayload(['foo' => 'Foo']);
        
        $this->assertFalse($tracker === $trackerNew);
        $this->assertSame(['foo' => 'Foo'], $trackerNew->payload());
    }
    
    public function testExpiresAfterMethod()
    {
        $this->assertSame(3000, Factory::createTracker()->expiresAfter());
    }
    
    public function testWithExpiresAfterMethod()
    {
        $tracker = Factory::createTracker();
        
        $trackerNew = $tracker->withExpiresAfter(1000);
        
        $this->assertFalse($tracker === $trackerNew);
        $this->assertSame(1000, $trackerNew->expiresAfter());
    }
    
    public function testInjectTokensMethod()
    {
        $tracker = Factory::createTracker();
        
        $this->assertSame('', $tracker->injectTokens(''));
        $this->assertSame('lorem', $tracker->injectTokens('lorem'));
        $this->assertSame('<a href="tel:333666">tel</a>', $tracker->injectTokens('<a href="tel:333666">tel</a>'));
        $this->assertSame('<a href="mailto:info@example.com">mail</a>', $tracker->injectTokens('<a href="mailto:info@example.com">mail</a>'));
        $this->assertStringContainsString('<a href="">foo</a>', $tracker->injectTokens('<a href="">foo</a>'));
        
        $this->assertStringContainsString('href="https://example.com/nft/', $tracker->injectTokens('<a href="foo">foo</a>'));
        $this->assertStringContainsString('href="https://example.com/nft/', $tracker->injectTokens('<a href="/foo">foo</a>'));
        $this->assertStringContainsString('href="https://example.com/nft/', $tracker->injectTokens('<a href="/">foo</a>'));
        $this->assertStringContainsString('href="https://example.com/nft/', $tracker->injectTokens('<a href="https://example.com">foo</a>'));
        $this->assertStringContainsString('href="https://example.com/nft/', $tracker->injectTokens('<a href="https://example.com/foo">foo</a>'));
        
        $this->assertStringContainsString('https://example.com/nft/', $tracker->injectTokens('lorem https://example.com ipsum'));
        $this->assertStringContainsString('https://example.com/nft/', $tracker->injectTokens('lorem https://example.com/foo/bar ipsum'));
    }
    
    public function testCreateTokenMethod()
    {
        $clock = new FrozenClock();
        $tracker = Factory::createTracker(payload: ['foo' => 'Foo'], clock: $clock);
        $token = $tracker->createToken();

        $this->assertSame(32, strlen($token->id()));
        $this->assertSame(['foo' => 'Foo'], $token->payload());
        $this->assertSame($clock->now()->getTimestamp(), $token->issuedAt()->getTimestamp());
        $this->assertSame($clock->now()->modify('+ 3000 seconds')->getTimestamp(), $token->expiresAt()->getTimestamp());
    }
    
    public function testCreateTokenMethodPayloadIsMerged()
    {
        $tracker = Factory::createTracker(payload: ['foo' => 'Foo']);
        $token = $tracker->createToken(payload: ['bar' => 'Bar']);

        $this->assertSame(['foo' => 'Foo', 'bar' => 'Bar'], $token->payload());
    }
    
    public function testCreateTokenMethodWithExpiresAfter()
    {
        $clock = new FrozenClock();
        $tracker = Factory::createTracker(clock: $clock);
        $token = $tracker->createToken(expiresAfter: 1000);

        $this->assertSame($clock->now()->modify('+1000 seconds')->getTimestamp(), $token->expiresAt()->getTimestamp());
    }
    
    public function testVerifyTokenMethod()
    {
        $tracker = Factory::createTracker();
        $token = $tracker->createToken();

        $tracker->verifyToken(id: $token->id());
        
        $this->assertTrue(true);
    }
    
    public function testVerifyTokenMethodThrowsTrackingTokenExceptionIfNotFound()
    {
        $this->expectException(TrackingTokenException::class);
        $this->expectExceptionMessage('Token not found');
        
        Factory::createTracker()->verifyToken(id: '243234');
    }
    
    public function testVerifyTokenMethodThrowsTrackingTokenExpiredExceptionIfExpired()
    {
        $this->expectException(TrackingTokenExpiredException::class);
        
        $clock = new FrozenClock();
        $tokenRepository = Factory::createTrackingTokenRepository();
        $tracker = Factory::createTracker(tokenRepository: $tokenRepository, clock: $clock);
        $token = $tracker->createToken();
        
        $tracker = Factory::createTracker(tokenRepository: $tokenRepository, clock: $clock->modify('+2 days'));
        
        $tracker->verifyToken(id: $token->id());
    }
    
    public function testCreateUriMethod()
    {
        $tracker = Factory::createTracker();
        $token = $tracker->createToken();
        
        $this->assertStringContainsString('https://example.com/nft/', (string)$tracker->createUri(token: $token));
    }
}