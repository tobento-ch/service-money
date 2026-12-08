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
use Tobento\Service\Money\Exception\ExchangeRateNotFoundException;
use Tobento\Service\Money\Exception\MoneyExceptionInterface;

class ExchangeRateNotFoundExceptionTest extends TestCase
{
    public function testThatImplementsInterfaces()
    {
        $exception = new ExchangeRateNotFoundException(from: 'CHF', to: 'GBP');

        $this->assertInstanceOf(MoneyExceptionInterface::class, $exception);
        $this->assertInstanceOf(RuntimeException::class, $exception);
    }

    public function testConstructorWithAllParameters()
    {
        $previous = new RuntimeException('previous');

        $exception = new ExchangeRateNotFoundException(from: 'CHF', to: 'GBP', message: 'No rate', code: 5, previous: $previous);

        $this->assertSame('No rate', $exception->getMessage());
        $this->assertSame(5, $exception->getCode());
        $this->assertSame($previous, $exception->getPrevious());
    }

    public function testConstructorCreatesMessageIfEmpty()
    {
        $exception = new ExchangeRateNotFoundException(from: 'CHF', to: 'GBP');

        $this->assertSame('No exchange rate found from [CHF] to [GBP]', $exception->getMessage());
        $this->assertSame(0, $exception->getCode());
        $this->assertNull($exception->getPrevious());
    }

    public function testFromMethod()
    {
        $this->assertSame('CHF', new ExchangeRateNotFoundException(from: 'CHF', to: 'GBP')->from());
    }

    public function testToMethod()
    {
        $this->assertSame('GBP', new ExchangeRateNotFoundException(from: 'CHF', to: 'GBP')->to());
    }
}