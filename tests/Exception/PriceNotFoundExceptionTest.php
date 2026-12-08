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
use Tobento\Service\Money\Exception\PriceNotFoundException;

class PriceNotFoundExceptionTest extends TestCase
{
    public function testThatImplementsInterfaces()
    {
        $exception = new PriceNotFoundException();

        $this->assertInstanceOf(MoneyExceptionInterface::class, $exception);
        $this->assertInstanceOf(RuntimeException::class, $exception);
    }

    public function testConstructorWithAllParameters()
    {
        $previous = new RuntimeException('previous');

        $exception = new PriceNotFoundException(message: 'No price for the quantity', code: 5, previous: $previous);

        $this->assertSame('No price for the quantity', $exception->getMessage());
        $this->assertSame(5, $exception->getCode());
        $this->assertSame($previous, $exception->getPrevious());
    }

    public function testConstructorCreatesMessageIfEmpty()
    {
        $this->assertSame('No price available and no fallback price set', new PriceNotFoundException(message: '')->getMessage());
    }

    public function testDefaultValues()
    {
        $exception = new PriceNotFoundException();

        $this->assertSame('No price available and no fallback price set', $exception->getMessage());
        $this->assertSame(0, $exception->getCode());
        $this->assertNull($exception->getPrevious());
    }
}