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

namespace Tobento\App\Notification\Test\Block;

use PHPUnit\Framework\TestCase;
use Tobento\App\Block\BlockInterface;
use Tobento\App\Mail\Block\BlockInterface as MailBlockInterface;
use Tobento\App\Notification\Block\MailBlock;
use Tobento\App\Notification\NotificationEntity;
use Tobento\App\Notification\Placeholder\Placeholder;
use Tobento\App\Notification\Placeholder\Placeholders;
use Tobento\App\Notification\Placeholder\PlaceholdersInterface;
use Tobento\App\Notification\Placeholder\Replacer;
use Tobento\App\Notification\Tracking\TrackerInterface;
use Tobento\App\Notification\Test\Factory;
use Tobento\Service\Notifier\AddressRecipient;
use Tobento\Service\User\Address;

require_once __DIR__.'/../function-trans.php';

class MailBlockTest extends TestCase
{
    protected function createMailBlock(
        string $html = '',
        null|PlaceholdersInterface $placeholders = null,
        null|TrackerInterface $tracker = null,
    ) {
        return new MailBlock(
            block: new class($html) implements BlockInterface {
                public function __construct(
                    private string $html,
                ) {}

                public function render(): string
                {
                    return $this->html;
                }
            },
            replacer: new Replacer(
                placeholders: $placeholders ?: new Placeholders(),
                container: Factory::createContainer(),
                entity: new NotificationEntity(),
                recipient: new AddressRecipient(new Address(
                    key: 'primary',
                    salutation: 'mr',
                    name: 'John Doe',
                    email: 'john.doe@example.com',
                    locale: 'en',
                )),
            ),
            tracker: $tracker,
        );
        
        $this->assertInstanceof(MailBlockInterface::class, $block);
    }

    public function testThatImplementsMailBlockInterface()
    {
        $this->assertInstanceof(MailBlockInterface::class, $this->createMailBlock());
    }
    
    public function testPlaceholdersAreReplaced()
    {
        $block = $this->createMailBlock(html: '');
        $this->assertSame('', $block->render(view: Factory::createView()));
        
        $block = $this->createMailBlock(
            html: '<h1>{{ foo }}<h1><p>{{bar}}</p><a href="baz">Baz</a>',
            placeholders: new Placeholders(
                new Placeholder(key: 'foo', value: 'FOO'),
                new Placeholder(key: 'bar', value: 'BAR'),
            )
        );
        $this->assertSame('<h1>FOO<h1><p>BAR</p><a href="baz">Baz</a>', $block->render(view: Factory::createView()));
    }
    
    public function testInjectTokens()
    {
        $block = $this->createMailBlock(html: '');
        $this->assertSame('', $block->render(view: Factory::createView()));
        
        $block = $this->createMailBlock(
            html: '<a href="baz">Baz</a>',
            tracker: Factory::createTracker(),
        );
        $this->assertStringContainsString('<a href="https://example.com/nft/', $block->render(view: Factory::createView()));
    }    
}