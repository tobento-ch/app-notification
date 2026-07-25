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
use Tobento\App\Notification\Newsletter\SubscriberOwnerContext;
use Tobento\App\Notification\Newsletter\SubscriberOwnerContextInterface;

require_once __DIR__.'/../function-trans.php';

class SubscriberOwnerContextTest extends TestCase
{
    public function testImplementsInterface()
    {
        $ctx = new SubscriberOwnerContext(
            label: 'Owner',
            permission: 'owner.view',
            route: 'owner.show'
        );

        $this->assertInstanceOf(SubscriberOwnerContextInterface::class, $ctx);
    }

    public function testLabelMethod()
    {
        $ctx = new SubscriberOwnerContext(
            label: 'Owner',
            permission: 'owner.view',
            route: 'owner.show'
        );

        // trans() returns the same string unless translation is configured
        $this->assertSame('Owner', $ctx->label());
    }

    public function testPermissionMethod()
    {
        $ctx = new SubscriberOwnerContext(
            label: 'Owner',
            permission: 'owner.view',
            route: 'owner.show'
        );

        $this->assertSame('owner.view', $ctx->permission());
    }

    public function testRouteMethod()
    {
        $ctx = new SubscriberOwnerContext(
            label: 'Owner',
            permission: 'owner.view',
            route: 'owner.show'
        );

        $this->assertSame('owner.show', $ctx->route());
    }

    public function testRouteCanBeNull()
    {
        $ctx = new SubscriberOwnerContext(
            label: 'Owner',
            permission: 'owner.view',
            route: null
        );

        $this->assertNull($ctx->route());
    }
}