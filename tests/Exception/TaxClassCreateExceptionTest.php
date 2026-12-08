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
use Tobento\Service\Money\Exception\TaxClassCreateException;

class TaxClassCreateExceptionTest extends TestCase
{
    public function testThatImplementsInterfaces()
    {
        $exception = new TaxClassCreateException(message: 'Invalid tax class');

        $this->assertInstanceOf(MoneyExceptionInterface::class, $exception);
        $this->assertInstanceOf(InvalidArgumentException::class, $exception);
        $this->assertInstanceOf(\InvalidArgumentException::class, $exception);
    }

    public function testConstructorWithAllParameters()
    {
        $previous = new RuntimeException('previous');

        $exception = new TaxClassCreateException(data: ['key' => 'value'], message: 'Invalid tax class', code: 5, previous: $previous);

        $this->assertSame(['key' => 'value'], $exception->data());
        $this->assertSame('Invalid tax class', $exception->getMessage());
        $this->assertSame(5, $exception->getCode());
        $this->assertSame($previous, $exception->getPrevious());
    }

    public function testDefaultValues()
    {
        $exception = new TaxClassCreateException();

        $this->assertSame([], $exception->data());
        $this->assertSame('', $exception->getMessage());
        $this->assertSame(0, $exception->getCode());
        $this->assertNull($exception->getPrevious());
    }

    public function testCanBeCaughtByInterface()
    {
        try {
            throw new TaxClassCreateException(message: 'Invalid tax class');
        } catch (MoneyExceptionInterface $e) {
            $this->assertSame('Invalid tax class', $e->getMessage());
            return;
        }

        $this->fail('TaxClassCreateException was not caught by MoneyExceptionInterface');
    }
}