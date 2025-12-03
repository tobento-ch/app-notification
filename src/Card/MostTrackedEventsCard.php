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

use Tobento\App\Card\Card;
use Tobento\App\Card\CardInterface;
use Tobento\App\Notification\NotificationEntityInterface;
use Tobento\App\Notification\Tracking\EventRepositoryInterface;
use Tobento\Service\View\ViewInterface;
use function Tobento\App\Translation\trans;

class MostTrackedEventsCard implements CardInterface
{
    public function __construct(
        protected NotificationEntityInterface $entity,
        protected EventRepositoryInterface $eventRepository,
        protected ViewInterface $view,
        protected string $title = '',
        protected string $group = '',
        protected int $priority = 0,
        protected int $limit = 10,
    ) {}

    public function group(): string
    {
        return $this->group;
    }

    public function priority(): int
    {
        return $this->priority;
    }
    
    public function render(): string
    {
        $events = $this->eventRepository->findMostTrackedEvents(notificationId: $this->entity->id(), limit: $this->limit);
        
        if (empty($events)) {
            return '';
        }
        
        $rows = [];
        
        foreach($events as $eventName => $total) {
            $rows[] = [
                $total,
                ucfirst(trans($eventName)),
            ];
        }
        
        $card = new Card\Table(
            view: $this->view,
            rows: $rows,
            title: $this->title ?: trans('Most Tracked Events'),
        );
        
        return $card->render();
    }
}