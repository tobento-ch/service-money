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
use Tobento\Service\Money\Exception\ExchangeRateCreateException;
use Tobento\Service\Money\Exception\InvalidArgumentException;
use Tobento\Service\Money\Exception\MoneyExceptionInterface;

class ExchangeRateCreateExceptionTest extends TestCase
{
    public function testThatImplementsInterfaces()
    {
        $exception = new ExchangeRateCreateException(message: 'Exchange rate [0] must be greater than zero');

        $this->assertInstanceOf(MoneyExceptionInterface::class, $exception);
        $this->assertInstanceOf(InvalidArgumentException::class, $exception);
        $this->assertInstanceOf(\InvalidArgumentException::class, $exception);
    }

    public function testConstructorWithAllParameters()
    {
        $previous = new RuntimeException('previous');

        $exception = new ExchangeRateCreateException(data: ['key' => 'value'], message: 'Exchange rate [0] must be greater than zero', code: 5, previous: $previous);

        $this->assertSame(['key' => 'value'], $exception->data());
        $this->assertSame('Exchange rate [0] must be greater than zero', $exception->getMessage());
        $this->assertSame(5, $exception->getCode());
        $this->assertSame($previous, $exception->getPrevious());
    }

    public function testDefaultValues()
    {
        $exception = new ExchangeRateCreateException();

        $this->assertSame([], $exception->data());
        $this->assertSame('', $exception->getMessage());
        $this->assertSame(0, $exception->getCode());
        $this->assertNull($exception->getPrevious());
    }

    public function testCanBeCaughtByInterface()
    {
        try {
            throw new ExchangeRateCreateException(message: 'Exchange rate [0] must be greater than zero');
        } catch (MoneyExceptionInterface $e) {
            $this->assertSame('Exchange rate [0] must be greater than zero', $e->getMessage());
            return;
        }

        $this->fail('ExchangeRateCreateException was not caught by MoneyExceptionInterface');
    }
}