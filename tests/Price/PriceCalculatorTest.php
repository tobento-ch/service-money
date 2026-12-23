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

namespace Tobento\Service\Money\Test\Price;

use PHPUnit\Framework\TestCase;
use Tobento\Service\Money\Currency\Currency;
use Tobento\Service\Money\Currency\CurrencyConverter;
use Tobento\Service\Money\Currency\CurrencyInterface;
use Tobento\Service\Money\Currency\ExchangeRate;
use Tobento\Service\Money\Currency\ExchangeRates;
use Tobento\Service\Money\Exception\CurrencyMismatchException;
use Tobento\Service\Money\Exception\ExchangeRateNotFoundException;
use Tobento\Service\Money\Exception\InvalidArgumentException;
use Tobento\Service\Money\Exception\LogicException;
use Tobento\Service\Money\Exception\NumberCreateException;
use Tobento\Service\Money\Number\Number;
use Tobento\Service\Money\Number\NumberInterface;
use Tobento\Service\Money\Price\LinePrices;
use Tobento\Service\Money\Price\LinePricesInterface;
use Tobento\Service\Money\Price\PriceCalculator;
use Tobento\Service\Money\Price\PriceCalculatorInterface;
use Tobento\Service\Money\Price\PriceFactory;
use Tobento\Service\Money\Price\PriceInterface;
use Tobento\Service\Money\Price\PriceUnit;
use Tobento\Service\Money\Tax\Breakdown\GrossTaxBreakdownStrategy;
use Tobento\Service\Money\Tax\Breakdown\LineTaxBreakdownStrategy;
use Tobento\Service\Money\Tax\Breakdown\TaxBreakdownInterface;
use Tobento\Service\Money\Tax\CombinedTax;
use Tobento\Service\Money\Tax\MixedTax;
use Tobento\Service\Money\Tax\NullTax;
use Tobento\Service\Money\Tax\Tax;
use DateTimeImmutable;
use RoundingMode;

class PriceCalculatorTest extends TestCase
{
    public function testThatImplementsInterfaces()
    {
        $this->assertInstanceOf(PriceCalculatorInterface::class, new PriceCalculator());
    }

    public function testDefaultValues()
    {
        $calculator = new PriceCalculator();

        $this->assertNull($calculator->currencyConverter());
        $this->assertInstanceOf(LineTaxBreakdownStrategy::class, $calculator->taxBreakdownStrategy());
    }

    public function testConstructorWithAllParameters()
    {
        $currencyConverter = $this->currencyConverter();
        $taxBreakdownStrategy = new GrossTaxBreakdownStrategy();
        $calculator = new PriceCalculator(currencyConverter: $currencyConverter, taxBreakdownStrategy: $taxBreakdownStrategy);

        $this->assertSame($currencyConverter, $calculator->currencyConverter());
        $this->assertSame($taxBreakdownStrategy, $calculator->taxBreakdownStrategy());
    }

    public function testWithTaxBreakdownStrategyMethod()
    {
        $taxBreakdownStrategy = new GrossTaxBreakdownStrategy();
        $calculator = new PriceCalculator();
        $newCalculator = $calculator->withTaxBreakdownStrategy(taxBreakdownStrategy: $taxBreakdownStrategy);

        $this->assertNotSame($calculator, $newCalculator);
        $this->assertInstanceOf(LineTaxBreakdownStrategy::class, $calculator->taxBreakdownStrategy());
        $this->assertSame($taxBreakdownStrategy, $newCalculator->taxBreakdownStrategy());
    }

    public function testWithCurrencyConverterMethod()
    {
        $currencyConverter = $this->currencyConverter();
        $calculator = new PriceCalculator();
        $newCalculator = $calculator->withCurrencyConverter(currencyConverter: $currencyConverter);

        $this->assertNotSame($calculator, $newCalculator);
        $this->assertNull($calculator->currencyConverter());
        $this->assertSame($currencyConverter, $newCalculator->currencyConverter());
    }

    public function testGrossFromNetMethod()
    {
        $gross = new PriceCalculator()->grossFromNet(net: new Number('10.00'), tax: $this->tax());

        $this->assertInstanceOf(NumberInterface::class, $gross);
        $this->assertSame('10.81', $gross->value());
    }

    public function testGrossFromNetMethodReturnsNetWithZeroRate()
    {
        $net = new Number('10.00');

        $this->assertSame($net, new PriceCalculator()->grossFromNet(net: $net, tax: new NullTax()));
    }

    public function testGrossFromNetMethodIsUnrounded()
    {
        $this->assertSame('10.79919', new PriceCalculator()->grossFromNet(net: new Number('9.99'), tax: $this->tax())->value());
    }

    public function testGrossFromNetMethodWithCompoundTax()
    {
        $tax = new CombinedTax('qc', new Tax(id: 'gst', rate: new Number('5')), new Tax(id: 'qst', rate: new Number('9.975')))->withCompound('qst');

        // 5 + 9.975 on 105:
        $this->assertSame('115.47375', new PriceCalculator()->grossFromNet(net: new Number('100.00'), tax: $tax)->value());
    }

    public function testGrossFromNetMethodThrowsInvalidArgumentExceptionWithMixedTax()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('A mixed tax has no rate to calculate with');

        new PriceCalculator()->grossFromNet(net: new Number('10.00'), tax: new MixedTax());
    }

    public function testNetFromGrossMethod()
    {
        $this->assertSame('10', new PriceCalculator()->netFromGross(gross: new Number('10.81'), tax: $this->tax())->value());
    }

    public function testNetFromGrossMethodWithCompoundTax()
    {
        $tax = new CombinedTax('qc', new Tax(id: 'gst', rate: new Number('5')), new Tax(id: 'qst', rate: new Number('9.975')))->withCompound('qst');

        $this->assertSame('100', new PriceCalculator()->netFromGross(gross: new Number('115.47375'), tax: $tax)->value());
    }

    public function testNetFromGrossMethodReturnsGrossWithZeroRate()
    {
        $gross = new Number('10.00');

        $this->assertSame($gross, new PriceCalculator()->netFromGross(gross: $gross, tax: new NullTax()));
    }

    public function testNetFromGrossMethodThrowsInvalidArgumentExceptionWithMixedTax()
    {
        $this->expectException(InvalidArgumentException::class);

        new PriceCalculator()->netFromGross(gross: new Number('10.00'), tax: new MixedTax());
    }

    public function testReduceByPercentageMethod()
    {
        $calculator = new PriceCalculator();

        $this->assertSame('8.64', $calculator->reduceByPercentage(amount: new Number('10.80'), percentage: new Number('20'))->value());
        $this->assertSame('10.80', $calculator->reduceByPercentage(amount: new Number('10.80'), percentage: new Number('0'))->value());
        $this->assertSame('0.00', $calculator->reduceByPercentage(amount: new Number('10.80'), percentage: new Number('100'))->value());
    }

    public function testRecalculateMethodKeepsGross()
    {
        $price = new PriceCalculator()->recalculate(price: $this->price(gross: '10.81'), tax: $this->tax(), keepGross: true);

        $this->assertSame('10.81', $price->gross()->value());
        $this->assertSame('10', $price->net()->value());
        $this->assertSame($this->tax()->identity(), $price->tax()->identity());
    }

    public function testRecalculateMethodKeepsNet()
    {
        $price = new PriceCalculator()->recalculate(price: $this->price(gross: '10.00'), tax: $this->tax(), keepGross: false);

        $this->assertSame('10.81', $price->gross()->value());
        $this->assertSame('10.00', $price->net()->value());
    }

    public function testRecalculateMethodRecalculatesDiscount()
    {
        $calculator = new PriceCalculator();
        $price = $this->price(gross: '10.00', discountGross: '8.00');

        $keptGross = $calculator->recalculate(price: $price, tax: $this->tax(), keepGross: true);
        $keptNet = $calculator->recalculate(price: $price, tax: $this->tax(), keepGross: false);

        $this->assertSame('8.00', $keptGross->discountGross()->value());
        $this->assertSame('7.4005550416281221', $keptGross->discountNet()->value());
        $this->assertSame('8.648', $keptNet->discountGross()->value());
        $this->assertSame('8.00', $keptNet->discountNet()->value());
    }

    public function testRecalculateMethodKeepsPercentageAndOtherFields()
    {
        $price = $this->price(gross: '10.00', percentage: '20', countryKey: 'CH', roleKey: 'business', quantity: 5, meta: ['label' => 'Sale']);

        $newPrice = new PriceCalculator()->recalculate(price: $price, tax: $this->tax());

        $this->assertSame('20', $newPrice->percentage()->value());
        $this->assertSame('CH', $newPrice->countryKey());
        $this->assertSame('business', $newPrice->roleKey());
        $this->assertSame(5, $newPrice->quantity());
        $this->assertSame(['label' => 'Sale'], $newPrice->meta());
    }

    public function testDiscountMethod()
    {
        $price = new PriceCalculator()->discount(price: $this->price(gross: '10.80', net: '10.00'), percentage: '20');

        $this->assertInstanceOf(PriceInterface::class, $price);
        $this->assertSame('10.80', $price->gross()->value());
        $this->assertSame('10.00', $price->net()->value());
        $this->assertSame('8.64', $price->discountGross()->value());
        $this->assertSame('8.00', $price->discountNet()->value());
        $this->assertSame('20', $price->percentage()->value());
    }

    public function testDiscountMethodWithNumberAndInt()
    {
        $calculator = new PriceCalculator();

        $this->assertSame('8.00', $calculator->discount(price: $this->price(gross: '10.00'), percentage: new Number('20'))->discountGross()->value());
        $this->assertSame('8.00', $calculator->discount(price: $this->price(gross: '10.00'), percentage: 20)->discountGross()->value());
    }

    public function testDiscountMethodReplacesDiscount()
    {
        $calculator = new PriceCalculator();
        $price = $calculator->discount(price: $this->price(gross: '10.00'), percentage: '20');

        // calculated from the regular amounts, not from the discount:
        $this->assertSame('9.00', $calculator->discount(price: $price, percentage: '10')->discountGross()->value());
    }

    public function testDiscountMethodRemovesDiscountWithZeroPercentage()
    {
        $calculator = new PriceCalculator();
        $price = $calculator->discount(price: $this->price(gross: '10.00'), percentage: '20');

        $newPrice = $calculator->discount(price: $price, percentage: '0.00');

        $this->assertFalse($newPrice->hasDiscount());
        $this->assertNull($newPrice->percentage());
    }

    public function testDiscountMethodThrowsNumberCreateExceptionIfInvalid()
    {
        $this->expectException(NumberCreateException::class);

        new PriceCalculator()->discount(price: $this->price(gross: '10.00'), percentage: '20%');
    }

    public function testConvertMethod()
    {
        $calculator = new PriceCalculator(currencyConverter: $this->currencyConverter());
        $price = $this->price(gross: '10.00', net: '9.00', discountGross: '8.00', discountNet: '7.00');

        $eurPrice = $calculator->convert(price: $price, currencyKey: 'EUR');

        $this->assertSame('EUR', $eurPrice->currencyKey());
        $this->assertSame('9.5000', $eurPrice->gross()->value());
        $this->assertSame('8.5500', $eurPrice->net()->value());
        $this->assertSame('7.6000', $eurPrice->discountGross()->value());
        $this->assertSame('6.6500', $eurPrice->discountNet()->value());
    }

    public function testConvertMethodSetsExchangeRate()
    {
        $eurPrice = new PriceCalculator(currencyConverter: $this->currencyConverter())->convert(price: $this->price(gross: '10.00'), currencyKey: 'EUR');

        $this->assertInstanceOf(ExchangeRate::class, $eurPrice->exchangeRate());
        $this->assertSame('CHF', $eurPrice->exchangeRate()->from());
        $this->assertSame('EUR', $eurPrice->exchangeRate()->to());
        $this->assertSame('0.95', $eurPrice->exchangeRate()->rate()->value());
    }

    public function testConvertMethodIsUnrounded()
    {
        $eurPrice = new PriceCalculator(currencyConverter: $this->currencyConverter())->convert(price: $this->price(gross: '10.01'), currencyKey: 'EUR');

        $this->assertSame('9.5095', $eurPrice->gross()->value());
    }

    public function testConvertMethodKeepsPercentage()
    {
        $calculator = new PriceCalculator(currencyConverter: $this->currencyConverter());
        $price = $calculator->discount(price: $this->price(gross: '10.00'), percentage: '20');

        $this->assertSame('20', $calculator->convert(price: $price, currencyKey: 'EUR')->percentage()->value());
    }

    public function testConvertMethodReturnsSamePriceForSameCurrency()
    {
        $price = $this->price(gross: '10.00');

        // no converter needed:
        $this->assertSame($price, new PriceCalculator()->convert(price: $price, currencyKey: 'CHF'));
    }

    public function testConvertMethodThrowsLogicExceptionWithoutCurrencyConverter()
    {
        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('PriceCalculator needs a currency converter to convert prices');

        new PriceCalculator()->convert(price: $this->price(gross: '10.00'), currencyKey: 'EUR');
    }

    public function testConvertMethodThrowsExchangeRateNotFoundException()
    {
        $this->expectException(ExchangeRateNotFoundException::class);

        // currency keys are compared exactly, 'chf' is another currency:
        new PriceCalculator(currencyConverter: $this->currencyConverter())->convert(price: $this->price(gross: '10.00'), currencyKey: 'eur');
    }

    public function testRoundMethod()
    {
        $price = $this->price(gross: '10.8149', net: '10.0049', discountGross: '8.6551', discountNet: '8.0051');

        $roundedPrice = new PriceCalculator()->round(price: $price, currency: $this->currency());

        $this->assertSame('10.81', $roundedPrice->gross()->value());
        $this->assertSame('10.00', $roundedPrice->net()->value());
        $this->assertSame('8.66', $roundedPrice->discountGross()->value());
        $this->assertSame('8.01', $roundedPrice->discountNet()->value());
    }

    public function testRoundMethodRoundsByCurrencySteps()
    {
        $currency = $this->currency(roundingNet: new Number('0.01'), roundingGross: new Number('0.05'));
        $price = $this->price(gross: '10.83', net: '10.02');

        $roundedPrice = new PriceCalculator()->round(price: $price, currency: $currency);

        $this->assertSame('10.85', $roundedPrice->gross()->value());
        $this->assertSame('10.02', $roundedPrice->net()->value());
    }

    public function testRoundMethodWithMode()
    {
        $roundedPrice = new PriceCalculator()->round(price: $this->price(gross: '10.815'), currency: $this->currency(), mode: RoundingMode::HalfEven);

        $this->assertSame('10.82', $roundedPrice->gross()->value());
        $this->assertSame('10.82', new PriceCalculator()->round(price: $this->price(gross: '10.825'), currency: $this->currency(), mode: RoundingMode::HalfEven)->gross()->value());
    }

    public function testRoundMethodRemovesPercentage()
    {
        $calculator = new PriceCalculator();
        $price = $calculator->discount(price: $this->price(gross: '10.00'), percentage: '33');

        // the rounded discount is no longer exactly the percentage:
        $this->assertNull($calculator->round(price: $price, currency: $this->currency())->percentage());
    }

    public function testRoundMethodThrowsCurrencyMismatchException()
    {
        $this->expectException(CurrencyMismatchException::class);
        $this->expectExceptionMessage('Currency mismatch: expected [CHF] but got [chf]');

        new PriceCalculator()->round(price: $this->price(gross: '10.00'), currency: new Currency(key: 'chf'));
    }

    public function testAddMethod()
    {
        $price = new PriceCalculator()->add(price: $this->price(gross: '10.00', net: '9.00'), other: $this->price(gross: '5.50', net: '5.00'));

        $this->assertSame('15.50', $price->gross()->value());
        $this->assertSame('14.00', $price->net()->value());
        $this->assertFalse($price->hasDiscount());
    }

    public function testAddMethodAddsDiscountOfOnePrice()
    {
        $price = new PriceCalculator()->add(price: $this->price(gross: '10.00'), other: $this->price(gross: '5.00', discountGross: '4.00'));

        $this->assertSame('15.00', $price->gross()->value());
        // the regular amount of a price without discount is added:
        $this->assertSame('14.00', $price->discountGross()->value());
    }

    public function testAddMethodKeepsFieldsOfFirstPrice()
    {
        $price = new PriceCalculator()->add(
            price: $this->price(gross: '10.00', type: 'regular', countryKey: 'CH'),
            other: $this->price(gross: '5.00', type: 'discount', countryKey: 'DE'),
        );

        $this->assertSame('regular', $price->type());
        $this->assertSame('CH', $price->countryKey());
    }

    public function testAddMethodKeepsSameTax()
    {
        $price = new PriceCalculator()->add(price: $this->price(gross: '10.00', tax: $this->tax()), other: $this->price(gross: '5.00', tax: $this->tax()));

        $this->assertSame($this->tax()->identity(), $price->tax()->identity());
    }

    public function testAddMethodKeepsSameTaxWithStringId()
    {
        // a stored id '1' and an id 1 are the same tax:
        $price = new PriceCalculator()->add(
            price: $this->price(gross: '10.00', tax: new Tax(id: 1, rate: new Number('8.1'))),
            other: $this->price(gross: '5.00', tax: new Tax(id: '1', rate: new Number('8.10'))),
        );

        $this->assertNotInstanceOf(MixedTax::class, $price->tax());
    }

    public function testAddMethodReturnsMixedTaxWithDifferentTaxes()
    {
        $calculator = new PriceCalculator();

        $mixed = $calculator->add(price: $this->price(gross: '10.00', tax: $this->tax()), other: $this->price(gross: '5.00', tax: new Tax(id: 2, rate: new Number('2.6'))));
        $sameIdOtherRate = $calculator->add(price: $this->price(gross: '10.00', tax: $this->tax()), other: $this->price(gross: '5.00', tax: new Tax(id: 1, rate: new Number('7.7'))));
        $withoutTax = $calculator->add(price: $this->price(gross: '10.00', tax: $this->tax()), other: $this->price(gross: '5.00'));

        $this->assertInstanceOf(MixedTax::class, $mixed->tax());
        $this->assertInstanceOf(MixedTax::class, $sameIdOtherRate->tax());
        $this->assertInstanceOf(MixedTax::class, $withoutTax->tax());
    }

    public function testAddMethodKeepsNullTaxIfBothHaveNoTax()
    {
        $price = new PriceCalculator()->add(price: $this->price(gross: '10.00'), other: $this->price(gross: '5.00'));

        $this->assertInstanceOf(NullTax::class, $price->tax());
        $this->assertFalse($price->hasTax());
    }

    public function testAddMethodKeepsSameExchangeRateAndUnit()
    {
        $calculator = new PriceCalculator();
        $price = $this->price(gross: '10.00', currencyKey: 'EUR', exchangeRate: $this->exchangeRate(), unit: $this->unit());
        // equal, but other instances:
        $other = $this->price(gross: '5.00', currencyKey: 'EUR', exchangeRate: $this->exchangeRate(), unit: $this->unit());

        $newPrice = $calculator->add(price: $price, other: $other);

        $this->assertSame($price->exchangeRate(), $newPrice->exchangeRate());
        $this->assertSame($price->unit(), $newPrice->unit());
    }

    public function testAddMethodRemovesDifferentExchangeRateAndUnit()
    {
        $calculator = new PriceCalculator();
        $price = $this->price(gross: '10.00', currencyKey: 'EUR', exchangeRate: $this->exchangeRate(), unit: $this->unit());

        $otherRate = $this->price(gross: '5.00', currencyKey: 'EUR', exchangeRate: $this->exchangeRate(rate: '0.96'), unit: $this->unit());
        $otherDate = $this->price(gross: '5.00', currencyKey: 'EUR', exchangeRate: $this->exchangeRate(date: new DateTimeImmutable('2026-01-02')), unit: $this->unit());
        $otherUnit = $this->price(gross: '5.00', currencyKey: 'EUR', exchangeRate: $this->exchangeRate(), unit: new PriceUnit(size: new Number('250'), per: new Number('100'), label: 'ml'));
        $without = $this->price(gross: '5.00', currencyKey: 'EUR');

        $this->assertNull($calculator->add(price: $price, other: $otherRate)->exchangeRate());
        $this->assertNull($calculator->add(price: $price, other: $otherDate)->exchangeRate());
        $this->assertNull($calculator->add(price: $price, other: $otherUnit)->unit());
        $this->assertNull($calculator->add(price: $price, other: $without)->exchangeRate());
        $this->assertNull($calculator->add(price: $price, other: $without)->unit());
    }

    public function testAddMethodRemovesPercentage()
    {
        $calculator = new PriceCalculator();
        $price = $calculator->discount(price: $this->price(gross: '10.00'), percentage: '20');

        $this->assertNull($calculator->add(price: $price, other: $price)->percentage());
    }

    public function testAddMethodThrowsCurrencyMismatchException()
    {
        $this->expectException(CurrencyMismatchException::class);
        $this->expectExceptionMessage('Currency mismatch: expected [CHF] but got [EUR]');

        new PriceCalculator()->add(price: $this->price(gross: '10.00'), other: $this->price(gross: '5.00', currencyKey: 'EUR'));
    }

    public function testSumMethod()
    {
        $calculator = new PriceCalculator();

        $price = $calculator->sum($this->price(gross: '10.00'), $this->price(gross: '5.00', discountGross: '4.00'), $this->price(gross: '0.95'));

        $this->assertSame('15.95', $price->gross()->value());
        $this->assertSame('14.95', $price->discountGross()->value());
    }

    public function testSumMethodWithOnePrice()
    {
        $price = $this->price(gross: '10.00');

        $this->assertSame($price, new PriceCalculator()->sum($price));
    }

    public function testSumMethodWithKeyedPrices()
    {
        $prices = ['a' => $this->price(gross: '10.00'), 'b' => $this->price(gross: '5.00')];

        $this->assertSame('15.00', new PriceCalculator()->sum(...$prices)->gross()->value());
    }

    public function testSumMethodWithLinePrices()
    {
        // mixed keys, e.g. item keys, can not be spread into the method:
        $linePrices = new LinePrices(prices: ['pen' => $this->price(gross: '10.00'), 42 => $this->price(gross: '5.00')]);

        $this->assertSame('15.00', new PriceCalculator()->sum($linePrices)->gross()->value());
    }

    public function testSumMethodWithLinePricesAndPrices()
    {
        $itemTotals = new LinePrices(prices: ['pen' => $this->price(gross: '10.00'), 'book' => $this->price(gross: '5.00')]);
        $totals = new LinePrices(prices: ['shipping' => $this->price(gross: '4.00')]);

        $price = new PriceCalculator()->sum($itemTotals, $totals, $this->price(gross: '0.95'), new LinePrices());

        $this->assertSame('19.95', $price->gross()->value());
    }

    public function testSumMethodWithLinePricesOfOnePrice()
    {
        $price = $this->price(gross: '10.00');

        $this->assertSame($price, new PriceCalculator()->sum(new LinePrices(prices: [$price])));
    }

    public function testSumMethodThrowsInvalidArgumentExceptionWithEmptyLinePrices()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('At least one price is required');

        new PriceCalculator()->sum(new LinePrices(), new LinePrices());
    }

    public function testSumMethodThrowsInvalidArgumentExceptionWithoutPrices()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('At least one price is required');

        new PriceCalculator()->sum();
    }

    public function testSumMethodThrowsCurrencyMismatchException()
    {
        $this->expectException(CurrencyMismatchException::class);

        new PriceCalculator()->sum($this->price(gross: '10.00'), $this->price(gross: '5.00'), $this->price(gross: '5.00', currencyKey: 'EUR'));
    }

    public function testSubtractMethod()
    {
        $price = new PriceCalculator()->subtract(price: $this->price(gross: '10.00', net: '9.00'), other: $this->price(gross: '5.50', net: '5.00', discountGross: '4.00', discountNet: '3.60'));

        $this->assertSame('4.50', $price->gross()->value());
        $this->assertSame('4.00', $price->net()->value());
        $this->assertSame('6.00', $price->discountGross()->value());
        $this->assertSame('5.40', $price->discountNet()->value());
    }

    public function testSubtractMethodAllowsNegativeAmounts()
    {
        $price = new PriceCalculator()->subtract(price: $this->price(gross: '5.00'), other: $this->price(gross: '10.00'));

        $this->assertSame('-5.00', $price->gross()->value());
    }

    public function testSubtractMethodThrowsCurrencyMismatchException()
    {
        $this->expectException(CurrencyMismatchException::class);

        new PriceCalculator()->subtract(price: $this->price(gross: '10.00'), other: $this->price(gross: '5.00', currencyKey: 'EUR'));
    }

    public function testMultiplyMethod()
    {
        $price = new PriceCalculator()->multiply(price: $this->price(gross: '10.00', net: '9.00', discountGross: '8.00', discountNet: '7.20'), quantity: 3);

        $this->assertSame('30.00', $price->gross()->value());
        $this->assertSame('27.00', $price->net()->value());
        $this->assertSame('24.00', $price->discountGross()->value());
        $this->assertSame('21.60', $price->discountNet()->value());
    }

    public function testMultiplyMethodWithStringAndNumber()
    {
        $calculator = new PriceCalculator();

        $this->assertSame('25.000', $calculator->multiply(price: $this->price(gross: '10.00'), quantity: '2.5')->gross()->value());
        $this->assertSame('25.000', $calculator->multiply(price: $this->price(gross: '10.00'), quantity: new Number('2.5'))->gross()->value());
    }

    public function testMultiplyMethodKeepsPercentage()
    {
        $calculator = new PriceCalculator();
        $price = $calculator->discount(price: $this->price(gross: '10.00'), percentage: '20');

        $this->assertSame('20', $calculator->multiply(price: $price, quantity: 3)->percentage()->value());
    }

    public function testMultiplyMethodWithZero()
    {
        $price = new PriceCalculator()->multiply(price: $this->price(gross: '10.00'), quantity: 0);

        $this->assertSame('0.00', $price->gross()->value());
        $this->assertSame('0.00', $price->net()->value());
    }

    public function testMultiplyMethodThrowsNumberCreateExceptionIfInvalid()
    {
        $this->expectException(NumberCreateException::class);

        new PriceCalculator()->multiply(price: $this->price(gross: '10.00'), quantity: 'three');
    }

    public function testWithRegularMethod()
    {
        $breakPrice = $this->price(gross: '9.00', net: '8.00', type: 'break', quantity: 10);
        $regularPrice = $this->price(gross: '10.00', net: '9.00');

        $price = new PriceCalculator()->withRegular(price: $breakPrice, regular: $regularPrice);

        $this->assertSame('10.00', $price->gross()->value());
        $this->assertSame('9.00', $price->net()->value());
        $this->assertSame('9.00', $price->discountGross()->value());
        $this->assertSame('8.00', $price->discountNet()->value());
        $this->assertSame('break', $price->type());
        $this->assertSame(10, $price->quantity());
    }

    public function testWithRegularMethodUsesEffectiveAmounts()
    {
        $breakPrice = $this->price(gross: '9.00', discountGross: '8.00');
        $regularPrice = $this->price(gross: '12.00', discountGross: '10.00');

        $price = new PriceCalculator()->withRegular(price: $breakPrice, regular: $regularPrice);

        $this->assertSame('10.00', $price->gross()->value());
        $this->assertSame('8.00', $price->discountGross()->value());
    }

    public function testWithRegularMethodReturnsPriceIfNotCheaper()
    {
        $calculator = new PriceCalculator();
        $price = $this->price(gross: '10.00');

        $this->assertSame($price, $calculator->withRegular(price: $price, regular: $this->price(gross: '10.00')));
        $this->assertSame($price, $calculator->withRegular(price: $price, regular: $this->price(gross: '9.00')));
    }

    public function testWithRegularMethodComparesNetIfNotUsesGross()
    {
        // cheaper net, same gross:
        $price = $this->price(gross: '10.00', net: '8.00')->withUsesGross(false);
        $regularPrice = $this->price(gross: '10.00', net: '9.00');

        $this->assertTrue(new PriceCalculator()->withRegular(price: $price, regular: $regularPrice)->hasDiscount());
        $this->assertFalse(new PriceCalculator()->withRegular(price: $price->withUsesGross(true), regular: $regularPrice)->hasDiscount());
    }

    public function testWithRegularMethodThrowsCurrencyMismatchException()
    {
        $this->expectException(CurrencyMismatchException::class);

        new PriceCalculator()->withRegular(price: $this->price(gross: '9.00'), regular: $this->price(gross: '10.00', currencyKey: 'EUR'));
    }

    public function testUnitPriceMethod()
    {
        $unit = new PriceUnit(size: new Number('168'), per: new Number('1'), label: 'roll');
        $price = $this->price(gross: '336.00', net: '310.80', discountGross: '252.00', discountNet: '233.10');

        $unitPrice = new PriceCalculator()->unitPrice(price: $price, unit: $unit);

        $this->assertSame('2', $unitPrice->gross()->value());
        $this->assertSame('1.85', $unitPrice->net()->value());
        $this->assertSame('1.5', $unitPrice->discountGross()->value());
        $this->assertSame('1.3875', $unitPrice->discountNet()->value());
        $this->assertSame('unit_price', $unitPrice->type());
        $this->assertSame($unit, $unitPrice->unit());
    }

    public function testUnitPriceMethodPerHundred()
    {
        $unit = new PriceUnit(size: new Number('250'), per: new Number('100'), label: 'g');

        $unitPrice = new PriceCalculator()->unitPrice(price: $this->price(gross: '4.95'), unit: $unit);

        // multiplied first, so 4.95 * 100 / 250 is exact:
        $this->assertSame('1.98', $unitPrice->gross()->value());
    }

    public function testUnitPriceMethodKeepsPercentage()
    {
        $calculator = new PriceCalculator();
        $price = $calculator->discount(price: $this->price(gross: '10.00'), percentage: '20');

        $this->assertSame('20', $calculator->unitPrice(price: $price, unit: $this->unit())->percentage()->value());
    }

    public function testLowestPriceMethod()
    {
        $prices = [
            $this->price(gross: '12.00', from: '2026-01-01'),
            $this->price(gross: '11.00', from: '2026-03-10'),
            $this->price(gross: '13.00', from: '2026-03-20'),
        ];

        $lowestPrice = new PriceCalculator()->lowestPrice(prices: $prices, before: new DateTimeImmutable('2026-04-01'));

        $this->assertSame($prices[1], $lowestPrice);
    }

    public function testLowestPriceMethodConsidersLastPriceBeforeWindow()
    {
        $prices = [
            $this->price(gross: '9.00', from: '2026-01-01'),
            // still valid at the start of the window on 2026-03-02:
            $this->price(gross: '10.00', from: '2026-02-01'),
            $this->price(gross: '12.00', from: '2026-03-20'),
        ];

        $lowestPrice = new PriceCalculator()->lowestPrice(prices: $prices, before: new DateTimeImmutable('2026-04-01'));

        $this->assertSame($prices[1], $lowestPrice);
    }

    public function testLowestPriceMethodIgnoresPreviousPriceIfAPriceStartsAtTheWindowStart()
    {
        $prices = [
            $this->price(gross: '9.00', from: '2026-03-01'),
            // starts exactly 30 days before, so the 9.00 did not apply in the window:
            $this->price(gross: '12.00', from: '2026-03-02'),
        ];

        $lowestPrice = new PriceCalculator()->lowestPrice(prices: $prices, before: new DateTimeImmutable('2026-04-01'));

        $this->assertSame($prices[1], $lowestPrice);
    }

    public function testLowestPriceMethodIgnoresPricesFromTheDateOn()
    {
        $prices = [
            $this->price(gross: '12.00', from: '2026-03-20'),
            // the reduced price itself:
            $this->price(gross: '8.00', from: '2026-04-01'),
            $this->price(gross: '7.00', from: '2026-05-01'),
        ];

        $lowestPrice = new PriceCalculator()->lowestPrice(prices: $prices, before: new DateTimeImmutable('2026-04-01'));

        $this->assertSame($prices[0], $lowestPrice);
    }

    public function testLowestPriceMethodWithPriceWithoutFromDate()
    {
        $calculator = new PriceCalculator();
        $regularPrice = $this->price(gross: '10.00');

        // applies since always:
        $this->assertSame($regularPrice, $calculator->lowestPrice(prices: [$regularPrice], before: new DateTimeImmutable('2026-04-01')));

        // replaced by a dated price before the window:
        $datedPrice = $this->price(gross: '11.00', from: '2026-01-01');
        $this->assertSame($datedPrice, $calculator->lowestPrice(prices: [$regularPrice, $datedPrice], before: new DateTimeImmutable('2026-04-01')));
        $this->assertSame($datedPrice, $calculator->lowestPrice(prices: [$datedPrice, $regularPrice], before: new DateTimeImmutable('2026-04-01')));
    }

    public function testLowestPriceMethodWithDays()
    {
        $prices = [
            $this->price(gross: '9.00', from: '2026-03-01'),
            $this->price(gross: '12.00', from: '2026-03-25'),
        ];

        $calculator = new PriceCalculator();

        $this->assertSame($prices[1], $calculator->lowestPrice(prices: $prices, before: new DateTimeImmutable('2026-04-01'), days: 0));
        $this->assertSame($prices[1], $calculator->lowestPrice(prices: $prices, before: new DateTimeImmutable('2026-04-01'), days: 7));
        $this->assertSame($prices[0], $calculator->lowestPrice(prices: $prices, before: new DateTimeImmutable('2026-04-01'), days: 8));
    }

    public function testLowestPriceMethodComparesByGet()
    {
        $prices = [
            $this->price(gross: '12.00', discountGross: '8.00', from: '2026-03-10'),
            $this->price(gross: '9.00', from: '2026-03-20'),
        ];

        $lowestPrice = new PriceCalculator()->lowestPrice(prices: $prices, before: new DateTimeImmutable('2026-04-01'));

        $this->assertSame($prices[0], $lowestPrice);
    }

    public function testLowestPriceMethodReturnsNull()
    {
        $calculator = new PriceCalculator();

        $this->assertNull($calculator->lowestPrice(prices: [], before: new DateTimeImmutable('2026-04-01')));
        $this->assertNull($calculator->lowestPrice(prices: [$this->price(gross: '10.00', from: '2026-04-01')], before: new DateTimeImmutable('2026-04-01')));
    }

    public function testLowestPriceMethodThrowsInvalidArgumentExceptionIfDaysIsNegative()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Days must not be negative');

        new PriceCalculator()->lowestPrice(prices: [], before: new DateTimeImmutable('2026-04-01'), days: -1);
    }

    public function testLowestPriceMethodThrowsCurrencyMismatchException()
    {
        $this->expectException(CurrencyMismatchException::class);

        new PriceCalculator()->lowestPrice(
            prices: [$this->price(gross: '10.00'), $this->price(gross: '9.00', currencyKey: 'EUR')],
            before: new DateTimeImmutable('2026-04-01'),
        );
    }

    public function testTaxBreakdownMethod()
    {
        $prices = [
            $this->price(gross: '10.81', tax: $this->tax()),
            $this->price(gross: '10.26', tax: new Tax(id: 2, rate: new Number('2.6'))),
        ];

        $taxBreakdown = new PriceCalculator()->taxBreakdown(prices: $prices, currency: $this->currency());

        $this->assertInstanceOf(TaxBreakdownInterface::class, $taxBreakdown);
        $this->assertSame(2, $taxBreakdown->count());
        $this->assertSame('21.07', $taxBreakdown->gross()->value());
        $this->assertSame('20.00', $taxBreakdown->net()->value());
    }

    public function testTaxBreakdownMethodWithLinePrices()
    {
        $prices = [
            'pen' => $this->price(gross: '10.81', tax: $this->tax()),
            7 => $this->price(gross: '10.26', tax: new Tax(id: 2, rate: new Number('2.6'))),
        ];
        $calculator = new PriceCalculator();

        $this->assertSame(
            $calculator->taxBreakdown(prices: $prices, currency: $this->currency())->toArray(),
            $calculator->taxBreakdown(prices: new LinePrices(prices: $prices), currency: $this->currency())->toArray(),
        );
    }

    public function testTaxBreakdownMethodUsesTaxBreakdownStrategy()
    {
        $prices = [$this->price(gross: '10.81', tax: $this->tax())];
        $calculator = new PriceCalculator()->withTaxBreakdownStrategy(taxBreakdownStrategy: new GrossTaxBreakdownStrategy());

        $this->assertSame(
            $calculator->taxBreakdownStrategy()->breakdown(prices: $prices, currency: null, mode: RoundingMode::HalfAwayFromZero)->toArray(),
            $calculator->taxBreakdown(prices: $prices)->toArray(),
        );
    }

    public function testAllocateMethod()
    {
        $prices = [
            $this->price(gross: '60.00', tax: $this->tax()),
            $this->price(gross: '40.00', tax: $this->tax()),
        ];

        $allocated = new PriceCalculator()->allocate(amount: '-20.00', prices: $prices, currency: $this->currency());

        $this->assertSame([0, 1], array_keys($allocated));
        $this->assertInstanceOf(PriceInterface::class, $allocated[0]);
        $this->assertSame('-12.00', $allocated[0]->gross()->value());
        $this->assertSame('-11.10', $allocated[0]->net()->value());
        $this->assertSame('-8.00', $allocated[1]->gross()->value());
        $this->assertSame('-7.40', $allocated[1]->net()->value());
    }

    public function testAllocateMethodReturnedPrices()
    {
        $price = $this->price(gross: '10.00', currencyKey: 'EUR', tax: $this->tax(), exchangeRate: $this->exchangeRate(), unit: $this->unit(), countryKey: 'CH');

        $allocatedPrice = new PriceCalculator()->allocate(amount: '-2.00', prices: [$price])[0];

        $this->assertSame('discount', $allocatedPrice->type());
        $this->assertSame('EUR', $allocatedPrice->currencyKey());
        $this->assertSame($price->tax(), $allocatedPrice->tax());
        $this->assertSame($price->exchangeRate(), $allocatedPrice->exchangeRate());
        $this->assertSame($price->unit(), $allocatedPrice->unit());
        $this->assertTrue($allocatedPrice->usesGross());
        $this->assertFalse($allocatedPrice->hasDiscount());
        // the other fields are not taken:
        $this->assertNull($allocatedPrice->countryKey());
    }

    public function testAllocateMethodWithType()
    {
        $allocated = new PriceCalculator()->allocate(amount: '-2.00', prices: [$this->price(gross: '10.00')], type: 'voucher');

        $this->assertSame('voucher', $allocated[0]->type());
    }

    public function testAllocateMethodKeepsKeys()
    {
        $prices = ['line-b' => $this->price(gross: '30.00'), 'line-a' => $this->price(gross: '10.00')];

        $allocated = new PriceCalculator()->allocate(amount: '-4.00', prices: $prices, currency: $this->currency());

        $this->assertSame(['line-b', 'line-a'], array_keys($allocated));
        $this->assertSame('-3.00', $allocated['line-b']->gross()->value());
        $this->assertSame('-1.00', $allocated['line-a']->gross()->value());
    }

    public function testAllocateMethodIsFairOnSevenLines()
    {
        // a voucher on a cart with seven lines:
        $grossAmounts = ['49.90', '12.50', '7.95', '120.00', '3.20', '18.40', '0.95'];
        $prices = [];

        foreach ($grossAmounts as $grossAmount) {
            $prices[] = $this->price(gross: $grossAmount, tax: $this->tax());
        }

        $allocated = new PriceCalculator()->allocate(amount: '-20.00', prices: $prices, currency: $this->currency());

        $this->assertSame(
            ['-4.69', '-1.17', '-0.75', '-11.27', '-0.30', '-1.73', '-0.09'],
            array_map(fn (PriceInterface $price): string => $price->gross()->value(), $allocated)
        );

        // adds up exactly to the amount:
        $total = new PriceCalculator()->sum(...$allocated);
        $this->assertSame('-20.00', $total->gross()->value());

        // no share differs more than one cent from its exact share:
        foreach ($allocated as $key => $allocatedPrice) {
            $exact = new Number('-20.00')->multiply($grossAmounts[$key])->divide('212.90');
            $this->assertTrue($allocatedPrice->gross()->minus($exact)->abs()->compare('0.01') <= 0, 'line '.$key);
        }
    }

    public function testAllocateMethodGivesEarlierLinesMoreOnATie()
    {
        $prices = [];

        for ($i = 0; $i < 7; $i++) {
            $prices[] = $this->price(gross: '10.00');
        }

        $allocated = new PriceCalculator()->allocate(amount: '-20.00', prices: $prices, currency: $this->currency());

        $this->assertSame(
            ['-2.86', '-2.86', '-2.86', '-2.86', '-2.86', '-2.85', '-2.85'],
            array_map(fn (PriceInterface $price): string => $price->gross()->value(), $allocated)
        );
    }

    public function testAllocateMethodByNet()
    {
        $prices = [
            $this->price(net: '60.00', tax: $this->tax()),
            $this->price(net: '40.00', tax: $this->tax()),
        ];

        $allocated = new PriceCalculator()->allocate(amount: '-20.00', prices: $prices, gross: false, currency: $this->currency());

        $this->assertSame('-12.00', $allocated[0]->net()->value());
        $this->assertSame('-12.97', $allocated[0]->gross()->value());
        $this->assertSame('-8.00', $allocated[1]->net()->value());
        $this->assertFalse($allocated[0]->usesGross());
    }

    public function testAllocateMethodUsesEffectiveAmounts()
    {
        $prices = [
            // regular 100.00, but effective 60.00:
            $this->price(gross: '100.00', discountGross: '60.00'),
            $this->price(gross: '40.00'),
        ];

        $allocated = new PriceCalculator()->allocate(amount: '-20.00', prices: $prices, currency: $this->currency());

        $this->assertSame('-12.00', $allocated[0]->gross()->value());
        $this->assertSame('-8.00', $allocated[1]->gross()->value());
    }

    public function testAllocateMethodWithStep()
    {
        $prices = [$this->price(gross: '10.00'), $this->price(gross: '10.00'), $this->price(gross: '10.00')];

        $allocated = new PriceCalculator()->allocate(amount: '8.00', prices: $prices, currency: $this->currency(), step: '0.05');

        $this->assertSame(
            ['2.70', '2.65', '2.65'],
            array_map(fn (PriceInterface $price): string => $price->gross()->value(), $allocated)
        );
    }

    public function testAllocateMethodWithoutCurrencyIsUnrounded()
    {
        $prices = [$this->price(gross: '10.00'), $this->price(gross: '20.00')];

        $allocated = new PriceCalculator()->allocate(amount: '-10.00', prices: $prices);

        $this->assertSame('-3.3333333333333333', $allocated[0]->gross()->value());
        $this->assertSame('-10.0000000000000000', $allocated[0]->gross()->plus($allocated[1]->gross())->value());
    }

    public function testAllocateMethodWithNegativeLine()
    {
        // e.g. a discount line in the cart:
        $prices = [$this->price(gross: '50.00'), $this->price(gross: '-10.00')];

        $allocated = new PriceCalculator()->allocate(amount: '-8.00', prices: $prices, currency: $this->currency());

        $this->assertSame('-10.00', $allocated[0]->gross()->value());
        $this->assertSame('2.00', $allocated[1]->gross()->value());
    }

    public function testAllocateMethodThrowsInvalidArgumentExceptionWithoutPrices()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('At least one price is required');

        new PriceCalculator()->allocate(amount: '-20.00', prices: []);
    }

    public function testAllocateMethodThrowsInvalidArgumentExceptionWithZeroTotal()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Cannot allocate an amount on prices with a zero total');

        new PriceCalculator()->allocate(amount: '-20.00', prices: [$this->price(gross: '10.00'), $this->price(gross: '-10.00')]);
    }

    public function testAllocateMethodThrowsInvalidArgumentExceptionIfNotMultipleOfStep()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Number [8.02] is not a multiple of the step [0.05]');

        new PriceCalculator()->allocate(amount: '8.02', prices: [$this->price(gross: '10.00')], step: '0.05');
    }

    public function testAllocateMethodThrowsInvalidArgumentExceptionWithZeroStep()
    {
        $this->expectException(InvalidArgumentException::class);

        new PriceCalculator()->allocate(amount: '8.00', prices: [$this->price(gross: '10.00')], step: '0');
    }

    public function testAllocateMethodThrowsCurrencyMismatchException()
    {
        $this->expectException(CurrencyMismatchException::class);

        new PriceCalculator()->allocate(amount: '-2.00', prices: [$this->price(gross: '10.00')], currency: new Currency(key: 'EUR'));
    }

    public function testAllocateMethodThrowsInvalidArgumentExceptionWithMixedTax()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('A mixed tax has no rate to calculate with');

        // a total instead of the line prices:
        new PriceCalculator()->allocate(amount: '-2.00', prices: [$this->price(gross: '10.00', tax: new MixedTax())]);
    }

    public function testSplitMethod()
    {
        $prices = [
            $this->price(gross: '60.00', tax: $this->tax()),
            $this->price(gross: '40.00', tax: $this->tax()),
        ];

        $linePrices = new PriceCalculator()->split(amount: '-20.00', prices: $prices, currency: $this->currency());

        $this->assertInstanceOf(LinePricesInterface::class, $linePrices);
        $this->assertSame([0, 1], array_keys($linePrices->all()));
        $this->assertSame('-12.00', $linePrices->get(key: 0)?->gross()->value());
        $this->assertSame('-8.00', $linePrices->get(key: 1)?->gross()->value());
    }

    public function testSplitMethodReturnsSameAsAllocateMethod()
    {
        $prices = ['line-b' => $this->price(gross: '30.00', tax: $this->tax()), 7 => $this->price(gross: '10.00')];
        $calculator = new PriceCalculator();

        $linePrices = $calculator->split(amount: '8.00', prices: $prices, currency: $this->currency(), step: '0.05', type: 'payment');
        $allocated = $calculator->allocate(amount: '8.00', prices: $prices, currency: $this->currency(), step: '0.05', type: 'payment');

        // keyed like the given prices, also int keys:
        $this->assertSame(['line-b', 7], array_keys($linePrices->all()));
        $this->assertSame(
            array_map(fn (PriceInterface $price): array => $price->toArray(), $allocated),
            $linePrices->toArray(),
        );
    }

    public function testSplitMethodWithLinePrices()
    {
        $prices = new LinePrices(prices: ['pen' => $this->price(gross: '30.00'), 'book' => $this->price(gross: '10.00')]);

        $linePrices = new PriceCalculator()->split(amount: '4.00', prices: $prices, currency: $this->currency());

        $this->assertSame('3.00', $linePrices->get(key: 'pen')?->gross()->value());
        $this->assertSame('1.00', $linePrices->get(key: 'book')?->gross()->value());
    }

    public function testSplitMethodOverPricesWithDifferentTaxes()
    {
        $reducedTax = new Tax(id: 2, rate: new Number('2.6'), name: 'Reduced');
        $standardTax = $this->tax();
        $prices = [
            $this->price(gross: '102.60', tax: $reducedTax),
            $this->price(gross: '54.05', tax: $standardTax),
        ];
        $calculator = new PriceCalculator();

        // e.g. a fee of 3.00 following the taxes of what is being paid:
        $linePrices = $calculator->split(amount: '3.00', prices: $prices, currency: $this->currency(), type: 'payment');

        $this->assertSame('1.96', $linePrices->get(key: 0)?->gross()->value());
        $this->assertSame($reducedTax, $linePrices->get(key: 0)?->tax());
        $this->assertSame('1.04', $linePrices->get(key: 1)?->gross()->value());
        $this->assertSame($standardTax, $linePrices->get(key: 1)?->tax());

        // the parts can be broken down by tax:
        $this->assertSame(2, $calculator->taxBreakdown(prices: $linePrices->all())->count());
    }

    public function testSplitMethodThrowsInvalidArgumentExceptionWithoutPrices()
    {
        $this->expectException(InvalidArgumentException::class);

        new PriceCalculator()->split(amount: '-2.00', prices: new LinePrices());
    }

    public function testRoundingDifferenceMethod()
    {
        $currency = $this->currency(roundingGross: new Number('0.05'));

        $roundingPrice = new PriceCalculator()->roundingDifference(price: $this->price(gross: '10.83'), currency: $currency);

        $this->assertInstanceOf(PriceInterface::class, $roundingPrice);
        $this->assertSame('0.02', $roundingPrice->gross()->value());
        $this->assertSame('0.02', $roundingPrice->net()->value());
        $this->assertSame('rounding', $roundingPrice->type());
        $this->assertFalse($roundingPrice->hasTax());
    }

    public function testRoundingDifferenceMethodIsNegativeIfRoundedDown()
    {
        $currency = $this->currency(roundingGross: new Number('0.05'));

        $roundingPrice = new PriceCalculator()->roundingDifference(price: $this->price(gross: '10.82'), currency: $currency);

        $this->assertSame('-0.02', $roundingPrice->gross()->value());
    }

    public function testRoundingDifferenceMethodUsesEffectiveAmount()
    {
        $currency = $this->currency(roundingGross: new Number('0.05'));

        $roundingPrice = new PriceCalculator()->roundingDifference(price: $this->price(gross: '10.00', discountGross: '8.64'), currency: $currency);

        $this->assertSame('0.01', $roundingPrice->gross()->value());
    }

    public function testRoundingDifferenceMethodUsesNetIfNotUsesGross()
    {
        $currency = $this->currency(roundingNet: new Number('0.10'), roundingGross: new Number('0.05'));

        $roundingPrice = new PriceCalculator()->roundingDifference(price: $this->price(gross: '10.83', net: '10.02')->withUsesGross(false), currency: $currency);

        $this->assertSame('-0.02', $roundingPrice->net()->value());
        $this->assertFalse($roundingPrice->usesGross());
    }

    public function testRoundingDifferenceMethodReturnsZeroIfRounded()
    {
        $roundingPrice = new PriceCalculator()->roundingDifference(price: $this->price(gross: '10.80'), currency: $this->currency());

        $this->assertSame('0.00', $roundingPrice->gross()->value());
    }

    public function testRoundingDifferenceMethodThrowsCurrencyMismatchException()
    {
        $this->expectException(CurrencyMismatchException::class);

        new PriceCalculator()->roundingDifference(price: $this->price(gross: '10.83'), currency: new Currency(key: 'EUR'));
    }

    private function price(mixed ...$parameters): PriceInterface
    {
        return new PriceFactory(defaultCurrencyKey: 'CHF')->createPrice(...$parameters);
    }

    private function tax(): Tax
    {
        return new Tax(id: 1, rate: new Number('8.1'), name: 'Standard');
    }

    private function currency(mixed ...$parameters): CurrencyInterface
    {
        return new Currency(...['key' => 'CHF', ...$parameters]);
    }

    private function currencyConverter(): CurrencyConverter
    {
        return new CurrencyConverter(rates: new ExchangeRates(base: 'CHF', rates: ['EUR' => '0.95']));
    }

    private function exchangeRate(string $rate = '0.95', null|DateTimeImmutable $date = null): ExchangeRate
    {
        return new ExchangeRate(from: 'CHF', to: 'EUR', rate: new Number($rate), date: $date);
    }

    private function unit(): PriceUnit
    {
        return new PriceUnit(size: new Number('250'), per: new Number('100'), label: 'g');
    }
}