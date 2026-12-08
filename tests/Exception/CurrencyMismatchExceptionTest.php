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
use Tobento\Service\Money\Exception\CurrencyMismatchException;
use Tobento\Service\Money\Exception\MoneyExceptionInterface;

class CurrencyMismatchExceptionTest extends TestCase
{
    public function testThatImplementsInterfaces()
    {
        $exception = new CurrencyMismatchException(expected: 'CHF', actual: 'EUR');

        $this->assertInstanceOf(MoneyExceptionInterface::class, $exception);
        $this->assertInstanceOf(RuntimeException::class, $exception);
    }

    public function testConstructorWithAllParameters()
    {
        $previous = new RuntimeException('previous');

        $exception = new CurrencyMismatchException(expected: 'CHF', actual: 'EUR', message: 'Other currency', code: 5, previous: $previous);

        $this->assertSame('Other currency', $exception->getMessage());
        $this->assertSame(5, $exception->getCode());
        $this->assertSame($previous, $exception->getPrevious());
    }

    public function testConstructorCreatesMessageIfEmpty()
    {
        $exception = new CurrencyMismatchException(expected: 'CHF', actual: 'EUR');

        $this->assertSame('Currency mismatch: expected [CHF] but got [EUR]', $exception->getMessage());
        $this->assertSame(0, $exception->getCode());
        $this->assertNull($exception->getPrevious());
    }

    public function testExpectedMethod()
    {
        $this->assertSame('CHF', new CurrencyMismatchException(expected: 'CHF', actual: 'EUR')->expected());
    }

    public function testActualMethod()
    {
        $this->assertSame('EUR', new CurrencyMismatchException(expected: 'CHF', actual: 'EUR')->actual());
    }
}