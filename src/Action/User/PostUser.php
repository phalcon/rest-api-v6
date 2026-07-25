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

namespace Phalcon\Api\Action\User;

use Phalcon\Api\Domain\Application\User\Handler\UserPostHandler;
use Phalcon\Api\Domain\Infrastructure\DataSource\User\DTO\UserInput;
use Phalcon\Api\Domain\Infrastructure\DataSource\User\Sanitizer\UserSanitizer;
use Phalcon\Contracts\ADR\Payload\Payload as PayloadContract;
use Phalcon\Contracts\ADR\Responder\Responder;
use Phalcon\Http\ResponseInterface;

/**
 * POST /user
 */
final class PostUser extends AbstractUserAction
{
    public function __construct(
        private readonly UserPostHandler $handler,
        UserSanitizer $sanitizer,
        Responder $responder,
        ResponseInterface $response,
    ) {
        parent::__construct($sanitizer, $responder, $response);
    }

    /**
     * @param UserInput $input
     *
     * @return PayloadContract
     */
    protected function handle(UserInput $input): PayloadContract
    {
        return ($this->handler)($input);
    }
}
