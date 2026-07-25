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

use Phalcon\ADR\Input\Input;
use Phalcon\Api\Domain\ADR\InputTypes;
use Phalcon\Api\Domain\Infrastructure\DataSource\User\DTO\UserInput;
use Phalcon\Api\Domain\Infrastructure\DataSource\User\Sanitizer\UserSanitizer;
use Phalcon\Contracts\ADR\Action;
use Phalcon\Contracts\ADR\Payload\Payload as PayloadContract;
use Phalcon\Contracts\ADR\Responder\Responder;
use Phalcon\Contracts\Http\AttributeRequest;
use Phalcon\Http\ResponseInterface;

/**
 * Turns a request into a sanitized UserInput, hands it to the concrete
 * action's handler, and renders whatever payload comes back.
 *
 * The sanitizer is what stops `issuer`, `tokenId` and `tokenPassword` reaching
 * the handler: it builds its output from UserSanitizerEnum::cases(), so it is a
 * whitelist and a key with no case never enters the sanitized array.
 *
 * @phpstan-import-type TUserInput from InputTypes
 */
abstract class AbstractUserAction implements Action
{
    public function __construct(
        protected readonly UserSanitizer $sanitizer,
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
        /** @var TUserInput $raw */
        $raw = Input::fromRequest($request)->toArray();

        return ($this->responder)(
            $request,
            $this->response,
            $this->handle(UserInput::new($this->sanitizer, $raw))
        );
    }

    /**
     * @param UserInput $input
     *
     * @return PayloadContract
     */
    abstract protected function handle(UserInput $input): PayloadContract;
}
