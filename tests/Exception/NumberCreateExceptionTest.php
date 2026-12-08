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
use Tobento\Service\Money\Exception\NumberCreateException;

class NumberCreateExceptionTest extends TestCase
{
    public function testThatImplementsInterfaces()
    {
        $exception = new NumberCreateException(message: 'Invalid number [abc]');

        $this->assertInstanceOf(MoneyExceptionInterface::class, $exception);
        $this->assertInstanceOf(InvalidArgumentException::class, $exception);
        $this->assertInstanceOf(\InvalidArgumentException::class, $exception);
    }

    public function testConstructorWithAllParameters()
    {
        $previous = new RuntimeException('previous');

        $exception = new NumberCreateException(data: ['key' => 'value'], message: 'Invalid number [abc]', code: 5, previous: $previous);

        $this->assertSame(['key' => 'value'], $exception->data());
        $this->assertSame('Invalid number [abc]', $exception->getMessage());
        $this->assertSame(5, $exception->getCode());
        $this->assertSame($previous, $exception->getPrevious());
    }

    public function testDefaultValues()
    {
        $exception = new NumberCreateException();

        $this->assertSame([], $exception->data());
        $this->assertSame('', $exception->getMessage());
        $this->assertSame(0, $exception->getCode());
        $this->assertNull($exception->getPrevious());
    }

    public function testCanBeCaughtByInterface()
    {
        try {
            throw new NumberCreateException(message: 'Invalid number [abc]');
        } catch (MoneyExceptionInterface $e) {
            $this->assertSame('Invalid number [abc]', $e->getMessage());
            return;
        }

        $this->fail('NumberCreateException was not caught by MoneyExceptionInterface');
    }
}