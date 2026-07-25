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

namespace Phalcon\Api\Domain\Infrastructure\Encryption;

use function password_hash;
use function password_needs_rehash;
use function password_verify;

use const PASSWORD_ARGON2ID;

/**
 * Argon2id rather than Argon2i: Argon2i alone is the weaker choice against
 * time-memory trade-off attacks, and Argon2id is the current recommendation.
 *
 * Changing the algorithm does NOT invalidate stored passwords. password_verify()
 * reads the algorithm and parameters out of the hash string itself, so an
 * Argon2i hash written before this change still verifies; only newly written
 * hashes use Argon2id. needsRehash() reports which of the two a stored hash is,
 * so a caller that has somewhere to persist the result can upgrade a password
 * on the next successful login.
 */
final class Security
{
    private const ALGO = PASSWORD_ARGON2ID;

    /**
     * Creates a password hash using password_hash
     *
     * @param string $password
     *
     * @return string
     */
    public function hash(string $password): string
    {
        return password_hash($password, self::ALGO);
    }

    /**
     * Whether a stored hash was written with an older algorithm or weaker
     * parameters than the ones in use now.
     *
     * The plaintext is only available during a successful verify(), so that is
     * the one moment a stored hash can be upgraded. Nothing calls this yet -
     * doing so means writing to the user repository from the login path.
     *
     * @param string $hash
     *
     * @return bool
     */
    public function needsRehash(string $hash): bool
    {
        return password_needs_rehash($hash, self::ALGO);
    }

    /**
     * Checks a plain text password and its hash version to see if they match
     *
     * @param string $password
     * @param string $hash
     *
     * @return bool
     */
    public function verify(string $password, string $hash): bool
    {
        return password_verify($password, $hash);
    }
}
