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
use Phalcon\Api\Domain\Application\User\Handler\UserPostHandler;
use Phalcon\Api\Domain\Application\User\Service\UserPostService;
use Phalcon\Api\Domain\Infrastructure\DataSource\User\Mapper\UserMapper;
use Phalcon\Api\Domain\Infrastructure\DataSource\User\Repository\UserRepository;
use Phalcon\Api\Domain\Infrastructure\Env\EnvManager;
use Phalcon\Api\Tests\AbstractUnitTestCase;
use Phalcon\Support\Registry;

use function array_key_first;
use function strip_tags;
use function uniqid;

final class UserServicePostTest extends AbstractUnitTestCase
{
    public function testIgnoresClientSuppliedTokenCredentials(): void
    {
        /** @var UserPostService $service */
        $service = $this->container->get(UserPostService::class);

        $userData = $this->getNewUserData();

        $payload = $service->__invoke(
            [
                'status'        => 1,
                'email'         => $userData['usr_email'],
                'password'      => $this->getStrongPassword(),
                'nameFirst'     => $userData['usr_name_first'],
                'nameLast'      => $userData['usr_name_last'],
                'issuer'        => 'https://attacker.example',
                'tokenId'       => 'attacker-token-id',
                'tokenPassword' => 'attacker-secret',
            ]
        );

        $result = $payload->getResult();
        $record = $result[array_key_first($result)];

        $dbUser = $this->getFromDatabase(
            'co_users',
            [
                'usr_id' => $record['id'],
            ]
        );

        /**
         * The three fields are server-side facts. A client that names them is
         * ignored, and the row still gets usable credentials - the columns are
         * NOT NULL and usr_token_id is uniquely indexed.
         */
        $this->assertNotSame('https://attacker.example', $dbUser[0]['usr_issuer']);
        $this->assertNotSame('attacker-token-id', $dbUser[0]['usr_token_id']);
        $this->assertNotSame('attacker-secret', $dbUser[0]['usr_token_password']);

        $this->assertMatchesRegularExpression('#^[0-9a-f]{32}$#', $dbUser[0]['usr_token_id']);
        $this->assertMatchesRegularExpression('#^Aa1![0-9a-f]{64}$#', $dbUser[0]['usr_token_password']);
        $this->assertNotEmpty($dbUser[0]['usr_issuer']);
    }

    public function testServiceFailureNoIdReturned(): void
    {
        $userRepository = $this
            ->getMockBuilder(UserRepository::class)
            ->disableOriginalConstructor()
            ->onlyMethods(
                [
                    'insert',
                ]
            )
            ->getMock()
        ;
        $userRepository->method('insert')->willReturn(0);

        $this->container->set(UserRepository::class, $userRepository);

        /** @var UserPostService $service */
        $service = $this->container->get(UserPostService::class);
        /** @var UserMapper $userMapper */
        $userMapper = $this->container->get(UserMapper::class);
        /** @var Registry $registry */
        $registry = $this->container->get(Registry::class);

        $userData           = $this->getNewUserData();
        $userData['usr_id'] = 1;

        /**
         * $userData is a db record. We need a domain object here
         */
        $domainUser = $userMapper->domain($userData);
        /**
         * Store the domain user in the registry - to be used for *_usr_id
         * field updates
         */
        $registry->set('user', $domainUser);

        $domainData = $this->getCreateInput($userData);

        $payload = $service->__invoke($domainData);

        $expected = Status::ERROR;
        $actual   = $payload->getStatus();
        $this->assertSame($expected, $actual);

        $errors = $payload->getMessages();

        $expected = [['Cannot create database record: No id returned']];
        $actual   = $errors;
        $this->assertSame($expected, $actual);
    }

    public function testServiceFailurePdoError(): void
    {
        $message        = uniqid('pdo-error-');
        $userRepository = $this
            ->getMockBuilder(UserRepository::class)
            ->disableOriginalConstructor()
            ->onlyMethods(
                [
                    'insert',
                ]
            )
            ->getMock()
        ;
        $userRepository
            ->method('insert')
            ->willThrowException(new PDOException($message))
        ;

        $this->container->set(UserRepository::class, $userRepository);

        /** @var UserPostService $service */
        $service = $this->container->get(UserPostService::class);
        /** @var UserMapper $userMapper */
        $userMapper = $this->container->get(UserMapper::class);
        /** @var Registry $registry */
        $registry = $this->container->get(Registry::class);
        /** @var EnvManager $env */
        $env = $this->container->get(EnvManager::class);

        $userData           = $this->getNewUserData();
        $userData['usr_id'] = 1;

        /**
         * $userData is a db record. We need a domain object here
         */
        $domainUser = $userMapper->domain($userData);
        /**
         * Store the domain user in the registry - to be used for *_usr_id
         * field updates
         */
        $registry->set('user', $domainUser);

        $domainData = $this->getCreateInput($userData);

        $payload = $service->__invoke($domainData);

        $expected = Status::ERROR;
        $actual   = $payload->getStatus();
        $this->assertSame($expected, $actual);

        $errors = $payload->getMessages();

        $expected = [['Cannot create database record: ' . $message]];
        $actual   = $errors;
        $this->assertSame($expected, $actual);
        /**
         * Also check the logger if the message was logged
         */
        /** @var string $logName */
        $logName = $env->get('LOG_FILENAME', 'rest-api');
        /** @var string $logPath */
        $logPath = $env->get('LOG_PATH', 'storage/logs/');
        $logFile = $env->appPath($logPath) . '/' . $logName . '.log';

        $message = sprintf(
            '[error] %s: %s',
            UserPostHandler::class,
            $message
        );
        $this->assertFileContentsContains($logFile, $message);
    }

    public function testServiceFailureValidation(): void
    {
        /** @var UserPostService $service */
        $service = $this->container->get(UserPostService::class);
        /** @var UserMapper $userMapper */
        $userMapper = $this->container->get(UserMapper::class);

        $userData = $this->getNewUserData();

        unset($userData['usr_email']);

        /**
         * $userData is a db record. We need a domain object here
         */
        $domainUser = $userMapper->domain($userData);
        $domainData = $domainUser->toArray();

        $payload = $service->__invoke($domainData);

        $expected = Status::NOT_VALID;
        $actual   = $payload->getStatus();
        $this->assertSame($expected, $actual);

        $errors = $payload->getMessages();

        $expected = [
            ['Field email is required'],
            ['Field email must be an email address'],
            ['Field password is required'],
        ];
        $actual   = $errors;
        $this->assertSame($expected, $actual);
    }

    public function testServiceSuccess(): void
    {
        /** @var UserPostService $service */
        $service = $this->container->get(UserPostService::class);
        /** @var UserMapper $userMapper */
        $userMapper = $this->container->get(UserMapper::class);
        /** @var Registry $registry */
        $registry = $this->container->get(Registry::class);

        $userData = $this->getNewUserData();

        /**
         * $userData is a db record. We need a domain object here
         */
        $domainUser = $userMapper->domain($userData);
        /**
         * Store the domain user in the registry - to be used for *_usr_id
         * field updates
         */
        $registry->set('user', $domainUser);

        $domainData = $this->getCreateInput($userData);

        $payload = $service->__invoke($domainData);

        $expected = Status::CREATED;
        $actual   = $payload->getStatus();
        $this->assertSame($expected, $actual);

        $data = $payload->getResult();

        $userId = array_key_first($data);

        $this->assertGreaterThan(0, $userId);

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

        $actual = $data['preferences'];
        $this->assertNull($actual);

        $expected = $domainData['createdDate'];
        $actual   = $data['createdDate'];
        $this->assertSame($expected, $actual);

        $expected = $domainUser->id;
        $actual   = $data['createdUserId'];
        $this->assertSame($expected, $actual);

        $expected = $domainData['updatedDate'];
        $actual   = $data['updatedDate'];
        $this->assertSame($expected, $actual);

        $expected = $domainUser->id;
        $actual   = $data['updatedUserId'];
        $this->assertSame($expected, $actual);
    }

    public function testServiceSuccessEmptyDates(): void
    {
        $now   = new DateTimeImmutable();
        $today = $now->format('Y-m-d');
        /** @var UserPostService $service */
        $service = $this->container->get(UserPostService::class);
        /** @var UserMapper $userMapper */
        $userMapper = $this->container->get(UserMapper::class);
        /** @var Registry $registry */
        $registry = $this->container->get(Registry::class);

        $userData = $this->getNewUserData();
        unset(
            $userData['usr_created_date'],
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

        $domainData = $this->getCreateInput($userData);

        $payload = $service->__invoke($domainData);

        $expected = Status::CREATED;
        $actual   = $payload->getStatus();
        $this->assertSame($expected, $actual);

        $data = $payload->getResult();

        $userId = array_key_first($data);

        $this->assertGreaterThan(0, $userId);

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

        $actual = $data['preferences'];
        $this->assertNull($actual);

        $actual = $data['createdDate'];
        $this->assertStringContainsString($today, $actual);

        $expected = 0;
        $actual   = $data['createdUserId'];
        $this->assertSame($expected, $actual);

        $actual = $data['updatedDate'];
        $this->assertStringContainsString($today, $actual);

        $expected = 0;
        $actual   = $data['updatedUserId'];
        $this->assertSame($expected, $actual);
    }

    /**
     * Builds the create-service input from raw usr_* fixture data.
     *
     * toArray() is the response shape and deliberately omits authentication
     * material; the create validator still requires the password on input, so
     * it is restored here from the raw fixture data. The token credentials are
     * not - they are generated server side and cannot be supplied.
     *
     * @param array<string, mixed> $userData
     *
     * @return array<string, mixed>
     */
    private function getCreateInput(array $userData): array
    {
        /** @var UserMapper $userMapper */
        $userMapper = $this->container->get(UserMapper::class);

        return $userMapper->domain($userData)->toArray() + [
            'password' => $userData['usr_password'],
        ];
    }
}
