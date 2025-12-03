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
use Tobento\App\Card\Renderable\Link;
use Tobento\App\Notification\NotificationEntityInterface;
use Tobento\App\Notification\Tracking\ClickRepositoryInterface;
use Tobento\Service\View\ViewInterface;
use function Tobento\App\Translation\trans;

class MostClickedLinksCard implements CardInterface
{
    public function __construct(
        protected NotificationEntityInterface $entity,
        protected ClickRepositoryInterface $clickRepository,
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
        $links = $this->clickRepository->findMostClickedLinks(notificationId: $this->entity->id(), limit: $this->limit);
        
        if (empty($links)) {
            return '';
        }
        
        $rows = [];
        
        foreach($links as $link => $total) {
            $rows[] = [
                $total,
                new Link(
                    url: $link,
                    label: $link,
                    attributes: ['target' => '_blank', 'rel' => 'noopener noreferrer'],
                ),
            ];
        }
        
        $card = new Card\Table(
            view: $this->view,
            rows: $rows,
            title: $this->title ?: trans('Most Clicked Links'),
        );
        
        return $card->render();
    }
}