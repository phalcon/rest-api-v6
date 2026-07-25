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

use Phalcon\Api\Domain\Infrastructure\CommandBus\CommandInterface;
use Phalcon\Api\Domain\Infrastructure\DataSource\Interface\ValueObjectInterface;

/**
 * Validator contract.
 *
 * The union is temporary. Commands are being deleted in favour of the
 * sanitized input DTOs, which implement ValueObjectInterface; both shapes are
 * accepted while the verticals migrate one at a time, and the CommandInterface
 * half is removed once the last one has moved.
 */
interface ValidatorInterface
{
    /**
     * @param CommandInterface|ValueObjectInterface $input
     *
     * @return Result
     */
    public function validate(CommandInterface|ValueObjectInterface $input): Result;
}
