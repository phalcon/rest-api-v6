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

namespace Phalcon\Api\Tests\Unit\Domain\Application\Auth\Handler;

use Phalcon\ADR\Payload\Status;
use Phalcon\Api\Domain\Application\Auth\Handler\AuthLoginPostHandler;
use Phalcon\Api\Domain\Application\Auth\Handler\AuthLogoutPostHandler;
use Phalcon\Api\Domain\Infrastructure\Constants\Cache as CacheConstants;
use Phalcon\Api\Domain\Infrastructure\DataSource\Auth\DTO\AuthInput;
use Phalcon\Api\Domain\Infrastructure\DataSource\Auth\Sanitizer\AuthSanitizer;
use Phalcon\Api\Domain\Infrastructure\DataSource\User\Mapper\UserMapper;
use Phalcon\Api\Domain\Infrastructure\Enums\Http\HttpCodesEnum;
use Phalcon\Api\Tests\AbstractUnitTestCase;
use Phalcon\Api\Tests\Fixtures\Domain\Migrations\UsersMigration;
use Phalcon\Cache\Cache;

final class LogoutPostHandlerTest extends AbstractUnitTestCase
{
    public function testHandlerEmptyToken(): void
    {
        /** @var AuthLogoutPostHandler $handler */
        $handler = $this->container->get(AuthLogoutPostHandler::class);
        /** @var AuthSanitizer $sanitizer */
        $sanitizer = $this->container->get(AuthSanitizer::class);

        $command = AuthInput::new($sanitizer, []);
        $payload = $handler->__invoke($command);

        $expected = Status::NOT_AUTHENTICATED;
        $actual   = $payload->getStatus();
        $this->assertSame($expected, $actual);

        $actual = $payload->getMessages();

        $expected = HttpCodesEnum::AppTokenNotPresent->error();
        $actual   = $actual[0];
        $this->assertSame($expected, $actual);
    }

    public function testHandlerSuccess(): void
    {
        /** @var UserMapper $userMapper */
        $userMapper = $this->container->get(UserMapper::class);
        /** @var AuthLoginPostHandler $handler */
        $loginHandler = $this->container->get(AuthLoginPostHandler::class);
        /** @var Cache $cache */
        $cache = $this->container->get(Cache::class);
        /** @var AuthLogoutPostHandler $handler */
        $handler = $this->container->get(AuthLogoutPostHandler::class);
        /** @var AuthSanitizer $sanitizer */
        $sanitizer = $this->container->get(AuthSanitizer::class);
        $migration = new UsersMigration($this->getConnection());

        /**
         * Setting the password to something we know
         */
        $password = 'password';

        $dbUser = $this->getNewUser($migration, ['usr_password' => $password]);
        $email  = $dbUser['usr_email'];
        $input  = [
            'email'    => $email,
            'password' => $password,
        ];

        $command = AuthInput::new($sanitizer, $input);
        $payload = $loginHandler->__invoke($command);

        $expected = Status::SUCCESS;
        $actual   = $payload->getStatus();
        $this->assertSame($expected, $actual);

        $data = $payload->getResult();

        $this->assertArrayHasKey('authenticated', $data);

        $authenticated = $data['authenticated'];

        $actual = $authenticated;
        $this->assertTrue($actual);

        $token      = $data['jwt']['token'];
        $domainUser = $userMapper->domain($dbUser);
        $tokenKey   = CacheConstants::getCacheTokenKey($domainUser, $token);

        $actual = $cache->has($tokenKey);
        $this->assertTrue($actual);

        $refreshToken = $data['jwt']['refreshToken'];
        $tokenKey     = CacheConstants::getCacheTokenKey($domainUser, $refreshToken);

        $actual = $cache->has($tokenKey);
        $this->assertTrue($actual);

        $refreshToken = $data['jwt']['refreshToken'];

        /**
         * Logout now
         */
        $input   = [
            'token' => $refreshToken,
        ];
        $command = AuthInput::new($sanitizer, $input);
        $payload = $handler->__invoke($command);

        $expected = Status::SUCCESS;
        $actual   = $payload->getStatus();
        $this->assertSame($expected, $actual);

        $data = $payload->getResult();

        $this->assertArrayHasKey('authenticated', $data);

        $authenticated = $data['authenticated'];

        $actual = $authenticated;
        $this->assertFalse($actual);

        $actual = $cache->has($tokenKey);
        $this->assertFalse($actual);
    }
}
