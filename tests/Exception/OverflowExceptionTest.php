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
use Tobento\Service\Money\Exception\MoneyExceptionInterface;
use Tobento\Service\Money\Exception\OverflowException;

class OverflowExceptionTest extends TestCase
{
    public function testThatImplementsInterfaces()
    {
        $exception = new OverflowException('Overflow');

        $this->assertInstanceOf(MoneyExceptionInterface::class, $exception);
        $this->assertInstanceOf(\OverflowException::class, $exception);
    }

    public function testConstructorWithAllParameters()
    {
        $previous = new RuntimeException('previous');

        $exception = new OverflowException(message: 'Overflow', code: 5, previous: $previous);

        $this->assertSame('Overflow', $exception->getMessage());
        $this->assertSame(5, $exception->getCode());
        $this->assertSame($previous, $exception->getPrevious());
    }

    public function testDefaultValues()
    {
        $exception = new OverflowException();

        $this->assertSame('', $exception->getMessage());
        $this->assertSame(0, $exception->getCode());
        $this->assertNull($exception->getPrevious());
    }

    public function testCanBeCaughtByInterface()
    {
        try {
            throw new OverflowException('Overflow');
        } catch (MoneyExceptionInterface $e) {
            $this->assertSame('Overflow', $e->getMessage());
            return;
        }

        $this->fail('OverflowException was not caught by MoneyExceptionInterface');
    }
}