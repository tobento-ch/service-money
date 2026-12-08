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

namespace Tobento\Service\Money\Test\Number;

use PHPUnit\Framework\TestCase;
use Stringable;
use Tobento\Service\Money\Exception\InvalidArgumentException;
use Tobento\Service\Money\Exception\NumberCreateException;
use Tobento\Service\Money\Number\Number;
use Tobento\Service\Money\Number\NumberFactory;
use Tobento\Service\Money\Number\NumberFactoryInterface;
use Tobento\Service\Money\Number\NumberInterface;
use Tobento\Service\Money\Number\NumbersFactory;
use Tobento\Service\Money\Number\NumbersFactoryInterface;
use Tobento\Service\Money\Number\NumbersInterface;

class NumbersFactoryTest extends TestCase
{
    public function testThatImplementsInterfaces()
    {
        $this->assertInstanceOf(NumbersFactoryInterface::class, new NumbersFactory());
    }

    public function testConstructorWithNumberFactory()
    {
        // an own number factory, used for each number:
        $numberFactory = new class () extends NumberFactory {
            public array $created = [];

            public function createNumber(NumberInterface|Stringable|string|int|float $num): NumberInterface
            {
                $this->created[] = $num;
                return parent::createNumber($num);
            }
        };

        new NumbersFactory(numberFactory: $numberFactory)->createNumbers('1.5', 2);

        $this->assertSame(['1.5', 2], $numberFactory->created);
    }

    public function testNumberFactoryMethodReturnsSameFactory()
    {
        $numberFactory = new NumberFactory();

        $numbersFactory = new NumbersFactory(numberFactory: $numberFactory);

        $this->assertInstanceOf(NumberFactoryInterface::class, $numbersFactory->numberFactory());
        $this->assertSame($numberFactory, $numbersFactory->numberFactory());
    }

    public function testCreateNumbersMethod()
    {
        $number = new Number('3');

        $numbers = new NumbersFactory()->createNumbers('1.50', 2, 0.5, $number);

        $this->assertInstanceOf(NumbersInterface::class, $numbers);
        $this->assertSame(['1.50', '2', '0.5', '3'], $this->values($numbers));
        $this->assertSame($number, $numbers->all()[3]);
    }

    public function testCreateNumbersMethodWithoutNumbers()
    {
        $this->assertSame([], new NumbersFactory()->createNumbers()->all());
    }

    public function testCreateNumbersMethodThrowsNumberCreateExceptionIfInvalid()
    {
        $this->expectException(NumberCreateException::class);
        $this->expectExceptionMessage('Invalid number [x]');

        new NumbersFactory()->createNumbers('1', 'x');
    }

    public function testCreateNumbersFromArrayMethod()
    {
        $numbers = new NumbersFactory()->createNumbersFromArray(numbers: ['1.50', 2, 0.5]);

        $this->assertInstanceOf(NumbersInterface::class, $numbers);
        $this->assertSame(['1.50', '2', '0.5'], $this->values($numbers));
    }

    public function testCreateNumbersFromArrayMethodReturnsList()
    {
        $numbers = new NumbersFactory()->createNumbersFromArray(numbers: ['a' => '1', 'b' => '2']);

        $this->assertSame(['1', '2'], $this->values($numbers));
    }

    public function testCreateNumbersFromArrayMethodWithoutNumbers()
    {
        $this->assertSame([], new NumbersFactory()->createNumbersFromArray(numbers: [])->all());
    }

    public function testCreateNumbersFromArrayMethodThrowsNumberCreateExceptionIfValueIsInvalidType()
    {
        $this->expectException(NumberCreateException::class);
        $this->expectExceptionMessage('Invalid number [null]');

        new NumbersFactory()->createNumbersFromArray(numbers: ['1', null]);
    }

    public function testCreateNumbersFromArrayMethodThrowsNumberCreateExceptionIfValueIsInvalid()
    {
        $this->expectException(NumberCreateException::class);
        $this->expectExceptionMessage('Invalid number [abc]');

        new NumbersFactory()->createNumbersFromArray(numbers: ['1', 'abc']);
    }

    public function testCreateNumbersFromArrayMethodThrowsNumberCreateExceptionWithData()
    {
        $data = ['1', ['2']];

        try {
            new NumbersFactory()->createNumbersFromArray(numbers: $data);
        } catch (NumberCreateException $e) {
            // the given data, e.g. to log which stored numbers are invalid:
            $this->assertSame($data, $e->data());
            $this->assertSame('Invalid number [array]', $e->getMessage());
            $this->assertInstanceOf(InvalidArgumentException::class, $e->getPrevious());
            return;
        }

        $this->fail('NumberCreateException was not thrown');
    }

    /**
     * Returns the values of the numbers.
     *
     * @param NumbersInterface $numbers
     * @return array<int, string>
     */
    private function values(NumbersInterface $numbers): array
    {
        return array_map(fn (NumberInterface $number): string => $number->value(), $numbers->all());
    }
}