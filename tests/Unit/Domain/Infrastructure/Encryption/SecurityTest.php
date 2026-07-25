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

use Phalcon\Api\Domain\Infrastructure\Encryption\Security;
use Phalcon\Api\Tests\AbstractUnitTestCase;

use function password_hash;
use function str_starts_with;

use const PASSWORD_ARGON2I;

final class SecurityTest extends AbstractUnitTestCase
{
    public function testHashesWithArgon2id(): void
    {
        /** @var Security $security */
        $security = $this->container->get(Security::class);

        $hashed = $security->hash($this->getStrongPassword());

        $this->assertTrue(str_starts_with($hashed, '$argon2id$'));
        $this->assertFalse($security->needsRehash($hashed));
    }

    public function testPasswordsHashedWithTheOlderAlgorithmStillVerify(): void
    {
        /** @var Security $security */
        $security = $this->container->get(Security::class);
        $password = $this->getStrongPassword();

        /**
         * Written the way the application used to write it. Changing the
         * algorithm must not lock anybody out: password_verify() reads the
         * algorithm out of the hash, so this still matches.
         */
        $legacy = password_hash($password, PASSWORD_ARGON2I);

        $this->assertTrue($security->verify($password, $legacy));

        /**
         * It is still a candidate for upgrading on the next login.
         */
        $this->assertTrue($security->needsRehash($legacy));
    }

    public function testSecurity(): void
    {
        /** @var Security $security */
        $security = $this->container->get(Security::class);
        $password = $this->getStrongPassword();

        $hashed = $security->hash($password);

        $actual = $security->verify($password, $hashed);
        $this->assertTrue($actual);
    }
}
