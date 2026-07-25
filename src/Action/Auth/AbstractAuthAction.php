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

use Phalcon\ADR\Input\Input;
use Phalcon\Api\Domain\ADR\InputTypes;
use Phalcon\Api\Domain\Infrastructure\DataSource\Auth\DTO\AuthInput;
use Phalcon\Api\Domain\Infrastructure\DataSource\Auth\Sanitizer\AuthSanitizer;
use Phalcon\Contracts\ADR\Action;
use Phalcon\Contracts\ADR\Payload\Payload as PayloadContract;
use Phalcon\Contracts\ADR\Responder\Responder;
use Phalcon\Contracts\Http\AttributeRequest;
use Phalcon\Http\ResponseInterface;

/**
 * Turns a request into a sanitized AuthInput, hands it to the concrete
 * action's handler, and renders whatever payload comes back.
 *
 * @phpstan-import-type TAuthInput from InputTypes
 */
abstract class AbstractAuthAction implements Action
{
    public function __construct(
        protected readonly AuthSanitizer $sanitizer,
        protected readonly Responder $responder,
        protected readonly ResponseInterface $response,
    ) {
    }

    /**
     * @param AttributeRequest $request
     *
     * @return ResponseInterface
     */
    public function __invoke(AttributeRequest $request): ResponseInterface
    {
        /** @var TAuthInput $raw */
        $raw = Input::fromRequest($request)->toArray();

        return ($this->responder)(
            $request,
            $this->response,
            $this->handle(AuthInput::new($this->sanitizer, $raw))
        );
    }

    /**
     * @param AuthInput $input
     *
     * @return PayloadContract
     */
    abstract protected function handle(AuthInput $input): PayloadContract;
}
