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

namespace Tobento\Service\Money\Test\Tax;

use PHPUnit\Framework\TestCase;
use Tobento\Service\Money\Exception\InvalidArgumentException;
use Tobento\Service\Money\Tax\TaxClass;
use Tobento\Service\Money\Tax\TaxClassInterface;
use JsonSerializable;

class TaxClassTest extends TestCase
{
    public function testThatImplementsInterfaces()
    {
        $taxClass = new TaxClass(id: 1);

        $this->assertInstanceOf(TaxClassInterface::class, $taxClass);
        $this->assertInstanceOf(JsonSerializable::class, $taxClass);
    }

    public function testConstructorThrowsInvalidArgumentExceptionIfIdIsEmptyOrZero()
    {
        // 0 means no tax (NullTax):
        foreach ([0, '0', '', ' '] as $id) {
            try {
                new TaxClass(id: $id);
                $this->fail(sprintf('No exception thrown for [%s]', $id));
            } catch (InvalidArgumentException $e) {
                $this->assertSame('Tax class id must not be empty or 0', $e->getMessage());
            }
        }
    }

    public function testConstructorAllowsOtherIds()
    {
        $this->assertSame(-1, new TaxClass(id: -1)->id());
        $this->assertSame('00', new TaxClass(id: '00')->id());
        $this->assertSame('normal', new TaxClass(id: 'normal')->id());
    }

    public function testDefaultValues()
    {
        $taxClass = new TaxClass(id: 1);

        $this->assertSame('', $taxClass->key());
        $this->assertSame('', $taxClass->name());
        $this->assertTrue($taxClass->active());
        $this->assertSame(0, $taxClass->priority());
    }

    public function testGetters()
    {
        $taxClass = new TaxClass(id: 1, key: 'normal', name: 'Normal', active: false, priority: 5);

        $this->assertSame(1, $taxClass->id());
        $this->assertSame('normal', $taxClass->key());
        $this->assertSame('Normal', $taxClass->name());
        $this->assertFalse($taxClass->active());
        $this->assertSame(5, $taxClass->priority());
    }

    public function testToArrayMethod()
    {
        $this->assertSame(
            ['id' => 1, 'key' => 'normal', 'name' => 'Normal', 'active' => false, 'priority' => 5],
            new TaxClass(id: 1, key: 'normal', name: 'Normal', active: false, priority: 5)->toArray()
        );
    }

    public function testJsonSerializeMethod()
    {
        $taxClass = new TaxClass(id: 1, key: 'normal');

        $this->assertSame($taxClass->toArray(), $taxClass->jsonSerialize());
        $this->assertSame(json_encode($taxClass->toArray()), json_encode($taxClass));
    }
}