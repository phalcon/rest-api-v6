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

use Phalcon\Api\Domain\Application\Auth\Handler\AuthRefreshPostHandler;
use Phalcon\Api\Domain\Infrastructure\DataSource\Auth\DTO\AuthInput;
use Phalcon\Api\Domain\Infrastructure\DataSource\Auth\Sanitizer\AuthSanitizer;
use Phalcon\Contracts\ADR\Payload\Payload as PayloadContract;
use Phalcon\Contracts\ADR\Responder\Responder;
use Phalcon\Http\ResponseInterface;

/**
 * POST /auth/refresh
 *
 * The name is what the convention router looks for; changing it changes
 * the URL. ApiFront::SECURED also matches this class by name, so a rename
 * would silently leave the endpoint unguarded.
 *
 */
final class PostAuthRefresh extends AbstractAuthAction
{
    public function __construct(
        private readonly AuthRefreshPostHandler $handler,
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
