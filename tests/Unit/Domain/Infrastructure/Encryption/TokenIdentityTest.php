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

use Phalcon\Api\Domain\Infrastructure\Encryption\TokenIdentity;
use Phalcon\Api\Tests\AbstractUnitTestCase;

final class TokenIdentityTest extends AbstractUnitTestCase
{
    public function testIssuerIsTheConfiguredValue(): void
    {
        $identity = new TokenIdentity('https://example.com');

        $this->assertSame('https://example.com', $identity->issuer());
    }

    public function testResolvesFromTheContainer(): void
    {
        /** @var TokenIdentity $identity */
        $identity = $this->container->get(TokenIdentity::class);

        $this->assertInstanceOf(TokenIdentity::class, $identity);
        $this->assertNotEmpty($identity->issuer());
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
}
