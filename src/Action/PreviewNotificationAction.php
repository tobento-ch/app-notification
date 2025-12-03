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
use Tobento\App\Http\Exception\NotFoundException;
use Tobento\App\Notification\NotificationRepositoryInterface;
use Tobento\App\Notification\NotificationTypesInterface;
use Tobento\Service\Language\LanguagesInterface;
use Tobento\Service\Requester\RequesterInterface;
use Tobento\Service\Responser\ResponserInterface;

class PreviewNotificationAction
{
    /**
     * Create a new PreviewNotificationAction instance.
     *
     * @param LanguagesInterface $languages
     */
    public function __construct(
        protected LanguagesInterface $languages,
    ) {}
    
    /**
     * Displays the notification preview page.
     *
     * @param int|string $id
     * @param NotificationRepositoryInterface $notificationRepository
     * @param NotificationTypesInterface $types
     * @param RequesterInterface $requester
     * @param ResponserInterface $responser
     * @return ResponseInterface
     */
    public function __invoke(
        int|string $id,
        NotificationRepositoryInterface $notificationRepository,
        NotificationTypesInterface $types,
        RequesterInterface $requester,
        ResponserInterface $responser,
    ): ResponseInterface {
        if (is_null($entity = $notificationRepository->findById($id))) {
            throw new NotFoundException();
        }
        
        if (! $types->has($entity->type())) {
            throw new NotFoundException();
        }
        
        $type = $types->get($entity->type());
        
        if (!$type->hasPreviewNotification()) {
            throw new NotFoundException();
        }
        
        $language = $requester->input()->get('language', '');
        
        if ($this->languages->has($language)) {
            $locale = $this->languages->get($language)->key();
        } else {
            $locale = $this->languages->default()->key();
        }
        
        return $responser->render(
            view: 'notification/preview',
            data: [
                'notification' => $entity,
                'channels' => $type->channels(),
                'languages' => $this->languages,
                'locale' => $locale,
            ],
        );
    }
}