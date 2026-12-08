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
use Tobento\Service\Money\Currency\Currencies;
use Tobento\Service\Money\Currency\Currency;
use Tobento\Service\Money\Currency\SymbolPlacement;
use Tobento\Service\Money\Exception\InvalidArgumentException;
use Tobento\Service\Money\Exception\LogicException;
use Tobento\Service\Money\Number\Number;
use Tobento\Service\Money\Number\NumberInterface;
use Tobento\Service\Money\Price\PriceCalculator;
use Tobento\Service\Money\Price\PriceFactory;
use Tobento\Service\Money\Price\PriceFormatter;
use Tobento\Service\Money\Price\PriceFormatterInterface;
use Tobento\Service\Money\Price\PriceInterface;
use Tobento\Service\Money\Price\PriceUnit;
use Tobento\Service\Money\Tax\MixedTax;
use Tobento\Service\Money\Tax\Tax;
use RoundingMode;
use Stringable;

class PriceFormatterTest extends TestCase
{
    public function testThatImplementsInterfaces()
    {
        $formatter = new PriceFormatter();

        $this->assertInstanceOf(PriceFormatterInterface::class, $formatter);
        $this->assertInstanceOf(Stringable::class, $formatter);
    }

    public function testDefaultMessages()
    {
        $this->assertSame(
            [
                'inclTax' => 'incl. tax',
                'inclTaxRate' => 'incl. :rate% tax',
                'exclTax' => 'excl. tax',
                'exclTaxRate' => 'excl. :rate% tax',
                'savingsPercentage' => '-:percentage%',
                'savingsAmount' => '-:amount',
                'unit' => '/ :unit',
                'taxAmount' => ':amount',
            ],
            PriceFormatter::MESSAGES
        );
    }

    public function testConstructorWithMessagesMergesDefaults()
    {
        $formatter = new PriceFormatter(messages: ['inclTax' => 'inkl. MWST']);

        $this->assertSame('<span class="price-tax">inkl. MWST</span>', (string)$formatter->price(price: $this->price())->tax());
        $this->assertSame('<span class="price-tax">excl. tax</span>', (string)$formatter->price(price: $this->price())->tax(amount: 'net'));
    }

    public function testConstructorWithMode()
    {
        $price = $this->price(gross: '10.125');

        $this->assertSame('CHF 10.13', (string)new PriceFormatter()->price(price: $price)->raw());
        $this->assertSame('CHF 10.12', (string)new PriceFormatter(mode: RoundingMode::HalfEven)->price(price: $price)->raw());
    }

    public function testPriceMethod()
    {
        $formatter = new PriceFormatter();
        $newFormatter = $formatter->price(price: $this->price());

        $this->assertNotSame($formatter, $newFormatter);
        $this->assertSame('CHF 10.81', (string)$newFormatter->raw());
    }

    public function testPriceMethodResetsOutputWrapAndCurrency()
    {
        $formatter = new PriceFormatter()->price(price: $this->price())->currency(show: false)->raw()->wrap(attributes: ['class' => 'price']);

        // a fresh output for the next price, e.g. in a loop:
        $this->assertSame('CHF 5.00', (string)$formatter->price(price: $this->price(gross: '5.00'))->raw());
    }

    public function testWithMessagesMethod()
    {
        $formatter = new PriceFormatter();
        $newFormatter = $formatter->withMessages(messages: ['inclTaxRate' => 'inkl. :rate% MWST']);

        $this->assertNotSame($formatter, $newFormatter);
        $this->assertSame('<span class="price-tax">incl. 8.1% tax</span>', (string)$formatter->price(price: $this->price())->tax(withRate: true));
        $this->assertSame('<span class="price-tax">inkl. 8.1% MWST</span>', (string)$newFormatter->price(price: $this->price())->tax(withRate: true));
    }

    public function testWithMessagesMethodKeepsOtherMessages()
    {
        $formatter = new PriceFormatter(messages: ['inclTax' => 'inkl. MWST'])->withMessages(messages: ['exclTax' => 'exkl. MWST']);

        $this->assertSame('<span class="price-tax">inkl. MWST</span>', (string)$formatter->price(price: $this->price())->tax());
        $this->assertSame('<span class="price-tax">exkl. MWST</span>', (string)$formatter->price(price: $this->price())->tax(amount: 'net'));
    }

    public function testWrapMethod()
    {
        $this->assertSame(
            '<div class="price" data-price-type="regular" data-price-currency="CHF">CHF 10.81</div>',
            (string)new PriceFormatter()->price(price: $this->price())->raw()->wrap(attributes: ['class' => 'price'], element: 'div')
        );
    }

    public function testWrapMethodPassedAttributesWin()
    {
        $html = (string)new PriceFormatter()->price(price: $this->price())->raw()->wrap(attributes: ['data-price-currency' => 'X', 'data-price-type' => 'Y']);

        $this->assertSame('<span data-price-currency="X" data-price-type="Y">CHF 10.81</span>', $html);
    }

    public function testWrapMethodCanBeCalledBeforeTheParts()
    {
        $html = (string)new PriceFormatter()->price(price: $this->price())->wrap()->raw();

        $this->assertSame('<span data-price-type="regular" data-price-currency="CHF">CHF 10.81</span>', $html);
    }

    public function testWrapMethodAttributeValues()
    {
        $stringable = new class () {
            public function __toString(): string
            {
                return 'a<b>';
            }
        };

        $html = (string)new PriceFormatter()->price(price: $this->price())->raw()->wrap(attributes: [
            'class' => ['price', 'price', 'price-gross'],
            'data-id' => 5,
            'data-factor' => 1.5,
            'hidden' => null,
            'inert',
            'open' => true,
            'closed' => false,
            'data-ids' => [1, 'a"b'],
            'data-text' => $stringable,
            'data-object' => new \stdClass(),
            'data-invalid-json' => ["\xB1"],
        ]);

        $this->assertSame(
            '<span class="price price-gross" data-id="5" data-factor="1.5" hidden inert open data-ids="[1,&quot;a\&quot;b&quot;]" data-text="a&lt;b&gt;" data-price-type="regular" data-price-currency="CHF">CHF 10.81</span>',
            $html
        );
    }

    public function testWrapMethodEscapesValues()
    {
        $html = (string)new PriceFormatter()->price(price: $this->price(type: '<b>"&\'</b>'))->raw()->wrap(attributes: ['title' => '<b>"&\'</b>']);

        $this->assertStringNotContainsString('<b>', $html);
        $this->assertStringContainsString('title="&lt;b&gt;&quot;&amp;&#039;&lt;/b&gt;"', $html);
        $this->assertStringContainsString('data-price-type="&lt;b&gt;&quot;&amp;&#039;&lt;/b&gt;"', $html);
    }

    public function testWrapMethodThrowsInvalidArgumentExceptionIfInvalidElement()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Invalid element name [div class="x"]');

        new PriceFormatter()->wrap(element: 'div class="x"');
    }

    public function testWrapMethodThrowsInvalidArgumentExceptionIfInvalidName()
    {
        $invalidAttributes = [
            ['data x' => 'a'],
            ['data"x' => 'a'],
            ['x>' => 'a'],
            ['x=' => 'a'],
            ['x/' => 'a'],
            ['in ert'],
            [5 => 3],
        ];

        foreach ($invalidAttributes as $attributes) {
            try {
                new PriceFormatter()->wrap(attributes: $attributes);
                $this->fail('No exception thrown for '.json_encode($attributes));
            } catch (InvalidArgumentException $e) {
                $this->assertStringStartsWith('Invalid attribute name', $e->getMessage());
            }
        }
    }

    public function testCurrencyMethod()
    {
        $formatter = new PriceFormatter()->price(price: $this->price());

        $this->assertSame('10.81', (string)$formatter->currency(show: false)->raw());
        // for the following parts only:
        $this->assertSame('CHF 10.81 10.81', (string)$formatter->raw()->currency(show: false)->raw());
        $this->assertSame('10.81 CHF 10.81', (string)$formatter->currency(show: false)->raw()->currency()->raw());
    }

    public function testGetMethod()
    {
        $this->assertSame(
            '<span class="price-regular"><span class="price-currency">CHF</span>&nbsp;<data class="price-number" value="10.81">10.81</data></span>',
            (string)new PriceFormatter()->price(price: $this->price())->get()
        );
    }

    public function testGetMethodWithDiscount()
    {
        $formatter = new PriceFormatter()->price(price: $this->discountedPrice());

        $this->assertSame(
            '<span class="price-discount"><span class="price-currency">CHF</span>&nbsp;<data class="price-number" value="8.65">8.65</data></span>',
            (string)$formatter->get()
        );
        // not highlighted, e.g. without the old price next to it:
        $this->assertSame(
            '<span class="price-regular"><span class="price-currency">CHF</span>&nbsp;<data class="price-number" value="8.65">8.65</data></span>',
            (string)$formatter->get(discount: false)
        );
    }

    public function testGetMethodWithAmount()
    {
        $formatter = new PriceFormatter()->price(price: $this->price())->currency(show: false);

        $this->assertStringContainsString('value="10.00">10.00</data>', (string)$formatter->get(amount: 'net'));
        $this->assertStringContainsString('value="10.81">10.81</data>', (string)$formatter->get(amount: 'gross'));
        // null for usesGross():
        $this->assertStringContainsString('value="10.00">10.00</data>', (string)$formatter->price(price: $this->price()->withUsesGross(false))->currency(show: false)->get());
    }

    public function testGetMethodRoundsByCurrencyStep()
    {
        $formatter = $this->formatter(new Currency(key: 'CHF', roundingNet: new Number('0.01'), roundingGross: new Number('0.05')))->price(price: $this->price(gross: '10.83', net: '10.02'));

        // the value is the shown amount:
        $this->assertStringContainsString('value="10.85">10.85</data>', (string)$formatter->get());
        $this->assertStringContainsString('value="10.02">10.02</data>', (string)$formatter->get(amount: 'net'));
    }

    public function testGetMethodDoesNotRoundUnitPriceByStep()
    {
        $formatter = $this->formatter(new Currency(key: 'CHF', roundingGross: new Number('0.05')));
        $unitPrice = new PriceCalculator()->unitPrice(price: $this->price(gross: '12.40'), unit: $this->unit());

        // a unit price is not paid, so CHF 4.96 / 100 g, not 4.95:
        $this->assertStringContainsString('value="4.96">4.96</data>', (string)$formatter->price(price: $unitPrice)->get());
    }

    public function testGetMethodWithCurrencyFormat()
    {
        $formatter = $this->formatter(new Currency(
            key: 'EUR',
            symbol: '€',
            symbolPlacement: SymbolPlacement::After,
            thousandSeparator: '.',
            decimalSeparator: ',',
        ));

        $this->assertSame(
            '<span class="price-regular"><data class="price-number" value="1249.90">1.249,90</data>&nbsp;<span class="price-currency">€</span></span>',
            (string)$formatter->price(price: $this->price(gross: '1249.90', currencyKey: 'EUR'))->get()
        );
    }

    public function testGetMethodWithUnknownCurrency()
    {
        // 2 decimals and the key as symbol:
        $this->assertSame(
            '<span class="price-regular"><span class="price-currency">USD</span>&nbsp;<data class="price-number" value="10.81">10.81</data></span>',
            (string)new PriceFormatter()->price(price: $this->price(currencyKey: 'USD'))->get()
        );
    }

    public function testGetMethodKeepsOwnSymbolSeparator()
    {
        $formatter = $this->formatter(new Currency(key: 'CHF', symbol: 'Fr.', symbolSeparator: ''));

        // only a space becomes a non-breaking space:
        $this->assertStringContainsString(
            '<span class="price-currency">Fr.</span><data class="price-number" value="10.81">10.81</data>',
            (string)$formatter->price(price: $this->price())->get()
        );
    }

    public function testGetMethodThrowsLogicExceptionWithoutPrice()
    {
        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('No price set, call price() first');

        new PriceFormatter()->get();
    }

    public function testOldMethod()
    {
        $this->assertSame(
            '<span class="price-old"><span class="price-currency">CHF</span>&nbsp;<data class="price-number" value="10.81">10.81</data></span>',
            (string)new PriceFormatter()->price(price: $this->discountedPrice())->old()
        );
    }

    public function testOldMethodAddsNothingWithoutDiscount()
    {
        $this->assertSame('', (string)new PriceFormatter()->price(price: $this->price())->old());
    }

    public function testOldMethodWithRegularPrice()
    {
        $formatter = new PriceFormatter()->price(price: $this->discountedPrice())->currency(show: false);

        // e.g. the lowest price of the last 30 days, its effective amount:
        $lowestPrice = $this->price(gross: '12.00', discountGross: '9.90');

        $this->assertStringContainsString('value="9.90">9.90</data>', (string)$formatter->old(regular: $lowestPrice));
    }

    public function testOldMethodWithRegularPriceNotHigher()
    {
        $formatter = new PriceFormatter()->price(price: $this->discountedPrice());

        // equal as shown, 8.65 and 8.648:
        $this->assertSame('', (string)$formatter->old(regular: $this->price(gross: '8.65')));
        $this->assertSame('', (string)$formatter->old(regular: $this->price(gross: '8.00')));
    }

    public function testOldMethodWithRegularPriceInOtherCurrency()
    {
        // not comparable:
        $this->assertSame('', (string)new PriceFormatter()->price(price: $this->discountedPrice())->old(regular: $this->price(gross: '20.00', currencyKey: 'EUR')));
    }

    public function testOldMethodWithRegularPriceAlsoWithoutDiscount()
    {
        // a price without discount but a higher price in the last 30 days:
        $html = (string)new PriceFormatter()->price(price: $this->price())->currency(show: false)->old(regular: $this->price(gross: '12.00'));

        $this->assertStringContainsString('value="12.00">12.00</data>', $html);
    }

    public function testRegularMethod()
    {
        $this->assertSame(
            '<span class="price-regular"><span class="price-currency">CHF</span>&nbsp;<data class="price-number" value="10.81">10.81</data></span>',
            (string)new PriceFormatter()->price(price: $this->discountedPrice())->regular()
        );
    }

    public function testRegularMethodWithAmount()
    {
        $this->assertStringContainsString('value="10.00">10.00</data>', (string)new PriceFormatter()->price(price: $this->discountedPrice())->regular(amount: 'net'));
    }

    public function testDiscountMethod()
    {
        $this->assertSame(
            '<span class="price-discount"><span class="price-currency">CHF</span>&nbsp;<data class="price-number" value="8.65">8.65</data></span>',
            (string)new PriceFormatter()->price(price: $this->discountedPrice())->discount()
        );
    }

    public function testDiscountMethodWithoutDiscountShowsRegular()
    {
        $this->assertStringContainsString(
            'class="price-discount"><span class="price-currency">CHF</span>&nbsp;<data class="price-number" value="10.81">',
            (string)new PriceFormatter()->price(price: $this->price())->discount()
        );
    }

    public function testSavingsMethod()
    {
        $this->assertSame('<span class="price-savings">-20%</span>', (string)new PriceFormatter()->price(price: $this->discountedPrice())->savings());
    }

    public function testSavingsMethodRoundsPercentage()
    {
        $price = $this->price(gross: '3.00', discountGross: '2.00');

        $this->assertSame('<span class="price-savings">-33%</span>', (string)new PriceFormatter()->price(price: $price)->savings());
    }

    public function testSavingsMethodAddsNothingWithoutDiscount()
    {
        $this->assertSame('', (string)new PriceFormatter()->price(price: $this->price())->savings());
        $this->assertSame('', (string)new PriceFormatter()->price(price: $this->price())->savings(amount: true));
    }

    public function testSavingsMethodWithAmount()
    {
        $this->assertSame(
            '<span class="price-savings">-<span class="price-currency">CHF</span>&nbsp;<data class="price-number" value="2.16">2.16</data></span>',
            (string)new PriceFormatter()->price(price: $this->discountedPrice())->savings(amount: true)
        );
    }

    public function testSavingsMethodWithAmountAndQuantity()
    {
        $formatter = new PriceFormatter()->price(price: $this->discountedPrice())->currency(show: false);

        // 2.162 multiplied, then rounded:
        $this->assertStringContainsString('value="6.49">6.49</data>', (string)$formatter->savings(amount: true, quantity: 3));
        $this->assertStringContainsString('value="6.49">6.49</data>', (string)$formatter->savings(amount: true, quantity: '3'));
        $this->assertStringContainsString('value="6.49">6.49</data>', (string)$formatter->savings(amount: true, quantity: new Number('3')));
    }

    public function testSavingsMethodWithMessages()
    {
        $formatter = new PriceFormatter(messages: ['savingsPercentage' => 'Sie sparen :percentage %', 'savingsAmount' => 'Sie sparen :amount'])
            ->price(price: $this->discountedPrice())
            ->currency(show: false);

        $this->assertSame('<span class="price-savings">Sie sparen 20 %</span>', (string)$formatter->savings());
        $this->assertSame(
            '<span class="price-savings">Sie sparen <data class="price-number" value="2.16">2.16</data></span>',
            (string)$formatter->savings(amount: true)
        );
    }

    public function testUnitMethod()
    {
        $unitPrice = new PriceCalculator()->unitPrice(price: $this->price(gross: '12.40'), unit: $this->unit());

        $this->assertSame('<span class="price-unit">/ 100 g</span>', (string)new PriceFormatter()->price(price: $unitPrice)->unit());
    }

    public function testUnitMethodPerOne()
    {
        $unit = new PriceUnit(size: new Number('168'), per: new Number('1.00'), label: 'roll');
        $unitPrice = new PriceCalculator()->unitPrice(price: $this->price(gross: '336.00'), unit: $unit);

        // only the label:
        $this->assertSame('<span class="price-unit">/ roll</span>', (string)new PriceFormatter()->price(price: $unitPrice)->unit());
    }

    public function testUnitMethodTrimsZeros()
    {
        $unit = new PriceUnit(size: new Number('250'), per: new Number('100.00'), label: 'g');
        $unitPrice = new PriceCalculator()->unitPrice(price: $this->price(gross: '12.40'), unit: $unit);

        $this->assertSame('<span class="price-unit">/ 100 g</span>', (string)new PriceFormatter()->price(price: $unitPrice)->unit());
    }

    public function testUnitMethodAddsNothingWithoutUnit()
    {
        $this->assertSame('', (string)new PriceFormatter()->price(price: $this->price())->unit());
    }

    public function testUnitMethodEscapesLabel()
    {
        $unit = new PriceUnit(size: new Number('1'), per: new Number('1'), label: '<b>"&\'</b>');
        $unitPrice = new PriceCalculator()->unitPrice(price: $this->price(), unit: $unit);

        $this->assertSame('<span class="price-unit">/ &lt;b&gt;&quot;&amp;&#039;&lt;/b&gt;</span>', (string)new PriceFormatter()->price(price: $unitPrice)->unit());
    }

    public function testTaxMethod()
    {
        $formatter = new PriceFormatter()->price(price: $this->price());

        $this->assertSame('<span class="price-tax">incl. tax</span>', (string)$formatter->tax());
        $this->assertSame('<span class="price-tax">excl. tax</span>', (string)$formatter->tax(amount: 'net'));
        // null for usesGross():
        $this->assertSame('<span class="price-tax">excl. tax</span>', (string)$formatter->price(price: $this->price()->withUsesGross(false))->tax());
    }

    public function testTaxMethodWithRate()
    {
        $formatter = new PriceFormatter()->price(price: $this->price());

        $this->assertSame('<span class="price-tax">incl. 8.1% tax</span>', (string)$formatter->tax(withRate: true));
        $this->assertSame('<span class="price-tax">excl. 8.1% tax</span>', (string)$formatter->tax(withRate: true, amount: 'net'));
    }

    public function testTaxMethodWithRateTrimsZeros()
    {
        // e.g. a rate from a decimal column:
        $price = $this->price(tax: new Tax(id: 1, rate: new Number('8.100')));

        $this->assertSame('<span class="price-tax">incl. 8.1% tax</span>', (string)new PriceFormatter()->price(price: $price)->tax(withRate: true));
        $this->assertSame('<span class="price-tax">incl. 8% tax</span>', (string)new PriceFormatter()->price(price: $this->price(tax: new Tax(id: 1, rate: new Number('8.00'))))->tax(withRate: true));
    }

    public function testTaxMethodWithRateOfMixedTax()
    {
        $price = $this->price(net: '10.00', tax: new MixedTax());

        // no rate for a sum with mixed rates:
        $this->assertSame('<span class="price-tax">incl. tax</span>', (string)new PriceFormatter()->price(price: $price)->tax(withRate: true));
    }

    public function testTaxMethodAddsNothingWithoutTax()
    {
        $this->assertSame('', (string)new PriceFormatter()->price(price: $this->price(tax: null))->tax());
    }

    public function testTaxMethodEscapesMessage()
    {
        $formatter = new PriceFormatter(messages: ['inclTaxRate' => '<b>:rate%</b>']);

        $this->assertSame('<span class="price-tax">&lt;b&gt;8.1%&lt;/b&gt;</span>', (string)$formatter->price(price: $this->price())->tax(withRate: true));
    }

    public function testTaxAmountMethod()
    {
        $this->assertSame(
            '<span class="price-tax-amount"><span class="price-currency">CHF</span>&nbsp;<data class="price-number" value="0.81">0.81</data></span>',
            (string)new PriceFormatter()->price(price: $this->price())->taxAmount()
        );
    }

    public function testTaxAmountMethodOfDiscount()
    {
        // 8.648 - 8.00:
        $this->assertStringContainsString('value="0.65">0.65</data>', (string)new PriceFormatter()->price(price: $this->discountedPrice())->taxAmount());
    }

    public function testTaxAmountMethodIsTheDifferenceOfTheShownAmounts()
    {
        $formatter = $this->formatter(new Currency(key: 'CHF', roundingNet: new Number('0.01'), roundingGross: new Number('0.05')));

        // shown 10.85 and 10.02, so the tax amount matches what the customer sees:
        $this->assertStringContainsString('value="0.83">0.83</data>', (string)$formatter->price(price: $this->price(gross: '10.83', net: '10.02'))->taxAmount());
    }

    public function testTaxAmountMethodWithMessage()
    {
        $formatter = new PriceFormatter(messages: ['taxAmount' => '(:amount VAT)'])->price(price: $this->price())->currency(show: false);

        $this->assertSame(
            '<span class="price-tax-amount">(<data class="price-number" value="0.81">0.81</data> VAT)</span>',
            (string)$formatter->taxAmount()
        );
    }

    public function testTaxAmountMethodAddsNothingWithoutTax()
    {
        $this->assertSame('', (string)new PriceFormatter()->price(price: $this->price(tax: null))->taxAmount());
    }

    public function testRawMethod()
    {
        $formatter = new PriceFormatter()->price(price: $this->discountedPrice());

        $this->assertSame('CHF 8.65', (string)$formatter->raw());
        $this->assertSame('CHF 8.00', (string)$formatter->raw(amount: 'net'));
    }

    public function testRawMethodKeepsNormalSpace()
    {
        // no non-breaking space in plain text, e.g. for a mail subject or an export:
        $this->assertSame('CHF 10.81', (string)new PriceFormatter()->price(price: $this->price())->raw());
        $this->assertSame(9, strlen((string)new PriceFormatter()->price(price: $this->price())->raw()));
    }

    public function testRawMethodEscapesText()
    {
        $formatter = $this->formatter(new Currency(key: 'CHF', symbol: '<b>'));

        $this->assertSame('&lt;b&gt; 10.81', (string)$formatter->price(price: $this->price())->raw());
    }

    public function testAmountMethod()
    {
        $this->assertSame(
            '<span class="price-amount"><span class="price-currency">CHF</span>&nbsp;<data class="price-number" value="1.54">1.54</data></span>',
            (string)new PriceFormatter()->amount(amount: new Number('1.54'), currencyKey: 'CHF')
        );
    }

    public function testAmountMethodWithPlain()
    {
        // no non-breaking space in plain text, e.g. in an option element:
        $this->assertSame('CHF 1.54', (string)new PriceFormatter()->amount(amount: new Number('1.54'), currencyKey: 'CHF', plain: true));
    }

    public function testAmountMethodRoundsToDecimalsOnly()
    {
        $formatter = $this->formatter(new Currency(key: 'CHF', roundingNet: new Number('0.05'), roundingGross: new Number('0.05')));

        // no rounding step, e.g. a tax amount of 1.54 is not shown as 1.55:
        $this->assertSame('CHF 1.54', (string)$formatter->amount(amount: new Number('1.54'), currencyKey: 'CHF', plain: true));
        $this->assertSame('CHF 1.55', (string)$formatter->amount(amount: new Number('1.546'), currencyKey: 'CHF', plain: true));
    }

    public function testAmountMethodWithCurrencyFormat()
    {
        $formatter = $this->formatter(new Currency(
            key: 'EUR',
            symbol: '€',
            symbolPlacement: SymbolPlacement::After,
            thousandSeparator: '.',
            decimalSeparator: ',',
            decimals: 3,
        ));

        $this->assertSame(
            '<span class="price-amount"><data class="price-number" value="1249.900">1.249,900</data>&nbsp;<span class="price-currency">€</span></span>',
            (string)$formatter->amount(amount: new Number('1249.9'), currencyKey: 'EUR')
        );
        $this->assertSame('1.249,900 €', (string)$formatter->amount(amount: new Number('1249.9'), currencyKey: 'EUR', plain: true));
    }

    public function testAmountMethodKeepsOwnSymbolSeparator()
    {
        $formatter = $this->formatter(new Currency(key: 'CHF', symbol: 'Fr.', symbolSeparator: ''));

        $this->assertStringContainsString(
            '<span class="price-currency">Fr.</span><data class="price-number" value="1.54">1.54</data>',
            (string)$formatter->amount(amount: new Number('1.54'), currencyKey: 'CHF')
        );
        $this->assertSame('Fr.1.54', (string)$formatter->amount(amount: new Number('1.54'), currencyKey: 'CHF', plain: true));
    }

    public function testAmountMethodWithUnknownCurrency()
    {
        // 2 decimals and the key as symbol:
        $this->assertSame('USD 1.50', (string)new PriceFormatter()->amount(amount: new Number('1.5'), currencyKey: 'USD', plain: true));
    }

    public function testAmountMethodWithNegativeAmount()
    {
        $this->assertSame('CHF -1.30', (string)new PriceFormatter()->amount(amount: new Number('-1.30'), currencyKey: 'CHF', plain: true));
    }

    public function testAmountMethodWithoutCurrency()
    {
        $this->assertSame(
            '<span class="price-amount"><data class="price-number" value="1.54">1.54</data></span>',
            (string)new PriceFormatter()->currency(show: false)->amount(amount: new Number('1.54'), currencyKey: 'CHF')
        );
        $this->assertSame('1.54', (string)new PriceFormatter()->currency(show: false)->amount(amount: new Number('1.54'), currencyKey: 'CHF', plain: true));
    }

    public function testAmountMethodAddsPartToPrice()
    {
        $formatter = new PriceFormatter()->price(price: $this->price())->raw()->amount(amount: new Number('0.81'), currencyKey: 'CHF', plain: true);

        $this->assertSame('CHF 10.81 CHF 0.81', (string)$formatter);
    }

    public function testAmountMethodIsImmutable()
    {
        $formatter = new PriceFormatter();
        $newFormatter = $formatter->amount(amount: new Number('1.54'), currencyKey: 'CHF');

        $this->assertNotSame($formatter, $newFormatter);
        $this->assertSame('', $formatter->render());
    }

    public function testAllPartsEscapeTexts()
    {
        $text = '<b>"&\'</b>';
        $escaped = '&lt;b&gt;&quot;&amp;&#039;&lt;/b&gt;';

        $currency = new Currency(
            key: 'CHF',
            symbol: $text,
            symbolSeparator: $text,
            thousandSeparator: $text,
            decimalSeparator: $text,
        );
        $messages = array_map(fn (string $message): string => $text.$message, PriceFormatter::MESSAGES);
        $formatter = new PriceFormatter(currencies: new Currencies($currency), messages: $messages);

        $unit = new PriceUnit(size: new Number('1'), per: new Number('1'), label: $text);
        $price = $this->price(gross: '1249.90', percentage: '20', tax: new Tax(id: 1, rate: new Number('8.1'), name: $text), type: $text);
        $unitPrice = new PriceCalculator()->unitPrice(price: $price, unit: $unit);

        $parts = [
            'get' => $formatter->price(price: $price)->get(),
            'old' => $formatter->price(price: $price)->old(),
            'regular' => $formatter->price(price: $price)->regular(),
            'discount' => $formatter->price(price: $price)->discount(),
            'savings' => $formatter->price(price: $price)->savings(),
            'savings amount' => $formatter->price(price: $price)->savings(amount: true),
            'unit' => $formatter->price(price: $unitPrice)->unit(),
            'tax' => $formatter->price(price: $price)->tax(),
            'tax with rate' => $formatter->price(price: $price)->tax(withRate: true),
            'tax net' => $formatter->price(price: $price)->tax(amount: 'net'),
            'tax net with rate' => $formatter->price(price: $price)->tax(withRate: true, amount: 'net'),
            'tax amount' => $formatter->price(price: $price)->taxAmount(),
            'raw' => $formatter->price(price: $price)->raw(),
            'amount' => $formatter->amount(amount: new Number('1249.90'), currencyKey: 'CHF'),
            'amount plain' => $formatter->amount(amount: new Number('1249.90'), currencyKey: 'CHF', plain: true),
            'wrap' => $formatter->price(price: $price)->wrap(attributes: ['title' => $text]),
        ];

        foreach ($parts as $name => $part) {
            $html = (string)$part;

            $this->assertStringNotContainsString('<b>', $html, $name);
            $this->assertStringNotContainsString("&'", $html, $name);
            $this->assertStringContainsString($escaped, $html, $name);
        }
    }

    public function testUnknownCurrencyKeyIsEscaped()
    {
        // the key is the symbol of an unknown currency:
        $html = (string)new PriceFormatter()->price(price: $this->price(currencyKey: '<b>'))->get();

        $this->assertStringNotContainsString('<b>', $html);
        $this->assertStringContainsString('<span class="price-currency">&lt;b&gt;</span>', $html);
    }

    public function testRenderMethod()
    {
        $formatter = new PriceFormatter()->price(price: $this->discountedPrice())->currency(show: false)->old()->get()->savings();

        $this->assertSame(
            '<span class="price-old"><data class="price-number" value="10.81">10.81</data></span> <span class="price-discount"><data class="price-number" value="8.65">8.65</data></span> <span class="price-savings">-20%</span>',
            $formatter->render()
        );
        $this->assertSame($formatter->render(), (string)$formatter);
    }

    public function testRenderMethodWithoutParts()
    {
        $this->assertSame('', new PriceFormatter()->price(price: $this->price())->render());
        $this->assertSame('', new PriceFormatter()->render());
    }

    public function testRenderMethodWithoutPriceHasNoDataAttributes()
    {
        $this->assertSame('<span class="price"></span>', new PriceFormatter()->wrap(attributes: ['class' => 'price'])->render());
    }

    public function testPartMethodsAreImmutable()
    {
        $formatter = new PriceFormatter()->price(price: $this->discountedPrice());

        foreach (['get', 'old', 'regular', 'discount', 'savings', 'unit', 'tax', 'taxAmount', 'raw'] as $method) {
            $newFormatter = $formatter->$method();

            $this->assertNotSame($formatter, $newFormatter, $method);
            $this->assertSame('', $formatter->render(), $method);
        }
    }

    public function testGlueCanBeExtended()
    {
        $formatter = new class () extends PriceFormatter {
            protected function glue(): string
            {
                return '';
            }
        };

        $this->assertSame('CHF 10.81CHF 10.00', (string)$formatter->price(price: $this->price())->raw()->raw(amount: 'net'));
    }

    public function testAmountHtmlCanBeExtended()
    {
        $formatter = new class () extends PriceFormatter {
            protected function amountHtml(NumberInterface $amount, null|bool $gross, string $class): string
            {
                $element = $class === 'price-old' ? 'del' : 'span';

                return $this->element($element, ['class' => $class], $this->formatAmount($amount, $gross, html: true));
            }
        };

        $html = (string)$formatter->price(price: $this->discountedPrice())->currency(show: false)->old()->get();

        $this->assertSame(
            '<del class="price-old"><data class="price-number" value="10.81">10.81</data></del> <span class="price-discount"><data class="price-number" value="8.65">8.65</data></span>',
            $html
        );
    }

    private function formatter(Currency $currency): PriceFormatter
    {
        return new PriceFormatter(currencies: new Currencies($currency));
    }

    private function price(mixed ...$parameters): PriceInterface
    {
        return new PriceFactory(defaultCurrencyKey: 'CHF')->createPrice(...['gross' => '10.81', 'tax' => new Tax(id: 1, rate: new Number('8.1')), ...$parameters]);
    }

    private function discountedPrice(): PriceInterface
    {
        return $this->price(percentage: '20');
    }

    private function unit(): PriceUnit
    {
        return new PriceUnit(size: new Number('250'), per: new Number('100'), label: 'g');
    }
}