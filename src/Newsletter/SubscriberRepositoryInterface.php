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

use Tobento\App\User\UserInterface;
use Tobento\Service\Repository\RepositoryInterface;
use Tobento\Service\User\AddressInterface;

interface SubscriberRepositoryInterface extends RepositoryInterface
{
    /**
     * Returns true if user has subscribed to newsletter, otherwise false.
     *
     * @param UserInterface $user
     * @return bool
     */
    public function hasSubscribedUser(UserInterface $user): bool;
    
    /**
     * Subscribe user to the newsletter or update if exists.
     *
     * @param UserInterface $user
     * @param array<string, mixed> $attributes
     * @return null|SubscriberEntityInterface
     */
    public function subscribeUser(UserInterface $user, array $attributes = []): null|SubscriberEntityInterface;
    
    /**
     * Unsubscribe user from the newsletter.
     *
     * @param UserInterface $user
     * @return null|SubscriberEntityInterface
     */
    public function unsubscribeUser(UserInterface $user): null|SubscriberEntityInterface;
    
    /**
     * Returns true if address has subscribed to newsletter, otherwise false.
     *
     * @param AddressInterface $address
     * @return bool
     */
    public function hasSubscribedAddress(AddressInterface $address): bool;
    
    /**
     * Subscribe address to the newsletter or update if exists.
     *
     * @param AddressInterface $address
     * @param array<string, mixed> $attributes
     * @return null|SubscriberEntityInterface
     */
    public function subscribeAddress(AddressInterface $address, array $attributes = []): null|SubscriberEntityInterface;
    
    /**
     * Unsubscribe address from the newsletter.
     *
     * @param AddressInterface $address
     * @return null|SubscriberEntityInterface
     */
    public function unsubscribeAddress(AddressInterface $address): null|SubscriberEntityInterface;
    
    /**
     * Returns the found subscriber using the specified identity parameters.
     *
     * @param string $email
     * @param string $smartphone
     * @return null|SubscriberEntityInterface
     */
    public function findByIdentity(string $email = '', string $smartphone = ''): null|SubscriberEntityInterface;
}