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

namespace Phalcon\Api\Domain\Application\Company\Handler;

use Phalcon\ADR\Payload\Payload;
use Phalcon\Api\Domain\Infrastructure\DataSource\Company\DTO\Company;
use Phalcon\Api\Domain\Infrastructure\DataSource\Company\DTO\CompanyInput;
use Phalcon\Api\Domain\Infrastructure\DataSource\Company\Repository\CompanyRepositoryInterface;
use Phalcon\Api\Domain\Infrastructure\DataSource\Transformer\Transformer;
use Phalcon\Contracts\ADR\Payload\Payload as PayloadContract;

final readonly class CompanyGetHandler
{
    /**
     * @param CompanyRepositoryInterface $repository
     * @param Transformer<Company>       $transformer
     */
    public function __construct(
        private CompanyRepositoryInterface $repository,
        private Transformer $transformer
    ) {
    }

    /**
     * Get a company.
     *
     * @param CompanyInput $input
     *
     * @return PayloadContract
     */
    public function __invoke(CompanyInput $input): PayloadContract
    {
        $companyId = $input->id;

        /**
         * Success
         */
        if ($companyId > 0) {
            $company = $this->repository->findById($companyId);

            if (null !== $company) {
                return Payload::success($this->transformer->get($company));
            }
        }

        /**
         * 404
         */
        return Payload::notFound([['Record(s) not found']]);
    }
}
