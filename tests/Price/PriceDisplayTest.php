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
use Tobento\Service\Money\Exception\LogicException;
use Tobento\Service\Money\Exception\MoneyExceptionInterface;
use Tobento\Service\Money\Number\Number;
use Tobento\Service\Money\Price\PriceCalculator;
use Tobento\Service\Money\Price\PriceDisplay;
use Tobento\Service\Money\Price\PriceDisplayInterface;
use Tobento\Service\Money\Price\PriceFactory;
use Tobento\Service\Money\Price\PriceFormatter;
use Tobento\Service\Money\Price\PriceInterface;
use Tobento\Service\Money\Price\PriceUnit;
use Tobento\Service\Money\Tax\Tax;

class PriceDisplayTest extends TestCase
{
    public function testThatImplementsInterfaces()
    {
        $this->assertInstanceOf(PriceDisplayInterface::class, $this->display());
    }

    public function testDefaultValues()
    {
        $display = $this->display();

        $this->assertFalse($display->showsNet());
        $this->assertTrue($display->showsGross());
        $this->assertTrue($display->showsCurrency());
        $this->assertFalse($display->showsTax());
        $this->assertFalse($display->showsTaxRate());
        $this->assertFalse($display->showsTaxAmount());
        $this->assertFalse($display->showsTaxBreakdown());
        $this->assertFalse($display->showsDetailedTaxBreakdown());
        $this->assertTrue($display->showsDiscount());
        $this->assertFalse($display->showsSavings());
        $this->assertFalse($display->showsSavingsAmount());
        $this->assertFalse($display->showsUnitPrice());
        $this->assertSame(' ', $display->separator());
    }

    public function testConstructorWithAllParameters()
    {
        $display = new PriceDisplay(
            formatter: new PriceFormatter(),
            net: true,
            gross: false,
            currency: false,
            tax: true,
            taxRate: true,
            taxAmount: true,
            taxBreakdown: true,
            taxBreakdownDetailed: true,
            discount: false,
            savings: true,
            savingsAmount: true,
            unitPrice: true,
            separator: ' / ',
        );

        $this->assertTrue($display->showsNet());
        $this->assertFalse($display->showsGross());
        $this->assertFalse($display->showsCurrency());
        $this->assertTrue($display->showsTax());
        $this->assertTrue($display->showsTaxRate());
        $this->assertTrue($display->showsTaxAmount());
        $this->assertTrue($display->showsTaxBreakdown());
        $this->assertTrue($display->showsDetailedTaxBreakdown());
        $this->assertFalse($display->showsDiscount());
        $this->assertTrue($display->showsSavings());
        $this->assertTrue($display->showsSavingsAmount());
        $this->assertTrue($display->showsUnitPrice());
        $this->assertSame(' / ', $display->separator());
    }

    public function testShowNetMethod()
    {
        $display = $this->display();
        $newDisplay = $display->showNet();

        $this->assertNotSame($display, $newDisplay);
        $this->assertFalse($display->showsNet());
        $this->assertTrue($newDisplay->showsNet());
        // the gross prices stay shown, so both are shown:
        $this->assertTrue($newDisplay->showsGross());
        $this->assertFalse($newDisplay->showNet(show: false)->showsNet());
    }

    public function testShowGrossMethod()
    {
        $display = $this->display();
        $newDisplay = $display->showGross(show: false);

        $this->assertNotSame($display, $newDisplay);
        $this->assertTrue($display->showsGross());
        $this->assertFalse($newDisplay->showsGross());
        $this->assertTrue($newDisplay->showGross()->showsGross());
    }

    public function testShowCurrencyMethod()
    {
        $display = $this->display();
        $newDisplay = $display->showCurrency(show: false);

        $this->assertNotSame($display, $newDisplay);
        $this->assertTrue($display->showsCurrency());
        $this->assertFalse($newDisplay->showsCurrency());
        $this->assertTrue($newDisplay->showCurrency()->showsCurrency());
    }

    public function testShowTaxMethod()
    {
        $display = $this->display();
        $newDisplay = $display->showTax();

        $this->assertNotSame($display, $newDisplay);
        $this->assertFalse($display->showsTax());
        $this->assertTrue($newDisplay->showsTax());
        $this->assertFalse($newDisplay->showsTaxRate());
    }

    public function testShowTaxMethodWithRate()
    {
        $display = $this->display()->showTax(withRate: true);

        $this->assertTrue($display->showsTax());
        $this->assertTrue($display->showsTaxRate());
        // the rate is reset if not given again:
        $this->assertFalse($display->showTax()->showsTaxRate());
        $this->assertFalse($display->showTax(show: false)->showsTax());
    }

    public function testShowTaxAmountMethod()
    {
        $display = $this->display();
        $newDisplay = $display->showTaxAmount();

        $this->assertNotSame($display, $newDisplay);
        $this->assertFalse($display->showsTaxAmount());
        $this->assertTrue($newDisplay->showsTaxAmount());
        $this->assertFalse($newDisplay->showTaxAmount(show: false)->showsTaxAmount());
    }

    public function testShowTaxBreakdownMethod()
    {
        $display = $this->display();
        $newDisplay = $display->showTaxBreakdown();

        $this->assertNotSame($display, $newDisplay);
        $this->assertFalse($display->showsTaxBreakdown());
        $this->assertTrue($newDisplay->showsTaxBreakdown());
        $this->assertFalse($newDisplay->showsDetailedTaxBreakdown());
    }

    public function testShowTaxBreakdownMethodDetailed()
    {
        $display = $this->display()->showTaxBreakdown(detailed: true);

        $this->assertTrue($display->showsTaxBreakdown());
        $this->assertTrue($display->showsDetailedTaxBreakdown());
        $this->assertFalse($display->showTaxBreakdown()->showsDetailedTaxBreakdown());
        $this->assertFalse($display->showTaxBreakdown(show: false)->showsTaxBreakdown());
    }

    public function testShowDiscountMethod()
    {
        $display = $this->display();
        $newDisplay = $display->showDiscount(show: false);

        $this->assertNotSame($display, $newDisplay);
        $this->assertTrue($display->showsDiscount());
        $this->assertFalse($newDisplay->showsDiscount());
        $this->assertTrue($newDisplay->showDiscount()->showsDiscount());
    }

    public function testShowSavingsMethod()
    {
        $display = $this->display();
        $newDisplay = $display->showSavings();

        $this->assertNotSame($display, $newDisplay);
        $this->assertFalse($display->showsSavings());
        $this->assertTrue($newDisplay->showsSavings());
        $this->assertFalse($newDisplay->showsSavingsAmount());
    }

    public function testShowSavingsMethodAsAmount()
    {
        $display = $this->display()->showSavings(amount: true);

        $this->assertTrue($display->showsSavings());
        $this->assertTrue($display->showsSavingsAmount());
        $this->assertFalse($display->showSavings()->showsSavingsAmount());
        $this->assertFalse($display->showSavings(show: false)->showsSavings());
    }

    public function testShowUnitPriceMethod()
    {
        $display = $this->display();
        $newDisplay = $display->showUnitPrice();

        $this->assertNotSame($display, $newDisplay);
        $this->assertFalse($display->showsUnitPrice());
        $this->assertTrue($newDisplay->showsUnitPrice());
        $this->assertFalse($newDisplay->showUnitPrice(show: false)->showsUnitPrice());
    }

    public function testWithSeparatorMethod()
    {
        $display = $this->display();
        $newDisplay = $display->withSeparator(separator: ' / ');

        $this->assertNotSame($display, $newDisplay);
        $this->assertSame(' ', $display->separator());
        $this->assertSame(' / ', $newDisplay->separator());
    }

    public function testRenderMethod()
    {
        $this->assertSame(
            '<span class="price price-gross" data-price-type="regular" data-price-currency="CHF"><span class="price-regular"><span class="price-currency">CHF</span>&nbsp;<data class="price-number" value="10.81">10.81</data></span></span>',
            $this->display()->render(price: $this->price())
        );
    }

    public function testRenderMethodWithNetOnly()
    {
        $display = $this->display()->showNet()->showGross(show: false);

        $this->assertSame(
            '<span class="price price-net" data-price-type="regular" data-price-currency="CHF"><span class="price-regular"><span class="price-currency">CHF</span>&nbsp;<data class="price-number" value="10.00">10.00</data></span></span>',
            $display->render(price: $this->price())
        );
    }

    public function testRenderMethodWithNetAndGross()
    {
        // the net price first, the separator in its own span:
        $this->assertSame(
            '<span class="price price-net" data-price-type="regular" data-price-currency="CHF"><span class="price-regular"><span class="price-currency">CHF</span>&nbsp;<data class="price-number" value="10.00">10.00</data></span></span>'
            .'<span class="price-separator"> / </span>'
            .'<span class="price price-gross" data-price-type="regular" data-price-currency="CHF"><span class="price-regular"><span class="price-currency">CHF</span>&nbsp;<data class="price-number" value="10.81">10.81</data></span></span>',
            $this->display()->showNet()->withSeparator(separator: ' / ')->render(price: $this->price())
        );
    }

    public function testRenderMethodWithoutSeparator()
    {
        $this->assertSame(
            '<span class="price price-net" data-price-type="regular" data-price-currency="CHF"><span class="price-regular"><span class="price-currency">CHF</span>&nbsp;<data class="price-number" value="10.00">10.00</data></span></span>'
            .'<span class="price price-gross" data-price-type="regular" data-price-currency="CHF"><span class="price-regular"><span class="price-currency">CHF</span>&nbsp;<data class="price-number" value="10.81">10.81</data></span></span>',
            $this->display()->showNet()->withSeparator(separator: '')->render(price: $this->price())
        );
    }

    public function testRenderMethodEscapesSeparator()
    {
        $html = $this->display()->showNet()->withSeparator(separator: ' <b>"&"</b> ')->render(price: $this->price());

        $this->assertStringContainsString('<span class="price-separator"> &lt;b&gt;&quot;&amp;&quot;&lt;/b&gt; </span>', $html);
    }

    public function testRenderMethodEscapesAllTexts()
    {
        $text = '<b>"&\'</b>';
        $currencies = new Currencies(new Currency(
            key: 'CHF',
            symbol: $text,
            symbolSeparator: $text,
            thousandSeparator: $text,
            decimalSeparator: $text,
        ));
        $formatter = new PriceFormatter(currencies: $currencies, messages: ['inclTaxRate' => 'incl. '.$text.' :rate%', 'unit' => '/ :unit']);
        $display = new PriceDisplay(formatter: $formatter)->showSavings(amount: true)->showTax(withRate: true)->showTaxAmount();

        $calculator = new PriceCalculator();
        $price = new PriceFactory(defaultCurrencyKey: 'CHF')->createPrice(gross: '1240.00', tax: new Tax(id: 1, rate: new Number('8.1'), name: $text));
        $unitPrice = $calculator->unitPrice(price: $price, unit: new PriceUnit(size: new Number('250'), per: new Number('100'), label: $text));

        $html = $display->showNet()->withSeparator(separator: $text)->render(price: $calculator->discount(price: $unitPrice, percentage: '20'));

        $this->assertStringNotContainsString('<b>', $html);
        $this->assertStringNotContainsString('"&', $html);
        $this->assertStringContainsString('<span class="price-currency">&lt;b&gt;&quot;&amp;&#039;&lt;/b&gt;</span>', $html);
        $this->assertStringContainsString('<span class="price-separator">&lt;b&gt;&quot;&amp;&#039;&lt;/b&gt;</span>', $html);
        $this->assertStringContainsString('<span class="price-unit">/ 100 &lt;b&gt;&quot;&amp;&#039;&lt;/b&gt;</span>', $html);
        $this->assertStringContainsString('<span class="price-tax">incl. &lt;b&gt;&quot;&amp;&#039;&lt;/b&gt; 8.1%</span>', $html);
        $this->assertStringContainsString('496&lt;b&gt;&quot;&amp;&#039;&lt;/b&gt;00', $html);
    }

    public function testRenderMethodAddsNumberValueAndCurrency()
    {
        $currencies = new Currencies(new Currency(
            key: 'EUR',
            symbol: '€',
            symbolPlacement: SymbolPlacement::After,
            thousandSeparator: '.',
            decimalSeparator: ',',
        ));
        $display = new PriceDisplay(formatter: new PriceFormatter(currencies: $currencies));
        $price = new PriceFactory(defaultCurrencyKey: 'EUR')->createPrice(gross: '1249.90');

        // the value is dot-decimal without thousands separator, the symbol after the number:
        $this->assertSame(
            '<span class="price price-gross" data-price-type="regular" data-price-currency="EUR"><span class="price-regular"><data class="price-number" value="1249.90">1.249,90</data>&nbsp;<span class="price-currency">€</span></span></span>',
            $display->render(price: $price)
        );
    }

    public function testRenderMethodNumberValueIsRoundedLikeTheNumber()
    {
        $currencies = new Currencies(new Currency(key: 'CHF', roundingGross: new Number('0.05')));
        $display = new PriceDisplay(formatter: new PriceFormatter(currencies: $currencies));

        $this->assertStringContainsString(
            '<data class="price-number" value="10.85">10.85</data>',
            $display->render(price: $this->price(gross: '10.83'))
        );
    }

    public function testRenderMethodKeepsOwnSymbolSeparator()
    {
        $currencies = new Currencies(new Currency(key: 'CHF', symbol: 'Fr.', symbolSeparator: ''));
        $display = new PriceDisplay(formatter: new PriceFormatter(currencies: $currencies));

        // only a space becomes a non-breaking space:
        $this->assertStringContainsString(
            '<span class="price-currency">Fr.</span><data class="price-number" value="10.81">10.81</data>',
            $display->render(price: $this->price())
        );
    }

    public function testRenderMethodWithoutCurrency()
    {
        $this->assertSame(
            '<span class="price price-gross" data-price-type="regular" data-price-currency="CHF"><span class="price-regular"><data class="price-number" value="10.81">10.81</data></span></span>',
            $this->display()->showCurrency(show: false)->render(price: $this->price())
        );
    }

    public function testRenderMethodWithDiscount()
    {
        $this->assertSame(
            '<span class="price price-gross" data-price-type="regular" data-price-currency="CHF"><span class="price-old"><span class="price-currency">CHF</span>&nbsp;<data class="price-number" value="10.81">10.81</data></span>'
            .' <span class="price-discount"><span class="price-currency">CHF</span>&nbsp;<data class="price-number" value="8.65">8.65</data></span></span>',
            $this->display()->render(price: $this->discountedPrice())
        );
    }

    public function testRenderMethodWithoutDiscount()
    {
        // only the effective price, not highlighted:
        $this->assertSame(
            '<span class="price price-gross" data-price-type="regular" data-price-currency="CHF"><span class="price-regular"><span class="price-currency">CHF</span>&nbsp;<data class="price-number" value="8.65">8.65</data></span></span>',
            $this->display()->showDiscount(show: false)->render(price: $this->discountedPrice())
        );
    }

    public function testRenderMethodWithSavingsPercentage()
    {
        $html = $this->display()->showSavings()->render(price: $this->discountedPrice());

        $this->assertStringEndsWith(' <span class="price-savings">-20%</span></span>', $html);
    }

    public function testRenderMethodWithSavingsAmountAndQuantity()
    {
        $display = $this->display()->showSavings(amount: true);

        // 2.162 per item:
        $this->assertStringEndsWith(
            ' <span class="price-savings">-<span class="price-currency">CHF</span>&nbsp;<data class="price-number" value="2.16">2.16</data></span></span>',
            $display->render(price: $this->discountedPrice())
        );
        $this->assertStringEndsWith(
            ' <span class="price-savings">-<span class="price-currency">CHF</span>&nbsp;<data class="price-number" value="6.49">6.49</data></span></span>',
            $display->render(price: $this->discountedPrice(), quantity: 3)
        );
    }

    public function testRenderMethodWithTaxAndTaxAmount()
    {
        $html = $this->display()->showTax(withRate: true)->showTaxAmount()->render(price: $this->price());

        $this->assertStringEndsWith(
            ' <span class="price-tax">incl. 8.1% tax</span>'
            .' <span class="price-tax-amount"><span class="price-currency">CHF</span>&nbsp;<data class="price-number" value="0.81">0.81</data></span></span>',
            $html
        );
    }

    public function testRenderMethodWithTaxFollowsTheAmount()
    {
        $html = $this->display()->showNet()->showTax()->render(price: $this->price());

        $this->assertStringContainsString('<span class="price-tax">excl. tax</span>', $html);
        $this->assertStringContainsString('<span class="price-tax">incl. tax</span>', $html);
        $this->assertTrue(strpos($html, 'excl. tax') < strpos($html, 'incl. tax'));
    }

    public function testRenderMethodShowsUnitOfUnitPrice()
    {
        $unitPrice = new PriceCalculator()->unitPrice(
            price: $this->price(gross: '12.40'),
            unit: new PriceUnit(size: new Number('250'), per: new Number('100'), label: 'g'),
        );

        // also without showUnitPrice(), it is for the views to calculate the unit price:
        $this->assertSame(
            '<span class="price price-gross" data-price-type="unit_price" data-price-currency="CHF"><span class="price-regular"><span class="price-currency">CHF</span>&nbsp;<data class="price-number" value="4.96">4.96</data></span> <span class="price-unit">/ 100 g</span></span>',
            $this->display()->render(price: $unitPrice)
        );
    }

    public function testRenderMethodWithTaxAmountMessage()
    {
        $display = new PriceDisplay(formatter: new PriceFormatter(messages: ['taxAmount' => 'VAT :amount']))->showTaxAmount();

        $this->assertStringEndsWith(
            ' <span class="price-tax-amount">VAT <span class="price-currency">CHF</span>&nbsp;<data class="price-number" value="0.81">0.81</data></span></span>',
            $display->render(price: $this->price())
        );
    }

    public function testRenderMethodAddsPriceType()
    {
        $html = $this->display()->showNet()->render(price: $this->price()->withType('break'));

        // on each price:
        $this->assertSame(2, substr_count($html, ' data-price-type="break"'));
    }

    public function testRenderMethodEscapesPriceType()
    {
        $html = $this->display()->render(price: $this->price()->withType('<b>"&\'</b>'));

        $this->assertStringStartsWith('<span class="price price-gross" data-price-type="&lt;b&gt;&quot;&amp;&#039;&lt;/b&gt;" data-price-currency="CHF">', $html);
    }

    public function testRenderMethodAddsNegativeClass()
    {
        $voucherPrice = new PriceFactory(defaultCurrencyKey: 'CHF')->createPrice(gross: '-20.00', type: 'discount');

        $this->assertSame(
            '<span class="price price-gross price-negative" data-price-type="discount" data-price-currency="CHF"><span class="price-regular"><span class="price-currency">CHF</span>&nbsp;<data class="price-number" value="-20.00">-20.00</data></span></span>',
            $this->display()->render(price: $voucherPrice)
        );
    }

    public function testRenderMethodAddsNegativeClassByShownAmount()
    {
        // a discount below zero, the regular price positive:
        $price = new PriceFactory(defaultCurrencyKey: 'CHF')->createPrice(gross: '10.00', net: '-1.00', discountGross: '5.00', discountNet: '-1.00');

        $html = $this->display()->showNet()->render(price: $price);

        $this->assertStringContainsString('<span class="price price-net price-negative" data-price-type="regular" data-price-currency="CHF">', $html);
        $this->assertStringContainsString('<span class="price price-gross" data-price-type="regular" data-price-currency="CHF">', $html);
    }

    public function testRenderMethodAddsNoNegativeClassForZero()
    {
        $html = $this->display()->render(price: $this->price(gross: '0.00'));

        $this->assertStringStartsWith('<span class="price price-gross" data-price-type="regular" data-price-currency="CHF">', $html);
    }

    public function testRenderMethodDoesNotRenderTaxBreakdown()
    {
        // for the views:
        $this->assertSame(
            $this->display()->render(price: $this->price()),
            $this->display()->showTaxBreakdown(detailed: true)->render(price: $this->price())
        );
    }

    public function testRenderMethodThrowsLogicExceptionIfNeitherNetNorGross()
    {
        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('Price display shows neither net nor gross prices');

        $this->display()->showGross(show: false)->render(price: $this->price());
    }

    public function testRenderMethodThrowsPackageException()
    {
        // so it is caught with the other exceptions of the package:
        try {
            $this->display()->showGross(show: false)->render(price: $this->price());
            $this->fail('No exception thrown');
        } catch (\LogicException $e) {
            $this->assertInstanceOf(MoneyExceptionInterface::class, $e);
        }
    }

    public function testRenderMethodChecksNetAndGrossOnlyOnRender()
    {
        // switched in any order:
        $display = $this->display()->showGross(show: false)->showNet();

        $this->assertStringContainsString('price-net', $display->render(price: $this->price()));
    }

    public function testRenderAmountMethod()
    {
        $this->assertSame(
            '<span class="price-amount"><span class="price-currency">CHF</span>&nbsp;<data class="price-number" value="1.54">1.54</data></span>',
            $this->display()->renderAmount(amount: new Number('1.54'), currencyKey: 'CHF')
        );
    }

    public function testRenderAmountMethodWithPlain()
    {
        $this->assertSame('CHF 1.54', $this->display()->renderAmount(amount: new Number('1.54'), currencyKey: 'CHF', plain: true));
    }

    public function testRenderAmountMethodWithCurrencyFormat()
    {
        $currencies = new Currencies(new Currency(
            key: 'EUR',
            symbol: '€',
            symbolPlacement: SymbolPlacement::After,
            thousandSeparator: '.',
            decimalSeparator: ',',
        ));
        $display = new PriceDisplay(formatter: new PriceFormatter(currencies: $currencies));

        $this->assertSame('1.249,90 €', $display->renderAmount(amount: new Number('1249.9'), currencyKey: 'EUR', plain: true));
    }

    public function testRenderAmountMethodRoundsToDecimalsOnly()
    {
        $currencies = new Currencies(new Currency(key: 'CHF', roundingGross: new Number('0.05')));
        $display = new PriceDisplay(formatter: new PriceFormatter(currencies: $currencies));

        $this->assertSame('CHF 1.54', $display->renderAmount(amount: new Number('1.54'), currencyKey: 'CHF', plain: true));
    }

    public function testRenderAmountMethodWithoutCurrency()
    {
        $this->assertSame('1.54', $this->display()->showCurrency(show: false)->renderAmount(amount: new Number('1.54'), currencyKey: 'CHF', plain: true));
    }

    public function testRenderAmountMethodShowsAmountOnceWithNetAndGross()
    {
        $this->assertSame('CHF 1.54', $this->display()->showNet()->renderAmount(amount: new Number('1.54'), currencyKey: 'CHF', plain: true));
        // no exception, as the amount is neither net nor gross:
        $this->assertSame('CHF 1.54', $this->display()->showGross(show: false)->renderAmount(amount: new Number('1.54'), currencyKey: 'CHF', plain: true));
    }

    public function testRenderAmountMethodIgnoresOtherSettings()
    {
        $display = $this->display()->showTax(withRate: true)->showTaxAmount()->showSavings()->withSeparator(separator: ' / ');

        $this->assertSame('CHF 1.54', $display->renderAmount(amount: new Number('1.54'), currencyKey: 'CHF', plain: true));
    }

    public function testWrapAttributesCanBeExtended()
    {
        $display = new class (formatter: new PriceFormatter()) extends PriceDisplay {
            protected function wrapAttributes(PriceInterface $price, string $amount): array
            {
                $attributes = parent::wrapAttributes($price, $amount);

                if ($price->hasDiscount()) {
                    $attributes['class'][] = 'price-sale';
                }

                return $attributes;
            }
        };

        $this->assertStringStartsWith(
            '<span class="price price-gross price-sale" data-price-type="regular" data-price-currency="CHF">',
            $display->render(price: $this->discountedPrice())
        );
        $this->assertStringStartsWith(
            '<span class="price price-gross" data-price-type="regular" data-price-currency="CHF">',
            $display->render(price: $this->price())
        );
    }

    private function display(): PriceDisplay
    {
        return new PriceDisplay(formatter: new PriceFormatter());
    }

    private function price(string $gross = '10.81'): PriceInterface
    {
        return new PriceFactory(defaultCurrencyKey: 'CHF')->createPrice(gross: $gross, tax: new Tax(id: 1, rate: new Number('8.1')));
    }

    private function discountedPrice(): PriceInterface
    {
        return new PriceCalculator()->discount(price: $this->price(), percentage: '20');
    }
}