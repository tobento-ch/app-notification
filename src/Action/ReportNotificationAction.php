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
 
namespace Tobento\App\Notification\Action;

use Psr\Http\Message\ResponseInterface;
use Tobento\App\AppInterface;
use Tobento\App\Http\Exception\NotFoundException;
use Tobento\App\Notification\Card\ReportCards;
use Tobento\App\Notification\NotificationRepositoryInterface;
use Tobento\App\Notification\NotificationTypesInterface;
use Tobento\App\Notification\ReportAwareInterface;
use Tobento\Service\Responser\ResponserInterface;

class ReportNotificationAction
{    
    /**
     * Displays the notification report page.
     *
     * @param int|string $id
     * @param AppInterface $app
     * @param NotificationRepositoryInterface $notificationRepository
     * @param NotificationTypesInterface $types
     * @param ResponserInterface $responser
     * @return ResponseInterface
     */
    public function __invoke(
        int|string $id,
        AppInterface $app,
        NotificationRepositoryInterface $notificationRepository,
        NotificationTypesInterface $types,
        ResponserInterface $responser,
    ): ResponseInterface {
        if (is_null($entity = $notificationRepository->findById($id))) {
            throw new NotFoundException();
        }
        
        if (! $types->has($entity->type())) {
            throw new NotFoundException();
        }
        
        $type = $types->get($entity->type());
        
        if (! $type instanceof ReportAwareInterface) {
            throw new NotFoundException();
        }
                
        $cards = $type->configureReportCards(app: $app, entity: $entity);
        
        $reportCards = $app->make(ReportCards::class, ['notificationEntity' => $entity]);
        
        foreach($reportCards as $cardName => $card) {
            $cards->add(name: $cardName, card: $card);
        }
        
        return $responser->render(
            view: 'notification/report',
            data: [
                'notification' => $entity,
                'channels' => $type->channels(),
                'cards' => $cards,
            ],
        );
    }
}