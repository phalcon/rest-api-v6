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

namespace Phalcon\Api\Tests\Unit\Domain\Infrastructure\Encryption;

use Phalcon\ADR\Container\AdrProvider;
use Phalcon\Api\Container\ApiProvider;
use Phalcon\Api\Domain\Infrastructure\Encryption\TokenIdentity;
use Phalcon\Api\Tests\AbstractUnitTestCase;
use Phalcon\Container\Container;

use function getenv;
use function putenv;

final class TokenIdentityTest extends AbstractUnitTestCase
{
    public function testIssuerAppliesTheDefaultWhenEnvironmentVariableIsUnset(): void
    {
        /** @var string|null $previousEnv */
        $previousEnv    = $_ENV['TOKEN_ISSUER'] ?? null;
        $previousGetenv = getenv('TOKEN_ISSUER');

        unset($_ENV['TOKEN_ISSUER']);
        putenv('TOKEN_ISSUER');

        try {
            /** @var TokenIdentity $identity */
            $identity = $this->newContainer()->get(TokenIdentity::class);

            $this->assertSame('https://rest-api.phalcon.io', $identity->issuer());
        } finally {
            $this->restoreTokenIssuer($previousEnv, $previousGetenv);
        }
    }

    public function testIssuerIsReadFromTheEnvironmentVariable(): void
    {
        /** @var string|null $previousEnv */
        $previousEnv    = $_ENV['TOKEN_ISSUER'] ?? null;
        $previousGetenv = getenv('TOKEN_ISSUER');

        $_ENV['TOKEN_ISSUER'] = 'https://issuer.test.invalid';
        putenv('TOKEN_ISSUER=https://issuer.test.invalid');

        try {
            /** @var TokenIdentity $identity */
            $identity = $this->newContainer()->get(TokenIdentity::class);

            $this->assertSame('https://issuer.test.invalid', $identity->issuer());
        } finally {
            $this->restoreTokenIssuer($previousEnv, $previousGetenv);
        }
    }

    public function testIssuerIsTheConfiguredValue(): void
    {
        $identity = new TokenIdentity('https://example.com');

        $this->assertSame('https://example.com', $identity->issuer());
    }

    public function testTokenIdIsUniquePerCall(): void
    {
        $identity = new TokenIdentity('https://example.com');

        $first  = $identity->tokenId();
        $second = $identity->tokenId();

        /**
         * usr_token_id carries a unique index, so two users created in the
         * same request must not collide.
         */
        $this->assertNotSame($first, $second);
        $this->assertMatchesRegularExpression('#^[0-9a-f]{32}$#', $first);
    }

    public function testTokenPasswordIsUniqueAndLongEnoughToSignWith(): void
    {
        $identity = new TokenIdentity('https://example.com');

        $first  = $identity->tokenPassword();
        $second = $identity->tokenPassword();

        $this->assertNotSame($first, $second);
        $this->assertMatchesRegularExpression('#^[0-9a-f]{64}$#', $first);
    }

    private function newContainer(): Container
    {
        $container = new Container();

        (new AdrProvider())->provide($container);
        (new ApiProvider())->provide($container);

        return $container;
    }

    private function restoreTokenIssuer(string|null $previousEnv, string|false $previousGetenv): void
    {
        if ($previousEnv === null) {
            unset($_ENV['TOKEN_ISSUER']);
        } else {
            $_ENV['TOKEN_ISSUER'] = $previousEnv;
        }

        if ($previousGetenv === false) {
            putenv('TOKEN_ISSUER');
        } else {
            putenv('TOKEN_ISSUER=' . $previousGetenv);
        }
    }
}
