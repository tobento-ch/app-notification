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

namespace Tobento\App\Notification\Test\Newsletter;

use PHPUnit\Framework\TestCase;
use Tobento\App\Notification\Newsletter\SubscriberEntityFactory;
use Tobento\App\Notification\Newsletter\SubscriberRepositoryInterface;
use Tobento\App\Notification\Newsletter\SubscriberStorageRepository;
use Tobento\App\User\User;
use Tobento\Service\Storage\InMemoryStorage;
use Tobento\Service\User\Address;
use Tobento\Service\User\Addresses;

class SubscriberStorageRepositoryTest extends TestCase
{
    protected function createSubsciberRepository(): SubscriberRepositoryInterface
    {
        return new SubscriberStorageRepository(
            storage: new InMemoryStorage([]),
            table: 'newsletter_subscribers',
            entityFactory: new SubscriberEntityFactory(),
        );
    }

    public function testHasSubscribedUserMethod()
    {
        $repo = $this->createSubsciberRepository();
        
        $this->assertFalse($repo->hasSubscribedUser(user: new User()));
        $this->assertFalse($repo->hasSubscribedUser(user: new User(email: 'tom@example.com')));
        $this->assertFalse($repo->hasSubscribedUser(user: new User(email: 'tom@example.com', smartphone: '111222333')));
        
        $repo->create(['email' => 'tom@example.com', 'smartphone' => '111222333']);
        $repo->create(['email' => 'tim@example.com']);
        $repo->create(['smartphone' => '999888777']);
        
        $this->assertTrue($repo->hasSubscribedUser(user: new User(email: 'tom@example.com')));
        $this->assertTrue($repo->hasSubscribedUser(user: new User(email: 'tom@example.com', smartphone: '111222333')));
        $this->assertTrue($repo->hasSubscribedUser(user: new User(smartphone: '111222333')));
        $this->assertTrue($repo->hasSubscribedUser(user: new User(email: 'tim@example.com')));
        $this->assertTrue($repo->hasSubscribedUser(user: new User(smartphone: '999888777')));
    }
    
    public function testSubscribeUserMethod()
    {
        $repo = $this->createSubsciberRepository();
        
        $subscriber = $repo->subscribeUser(user: new User(
            email: 'tom@example.com',
            smartphone: '111222333',
            locale: 'de',
            id: 5,
        ));
        
        $this->assertSame(1, $repo->count());
        $this->assertSame('unconfirmed', $subscriber->get('status'));
        $this->assertSame('tom@example.com', $subscriber->get('email'));
        $this->assertSame('111222333', $subscriber->get('smartphone'));
        $this->assertSame('de', $subscriber->get('locale'));
        $this->assertSame(5, $subscriber->userId());
        $this->assertSame('', $subscriber->get('salutation'));
        $this->assertSame('', $subscriber->get('firstname'));
        $this->assertSame('', $subscriber->get('lastname'));
        $this->assertSame([], $subscriber->get('verified'));
        
        // Updates:
        $addresses = new Addresses();
        $addresses->address(['key' => 'primary', 'salutation' => 'mr', 'firstname' => 'Tom', 'lastname' => 'Doe']);
        
        $user = new User(
            email: 'tom@example.com',
            smartphone: '111222333',
            locale: 'de',
            id: 5,
            addresses: $addresses,
        );
        
        $user->setVerified(['email' => '2025-09-24 00:00:00']);
        
        $subscriber = $repo->subscribeUser(user: $user);
        
        $this->assertSame(1, $repo->count());
        $this->assertSame('unconfirmed', $subscriber->get('status'));
        $this->assertSame('tom@example.com', $subscriber->get('email'));
        $this->assertSame('111222333', $subscriber->get('smartphone'));
        $this->assertSame('de', $subscriber->get('locale'));
        $this->assertSame(5, $subscriber->userId());
        $this->assertSame('mr', $subscriber->get('salutation'));
        $this->assertSame('Tom', $subscriber->get('firstname'));
        $this->assertSame('Doe', $subscriber->get('lastname'));
        $this->assertSame(['email' => '2025-09-24 00:00:00'], $subscriber->get('verified'));
    }
    
    public function testSubscribeUserMethodWithAttributes()
    {
        $repo = $this->createSubsciberRepository();
        
        $addresses = new Addresses();
        $addresses->address(['key' => 'primary', 'salutation' => 'mr', 'firstname' => 'Tom', 'lastname' => 'Doe']);
        
        $subscriber = $repo->subscribeUser(user: new User(
            email: 'tom@example.com',
            smartphone: '111222333',
            locale: 'de',
            id: 5,
            addresses: $addresses,
        ), attributes: [
            'status' => 'active',
            'email' => 'tim@example.com',
            'smartphone' => '999888777',
            'locale' => 'fr',
            'user_id' => 10,
            'salutation' => 'ms',
            'firstname' => 'Tim',
            'lastname' => 'Colin',
        ]);
        
        $this->assertSame(1, $repo->count());
        $this->assertSame('active', $subscriber->get('status'));
        $this->assertSame('tim@example.com', $subscriber->get('email'));
        $this->assertSame('999888777', $subscriber->get('smartphone'));
        $this->assertSame('fr', $subscriber->get('locale'));
        $this->assertSame(10, $subscriber->userId());
        $this->assertSame('ms', $subscriber->get('salutation'));
        $this->assertSame('Tim', $subscriber->get('firstname'));
        $this->assertSame('Colin', $subscriber->get('lastname'));
    }
    
    public function testSubscribeUserMethodReturnsNullIfNoEmailAndSmartphone()
    {
        $repo = $this->createSubsciberRepository();

        $this->assertNull($repo->subscribeUser(user: new User(id: 5)));
    }
    
    public function testUnsubscribeUserMethod()
    {
        $repo = $this->createSubsciberRepository();
        
        $repo->subscribeUser(user: new User(email: 'tom@example.com'));
        
        $this->assertSame(1, $repo->count());
        
        $subscriber = $repo->unsubscribeUser(user: new User(email: 'tom@example.com'));
        
        $this->assertSame(0, $repo->count());
        $this->assertSame('tom@example.com', $subscriber->get('email'));
        
        // with smarthpone:
        $repo->subscribeUser(user: new User(smartphone: '111222333'));
        
        $this->assertSame(1, $repo->count());
        
        $subscriber = $repo->unsubscribeUser(user: new User(smartphone: '111222333'));
        
        $this->assertSame(0, $repo->count());
        $this->assertSame('111222333', $subscriber->get('smartphone'));
    }
    
    public function testUnsubscribeUserMethodIfNotSubscribed()
    {
        $repo = $this->createSubsciberRepository();

        $this->assertNull($repo->unsubscribeUser(user: new User(email: 'tom@example.com')));
    }
    
    public function testHasSubscribedAddressMethod()
    {
        $repo = $this->createSubsciberRepository();
        
        $this->assertFalse($repo->hasSubscribedAddress(address: new Address(key: 'primary')));
        $this->assertFalse($repo->hasSubscribedAddress(address: new Address(key: 'primary', email: 'tom@example.com')));
        $this->assertFalse($repo->hasSubscribedAddress(address: new Address(key: 'primary', email: 'tom@example.com', smartphone: '111222333')));
        
        $repo->create(['email' => 'tom@example.com', 'smartphone' => '111222333']);
        $repo->create(['email' => 'tim@example.com']);
        $repo->create(['smartphone' => '999888777']);
        
        $this->assertTrue($repo->hasSubscribedAddress(address: new Address(key: 'primary', email: 'tom@example.com')));
        $this->assertTrue($repo->hasSubscribedAddress(address: new Address(key: 'primary', email: 'tom@example.com', smartphone: '111222333')));
        $this->assertTrue($repo->hasSubscribedAddress(address: new Address(key: 'primary', smartphone: '111222333')));
        $this->assertTrue($repo->hasSubscribedAddress(address: new Address(key: 'primary', email: 'tim@example.com')));
        $this->assertTrue($repo->hasSubscribedAddress(address: new Address(key: 'primary', smartphone: '999888777')));
    }
    
    public function testSubscribeAddressMethod()
    {
        $repo = $this->createSubsciberRepository();
        
        $subscriber = $repo->subscribeAddress(address: new Address(
            key: 'primary',
            email: 'tom@example.com',
            smartphone: '111222333',
            locale: 'de',
        ));
        
        $this->assertSame(1, $repo->count());
        $this->assertSame('unconfirmed', $subscriber->get('status'));
        $this->assertSame('tom@example.com', $subscriber->get('email'));
        $this->assertSame('111222333', $subscriber->get('smartphone'));
        $this->assertSame('de', $subscriber->get('locale'));
        $this->assertSame(0, $subscriber->userId());
        $this->assertSame('', $subscriber->get('salutation'));
        $this->assertSame('', $subscriber->get('firstname'));
        $this->assertSame('', $subscriber->get('lastname'));
        
        // Updates:
        $subscriber = $repo->subscribeAddress(address: new Address(
            key: 'primary',
            email: 'tom@example.com',
            smartphone: '111222333',
            locale: 'fr',
            userId: 5,
            salutation: 'mr',
            firstname: 'Tom',
            lastname: 'Doe',
        ));
        
        $this->assertSame(1, $repo->count());
        $this->assertSame('unconfirmed', $subscriber->get('status'));
        $this->assertSame('tom@example.com', $subscriber->get('email'));
        $this->assertSame('111222333', $subscriber->get('smartphone'));
        $this->assertSame('fr', $subscriber->get('locale'));
        $this->assertSame(5, $subscriber->userId());
        $this->assertSame('mr', $subscriber->get('salutation'));
        $this->assertSame('Tom', $subscriber->get('firstname'));
        $this->assertSame('Doe', $subscriber->get('lastname'));
    }
    
    public function testSubscribeAddressMethodWithAttributes()
    {
        $repo = $this->createSubsciberRepository();

        $subscriber = $repo->subscribeAddress(address: new Address(
            key: 'primary',
            email: 'tom@example.com',
            smartphone: '111222333',
            locale: 'de',
            userId: 5,
            salutation: 'mr',
            firstname: 'Tom',
            lastname: 'Doe',
        ), attributes: [
            'status' => 'active',
            'email' => 'tim@example.com',
            'smartphone' => '999888777',
            'locale' => 'fr',
            'user_id' => 10,
            'salutation' => 'ms',
            'firstname' => 'Tim',
            'lastname' => 'Colin',
        ]);
        
        $this->assertSame(1, $repo->count());
        $this->assertSame('active', $subscriber->get('status'));
        $this->assertSame('tim@example.com', $subscriber->get('email'));
        $this->assertSame('999888777', $subscriber->get('smartphone'));
        $this->assertSame('fr', $subscriber->get('locale'));
        $this->assertSame(10, $subscriber->userId());
        $this->assertSame('ms', $subscriber->get('salutation'));
        $this->assertSame('Tim', $subscriber->get('firstname'));
        $this->assertSame('Colin', $subscriber->get('lastname'));
    }
    
    public function testSubscribeAddressMethodReturnsNullIfNoEmailAndSmartphone()
    {
        $repo = $this->createSubsciberRepository();

        $this->assertNull($repo->subscribeAddress(address: new Address(key: 'primary')));
    }
    
    public function testUnsubscribeAddressMethod()
    {
        $repo = $this->createSubsciberRepository();
        
        $repo->subscribeAddress(address: new Address(key: 'primary', email: 'tom@example.com'));
        
        $this->assertSame(1, $repo->count());
        
        $subscriber = $repo->unsubscribeAddress(address: new Address(key: 'primary', email: 'tom@example.com'));
        
        $this->assertSame(0, $repo->count());
        $this->assertSame('tom@example.com', $subscriber->get('email'));
        
        // with smarthpone:
        $repo->subscribeAddress(address: new Address(key: 'primary', smartphone: '111222333'));
        
        $this->assertSame(1, $repo->count());
        
        $subscriber = $repo->unsubscribeAddress(address: new Address(key: 'primary', smartphone: '111222333'));
        
        $this->assertSame(0, $repo->count());
        $this->assertSame('111222333', $subscriber->get('smartphone'));
    }
    
    public function testUnsubscribeAddressMethodReturnsNullIfWasNotSubscribed()
    {
        $repo = $this->createSubsciberRepository();
        
        $this->assertNull($repo->unsubscribeAddress(address: new Address(key: 'primary', email: 'tom@example.com')));
    }
    
    public function testFindByIdentityMethod()
    {
        $repo = $this->createSubsciberRepository();

        $this->assertNull($repo->findByIdentity(email: 'tom@example.com'));
        $this->assertNull($repo->findByIdentity(email: '555'));
        
        $repo->create(['id' => 5, 'email' => 'tom@example.com', 'smartphone' => '555']);
        
        $this->assertSame(5, $repo->findByIdentity(email: 'tom@example.com')?->id());
        $this->assertSame(5, $repo->findByIdentity(smartphone: '555')?->id());
        $this->assertSame(5, $repo->findByIdentity(email: 'tom@example.com', smartphone: '555')?->id());
        $this->assertSame(5, $repo->findByIdentity(email: 'tom@example.com', smartphone: '333')?->id());
        $this->assertSame(5, $repo->findByIdentity(email: 'tim@example.com', smartphone: '555')?->id());
    }
}