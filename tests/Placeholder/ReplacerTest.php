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
use Tobento\App\Notification\Placeholder\Placeholders;
use Tobento\App\Notification\Placeholder\Replacer;
use Tobento\App\Notification\Placeholder\ReplacerInterface;
use Tobento\App\Notification\NotificationEntity;
use Tobento\App\Notification\NotificationEntityInterface;
use Tobento\App\Testing\Logging\LogEntry;
use Tobento\App\Testing\Logging\TestLogger;
use Tobento\App\Notification\Test\Factory;
use Tobento\Service\Notifier\AddressRecipient;
use Tobento\Service\Notifier\NotificationInterface;
use Tobento\Service\Notifier\RecipientInterface;
use Tobento\Service\User\Address;
use Tobento\Service\User\AddressInterface;

class ReplacerTest extends TestCase
{
    public function testImplementsInterface()
    {
        $replacer = new Replacer(
            placeholders: new Placeholders(),
            container: Factory::createContainer(),
            entity: new NotificationEntity(),
            recipient: new AddressRecipient(new Address(key: 'primary')),
        );
        
        $this->assertInstanceof(ReplacerInterface::class, $replacer);
    }
    
    public function testReplaceMethod()
    {
        $replacer = new Replacer(
            placeholders: new Placeholders(
                new Placeholder(key: 'foo', value: 'Foo'),
                new Placeholder(key: 'bar', value: 'Bar'),
            ),
            container: Factory::createContainer(),
            entity: new NotificationEntity(),
            recipient: new AddressRecipient(new Address(key: 'primary')),
        );
        
        $this->assertSame(
            'Foo<p>lorem ipsum BarFoo</p>',
            $replacer->replace('{{foo}}<p>lorem ipsum {{bar}}{{foo}}</p>')
        );
    }
    
    public function testReplaceMethodUsesFallbackValueIfEmptyValueStringAndLogs()
    {
        $logger = new TestLogger(loggerName: 'test');
        $replacer = new Replacer(
            placeholders: new Placeholders(
                new Placeholder(key: 'foo', value: ''),
                new Placeholder(key: 'bar', value: '', fallbackValue: 'value'),
            ),
            container: Factory::createContainer(),
            entity: new NotificationEntity(),
            recipient: new AddressRecipient(new Address(key: 'primary')),
            logger: $logger,
        );
        
        $this->assertSame('/value', $replacer->replace('{{foo}}/{{bar}}'));
        
        $logger->assertLogged(fn (LogEntry $log): bool =>
            $log->level === 'info'
            && $log->message === 'Placeholder fallback value used for replacement'
            && $log->context['placeholder'] === 'foo'
        );
    }    
    
    public function testReplaceMethodResolvesClosureValues()
    {
        $replacer = new Replacer(
            placeholders: new Placeholders(
                new Placeholder(
                    key: 'locale',
                    value: fn (
                        NotificationEntityInterface $entity,
                        RecipientInterface $recipient,
                        AddressInterface $address,
                        null|NotificationInterface $notification,
                        ReplacerFoo $replacerFoo,
                    ) => $recipient->getLocale(),
                ),
            ),
            container: Factory::createContainer(),
            entity: new NotificationEntity(),
            recipient: new AddressRecipient(new Address(key: 'primary', locale: 'fr')),
        );
        
        $this->assertSame('fr', $replacer->replace('{{locale}}'));
    }
    
    public function testReplaceMethodReturnsFallbackValueIfValueIsNotResolvableAndLogs()
    {
        $logger = new TestLogger(loggerName: 'test');
        $replacer = new Replacer(
            placeholders: new Placeholders(
                new Placeholder(
                    key: 'locale',
                    fallbackValue: 'de',
                    value: fn (
                        UnknownClass $foo,
                    ) => $recipient->getLocale(),
                ),
            ),
            container: Factory::createContainer(),
            entity: new NotificationEntity(),
            recipient: new AddressRecipient(new Address(key: 'primary', locale: 'fr')),
            logger: $logger,
        );
        
        $this->assertSame('de', $replacer->replace('{{locale}}'));
        
        $logger->assertLogged(fn (LogEntry $log): bool =>
            $log->level === 'warning'
            && $log->message === 'Replacing placeholder failed'
            && $log->context['placeholder'] === 'locale'
        );
    }
}

class ReplacerFoo {}