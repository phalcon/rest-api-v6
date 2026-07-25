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

namespace Phalcon\Api\Domain\Infrastructure\DataSource;

use Phalcon\Api\Domain\Infrastructure\DataSource\Company\CompanyTypes;
use Phalcon\Api\Domain\Infrastructure\DataSource\Interface\ValueObjectInterface;
use Phalcon\Api\Domain\Infrastructure\DataSource\User\UserTypes;

/**
 * @phpstan-import-type TCompany from CompanyTypes
 * @phpstan-import-type TUser from UserTypes
 */
abstract class AbstractValueObject implements ValueObjectInterface
{
    /**
     * The wire shape of a value object is declared, never derived.
     *
     * This used to be get_object_vars($this), which meant a property reached
     * the response body simply by existing. User carries the password hash and
     * the per-user JWT signing secret, so GET /user/{id} handed out everything
     * needed to forge that user's tokens.
     *
     * @return TCompany|TUser
     */
    abstract public function toArray(): array;
}
