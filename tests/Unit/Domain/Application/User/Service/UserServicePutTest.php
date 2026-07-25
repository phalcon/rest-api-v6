<?php

/**
 * This file is part of the Phalcon API.
 *
 * (c) Phalcon Team <team@phalcon.io>
 *
 * For the full copyright and license information, please view
 * the LICENSE file that was distributed with this source code.
 */

declare(strict_types=1);

namespace Phalcon\Api\Tests\Unit\Domain\Application\User\Service;

use DateTimeImmutable;
use PDOException;
use Phalcon\ADR\Payload\Status;
use Phalcon\Api\Domain\Application\User\Service\UserPutService;
use Phalcon\Api\Domain\Infrastructure\DataSource\User\Mapper\UserMapper;
use Phalcon\Api\Domain\Infrastructure\DataSource\User\Repository\UserRepository;
use Phalcon\Api\Domain\Infrastructure\Encryption\Security;
use Phalcon\Api\Tests\AbstractUnitTestCase;
use Phalcon\Api\Tests\Fixtures\Domain\Migrations\UsersMigration;
use Phalcon\Support\Registry;

use function date;
use function strip_tags;
use function uniqid;

final class UserServicePutTest extends AbstractUnitTestCase
{
    public function testServiceFailureNoIdReturned(): void
    {
        /** @var UserMapper $userMapper */
        $userMapper = $this->container->get(UserMapper::class);
        /** @var Registry $registry */
        $registry = $this->container->get(Registry::class);
        $userData = $this->getNewUserData();

        $userData['usr_id'] = 1;

        $findByUser = $userMapper->domain($userData);

        $userRepository = $this
            ->getMockBuilder(UserRepository::class)
            ->disableOriginalConstructor()
            ->onlyMethods(
                [
                    'update',
                    'findById',
                ]
            )
            ->getMock()
        ;
        $userRepository->method('update')->willReturn(0);
        $userRepository->method('findById')->willReturn($findByUser);

        $this->container->set(UserRepository::class, $userRepository);

        /** @var UserPutService $service */
        $service = $this->container->get(UserPutService::class);

        /**
         * Update user
         */
        $userData           = $this->getNewUserData();
        $userData['usr_id'] = 1;

        $updateUser = $userMapper->domain($userData);
        /**
         * Store the domain user in the registry - to be used for *_usr_id
         * field updates
         */
        $registry->set('user', $updateUser);

        $updateUser = $updateUser->toArray();

        $payload = $service->__invoke($updateUser);

        $expected = Status::ERROR;
        $actual   = $payload->getStatus();
        $this->assertSame($expected, $actual);

        $errors = $payload->getMessages();

        $expected = [['Cannot update database record: No id returned']];
        $actual   = $errors;
        $this->assertSame($expected, $actual);
    }

    public function testServiceFailurePdoError(): void
    {
        $message = uniqid('pdo-error-');
        /** @var UserMapper $userMapper */
        $userMapper = $this->container->get(UserMapper::class);
        /** @var Registry $registry */
        $registry = $this->container->get(Registry::class);
        $userData = $this->getNewUserData();

        $userData['usr_id'] = 1;

        $findByUser = $userMapper->domain($userData);

        $userRepository = $this
            ->getMockBuilder(UserRepository::class)
            ->disableOriginalConstructor()
            ->onlyMethods(
                [
                    'update',
                    'findById',
                ]
            )
            ->getMock()
        ;
        $userRepository->method('findById')->willReturn($findByUser);
        $userRepository
            ->method('update')
            ->willThrowException(new PDOException($message))
        ;

        $this->container->set(UserRepository::class, $userRepository);

        /** @var UserPutService $service */
        $service = $this->container->get(UserPutService::class);

        $userData           = $this->getNewUserData();
        $userData['usr_id'] = 1;

        /**
         * $userData is a db record. We need a domain object here
         */
        $updateUser = $userMapper->domain($userData);
        /**
         * Store the domain user in the registry - to be used for *_usr_id
         * field updates
         */
        $registry->set('user', $updateUser);

        $updateUser = $updateUser->toArray();

        $payload = $service->__invoke($updateUser);

        $expected = Status::ERROR;
        $actual   = $payload->getStatus();
        $this->assertSame($expected, $actual);

        $errors = $payload->getMessages();

        $expected = [['Cannot update database record: ' . $message]];
        $actual   = $errors;
        $this->assertSame($expected, $actual);
    }

    public function testServiceFailureRecordNotFound(): void
    {
        /** @var UserMapper $userMapper */
        $userMapper = $this->container->get(UserMapper::class);
        /** @var Registry $registry */
        $registry = $this->container->get(Registry::class);
        $userData = $this->getNewUserData();

        $userData['usr_id'] = 1;

        $userRepository = $this
            ->getMockBuilder(UserRepository::class)
            ->disableOriginalConstructor()
            ->onlyMethods(
                [
                    'findById',
                ]
            )
            ->getMock()
        ;
        $userRepository->method('findById')->willReturn(null);

        $this->container->set(UserRepository::class, $userRepository);

        /** @var UserPutService $service */
        $service = $this->container->get(UserPutService::class);

        /**
         * Update user
         */
        $userData           = $this->getNewUserData();
        $userData['usr_id'] = 1;

        $updateUser = $userMapper->domain($userData);
        /**
         * Store the domain user in the registry - to be used for *_usr_id
         * field updates
         */
        $registry->set('user', $updateUser);

        $updateUser = $updateUser->toArray();

        $payload = $service->__invoke($updateUser);

        $expected = Status::NOT_FOUND;
        $actual   = $payload->getStatus();
        $this->assertSame($expected, $actual);

        $errors = $payload->getMessages();

        $expected = [['Record(s) not found']];
        $actual   = $errors;
        $this->assertSame($expected, $actual);
    }

    public function testServiceFailureValidation(): void
    {
        /** @var UserPutService $service */
        $service = $this->container->get(UserPutService::class);
        /** @var UserMapper $userMapper */
        $userMapper = $this->container->get(UserMapper::class);
        /** @var Registry $registry */
        $registry = $this->container->get(Registry::class);
        $userData = $this->getNewUserData();

        $userData['usr_email'] = 'wrong-email';
        unset($userData['usr_id']);

        /**
         * $userData is a db record. We need a domain object here
         */
        $updateUser = $userMapper->domain($userData);
        /**
         * Store the domain user in the registry - to be used for *_usr_id
         * field updates
         */
        $registry->set('user', $updateUser);

        $updateUser = $updateUser->toArray();

        $payload = $service->__invoke($updateUser);

        $expected = Status::NOT_VALID;
        $actual   = $payload->getStatus();
        $this->assertSame($expected, $actual);

        $errors = $payload->getMessages();

        $expected = [
            ['Field email must be an email address'],
            ['Field id is not a valid absolute integer and greater than 0'],
        ];
        $actual   = $errors;
        $this->assertSame($expected, $actual);
    }

    public function testServiceSuccess(): void
    {
        /** @var UserPutService $service */
        $service = $this->container->get(UserPutService::class);
        /** @var UserMapper $userMapper */
        $userMapper = $this->container->get(UserMapper::class);
        /** @var Registry $registry */
        $registry = $this->container->get(Registry::class);

        $migration          = new UsersMigration($this->getConnection());
        $dbUser             = $this->getNewUser($migration);
        $userId             = $dbUser['usr_id'];
        $userData           = $this->getNewUserData();
        $userData['usr_id'] = $userId;
        /**
         * Don't hash the password - UserPutService must hash and persist
         * it, and the database assertion at the end of this test checks
         * that it did
         */
        $userData['usr_password'] = $this->getStrongPassword();

        $userData['usr_created_usr_id'] = 4;

        /**
         * $userData is a db record. We need a domain object here
         */
        $domainUser = $userMapper->domain($userData);
        /**
         * Store the domain user in the registry - to be used for *_usr_id
         * field updates
         */
        $registry->set('user', $domainUser);

        /**
         * toArray() is the response shape and no longer carries the
         * plaintext password; UserPutService still needs it on input to
         * exercise processPassword()'s hashing, so it is restored here
         * from the raw fixture data.
         */
        $domainData = $domainUser->toArray() + [
            'password' => $userData['usr_password'],
        ];

        $payload = $service->__invoke($domainData);

        $expected = Status::UPDATED;
        $actual   = $payload->getStatus();
        $this->assertSame($expected, $actual);

        $data = $payload->getResult();

        $this->assertArrayHasKey($userId, $data);

        $data = $data[$userId];

        $expected = $domainData['status'];
        $actual   = $data['status'];
        $this->assertSame($expected, $actual);

        $expected = $domainData['email'];
        $actual   = $data['email'];
        $this->assertSame($expected, $actual);

        $expected = strip_tags($domainData['namePrefix']);
        $actual   = $data['namePrefix'];
        $this->assertSame($expected, $actual);

        $expected = strip_tags($domainData['nameFirst']);
        $actual   = $data['nameFirst'];
        $this->assertSame($expected, $actual);

        $expected = strip_tags($domainData['nameMiddle']);
        $actual   = $data['nameMiddle'];
        $this->assertSame($expected, $actual);

        $expected = strip_tags($domainData['nameLast']);
        $actual   = $data['nameLast'];
        $this->assertSame($expected, $actual);

        $expected = strip_tags($domainData['nameSuffix']);
        $actual   = $data['nameSuffix'];
        $this->assertSame($expected, $actual);

        $expected = '';
        $actual   = $data['preferences'];
        $this->assertSame($expected, $actual);

        /**
         * These have to be the same on an update
         */
        $expected = $dbUser['usr_created_date'];
        $actual   = $data['createdDate'];
        $this->assertSame($expected, $actual);

        /**
         * These have to be the same on an update
         */
        $expected = 0;
        $actual   = $data['createdUserId'];
        $this->assertSame($expected, $actual);

        $expected = $domainData['updatedDate'];
        $actual   = $data['updatedDate'];
        $this->assertSame($expected, $actual);

        $expected = $domainUser->id;
        $actual   = $data['updatedUserId'];
        $this->assertSame($expected, $actual);

        /**
         * The response no longer carries the password; assert against the
         * persisted row instead. Verifying the plaintext against the stored
         * hash pins the hashing; comparing against the pre-update hash pins
         * that a write actually happened - the seeded row already holds an
         * argon2i hash, so a starts-with check alone would pass even if the
         * update silently never wrote a new password.
         */
        $storedUser = $this->getFromDatabase(
            'co_users',
            [
                'usr_id' => $userId,
            ]
        );

        /** @var Security $security */
        $security = $this->container->get(Security::class);

        $this->assertTrue(
            $security->verify($userData['usr_password'], $storedUser[0]['usr_password'])
        );

        $expected = $dbUser['usr_password'];
        $actual   = $storedUser[0]['usr_password'];
        $this->assertNotSame($expected, $actual);
    }

    public function testServiceSuccessEmptyDates(): void
    {
        $now   = new DateTimeImmutable();
        $today = $now->format('Y-m-d');
        /** @var UserPutService $service */
        $service = $this->container->get(UserPutService::class);
        /** @var UserMapper $userMapper */
        $userMapper = $this->container->get(UserMapper::class);
        /** @var Registry $registry */
        $registry = $this->container->get(Registry::class);

        $migration = new UsersMigration($this->getConnection());
        $dbUser    = $this->getNewUser($migration);

        $userId             = $dbUser['usr_id'];
        $userData           = $this->getNewUserData();
        $userData['usr_id'] = $userId;
        /**
         * Don't hash the password - UserPutService must hash and persist
         * it, and the database assertion at the end of this test checks
         * that it did
         */
        $userData['usr_password'] = $this->getStrongPassword();

        unset(
            $userData['usr_updated_date'],
        );

        /**
         * $userData is a db record. We need a domain object here
         */
        $domainUser = $userMapper->domain($userData);
        /**
         * Store the domain user in the registry - to be used for *_usr_id
         * field updates
         */
        $registry->set('user', $domainUser);

        /**
         * toArray() is the response shape and no longer carries the
         * plaintext password; UserPutService still needs it on input to
         * exercise processPassword()'s hashing, so it is restored here
         * from the raw fixture data.
         */
        $domainData = $domainUser->toArray() + [
            'password' => $userData['usr_password'],
        ];

        $payload = $service->__invoke($domainData);

        $expected = Status::UPDATED;
        $actual   = $payload->getStatus();
        $this->assertSame($expected, $actual);

        $data = $payload->getResult();

        $this->assertArrayHasKey($userId, $data);

        $data = $data[$userId];

        $expected = $domainData['status'];
        $actual   = $data['status'];
        $this->assertSame($expected, $actual);

        $expected = $domainData['email'];
        $actual   = $data['email'];
        $this->assertSame($expected, $actual);

        $expected = strip_tags($domainData['namePrefix']);
        $actual   = $data['namePrefix'];
        $this->assertSame($expected, $actual);

        $expected = strip_tags($domainData['nameFirst']);
        $actual   = $data['nameFirst'];
        $this->assertSame($expected, $actual);

        $expected = strip_tags($domainData['nameMiddle']);
        $actual   = $data['nameMiddle'];
        $this->assertSame($expected, $actual);

        $expected = strip_tags($domainData['nameLast']);
        $actual   = $data['nameLast'];
        $this->assertSame($expected, $actual);

        $expected = strip_tags($domainData['nameSuffix']);
        $actual   = $data['nameSuffix'];
        $this->assertSame($expected, $actual);

        $expected = '';
        $actual   = $data['preferences'];
        $this->assertSame($expected, $actual);

        /**
         * These have to be the same on an update
         */
        $expected = $dbUser['usr_created_date'];
        $actual   = $data['createdDate'];
        $this->assertSame($expected, $actual);

        /**
         * These have to be the same on an update
         */
        $expected = 0;
        $actual   = $data['createdUserId'];
        $this->assertSame($expected, $actual);

        $today  = date('Y-m-d ');
        $actual = $data['updatedDate'];
        $this->assertStringContainsString($today, $actual);

        $expected = $domainUser->id;
        $actual   = $data['updatedUserId'];
        $this->assertSame($expected, $actual);

        /**
         * The response no longer carries the password; assert against the
         * persisted row instead. Verifying the plaintext against the stored
         * hash pins the hashing; comparing against the pre-update hash pins
         * that a write actually happened - the seeded row already holds an
         * argon2i hash, so a starts-with check alone would pass even if the
         * update silently never wrote a new password.
         */
        $storedUser = $this->getFromDatabase(
            'co_users',
            [
                'usr_id' => $userId,
            ]
        );

        /** @var Security $security */
        $security = $this->container->get(Security::class);

        $this->assertTrue(
            $security->verify($userData['usr_password'], $storedUser[0]['usr_password'])
        );

        $expected = $dbUser['usr_password'];
        $actual   = $storedUser[0]['usr_password'];
        $this->assertNotSame($expected, $actual);
    }

    /**
     * The security claim is that the token credentials cannot be set or
     * changed. Creation is guarded by UserServicePostTest; this guards the
     * other half.
     *
     * The property holds structurally - UserMapper::db() does not emit those
     * three columns, so preUpdate() has nothing to overwrite them with - but
     * that is exactly the kind of guarantee a later edit removes silently, so
     * it is pinned against the persisted row here.
     */
    public function testUpdateCannotAlterTokenCredentials(): void
    {
        /** @var UserPutService $service */
        $service = $this->container->get(UserPutService::class);
        /** @var UserMapper $userMapper */
        $userMapper = $this->container->get(UserMapper::class);
        /** @var Registry $registry */
        $registry = $this->container->get(Registry::class);

        $migration = new UsersMigration($this->getConnection());
        $dbUser    = $this->getNewUser($migration);
        $userId    = $dbUser['usr_id'];

        $userData           = $this->getNewUserData();
        $userData['usr_id'] = $userId;

        /**
         * $userData is a db record. We need a domain object here
         */
        $domainUser = $userMapper->domain($userData);
        /**
         * Store the domain user in the registry - to be used for *_usr_id
         * field updates
         */
        $registry->set('user', $domainUser);

        /**
         * A legitimate change rides along with the three fields a client must
         * not be able to touch, so the assertions below can tell "the update
         * refused the token fields" apart from "the update did nothing".
         */
        $nameFirst = uniqid('name-first-');

        $payload = $service->__invoke(
            [
                'id'            => $userId,
                'status'        => $dbUser['usr_status_flag'],
                'nameFirst'     => $nameFirst,
                'issuer'        => 'https://attacker.example',
                'tokenId'       => 'attacker-token-id',
                'tokenPassword' => 'attacker-secret',
            ]
        );

        $expected = Status::UPDATED;
        $actual   = $payload->getStatus();
        $this->assertSame($expected, $actual);

        $storedUser = $this->getFromDatabase(
            'co_users',
            [
                'usr_id' => $userId,
            ]
        );

        /**
         * The legitimate change landed, so the update really did write.
         */
        $expected = $nameFirst;
        $actual   = $storedUser[0]['usr_name_first'];
        $this->assertSame($expected, $actual);

        /**
         * The three the client named did not move.
         */
        $expected = $dbUser['usr_issuer'];
        $actual   = $storedUser[0]['usr_issuer'];
        $this->assertSame($expected, $actual);

        $expected = $dbUser['usr_token_id'];
        $actual   = $storedUser[0]['usr_token_id'];
        $this->assertSame($expected, $actual);

        $expected = $dbUser['usr_token_password'];
        $actual   = $storedUser[0]['usr_token_password'];
        $this->assertSame($expected, $actual);
    }
}
