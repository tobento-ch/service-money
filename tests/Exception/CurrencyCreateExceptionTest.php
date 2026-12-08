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
use Tobento\Service\Money\Exception\CurrencyCreateException;
use Tobento\Service\Money\Exception\InvalidArgumentException;
use Tobento\Service\Money\Exception\MoneyExceptionInterface;

class CurrencyCreateExceptionTest extends TestCase
{
    public function testThatImplementsInterfaces()
    {
        $exception = new CurrencyCreateException(message: 'Currency key must not be empty');

        $this->assertInstanceOf(MoneyExceptionInterface::class, $exception);
        $this->assertInstanceOf(InvalidArgumentException::class, $exception);
        $this->assertInstanceOf(\InvalidArgumentException::class, $exception);
    }

    public function testConstructorWithAllParameters()
    {
        $previous = new RuntimeException('previous');

        $exception = new CurrencyCreateException(data: ['key' => 'value'], message: 'Currency key must not be empty', code: 5, previous: $previous);

        $this->assertSame(['key' => 'value'], $exception->data());
        $this->assertSame('Currency key must not be empty', $exception->getMessage());
        $this->assertSame(5, $exception->getCode());
        $this->assertSame($previous, $exception->getPrevious());
    }

    public function testDefaultValues()
    {
        $exception = new CurrencyCreateException();

        $this->assertSame([], $exception->data());
        $this->assertSame('', $exception->getMessage());
        $this->assertSame(0, $exception->getCode());
        $this->assertNull($exception->getPrevious());
    }

    public function testCanBeCaughtByInterface()
    {
        try {
            throw new CurrencyCreateException(message: 'Currency key must not be empty');
        } catch (MoneyExceptionInterface $e) {
            $this->assertSame('Currency key must not be empty', $e->getMessage());
            return;
        }

        $this->fail('CurrencyCreateException was not caught by MoneyExceptionInterface');
    }
}