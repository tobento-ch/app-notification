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
 
namespace Tobento\App\Notification\Newsletter;

use Tobento\Service\Repository\Storage\Column\ColumnsInterface;
use Tobento\Service\Repository\Storage\Column\ColumnInterface;
use Tobento\Service\Repository\Storage\Column;
use Tobento\Service\Repository\Storage\StorageEntityFactoryInterface;
use Tobento\Service\Repository\Storage\StorageRepository;
use Tobento\App\User\UserInterface;
use Tobento\Service\User\AddressInterface;
use Throwable;

class SubscriberStorageRepository extends StorageRepository implements SubscriberRepositoryInterface
{
    /**
     * Returns the configured columns.
     *
     * @return iterable<ColumnInterface>|ColumnsInterface
     */
    protected function configureColumns(): iterable|ColumnsInterface
    {
        return [
            new Column\Id(),
            new Column\Integer('user_id'),
            new Column\Text('status')->type(length: 100, index: ['name' => 'status', 'column' => 'status']),
            new Column\Text('salutation'),
            new Column\Text('firstname'),
            new Column\Text('lastname'),
            new Column\Text('email'),
            new Column\Text('smartphone')->type(length: 15),
            new Column\Text('locale', type: 'char')->type(length: 5),
            new Column\Json('options'),
            new Column\Json('meta'),
            new Column\Json('topics'),
            new Column\Json('verified'),
            new Column\Datetime('date_created')->autoCreate(),
        ];
    }

    /**
     * Returns true if user has subscribed to newsletter, otherwise false.
     *
     * @param UserInterface $user
     * @return bool
     */
    public function hasSubscribedUser(UserInterface $user): bool
    {
        return (bool)$this->findByIdentity(email: $user->email(), smartphone: $user->smartphone());
    }
    
    /**
     * Subscribe user to the newsletter or update if exists.
     *
     * @param UserInterface $user
     * @param array<string, mixed> $attributes
     * @return null|SubscriberEntityInterface
     */
    public function subscribeUser(UserInterface $user, array $attributes = []): null|SubscriberEntityInterface
    {
        if ($user->email() === '' && $user->smartphone() === '') {
            return null;
        }

        if ($subscriber = $this->findByIdentity(email: $user->email(), smartphone: $user->smartphone())) {

            $primaryAddress = $user->address();
            
            return $this->updateById(id: $subscriber->id(), attributes: array_merge([
                'user_id' => $user->id(),
                'email' => $user->email(),
                'smartphone' => $user->smartphone(),
                'salutation' => $primaryAddress->salutation(),
                'firstname' => $primaryAddress->firstname(),
                'lastname' => $primaryAddress->lastname(),
                'locale' => $user->locale(),
                'verified' => $user->getVerified(),
            ], $attributes));
        }
        
        $primaryAddress = $user->address();
        
        return $this->create(attributes: array_merge([
            'status' => 'unconfirmed',
            'user_id' => $user->id(),
            'email' => $user->email(),
            'smartphone' => $user->smartphone(),
            'salutation' => $primaryAddress->salutation(),
            'firstname' => $primaryAddress->firstname(),
            'lastname' => $primaryAddress->lastname(),
            'locale' => $user->locale(),
            'verified' => $user->getVerified(),
        ], $attributes));
    }
    
    /**
     * Unsubscribe user from the newsletter.
     *
     * @param UserInterface $user
     * @return null|SubscriberEntityInterface
     */
    public function unsubscribeUser(UserInterface $user): null|SubscriberEntityInterface
    {
        if ($subscriber = $this->findByIdentity(email: $user->email(), smartphone: $user->smartphone())) {
            return $this->deleteById(id: $subscriber->id());
        }
        
        return null;
    }
    
    /**
     * Returns true if address has subscribed to newsletter, otherwise false.
     *
     * @param AddressInterface $address
     * @return bool
     */
    public function hasSubscribedAddress(AddressInterface $address): bool
    {
        return (bool)$this->findByIdentity(email: $address->email(), smartphone: $address->smartphone());
    }
    
    /**
     * Subscribe address to the newsletter or update if exists.
     *
     * @param AddressInterface $address
     * @param array<string, mixed> $attributes
     * @return null|SubscriberEntityInterface
     */
    public function subscribeAddress(AddressInterface $address, array $attributes = []): null|SubscriberEntityInterface
    {
        if ($address->email() === '' && $address->smartphone() === '') {
            return null;
        }
        
        if ($subscriber = $this->findByIdentity(email: $address->email(), smartphone: $address->smartphone())) {

            return $this->updateById(id: $subscriber->id(), attributes: array_merge([
                'user_id' => $address->userId(),
                'email' => $address->email(),
                'smartphone' => $address->smartphone(),
                'salutation' => $address->salutation(),
                'firstname' => $address->firstname(),
                'lastname' => $address->lastname(),
                'locale' => $address->locale(),
            ], $attributes));
        }
        
        return $this->create(attributes: array_merge([
            'status' => 'unconfirmed',
            'user_id' => $address->userId(),
            'email' => $address->email(),
            'smartphone' => $address->smartphone(),
            'salutation' => $address->salutation(),
            'firstname' => $address->firstname(),
            'lastname' => $address->lastname(),
            'locale' => $address->locale(),
        ], $attributes));
    }
    
    /**
     * Unsubscribe address from the newsletter.
     *
     * @param AddressInterface $address
     * @return null|SubscriberEntityInterface
     */
    public function unsubscribeAddress(AddressInterface $address): null|SubscriberEntityInterface
    {
        if ($subscriber = $this->findByIdentity(email: $address->email(), smartphone: $address->smartphone())) {
            return $this->deleteById(id: $subscriber->id());
        }
        
        return null;
    }
    
    /**
     * Returns the found subscriber using the specified identity parameters.
     *
     * @param string $email
     * @param string $smartphone
     * @return null|SubscriberEntityInterface
     */
    public function findByIdentity(string $email = '', string $smartphone = ''): null|SubscriberEntityInterface
    {
        $query = $this->query();
        
        if ($email === '' && $smartphone === '') {
            return null;
        }
        
        if ($email !== '') {
            $query->orWhere('email', '=', $email);
        }
        
        if ($smartphone !== '') {
            $query->orWhere('smartphone', '=', $smartphone);
        }
        
        return $this->createEntityOrNull(
            item: $query->first(),
        );
    }
}