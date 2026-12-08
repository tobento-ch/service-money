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
use Tobento\Service\Money\Exception\TaxRateCreateException;
use Tobento\Service\Money\Number\Number;
use Tobento\Service\Money\Tax\TaxLocation;
use Tobento\Service\Money\Tax\TaxRate;
use Tobento\Service\Money\Tax\TaxRateFactory;
use Tobento\Service\Money\Tax\TaxRateFactoryInterface;
use Tobento\Service\Money\Tax\TaxRateInterface;

class TaxRateFactoryTest extends TestCase
{
    public function testThatImplementsInterfaces()
    {
        $this->assertInstanceOf(TaxRateFactoryInterface::class, new TaxRateFactory());
    }

    public function testCreateTaxRateMethod()
    {
        $rate = new TaxRateFactory()->createTaxRate(
            classId: 1,
            rate: '7',
            countryKey: 'CA',
            stateKey: 'BC',
            postcode: 'V5K*',
            priority: 2,
            name: 'PST 7%',
            active: false,
            key: 'pst',
            stack: true,
            compound: true,
        );

        $this->assertInstanceOf(TaxRateInterface::class, $rate);
        $this->assertSame(1, $rate->classId());
        $this->assertSame('7', $rate->rate()->value());
        $this->assertSame('CA', $rate->countryKey());
        $this->assertSame('BC', $rate->stateKey());
        $this->assertSame('V5K*', $rate->postcode());
        $this->assertSame(2, $rate->priority());
        $this->assertSame('PST 7%', $rate->name());
        $this->assertFalse($rate->active());
        $this->assertSame('pst', $rate->key());
        $this->assertTrue($rate->stack());
        $this->assertTrue($rate->compound());
    }

    public function testCreateTaxRateMethodDefaultValues()
    {
        $rate = new TaxRateFactory()->createTaxRate(classId: 1, rate: '8.1');

        $this->assertNull($rate->countryKey());
        $this->assertNull($rate->stateKey());
        $this->assertNull($rate->postcode());
        $this->assertSame(0, $rate->priority());
        $this->assertSame('', $rate->name());
        $this->assertTrue($rate->active());
        $this->assertSame('', $rate->key());
        $this->assertFalse($rate->stack());
        $this->assertFalse($rate->compound());
    }

    public function testCreateTaxRateMethodWithNumberIntAndFloatRate()
    {
        $factory = new TaxRateFactory();

        $this->assertSame('8.1', $factory->createTaxRate(classId: 1, rate: new Number('8.1'))->rate()->value());
        $this->assertSame('8', $factory->createTaxRate(classId: 1, rate: 8)->rate()->value());
        $this->assertSame('8.1', $factory->createTaxRate(classId: 1, rate: 8.1)->rate()->value());
    }

    public function testCreateTaxRateMethodWithEmptyLocationKeysMatchesAll()
    {
        // e.g. from a form, empty means all:
        $rate = new TaxRateFactory()->createTaxRate(classId: 1, rate: '8.1', countryKey: '', stateKey: ' ', postcode: '');

        $this->assertNull($rate->countryKey());
        $this->assertNull($rate->stateKey());
        $this->assertNull($rate->postcode());
        $this->assertTrue($rate->matches(new TaxLocation(countryKey: 'CH', postcode: '8001')));
    }

    public function testCreateTaxRateMethodThrowsTaxRateCreateException()
    {
        $invalidRates = [
            'Invalid number [abc]' => ['classId' => 1, 'rate' => 'abc'],
            'Tax rate [-8.1] must not be negative' => ['classId' => 1, 'rate' => '-8.1'],
            'Tax rate class id must not be empty or 0' => ['classId' => 0, 'rate' => '8.1'],
        ];

        foreach ($invalidRates as $message => $parameters) {
            try {
                new TaxRateFactory()->createTaxRate(...$parameters);
                $this->fail(sprintf('No exception thrown for [%s]', $message));
            } catch (TaxRateCreateException $e) {
                $this->assertSame($message, $e->getMessage());
                // only from the array, the values are in the code:
                $this->assertSame([], $e->data());
            }
        }
    }

    public function testCreateTaxRateFromArrayMethod()
    {
        $rate = new TaxRateFactory()->createTaxRateFromArray(rate: [
            'class_id' => 1,
            'rate' => '7',
            'country_key' => 'CA',
            'state_key' => 'BC',
            'postcode' => 'V5K*',
            'priority' => 2,
            'name' => 'PST 7%',
            'active' => false,
            'key' => 'pst',
            'stack' => true,
            'compound' => true,
        ]);

        $this->assertInstanceOf(TaxRateInterface::class, $rate);
        $this->assertSame(1, $rate->classId());
        $this->assertSame('7', $rate->rate()->value());
        $this->assertSame('CA', $rate->countryKey());
        $this->assertSame('BC', $rate->stateKey());
        $this->assertSame('V5K*', $rate->postcode());
        $this->assertSame(2, $rate->priority());
        $this->assertSame('PST 7%', $rate->name());
        $this->assertFalse($rate->active());
        $this->assertSame('pst', $rate->key());
        $this->assertTrue($rate->stack());
        $this->assertTrue($rate->compound());
    }

    public function testCreateTaxRateFromArrayMethodDefaultValues()
    {
        $rate = new TaxRateFactory()->createTaxRateFromArray(rate: ['class_id' => 1, 'rate' => '8.1']);

        $this->assertNull($rate->countryKey());
        $this->assertNull($rate->stateKey());
        $this->assertNull($rate->postcode());
        $this->assertSame(0, $rate->priority());
        $this->assertSame('', $rate->name());
        $this->assertTrue($rate->active());
        $this->assertSame('', $rate->key());
        $this->assertFalse($rate->stack());
        $this->assertFalse($rate->compound());
    }

    public function testCreateTaxRateFromArrayMethodRestoresToArray()
    {
        $rate = new TaxRate(
            classId: 1,
            rate: new Number('7'),
            countryKey: 'CA',
            stateKey: 'BC',
            postcode: 'V5K*',
            priority: 2,
            name: 'PST 7%',
            active: false,
            key: 'pst',
            stack: true,
            compound: true,
        );

        // e.g. stored as JSON:
        $array = json_decode(json_encode($rate), true);

        $this->assertSame($rate->toArray(), new TaxRateFactory()->createTaxRateFromArray(rate: $array)->toArray());
    }

    public function testCreateTaxRateFromArrayMethodWithStoredStrings()
    {
        // e.g. from a database:
        $rate = new TaxRateFactory()->createTaxRateFromArray(rate: [
            'class_id' => '1',
            'rate' => '8.10',
            'country_key' => 'CH',
            'state_key' => '',
            'postcode' => '',
            'priority' => '-1',
            'active' => '0',
            'stack' => '1',
            'compound' => '0',
        ]);

        // kept as given, '1' and 1 are the same id where the ids are compared:
        $this->assertSame('1', $rate->classId());
        $this->assertSame('8.10', $rate->rate()->value());
        // empty means all:
        $this->assertNull($rate->stateKey());
        $this->assertNull($rate->postcode());
        $this->assertSame(-1, $rate->priority());
        $this->assertFalse($rate->active());
        $this->assertTrue($rate->stack());
        $this->assertFalse($rate->compound());
    }

    public function testCreateTaxRateFromArrayMethodWithIntValues()
    {
        $rate = new TaxRateFactory()->createTaxRateFromArray(rate: [
            'class_id' => 1,
            'rate' => 8,
            // e.g. a postcode stored as int:
            'postcode' => 8001,
            'active' => 1,
            'stack' => 0,
        ]);

        $this->assertSame('8', $rate->rate()->value());
        $this->assertSame('8001', $rate->postcode());
        $this->assertTrue($rate->active());
        $this->assertFalse($rate->stack());
    }

    public function testCreateTaxRateFromArrayMethodAllowsZeroRate()
    {
        // e.g. no tax for a postcode:
        $this->assertSame('0', new TaxRateFactory()->createTaxRateFromArray(rate: ['class_id' => 1, 'rate' => '0'])->rate()->value());
        $this->assertSame('0', new TaxRateFactory()->createTaxRateFromArray(rate: ['class_id' => 1, 'rate' => 0])->rate()->value());
    }

    public function testCreateTaxRateFromArrayMethodThrowsTaxRateCreateExceptionWithData()
    {
        $invalidRates = [
            'missing class id' => ['rate' => '8.1'],
            'class id null' => ['class_id' => null, 'rate' => '8.1'],
            'class id empty' => ['class_id' => ' ', 'rate' => '8.1'],
            'class id zero' => ['class_id' => 0, 'rate' => '8.1'],
            'class id zero string' => ['class_id' => '0', 'rate' => '8.1'],
            'class id float' => ['class_id' => 1.5, 'rate' => '8.1'],
            'class id array' => ['class_id' => [1], 'rate' => '8.1'],
            // not silently 0, the rate would make the prices tax-free:
            'missing rate' => ['class_id' => 1],
            'rate null' => ['class_id' => 1, 'rate' => null],
            'rate empty' => ['class_id' => 1, 'rate' => ' '],
            'rate invalid' => ['class_id' => 1, 'rate' => 'abc'],
            'rate array' => ['class_id' => 1, 'rate' => ['8.1']],
            'rate bool' => ['class_id' => 1, 'rate' => true],
            'rate negative' => ['class_id' => 1, 'rate' => '-8.1'],
            // not silently null, the rate would match all locations:
            'country key bool' => ['class_id' => 1, 'rate' => '8.1', 'country_key' => true],
            'country key array' => ['class_id' => 1, 'rate' => '8.1', 'country_key' => ['CH']],
            'state key float' => ['class_id' => 1, 'rate' => '8.1', 'state_key' => 1.5],
            'postcode array' => ['class_id' => 1, 'rate' => '8.1', 'postcode' => ['8001']],
            'priority float string' => ['class_id' => 1, 'rate' => '8.1', 'priority' => '1.5'],
            'priority array' => ['class_id' => 1, 'rate' => '8.1', 'priority' => [1]],
            'name int' => ['class_id' => 1, 'rate' => '8.1', 'name' => 5],
            'key array' => ['class_id' => 1, 'rate' => '8.1', 'key' => ['gst']],
            'active invalid' => ['class_id' => 1, 'rate' => '8.1', 'active' => 'yes'],
            'stack invalid' => ['class_id' => 1, 'rate' => '8.1', 'stack' => 2],
            'compound invalid' => ['class_id' => 1, 'rate' => '8.1', 'compound' => 'true'],
        ];

        foreach ($invalidRates as $name => $data) {
            try {
                new TaxRateFactory()->createTaxRateFromArray(rate: $data);
                $this->fail(sprintf('No exception thrown for [%s]', $name));
            } catch (TaxRateCreateException $e) {
                // e.g. to log which stored data is invalid:
                $this->assertSame($data, $e->data(), $name);
            }
        }
    }

    public function testCreateTaxRateFromArrayMethodThrowsTaxRateCreateExceptionMessages()
    {
        $messages = [
            'Tax rate requires a class_id' => ['rate' => '8.1'],
            'Invalid class id value for [class_id]' => ['class_id' => 1.5, 'rate' => '8.1'],
            'Tax rate class id must not be empty or 0' => ['class_id' => '', 'rate' => '8.1'],
            'Tax rate requires a rate' => ['class_id' => 1],
            'Invalid number [abc]' => ['class_id' => 1, 'rate' => 'abc'],
            'Invalid string value for [country_key]' => ['class_id' => 1, 'rate' => '8.1', 'country_key' => true],
            'Invalid string value for [name]' => ['class_id' => 1, 'rate' => '8.1', 'name' => 5],
            'Invalid integer value for [priority]' => ['class_id' => 1, 'rate' => '8.1', 'priority' => '1.5'],
            'Invalid boolean value for [stack]' => ['class_id' => 1, 'rate' => '8.1', 'stack' => 2],
        ];

        foreach ($messages as $message => $data) {
            try {
                new TaxRateFactory()->createTaxRateFromArray(rate: $data);
                $this->fail(sprintf('No exception thrown for [%s]', $message));
            } catch (TaxRateCreateException $e) {
                $this->assertSame($message, $e->getMessage());
            }
        }
    }
}