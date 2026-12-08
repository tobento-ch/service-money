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
use stdClass;
use Stringable;
use Tobento\Service\Money\Exception\InvalidArgumentException;
use Tobento\Service\Money\Exception\InvalidNumberException;
use Tobento\Service\Money\Exception\MoneyExceptionInterface;

class InvalidNumberExceptionTest extends TestCase
{
    public function testThatImplementsInterfaces()
    {
        $exception = new InvalidNumberException(number: 'abc');

        $this->assertInstanceOf(MoneyExceptionInterface::class, $exception);
        $this->assertInstanceOf(InvalidArgumentException::class, $exception);
        $this->assertInstanceOf(\InvalidArgumentException::class, $exception);
    }

    public function testConstructorWithAllParameters()
    {
        $previous = new RuntimeException('previous');

        $exception = new InvalidNumberException(number: 'abc', message: 'Not a number', code: 5, previous: $previous);

        $this->assertSame('Not a number', $exception->getMessage());
        $this->assertSame(5, $exception->getCode());
        $this->assertSame($previous, $exception->getPrevious());
    }

    public function testConstructorCreatesMessageIfEmpty()
    {
        $exception = new InvalidNumberException(number: 'abc');

        $this->assertSame('Invalid number [abc]', $exception->getMessage());
        $this->assertSame(0, $exception->getCode());
        $this->assertNull($exception->getPrevious());
    }

    public function testConstructorCreatesMessageOfAnyValue()
    {
        $stringable = new class () implements Stringable {
            public function __toString(): string
            {
                return '1,5';
            }
        };

        $this->assertSame('Invalid number [1.5]', new InvalidNumberException(number: 1.5)->getMessage());
        $this->assertSame('Invalid number [1,5]', new InvalidNumberException(number: $stringable)->getMessage());
        $this->assertSame('Invalid number [null]', new InvalidNumberException(number: null)->getMessage());
        $this->assertSame('Invalid number [array]', new InvalidNumberException(number: ['1'])->getMessage());
        $this->assertSame('Invalid number [stdClass]', new InvalidNumberException(number: new stdClass())->getMessage());
    }

    public function testConstructorCreatesMessageOfNanAndInfWithoutWarning()
    {
        $this->assertSame('Invalid number [NAN]', new InvalidNumberException(number: NAN)->getMessage());
        $this->assertSame('Invalid number [INF]', new InvalidNumberException(number: INF)->getMessage());
        $this->assertSame('Invalid number [-INF]', new InvalidNumberException(number: -INF)->getMessage());
    }

    public function testNumberMethodReturnsSameValue()
    {
        $value = ['1'];

        $this->assertSame('abc', new InvalidNumberException(number: 'abc')->number());
        $this->assertSame($value, new InvalidNumberException(number: $value)->number());
        $this->assertNull(new InvalidNumberException(number: null)->number());
    }
}