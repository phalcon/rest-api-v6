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

namespace Phalcon\Api\Tests\Unit\Front;

use Phalcon\Api\Front\ApiFront;
use Phalcon\Api\Tests\AbstractUnitTestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use ReflectionClass;
use SplFileInfo;

use function dirname;
use function str_replace;
use function str_starts_with;
use function substr;

/**
 * The router attaches guards by class-name prefix, and nothing subtracts them.
 * An action under a namespace nobody listed is therefore reachable without a
 * token - the security posture is opt-in, and the failure mode is silent.
 *
 * These tests make it loud. Every action must be accounted for as either
 * secured or deliberately public, so adding one forces the decision.
 */
final class ApiFrontSecurityTest extends AbstractUnitTestCase
{
    private const BASE_NAMESPACE = 'Phalcon\Api\Action';

    /**
     * Actions that are deliberately reachable without a token. Login cannot
     * require one, and a liveness probe is useless if it does.
     *
     * The list lives here rather than on ApiFront because nothing in the
     * application reads it - the router only ever adds middleware, never
     * removes it. It is an expectation about the application, which is a
     * test's job to hold.
     */
    private const PUBLIC_ACTIONS = [
        '\Auth\PostAuthLogin',
        '\Health\GetHealth',
    ];

    public function testEveryActionIsEitherSecuredOrDeclaredPublic(): void
    {
        foreach ($this->getActionClasses() as $class) {
            $isSecured = $this->isSecured($class);
            $isPublic  = $this->isPublic($class);

            $this->assertTrue(
                $isSecured || $isPublic,
                $class . ' is reachable without a token. Either add a matching '
                . 'prefix to ApiFront::SECURED, or, if it is meant to be open, '
                . 'name it in this test\'s PUBLIC_ACTIONS.'
            );

            $this->assertFalse(
                $isSecured && $isPublic,
                $class . ' matches ApiFront::SECURED and is also named in '
                . 'PUBLIC_ACTIONS. It is guarded - the two disagree.'
            );
        }
    }

    public function testTheGuardedActionsAreTheOnesExpected(): void
    {
        $secured = [];

        foreach ($this->getActionClasses() as $class) {
            if ($this->isSecured($class)) {
                $secured[] = substr($class, strlen(self::BASE_NAMESPACE));
            }
        }

        sort($secured);

        $expected = [
            '\Auth\PostAuthLogout',
            '\Auth\PostAuthRefresh',
            '\Company\DeleteCompany',
            '\Company\GetCompany',
            '\Company\GetCompanyAll',
            '\Company\PostCompany',
            '\Company\PutCompany',
            '\User\DeleteUser',
            '\User\GetUser',
            '\User\PostUser',
            '\User\PutUser',
        ];

        $this->assertSame($expected, $secured);
    }

    public function testTheLoginActionIsNotGuarded(): void
    {
        /**
         * Guarding login would make authentication impossible. This is the one
         * public entry that has to stay public, so it is asserted on its own
         * rather than only through the coverage check.
         */
        $this->assertFalse(
            $this->isSecured('Phalcon\Api\Action\Auth\PostAuthLogin')
        );
    }

    /**
     * @return string[]
     */
    private function getActionClasses(): array
    {
        $root  = dirname(__DIR__, 3) . '/src/Action';
        $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root));

        $classes = [];

        /** @var SplFileInfo $file */
        foreach ($files as $file) {
            if ('php' !== $file->getExtension()) {
                continue;
            }

            $relative = substr($file->getPathname(), strlen($root));
            $class    = self::BASE_NAMESPACE . str_replace('/', '\\', substr($relative, 0, -4));

            $reflection = new ReflectionClass($class);
            if ($reflection->isAbstract()) {
                continue;
            }

            $classes[] = $class;
        }

        sort($classes);

        return $classes;
    }

    /**
     * SECURED stays private on ApiFront - widening the class's API just so a
     * test can see it would be the tail wagging the dog.
     *
     * @return string[]
     */
    private function getSecuredPrefixes(): array
    {
        /** @var string[] $value */
        $value = (new ReflectionClass(ApiFront::class))->getConstant('SECURED');

        return $value;
    }

    /**
     * @param string $class
     *
     * @return bool
     */
    private function isPublic(string $class): bool
    {
        foreach (self::PUBLIC_ACTIONS as $entry) {
            if ($class === self::BASE_NAMESPACE . $entry) {
                return true;
            }
        }

        return false;
    }

    /**
     * Mirrors Phalcon\ADR\Router::middlewareFor(), which attaches a guard when
     * the action's class name starts with the configured prefix.
     *
     * @param string $class
     *
     * @return bool
     */
    private function isSecured(string $class): bool
    {
        foreach ($this->getSecuredPrefixes() as $prefix) {
            if (str_starts_with($class, self::BASE_NAMESPACE . $prefix)) {
                return true;
            }
        }

        return false;
    }
}
