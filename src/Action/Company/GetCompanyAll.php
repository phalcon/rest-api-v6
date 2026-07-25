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

use Phalcon\Api\Domain\Application\Company\Handler\CompanyGetManyHandler;
use Phalcon\Api\Domain\Infrastructure\DataSource\Company\DTO\CompanyInput;
use Phalcon\Api\Domain\Infrastructure\DataSource\Company\Sanitizer\CompanySanitizer;
use Phalcon\Contracts\ADR\Payload\Payload as PayloadContract;
use Phalcon\Contracts\ADR\Responder\Responder;
use Phalcon\Http\ResponseInterface;

/**
 * GET /company/all
 *
 * Matched ahead of GetCompany because the router tries the longer
 * two-segment name first; /company/1 falls through to GetCompany.
 *
 */
final class GetCompanyAll extends AbstractCompanyAction
{
    public function __construct(
        private readonly CompanyGetManyHandler $handler,
        CompanySanitizer $sanitizer,
        Responder $responder,
        ResponseInterface $response,
    ) {
        parent::__construct($sanitizer, $responder, $response);
    }

    /**
     * @param CompanyInput $input
     *
     * @return PayloadContract
     */
    protected function handle(CompanyInput $input): PayloadContract
    {
        return ($this->handler)($input);
    }
}
