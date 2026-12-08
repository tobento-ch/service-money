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
use Tobento\Service\Money\Exception\TaxCreateException;
use Tobento\Service\Money\Number\Number;
use Tobento\Service\Money\Tax\CombinedTax;
use Tobento\Service\Money\Tax\MixedTax;
use Tobento\Service\Money\Tax\NullTax;
use Tobento\Service\Money\Tax\Tax;
use Tobento\Service\Money\Tax\Taxes;
use Tobento\Service\Money\Tax\TaxFactory;
use Tobento\Service\Money\Tax\TaxFactoryInterface;
use Tobento\Service\Money\Tax\TaxInterface;

class TaxFactoryTest extends TestCase
{
    public function testThatImplementsInterfaces()
    {
        $this->assertInstanceOf(TaxFactoryInterface::class, new TaxFactory());
    }

    public function testCreateTaxMethod()
    {
        $tax = new TaxFactory()->createTax(id: 1, rate: '8.1', name: 'Tax 8.1%');

        $this->assertInstanceOf(Tax::class, $tax);
        $this->assertSame(1, $tax->id());
        $this->assertSame('8.1', $tax->rate()->value());
        $this->assertSame('Tax 8.1%', $tax->name());
    }

    public function testCreateTaxMethodDefaultValues()
    {
        $this->assertSame('', new TaxFactory()->createTax(id: 1, rate: '8.1')->name());
    }

    public function testCreateTaxMethodWithNumberAndIntRate()
    {
        $factory = new TaxFactory();

        $this->assertSame('8.1', $factory->createTax(id: 1, rate: new Number('8.1'))->rate()->value());
        $this->assertSame('8', $factory->createTax(id: 1, rate: 8)->rate()->value());
        // 0 and more than 100 are valid rates:
        $this->assertSame('0', $factory->createTax(id: 1, rate: '0')->rate()->value());
        $this->assertSame('150', $factory->createTax(id: 1, rate: '150')->rate()->value());
    }

    public function testCreateTaxMethodWithStringId()
    {
        $factory = new TaxFactory();

        // the id is kept as given, '1' and 1 are the same id where the ids are compared:
        $this->assertSame('1', $factory->createTax(id: '1', rate: '8.1')->id());
        $this->assertSame(
            $factory->createTax(id: 1, rate: '8.1')->identity(),
            $factory->createTax(id: '1', rate: '8.1')->identity()
        );
    }

    public function testCreateTaxMethodThrowsTaxCreateExceptionIfInvalidRate()
    {
        $this->expectException(TaxCreateException::class);

        new TaxFactory()->createTax(id: 1, rate: 'abc');
    }

    public function testCreateTaxMethodThrowsTaxCreateExceptionIfNegativeRate()
    {
        $this->expectException(TaxCreateException::class);
        $this->expectExceptionMessage('Tax rate [-8.1] must not be negative');

        new TaxFactory()->createTax(id: 1, rate: '-8.1');
    }

    public function testCreateTaxFromTaxesMethod()
    {
        $gst = new Tax(id: 'gst', rate: new Number('5'), name: 'GST 5%');
        $pst = new Tax(id: 'pst', rate: new Number('7'), name: 'PST 7%');

        $tax = new TaxFactory()->createTaxFromTaxes(id: 1, taxes: new Taxes($gst, $pst));

        $this->assertInstanceOf(CombinedTax::class, $tax);
        $this->assertSame(1, $tax->id());
        $this->assertSame(['gst' => $gst, 'pst' => $pst], $tax->taxes()->all());
        $this->assertFalse($tax->isCompound($gst));
        $this->assertFalse($tax->isCompound($pst));
        // null for the tax names joined:
        $this->assertSame($tax->name(), new CombinedTax(1, $gst, $pst)->name());
    }

    public function testCreateTaxFromTaxesMethodWithCompoundAndName()
    {
        $gst = new Tax(id: 1, rate: new Number('5'));
        $qst = new Tax(id: 2, rate: new Number('9.975'));

        // e.g. the ids from a database as strings:
        $tax = new TaxFactory()->createTaxFromTaxes(id: 'qc', taxes: new Taxes($gst, $qst), compound: ['2'], name: 'GST + QST');

        $this->assertFalse($tax->isCompound($gst));
        $this->assertTrue($tax->isCompound($qst));
        $this->assertSame('GST + QST', $tax->name());
    }

    public function testCreateTaxFromTaxesMethodThrowsTaxCreateExceptionIfNoTaxes()
    {
        $this->expectException(TaxCreateException::class);
        $this->expectExceptionMessage('Combined tax requires at least one tax');

        new TaxFactory()->createTaxFromTaxes(id: 1, taxes: new Taxes());
    }

    public function testCreateTaxFromTaxesMethodThrowsTaxCreateExceptionIfCompoundIdIsNotATax()
    {
        $this->expectException(TaxCreateException::class);
        $this->expectExceptionMessage('Combined tax has no tax with the id [3]');

        new TaxFactory()->createTaxFromTaxes(id: 1, taxes: new Taxes(new Tax(id: 1, rate: new Number('5'))), compound: [3]);
    }

    public function testCreateTaxFromArrayMethod()
    {
        $tax = new TaxFactory()->createTaxFromArray(tax: ['id' => 1, 'rate' => '8.1', 'name' => 'Tax 8.1%']);

        $this->assertInstanceOf(Tax::class, $tax);
        $this->assertSame(1, $tax->id());
        $this->assertSame('8.1', $tax->rate()->value());
        $this->assertSame('Tax 8.1%', $tax->name());
    }

    public function testCreateTaxFromArrayMethodWithCombinedType()
    {
        $tax = new TaxFactory()->createTaxFromArray(tax: [
            'type' => 'combined',
            'id' => 'qc',
            'name' => 'GST + QST',
            // a stored rate is not used, it is calculated from the taxes:
            'rate' => '99',
            'taxes' => [
                ['id' => 'gst', 'rate' => '5', 'name' => 'GST 5%'],
                ['id' => 'qst', 'rate' => '9.975', 'name' => 'QST 9.975%', 'compound' => true],
            ],
        ]);

        $this->assertInstanceOf(CombinedTax::class, $tax);
        $this->assertSame('qc', $tax->id());
        $this->assertSame('GST + QST', $tax->name());
        $this->assertSame(['gst', 'qst'], array_keys($tax->taxes()->all()));
        $this->assertFalse($tax->isCompound($tax->taxes()->get('gst')));
        $this->assertTrue($tax->isCompound($tax->taxes()->get('qst')));
        $this->assertSame(new CombinedTax('qc', new Tax(id: 'gst', rate: new Number('5')), new Tax(id: 'qst', rate: new Number('9.975')))->withCompound('qst')->rate()->value(), $tax->rate()->value());
    }

    public function testCreateTaxFromArrayMethodWithMixedType()
    {
        $this->assertInstanceOf(MixedTax::class, new TaxFactory()->createTaxFromArray(tax: ['type' => 'mixed']));
    }

    public function testCreateTaxFromArrayMethodRestoresToArray()
    {
        $factory = new TaxFactory();

        $taxes = [
            'tax' => new Tax(id: 1, rate: new Number('8.1'), name: 'Tax 8.1%'),
            'combined' => new CombinedTax('qc', new Tax(id: 'gst', rate: new Number('5')), new Tax(id: 'qst', rate: new Number('9.975')))->withCompound('qst'),
            'mixed' => new MixedTax(),
            'null' => new NullTax(),
        ];

        foreach ($taxes as $name => $tax) {
            // e.g. stored as JSON with an order:
            $array = json_decode(json_encode($tax), true);

            $this->assertSame($tax->toArray(), $factory->createTaxFromArray(tax: $array)->toArray(), $name);
        }
    }

    public function testCreateTaxFromArrayMethodReturnsNullTax()
    {
        $notTaxes = [
            'missing id' => ['rate' => '8.1'],
            'id null' => ['id' => null, 'rate' => '8.1'],
            'id empty' => ['id' => ' ', 'rate' => '8.1'],
            'id zero' => ['id' => 0, 'rate' => '8.1'],
            'id zero string' => ['id' => '0', 'rate' => '8.1'],
            'missing rate' => ['id' => 1],
            'rate empty' => ['id' => 1, 'rate' => ''],
            'empty' => [],
        ];

        foreach ($notTaxes as $name => $data) {
            $this->assertInstanceOf(NullTax::class, new TaxFactory()->createTaxFromArray(tax: $data), $name);
        }
    }

    public function testCreateTaxFromArrayMethodWithStoredStrings()
    {
        $tax = new TaxFactory()->createTaxFromArray(tax: [
            'type' => 'combined',
            'id' => '1',
            'taxes' => [
                ['id' => '2', 'rate' => '5', 'compound' => '0'],
                ['id' => '3', 'rate' => '9.975', 'compound' => '1'],
            ],
        ]);

        $this->assertSame('1', $tax->id());
        $this->assertFalse($tax->isCompound($tax->taxes()->get(2)));
        $this->assertTrue($tax->isCompound($tax->taxes()->get(3)));
    }

    public function testCreateTaxFromArrayMethodWithStringIdIsSameAsIntId()
    {
        $factory = new TaxFactory();

        // e.g. from a varchar column:
        $this->assertSame(
            $factory->createTaxFromArray(tax: ['id' => 1, 'rate' => '8.1'])->identity(),
            $factory->createTaxFromArray(tax: ['id' => '1', 'rate' => '8.10'])->identity()
        );
    }

    public function testCreateTaxFromArrayMethodWithIntAndFloatRate()
    {
        $factory = new TaxFactory();

        $this->assertSame('8', $factory->createTaxFromArray(tax: ['id' => 1, 'rate' => 8])->rate()->value());
        $this->assertSame('8.1', $factory->createTaxFromArray(tax: ['id' => 1, 'rate' => 8.1])->rate()->value());
    }

    public function testCreateTaxFromArrayMethodThrowsTaxCreateExceptionWithData()
    {
        $combined = fn (array $taxes): array => ['type' => 'combined', 'id' => 'qc', 'taxes' => $taxes];

        $invalidTaxes = [
            // not silently no tax, the price would be without tax:
            'id float' => ['id' => 1.5, 'rate' => '8.1'],
            'id bool' => ['id' => true, 'rate' => '8.1'],
            'id array' => ['id' => [1], 'rate' => '8.1'],
            'type unknown' => ['type' => 'other', 'id' => 1, 'rate' => '8.1'],
            // not silently the type 'tax':
            'type int' => ['type' => 1, 'id' => 1, 'rate' => '8.1'],
            'name int' => ['id' => 1, 'rate' => '8.1', 'name' => 5],
            'name array' => ['id' => 1, 'rate' => '8.1', 'name' => ['Tax']],
            'rate invalid' => ['id' => 1, 'rate' => 'abc'],
            'rate array' => ['id' => 1, 'rate' => ['8.1']],
            'rate negative' => ['id' => 1, 'rate' => '-8.1'],
            'combined missing taxes' => ['type' => 'combined', 'id' => 'qc'],
            'combined taxes not array' => ['type' => 'combined', 'id' => 'qc', 'taxes' => 'gst'],
            'combined without taxes' => $combined([]),
            'combined tax not array' => $combined(['gst']),
            'combined tax without id' => $combined([['rate' => '5']]),
            'combined tax without rate' => $combined([['id' => 'gst']]),
            'combined same id' => $combined([['id' => 1, 'rate' => '5'], ['id' => '1', 'rate' => '7']]),
            'combined compound invalid' => $combined([['id' => 'gst', 'rate' => '5', 'compound' => 'yes']]),
            'combined name int' => [...$combined([['id' => 'gst', 'rate' => '5']]), 'name' => 5],
        ];

        foreach ($invalidTaxes as $name => $data) {
            try {
                new TaxFactory()->createTaxFromArray(tax: $data);
                $this->fail(sprintf('No exception thrown for [%s]', $name));
            } catch (TaxCreateException $e) {
                // e.g. to log which stored data is invalid:
                $this->assertSame($data, $e->data(), $name);
            }
        }
    }

    public function testCreateTaxFromArrayMethodThrowsTaxCreateExceptionMessages()
    {
        $factory = new TaxFactory();

        $messages = [
            'Invalid tax id value for [id]' => ['id' => 1.5, 'rate' => '8.1'],
            'Invalid string value for [name]' => ['id' => 1, 'rate' => '8.1', 'name' => 5],
            'Invalid tax type [other]' => ['type' => 'other', 'id' => 1],
            'Combined tax ids must be unique, [1] given twice' => ['type' => 'combined', 'id' => 'qc', 'taxes' => [['id' => 1, 'rate' => '5'], ['id' => '1', 'rate' => '7']]],
        ];

        foreach ($messages as $message => $data) {
            try {
                $factory->createTaxFromArray(tax: $data);
                $this->fail(sprintf('No exception thrown for [%s]', $message));
            } catch (TaxCreateException $e) {
                $this->assertSame($message, $e->getMessage());
            }
        }
    }
}