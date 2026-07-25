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

namespace Phalcon\Api\Tests\Unit\Action;

use Phalcon\Api\Action\Auth\PostAuthLogin;
use Phalcon\Api\Action\Auth\PostAuthLogout;
use Phalcon\Api\Action\Auth\PostAuthRefresh;
use Phalcon\Api\Action\Company\DeleteCompany;
use Phalcon\Api\Action\Company\GetCompanyAll;
use Phalcon\Api\Action\Company\PostCompany;
use Phalcon\Api\Action\Company\PutCompany;
use Phalcon\Api\Action\User\DeleteUser;
use Phalcon\Api\Action\User\PostUser;
use Phalcon\Api\Action\User\PutUser;
use Phalcon\Api\Domain\Infrastructure\DataSource\User\Mapper\UserMapper;
use Phalcon\Api\Tests\AbstractUnitTestCase;
use Phalcon\Contracts\ADR\Action;
use Phalcon\Http\Request;
use Phalcon\Http\ResponseInterface;
use Phalcon\Support\Registry;
use PHPUnit\Framework\Attributes\BackupGlobals;

use function json_decode;
use function uniqid;

/**
 * Every action now carries its own constructor and handle() - they used to be
 * empty classes extending one shared base. The two dispatch tests only walk the
 * GET paths, so without this the write actions and the whole Auth branch are
 * never constructed.
 *
 * These assert the wiring, not the outcome: that the container can build each
 * action from its concrete type hints, and that invoking it produces a rendered
 * response. What each handler decides is asserted in the handler tests.
 *
 * BackupGlobals because the actions read the request out of the superglobals.
 */
#[BackupGlobals(true)]
final class ActionInvocationTest extends AbstractUnitTestCase
{
    /**
     * @return array<string, array{class-string, array<string, mixed>}>
     */
    public static function actionProvider(): array
    {
        return [
            'auth login'    => [PostAuthLogin::class, ['email' => 'nobody@example.com', 'password' => 'wrong']],
            'auth logout'   => [PostAuthLogout::class, ['token' => 'not-a-token']],
            'auth refresh'  => [PostAuthRefresh::class, ['token' => 'not-a-token']],
            'company all'   => [GetCompanyAll::class, []],
            'company post'  => [PostCompany::class, ['name' => 'Acme', 'email' => 'acme@example.com']],
            'company put'   => [PutCompany::class, ['id' => 999999, 'name' => 'Acme', 'email' => 'acme@example.com']],
            'company del'   => [DeleteCompany::class, ['id' => 999999]],
            'user post'     => [PostUser::class, ['status' => 1, 'email' => 'nobody@example.com', 'password' => 'x']],
            'user put'      => [PutUser::class, ['id' => 999999, 'email' => 'nobody@example.com']],
            'user del'      => [DeleteUser::class, ['id' => 999999]],
        ];
    }

    /**
     * @param class-string            $actionClass
     * @param array<string, mixed>    $input
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('actionProvider')]
    public function testActionResolvesAndRenders(string $actionClass, array $input): void
    {
        /**
         * The write actions read the session user out of the registry when they
         * stamp created/updated ids.
         */
        /** @var UserMapper $userMapper */
        $userMapper = $this->container->get(UserMapper::class);
        /** @var Registry $registry */
        $registry = $this->container->get(Registry::class);

        $userData           = $this->getNewUserData();
        $userData['usr_id'] = 1;
        $registry->set('user', $userMapper->domain($userData));

        $_SERVER['HTTP_ACCEPT'] = 'application/json';
        $_SERVER['REQUEST_URI'] = '/' . uniqid('probe-');
        $_GET                   = $input;
        $_POST                  = [];

        $action = $this->container->get($actionClass);

        $this->assertInstanceOf(Action::class, $action);

        $response = $action(new Request());

        $this->assertInstanceOf(ResponseInterface::class, $response);

        $body = json_decode((string)$response->getContent(), true);

        /**
         * Whatever the outcome, the envelope has to be intact - that is what
         * proves the action handed the payload to the responder rather than
         * returning something of its own.
         */
        $this->assertIsArray($body);
        $this->assertArrayHasKey('data', $body);
        $this->assertArrayHasKey('errors', $body);
        $this->assertArrayHasKey('meta', $body);
    }
}
