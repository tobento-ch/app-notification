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
 
namespace Tobento\App\Notification\Controller;

use Psr\Container\ContainerInterface;
use Psr\Http\Message\ResponseInterface;
use Tobento\App\AppInterface;
use Tobento\App\Http\Exception\NotFoundException;
use Tobento\App\Notification\NotificationRepositoryInterface;
use Tobento\App\Notification\NotificationTypeInterface;
use Tobento\App\Notification\NotificationTypesInterface;
use Tobento\App\Notifier\AvailableChannelsInterface;
use Tobento\App\Validation\Http\ValidationRequest;
use Tobento\Service\Language\LanguagesInterface;
use Tobento\Service\Notifier\AddressRecipient;
use Tobento\Service\Notifier\NotifierInterface;
use Tobento\Service\Notifier\RecipientInterface;
use Tobento\Service\Responser\ResponserInterface;
use Tobento\Service\Routing\RouterInterface;
use Tobento\Service\Translation\TranslatorInterface;
use Tobento\Service\User\Address;
use Tobento\Service\Validation\ValidationInterface;

class SendNotificationController
{
    /**
     * Display the send form.
     *
     * @param int|string $id The notification id to send.
     * @param NotificationRepositoryInterface $notificationRepository
     * @param NotificationTypesInterface $types
     * @param AvailableChannelsInterface $availableChannels
     * @param ContainerInterface $container
     * @param ResponserInterface $responser
     * @return ResponseInterface
     */
    public function view(
        int|string $id,
        NotificationRepositoryInterface $notificationRepository,
        NotificationTypesInterface $types,
        AvailableChannelsInterface $availableChannels,
        ContainerInterface $container,
        ResponserInterface $responser,
    ): ResponseInterface {
        if (is_null($entity = $notificationRepository->findById($id))) {
            throw new NotFoundException();
        }

        if (! $types->has($entity->type())) {
            throw new NotFoundException();
        }

        $type = $types->get($entity->type());
        
        if (! $this->supportsType($type)) {
            throw new NotFoundException();
        }
        
        return $responser->render(
            view: 'notification/send',
            data: [
                'entity' => $entity,
                'availableChannels' => $availableChannels->only($entity->notifyVia()),
                // The languages of the type, the notification is written in:
                'locales' => $type->languages(container: $container, entity: $entity)->column('name', 'key'),
            ],
        );
    }
    
    /**
     * Returns the send response.
     *
     * @param int|string $id The notification id to send.
     * @param ValidationRequest $request
     * @param NotificationRepositoryInterface $notificationRepository
     * @param NotificationTypesInterface $types
     * @param NotifierInterface $notifier
     * @param AvailableChannelsInterface $availableChannels
     * @param TranslatorInterface $translator
     * @param RouterInterface $router
     * @param ContainerInterface $container
     * @param ResponserInterface $responser
     * @return ResponseInterface
     */
    public function send(
        int|string $id,
        ValidationRequest $request,
        NotificationRepositoryInterface $notificationRepository,
        NotificationTypesInterface $types,
        NotifierInterface $notifier,
        AvailableChannelsInterface $availableChannels,
        TranslatorInterface $translator,
        RouterInterface $router,
        ContainerInterface $container,
        ResponserInterface $responser,
    ): ResponseInterface {
        if (is_null($entity = $notificationRepository->findById($id))) {
            throw new NotFoundException();
        }

        if (! $types->has($entity->type())) {
            throw new NotFoundException();
        }

        $type = $types->get($entity->type());
        
        if (! $this->supportsType($type)) {
            throw new NotFoundException();
        }
        
        // The languages of the type, the notification is written in:
        $languages = $type->languages(container: $container, entity: $entity);
        
        // request validation:
        $validation = $request->validate(
            rules: $this->validationRules(
                availableChannels: $availableChannels->only($entity->notifyVia()),
                languages: $languages,
            ),
        );
        
        $recipients = [];
        
        foreach($validation->valid()->get('locales') as $locale) {
            $recipients[] = $this->createRecipient(validation: $validation, locale: $locale);
        }
        
        $notification = $type->createNotification(container: $container, entity: $entity);
        
        $allChannelMessages = $notifier->send($notification, ...$recipients);
        
        foreach($allChannelMessages as $channelMessages) {
            
            $channelMessages = $channelMessages->successful();
            
            $availableChannels = $availableChannels->only($channelMessages->channelNames());

            $locale = $channelMessages->recipient()->getLocale();
            $language = $languages->get($locale)?->name() ?? $locale;
            
            $responser->messages()->add(
                level: 'success',
                message: $translator->trans('Notification has been sent in :language over the channel(s) :channels successfully.', [
                    ':language' => $language,
                    ':channels' => $availableChannels->titlesToString(separator: ', '),
                ]),
            );
        }

        return $responser->redirect($router->url('notifications.index'));
    }

    /**
     * Create recipient.
     *
     * @param ValidationInterface $validation
     * @param string $locale
     * @return RecipientInterface
     */
    protected function createRecipient(ValidationInterface $validation, string $locale): RecipientInterface
    {
        $address = new Address(
            key: 'primary',
            name: $validation->valid()->get('name'),
            email: $validation->valid()->get('email', ''),
            smartphone: $validation->valid()->get('smartphone', ''),
            locale: $locale,
        );
        
        return new AddressRecipient($address);
    }
    
    /**
     * Determine if the give notification is supported.
     *
     * @param NotificationTypeInterface $type
     * @return bool
     */
    protected function supportsType(NotificationTypeInterface $type): bool
    {
        if (is_null($type->replacesNotification())) {
            return true;
        }
        
        if ($type->hasPreviewNotification()) {
            return true;
        }
        
        return false;
    }
    
    /**
     * Returns the validation rules.
     *
     * @param AvailableChannelsInterface $availableChannels
     * @param LanguagesInterface $languages
     * @return array
     */
    protected function validationRules(AvailableChannelsInterface $availableChannels, LanguagesInterface $languages): array
    {
        $rules = [
            'salutation' => 'in:ms:mr',
            'name' => 'string|htmlclean|maxLen:150',
            'locales' => [
                'required',
                'array',
                'minItems:1',
                ['eachIn', $languages->column('key')],
            ],
        ];

        if ($availableChannels->has('mail')) {
            $rules['email'] = 'required_without:smartphone|email|maxLen:80';
        }
        
        if ($availableChannels->has('sms')) {
            $rules['smartphone'] = 'required_without:email|digit|minLen:8|maxLen:20';
        }
        
        return $rules;
    }
}