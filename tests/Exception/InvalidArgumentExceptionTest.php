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
use Tobento\Service\Money\Exception\InvalidArgumentException;
use Tobento\Service\Money\Exception\MoneyExceptionInterface;

class InvalidArgumentExceptionTest extends TestCase
{
    public function testThatImplementsInterfaces()
    {
        $exception = new InvalidArgumentException('Invalid argument');

        $this->assertInstanceOf(MoneyExceptionInterface::class, $exception);
        $this->assertInstanceOf(\InvalidArgumentException::class, $exception);
    }

    public function testConstructorWithAllParameters()
    {
        $previous = new RuntimeException('previous');

        $exception = new InvalidArgumentException(message: 'Invalid argument', code: 5, previous: $previous);

        $this->assertSame('Invalid argument', $exception->getMessage());
        $this->assertSame(5, $exception->getCode());
        $this->assertSame($previous, $exception->getPrevious());
    }

    public function testDefaultValues()
    {
        $exception = new InvalidArgumentException();

        $this->assertSame('', $exception->getMessage());
        $this->assertSame(0, $exception->getCode());
        $this->assertNull($exception->getPrevious());
    }

    public function testCanBeCaughtByInterface()
    {
        try {
            throw new InvalidArgumentException('Invalid argument');
        } catch (MoneyExceptionInterface $e) {
            $this->assertSame('Invalid argument', $e->getMessage());
            return;
        }

        $this->fail('InvalidArgumentException was not caught by MoneyExceptionInterface');
    }
}