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
use Tobento\App\Notification\Channel\ChannelsInterface;
use Tobento\App\Notification\NotificationEntityInterface;
use Tobento\App\Notification\Tracking\ClickRepositoryInterface;
use Tobento\Service\View\ViewInterface;
use function Tobento\App\Translation\trans;

class RecipientsClickCountCard implements CardInterface
{
    public function __construct(
        protected NotificationEntityInterface $entity,
        protected ClickRepositoryInterface $clickRepository,
        protected ChannelsInterface $channels,
        protected ViewInterface $view,
        protected string $title = '',
        protected string $group = '',
        protected int $priority = 0,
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
        $clicks = $this->clickRepository->countRecipientsClickedByChannels(notificationId: $this->entity->id());
        
        if (empty($clicks)) {
            return '';
        }
        
        $rows = [];
        
        foreach($clicks as $channel => $total) {
            
            if ($this->channels->has($channel)) {
                $channel = $this->channels->get($channel)->title();
            }
            
            $rows[] = [$total, $channel];
        }
        
        $card = new Card\Table(
            view: $this->view,
            rows: $rows,
            title: $this->title ?: trans('Recipients Who Clicked'),
        );
        
        return $card->render();
    }
}