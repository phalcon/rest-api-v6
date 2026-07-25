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

namespace Phalcon\Api\Tests\Unit\Domain\Application\Company\Handler;

use Phalcon\ADR\Payload\Status;
use Phalcon\Api\Domain\Application\Company\Handler\CompanyGetHandler;
use Phalcon\Api\Domain\Infrastructure\DataSource\Company\DTO\CompanyInput;
use Phalcon\Api\Domain\Infrastructure\DataSource\Company\Sanitizer\CompanySanitizer;
use Phalcon\Api\Tests\AbstractUnitTestCase;
use Phalcon\Api\Tests\Fixtures\Domain\Migrations\CompaniesMigration;

use function array_key_first;

final class CompanyHandlerGetTest extends AbstractUnitTestCase
{
    public function testHandlerEmptyCompanyId(): void
    {
        /** @var CompanyGetHandler $handler */
        $handler = $this->container->get(CompanyGetHandler::class);

        $payload = $handler($this->getInput([]));

        $expected = Status::NOT_FOUND;
        $actual   = $payload->getStatus();
        $this->assertSame($expected, $actual);

        $errors = $payload->getMessages();

        $expected = [['Record(s) not found']];
        $actual   = $errors;
        $this->assertSame($expected, $actual);
    }

    public function testHandlerWithCompanyId(): void
    {
        /** @var CompanyGetHandler $handler */
        $handler = $this->container->get(CompanyGetHandler::class);

        $companyMigration = new CompaniesMigration($this->getConnection());

        $dbCompany = $this->getNewCompany($companyMigration);
        $companyId = $dbCompany['com_id'];

        $payload = $handler($this->getInput(['id' => $companyId]));

        $expected = Status::SUCCESS;
        $actual   = $payload->getStatus();
        $this->assertSame($expected, $actual);

        $company = $payload->getResult();
        $key     = array_key_first($company);
        $company = $company[$key];

        $expected = $dbCompany['com_id'];
        $actual   = $company['id'];
        $this->assertSame($expected, $actual);

        $expected = $dbCompany['com_name'];
        $actual   = $company['name'];
        $this->assertSame($expected, $actual);

        $expected = $dbCompany['com_email'];
        $actual   = $company['email'];
        $this->assertSame($expected, $actual);

        $expected = $dbCompany['com_phone'];
        $actual   = $company['phone'];
        $this->assertSame($expected, $actual);

        $expected = $dbCompany['com_website'];
        $actual   = $company['website'];
        $this->assertSame($expected, $actual);

        $expected = $dbCompany['com_address_line_1'];
        $actual   = $company['addressLine1'];
        $this->assertSame($expected, $actual);

        $expected = $dbCompany['com_address_line_2'];
        $actual   = $company['addressLine2'];
        $this->assertSame($expected, $actual);

        $expected = $dbCompany['com_city'];
        $actual   = $company['city'];
        $this->assertSame($expected, $actual);

        $expected = $dbCompany['com_state_province'];
        $actual   = $company['stateProvince'];
        $this->assertSame($expected, $actual);

        $expected = $dbCompany['com_zip_code'];
        $actual   = $company['zipCode'];
        $this->assertSame($expected, $actual);

        $expected = $dbCompany['com_country'];
        $actual   = $company['country'];
        $this->assertSame($expected, $actual);

        $expected = $dbCompany['com_created_date'];
        $actual   = $company['createdDate'];
        $this->assertSame($expected, $actual);

        $expected = $dbCompany['com_created_usr_id'];
        $actual   = $company['createdUserId'];
        $this->assertSame($expected, $actual);

        $expected = $dbCompany['com_updated_date'];
        $actual   = $company['updatedDate'];
        $this->assertSame($expected, $actual);

        $expected = $dbCompany['com_updated_usr_id'];
        $actual   = $company['updatedUserId'];
        $this->assertSame($expected, $actual);
    }

    public function testHandlerWrongCompanyId(): void
    {
        /** @var CompanyGetHandler $handler */
        $handler = $this->container->get(CompanyGetHandler::class);

        $payload = $handler($this->getInput(['id' => 999999]));

        $expected = Status::NOT_FOUND;
        $actual   = $payload->getStatus();
        $this->assertSame($expected, $actual);

        $errors = $payload->getMessages();

        $expected = [['Record(s) not found']];
        $actual   = $errors;
        $this->assertSame($expected, $actual);
    }

    /**
     * The handler now takes the sanitized input straight from the action;
     * there is no command factory in between any more.
     *
     * @param array<string, mixed> $raw
     *
     * @return CompanyInput
     */
    private function getInput(array $raw): CompanyInput
    {
        /** @var CompanySanitizer $sanitizer */
        $sanitizer = $this->container->get(CompanySanitizer::class);

        return CompanyInput::new($sanitizer, $raw);
    }
}
