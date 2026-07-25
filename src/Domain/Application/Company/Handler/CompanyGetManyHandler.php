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
use Phalcon\Api\Domain\Infrastructure\DataSource\Company\DTO\CompanyCriteria;
use Phalcon\Api\Domain\Infrastructure\DataSource\Company\DTO\CompanyInput;
use Phalcon\Api\Domain\Infrastructure\DataSource\Company\Repository\CompanyRepositoryInterface;
use Phalcon\Api\Domain\Infrastructure\DataSource\Transformer\Transformer;
use Phalcon\Contracts\ADR\Payload\Payload as PayloadContract;

final readonly class CompanyGetManyHandler
{
    /**
     * @param CompanyRepositoryInterface $repository
     * @param Transformer<Company>       $transformer
     */
    public function __construct(
        private CompanyRepositoryInterface $repository,
        private Transformer $transformer,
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
        $criteria = CompanyCriteria::fromDto($input);

        $results = $this->repository->find($criteria);

        return Payload::success($this->transformer->getMany($results));
    }
}
