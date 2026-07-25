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

namespace Phalcon\Api\Tests\Unit\Domain\Infrastructure\DataSource\User\DTO;

use Phalcon\Api\Domain\Infrastructure\DataSource\User\DTO\User;
use Phalcon\Api\Tests\AbstractUnitTestCase;

use function rand;

final class UserTest extends AbstractUnitTestCase
{
    public function testObject(): void
    {
        $userData           = $this->getNewUserData();
        $userData['usr_id'] = rand(1, 100);

        $user = new User(
            $userData['usr_id'],
            $userData['usr_status_flag'],
            $userData['usr_email'],
            $userData['usr_password'],
            $userData['usr_name_prefix'],
            $userData['usr_name_first'],
            $userData['usr_name_middle'],
            $userData['usr_name_last'],
            $userData['usr_name_suffix'],
            $userData['usr_issuer'],
            $userData['usr_token_password'],
            $userData['usr_token_id'],
            $userData['usr_preferences'],
            $userData['usr_created_date'],
            $userData['usr_created_usr_id'],
            $userData['usr_updated_date'],
            $userData['usr_updated_usr_id'],
        );

        $expected = ($userData['usr_name_last'] ?? '')
            . ', '
            . ($userData['usr_name_first'] ?? '')
            . ' '
            . ($userData['usr_name_middle'] ?? '');
        $actual   = $user->fullName();
        $this->assertSame($expected, $actual);

        $expected = [
            'id'            => $userData['usr_id'],
            'status'        => $userData['usr_status_flag'],
            'email'         => $userData['usr_email'],
            'namePrefix'    => $userData['usr_name_prefix'],
            'nameFirst'     => $userData['usr_name_first'],
            'nameMiddle'    => $userData['usr_name_middle'],
            'nameLast'      => $userData['usr_name_last'],
            'nameSuffix'    => $userData['usr_name_suffix'],
            'preferences'   => $userData['usr_preferences'],
            'createdDate'   => $userData['usr_created_date'],
            'createdUserId' => $userData['usr_created_usr_id'],
            'updatedDate'   => $userData['usr_updated_date'],
            'updatedUserId' => $userData['usr_updated_usr_id'],
        ];
        $actual   = $user->toArray();
        $this->assertSame($expected, $actual);
    }

    public function testOmitsAuthenticationMaterial(): void
    {
        $userData           = $this->getNewUserData();
        $userData['usr_id'] = rand(1, 100);

        $user = new User(
            $userData['usr_id'],
            $userData['usr_status_flag'],
            $userData['usr_email'],
            $userData['usr_password'],
            $userData['usr_name_prefix'],
            $userData['usr_name_first'],
            $userData['usr_name_middle'],
            $userData['usr_name_last'],
            $userData['usr_name_suffix'],
            $userData['usr_issuer'],
            $userData['usr_token_password'],
            $userData['usr_token_id'],
            $userData['usr_preferences'],
            $userData['usr_created_date'],
            $userData['usr_created_usr_id'],
            $userData['usr_updated_date'],
            $userData['usr_updated_usr_id'],
        );

        $actual = $user->toArray();

        /**
         * tokenPassword is the HMAC secret JWTToken signs and verifies with.
         * Together with issuer, tokenId and id it is everything needed to mint
         * a valid token for this user, so none of the four may be serialized.
         */
        $this->assertArrayNotHasKey('password', $actual);
        $this->assertArrayNotHasKey('tokenPassword', $actual);
        $this->assertArrayNotHasKey('tokenId', $actual);
        $this->assertArrayNotHasKey('issuer', $actual);

        /**
         * The properties themselves must remain - AuthLoginPostHandler
         * verifies against password and JWTToken signs with tokenPassword.
         */
        $this->assertSame($userData['usr_password'], $user->password);
        $this->assertSame($userData['usr_token_password'], $user->tokenPassword);
    }
}
