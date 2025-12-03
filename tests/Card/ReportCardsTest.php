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

namespace Tobento\App\Notification\Test\Card;

use PHPUnit\Framework\TestCase;
use Tobento\App\Card\Cards;
use Tobento\App\Card\CardsInterface;
use Tobento\App\Notification\Card\ReportCards;
use Tobento\App\Notification\NotificationEntity;
use Tobento\App\Notification\Test\Factory;

class ReportCardsTest extends TestCase
{
    public function testImplementsInterface()
    {
        $cards = new ReportCards(
            notificationEntity: new NotificationEntity(),
            container: Factory::createContainer(),
        );
        
        $this->assertInstanceof(Cards::class, $cards);
        $this->assertInstanceof(CardsInterface::class, $cards);
    }

    public function testNotificationEntityMethod()
    {
        $entity = new NotificationEntity();
        $cards = new ReportCards(
            notificationEntity: $entity,
            container: Factory::createContainer(),
        );
        
        $this->assertTrue($entity === $cards->notificationEntity());
    }
}