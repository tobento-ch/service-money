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
use Tobento\Service\Money\Exception\PriceUnitCreateException;

class PriceUnitCreateExceptionTest extends TestCase
{
    public function testThatImplementsInterfaces()
    {
        $exception = new PriceUnitCreateException(message: 'Invalid price unit');

        $this->assertInstanceOf(MoneyExceptionInterface::class, $exception);
        $this->assertInstanceOf(InvalidArgumentException::class, $exception);
        $this->assertInstanceOf(\InvalidArgumentException::class, $exception);
    }

    public function testConstructorWithAllParameters()
    {
        $previous = new RuntimeException('previous');

        $exception = new PriceUnitCreateException(data: ['key' => 'value'], message: 'Invalid price unit', code: 5, previous: $previous);

        $this->assertSame(['key' => 'value'], $exception->data());
        $this->assertSame('Invalid price unit', $exception->getMessage());
        $this->assertSame(5, $exception->getCode());
        $this->assertSame($previous, $exception->getPrevious());
    }

    public function testDefaultValues()
    {
        $exception = new PriceUnitCreateException();

        $this->assertSame([], $exception->data());
        $this->assertSame('', $exception->getMessage());
        $this->assertSame(0, $exception->getCode());
        $this->assertNull($exception->getPrevious());
    }

    public function testCanBeCaughtByInterface()
    {
        try {
            throw new PriceUnitCreateException(message: 'Invalid price unit');
        } catch (MoneyExceptionInterface $e) {
            $this->assertSame('Invalid price unit', $e->getMessage());
            return;
        }

        $this->fail('PriceUnitCreateException was not caught by MoneyExceptionInterface');
    }
}