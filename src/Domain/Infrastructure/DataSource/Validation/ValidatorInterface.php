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

namespace Phalcon\Api\Domain\Infrastructure\DataSource\Validation;

use Phalcon\Api\Domain\Infrastructure\DataSource\Interface\ValueObjectInterface;

/**
 * Validator contract. Accepts a sanitized input object and returns a Result.
 */
interface ValidatorInterface
{
    /**
     * @param ValueObjectInterface $input
     *
     * @return Result
     */
    public function validate(ValueObjectInterface $input): Result;
}
