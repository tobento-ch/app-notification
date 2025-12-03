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
 
namespace Tobento\App\Notification\Card;

use Psr\Container\ContainerInterface;
use Tobento\App\Card\Cards;
use Tobento\App\Notification\NotificationEntityInterface;
use Tobento\Service\Autowire\Autowire;

class ReportCards extends Cards
{
    /**
     * Create a new instance.
     *
     * @param NotificationEntityInterface $notificationEntity
     * @param ContainerInterface $container
     * @param array $cards
     */
    public function __construct(
        protected NotificationEntityInterface $notificationEntity,
        ContainerInterface $container,
        protected array $cards = [],
    ) {
        $this->autowire = new Autowire($container);
    }
    
    /**
     * Return the notification entity
     *
     * @return NotificationEntityInterface
     */
    public function notificationEntity(): NotificationEntityInterface
    {
        return $this->notificationEntity;
    }
}