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

namespace Phalcon\Api\Action\Auth;

use Phalcon\Api\Domain\Application\Auth\Handler\AuthLoginPostHandler;
use Phalcon\Api\Domain\Infrastructure\DataSource\Auth\DTO\AuthInput;
use Phalcon\Api\Domain\Infrastructure\DataSource\Auth\Sanitizer\AuthSanitizer;
use Phalcon\Contracts\ADR\Payload\Payload as PayloadContract;
use Phalcon\Contracts\ADR\Responder\Responder;
use Phalcon\Http\ResponseInterface;

/**
 * POST /auth/login
 *
 * The name is what the convention router looks for; changing it changes
 * the URL. ApiFrontSecurityTest also names it as deliberately public, so a
 * rename has to be made in both places.
 *
 */
final class PostAuthLogin extends AbstractAuthAction
{
    public function __construct(
        private readonly AuthLoginPostHandler $handler,
        AuthSanitizer $sanitizer,
        Responder $responder,
        ResponseInterface $response,
    ) {
        parent::__construct($sanitizer, $responder, $response);
    }

    /**
     * @param AuthInput $input
     *
     * @return PayloadContract
     */
    protected function handle(AuthInput $input): PayloadContract
    {
        return ($this->handler)($input);
    }
}
