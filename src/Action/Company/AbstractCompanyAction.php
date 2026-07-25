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

namespace Phalcon\Api\Action\Company;

use Phalcon\ADR\Input\Input;
use Phalcon\Api\Domain\ADR\InputTypes;
use Phalcon\Api\Domain\Infrastructure\DataSource\Company\DTO\CompanyInput;
use Phalcon\Api\Domain\Infrastructure\DataSource\Company\Sanitizer\CompanySanitizer;
use Phalcon\Contracts\ADR\Action;
use Phalcon\Contracts\ADR\Payload\Payload as PayloadContract;
use Phalcon\Contracts\ADR\Responder\Responder;
use Phalcon\Contracts\Http\AttributeRequest;
use Phalcon\Http\ResponseInterface;

/**
 * Turns a request into a sanitized CompanyInput, hands it to the concrete
 * action's handler, and renders whatever payload comes back.
 *
 * This is what is left of Service, Facade and CommandFactory once the
 * forwarding is removed: sanitizing the input is the only work any of them
 * actually did.
 *
 * The sanitizer is type-hinted concretely so the container autowires it -
 * SanitizerInterface has a single implementation and that implementation is
 * abstract, so an interface hint would need a pin.
 *
 * @phpstan-import-type TCompanyInput from InputTypes
 */
abstract class AbstractCompanyAction implements Action
{
    public function __construct(
        protected readonly CompanySanitizer $sanitizer,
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
        /** @var TCompanyInput $raw */
        $raw = Input::fromRequest($request)->toArray();

        return ($this->responder)(
            $request,
            $this->response,
            $this->handle(CompanyInput::new($this->sanitizer, $raw))
        );
    }

    /**
     * @param CompanyInput $input
     *
     * @return PayloadContract
     */
    abstract protected function handle(CompanyInput $input): PayloadContract;
}
