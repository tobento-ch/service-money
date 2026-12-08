<?php

/**
 * TOBENTO
 *
 * @copyright   Tobias Strub, TOBENTO
 * @license     MIT License, see LICENSE file distributed with this source code.
 * @author      Tobias Strub
 * @link        https://www.tobento.ch
 */

declare(strict_types=1);

namespace Tobento\Service\Money\Test\Exception;

use PHPUnit\Framework\TestCase;
use RuntimeException;
use Tobento\Service\Money\Exception\LogicException;
use Tobento\Service\Money\Exception\MoneyExceptionInterface;

class LogicExceptionTest extends TestCase
{
    public function testThatImplementsInterfaces()
    {
        $exception = new LogicException('No default currency, there are no currencies');

        $this->assertInstanceOf(MoneyExceptionInterface::class, $exception);
        $this->assertInstanceOf(\LogicException::class, $exception);
    }

    public function testConstructorWithAllParameters()
    {
        $previous = new RuntimeException('previous');

        $exception = new LogicException(message: 'No default currency, there are no currencies', code: 5, previous: $previous);

        $this->assertSame('No default currency, there are no currencies', $exception->getMessage());
        $this->assertSame(5, $exception->getCode());
        $this->assertSame($previous, $exception->getPrevious());
    }

    public function testDefaultValues()
    {
        $exception = new LogicException();

        $this->assertSame('', $exception->getMessage());
        $this->assertSame(0, $exception->getCode());
        $this->assertNull($exception->getPrevious());
    }

    public function testCanBeCaughtByInterface()
    {
        try {
            throw new LogicException('No default currency, there are no currencies');
        } catch (MoneyExceptionInterface $e) {
            $this->assertSame('No default currency, there are no currencies', $e->getMessage());
            return;
        }

        $this->fail('LogicException was not caught by MoneyExceptionInterface');
    }
}