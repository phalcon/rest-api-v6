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

use function bin2hex;
use function random_bytes;

/**
 * Produces the per-user token credentials.
 *
 * These used to arrive in the request body, which let any caller rewrite
 * another account's signing secret. They are server-side facts now.
 *
 * The issuer is one application-wide value; tokenId and tokenPassword are
 * per-user and random. random_bytes() is the cryptographically secure source -
 * tokenPassword is an HMAC key and must never come from a predictable one.
 */
final readonly class TokenIdentity
{
    public function __construct(
        private string $issuer,
    ) {
    }

    /**
     * @return string
     */
    public function issuer(): string
    {
        return $this->issuer;
    }

    /**
     * 32 hex characters. usr_token_id is uniquely indexed and limited to 128.
     *
     * @return string
     */
    public function tokenId(): string
    {
        return bin2hex(random_bytes(16));
    }

    /**
     * 68 characters - a four character prefix and 64 hex characters, or 256
     * bits of entropy for the HMAC key. usr_token_password is limited to 128.
     *
     * The 'Aa1!' prefix is not decoration. Builder::setPassphrase() refuses to
     * sign with a passphrase that lacks an uppercase letter, a lowercase
     * letter, a digit or a non-word character, and hex supplies only two of
     * those four. The prefix satisfies all four by construction, which is the
     * only acceptable property here: a value derived from raw random bytes
     * satisfies that rule most of the time, and an account that is
     * intermittently unable to authenticate is worse than one that never can.
     *
     * The constant prefix costs no entropy. All 256 bits remain in the random
     * half - an HMAC key's strength is how much of it cannot be guessed, not
     * whether its format is a secret.
     *
     * @return string
     */
    public function tokenPassword(): string
    {
        return 'Aa1!' . bin2hex(random_bytes(32));
    }
}
