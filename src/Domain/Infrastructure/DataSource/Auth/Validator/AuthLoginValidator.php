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

namespace Phalcon\Api\Domain\Infrastructure\DataSource\Auth\Validator;

use Phalcon\Api\Domain\Infrastructure\CommandBus\CommandInterface;
use Phalcon\Api\Domain\Infrastructure\DataSource\Interface\ValueObjectInterface;
use Phalcon\Api\Domain\Infrastructure\DataSource\Validation\AbstractValidator;
use Phalcon\Api\Domain\Infrastructure\DataSource\Validation\Result;
use Phalcon\Api\Domain\Infrastructure\Enums\Http\HttpCodesEnum;

final class AuthLoginValidator extends AbstractValidator
{
    protected string $fields = AuthLoginValidatorEnum::class;

    /**
     * Validate a AuthInput and return an array of errors.
     * Empty array means valid.
     *
     * @param CommandInterface|ValueObjectInterface $input
     *
     * @return Result
     */
    public function validate(CommandInterface|ValueObjectInterface $input): Result
    {
        $errors = $this->runValidations($input);
        if (true !== empty($errors)) {
            return Result::error(
                [HttpCodesEnum::AppIncorrectCredentials->error()]
            );
        }

        return Result::success();
    }
}
