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

namespace Phalcon\Api\Domain\Infrastructure\Listeners;

use Phalcon\Events\Event;
use Phalcon\Logger\LoggerInterface;

use function get_class;

final readonly class DbErrorListener
{
    public function __construct(
        private LoggerInterface $logger,
    ) {
    }

    /**
     * The second argument is whatever fired the event - a handler. It is typed
     * as object rather than a handler contract because handlers no longer share
     * one: they are plain classes with concrete signatures, and this listener
     * only ever needs the class name.
     *
     * @param Event  $event
     * @param object $handler
     *
     * @return void
     */
    public function pdoError(
        Event $event,
        object $handler
    ): void {
        $class = get_class($handler);
        /** @var string $data */
        $data = $event->getData();
        $this->logger->error($class . ': ' . $data);
    }
}
