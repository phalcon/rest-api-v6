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

namespace Phalcon\Api\Domain\Infrastructure\DataSource\Company\DTO;

use Phalcon\Api\Domain\Infrastructure\DataSource\AbstractValueObject;
use Phalcon\Api\Domain\Infrastructure\DataSource\Company\CompanyTypes;

/**
 * @phpstan-import-type TCompany from CompanyTypes
 */
final class Company extends AbstractValueObject
{
    public function __construct(
        public readonly int $id,
        public readonly ?string $name,
        public readonly ?string $phone,
        public readonly ?string $email,
        public readonly ?string $website,
        public readonly ?string $addressLine1,
        public readonly ?string $addressLine2,
        public readonly ?string $city,
        public readonly ?string $stateProvince,
        public readonly ?string $zipCode,
        public readonly ?string $country,
        public readonly ?string $createdDate,
        public readonly ?int $createdUserId,
        public readonly ?string $updatedDate,
        public readonly ?int $updatedUserId,
    ) {
    }

    /**
     * Nothing on a company is sensitive; this is the same shape
     * get_object_vars() produced, now declared rather than derived.
     *
     * @return TCompany
     */
    public function toArray(): array
    {
        return [
            'id'            => $this->id,
            'name'          => $this->name,
            'phone'         => $this->phone,
            'email'         => $this->email,
            'website'       => $this->website,
            'addressLine1'  => $this->addressLine1,
            'addressLine2'  => $this->addressLine2,
            'city'          => $this->city,
            'stateProvince' => $this->stateProvince,
            'zipCode'       => $this->zipCode,
            'country'       => $this->country,
            'createdDate'   => $this->createdDate,
            'createdUserId' => $this->createdUserId,
            'updatedDate'   => $this->updatedDate,
            'updatedUserId' => $this->updatedUserId,
        ];
    }
}
