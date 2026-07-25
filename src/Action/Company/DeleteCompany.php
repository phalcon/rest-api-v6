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

use Phalcon\Api\Domain\Application\Company\Handler\CompanyDeleteHandler;
use Phalcon\Api\Domain\Infrastructure\DataSource\Company\DTO\CompanyInput;
use Phalcon\Api\Domain\Infrastructure\DataSource\Company\Sanitizer\CompanySanitizer;
use Phalcon\Contracts\ADR\Payload\Payload as PayloadContract;
use Phalcon\Contracts\ADR\Responder\Responder;
use Phalcon\Http\ResponseInterface;

/**
 * DELETE /company/{id}
 */
final class DeleteCompany extends AbstractCompanyAction
{
    public function __construct(
        private readonly CompanyDeleteHandler $handler,
        CompanySanitizer $sanitizer,
        Responder $responder,
        ResponseInterface $response,
    ) {
        parent::__construct($sanitizer, $responder, $response);
    }

    /**
     * The trailing segment becomes an int named "id". A segment failing the
     * match throws RouteNotFound, so a non-numeric id answers 404 rather
     * than reaching the handler with a garbage identifier.
     *
     * @return array<string, array<string, string>>
     */
    public static function params(): array
    {
        return [
            'id' => ['type' => 'int', 'match' => '\\d+'],
        ];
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
