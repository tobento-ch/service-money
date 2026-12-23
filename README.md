# Money Service

Prices, taxes and currencies with exact decimal numbers, for anything concerning money.

## Table of Contents

- [Getting started](#getting-started)
    - [Requirements](#requirements)
    - [Highlights](#highlights)
- [Documentation](#documentation)
    - [Basic Usage](#basic-usage)
    - [Number](#number)
        - [Number Factory](#number-factory)
        - [Number Interface](#number-interface)
        - [Numbers Factory](#numbers-factory)
        - [Numbers](#numbers)
    - [Price](#price)
        - [Price Factory](#price-factory)
        - [Price Interface](#price-interface)
        - [Price Unit](#price-unit)
        - [Line Prices](#line-prices)
        - [Split Price](#split-price)
        - [Stored Prices](#stored-prices)
    - [Price Calculator](#price-calculator)
    - [Prices](#prices)
        - [Prices Factory](#prices-factory)
        - [Prices Interface](#prices-interface)
        - [Rules](#rules)
        - [Priorities](#priorities)
        - [Price History](#price-history)
    - [Taxes](#taxes)
        - [Tax Factory](#tax-factory)
        - [Tax Interface](#tax-interface)
        - [Tax Collection](#tax-collection)
        - [Tax Class Factory](#tax-class-factory)
        - [Tax Class Interface](#tax-class-interface)
        - [Tax Class Collection](#tax-class-collection)
        - [Tax Rate Factory](#tax-rate-factory)
        - [Tax Rate Interface](#tax-rate-interface)
        - [Tax Rate Collection](#tax-rate-collection)
        - [Tax Resolver](#tax-resolver)
        - [Combined Tax](#combined-tax)
        - [Mixed Tax](#mixed-tax)
        - [Tax Breakdown](#tax-breakdown)
        - [Tax Breakdown Strategies](#tax-breakdown-strategies)
    - [Currencies](#currencies)
        - [Currency Factory](#currency-factory)
        - [Currency Interface](#currency-interface)
        - [Currency Collection](#currency-collection)
        - [Exchange Rate Factory](#exchange-rate-factory)
        - [Exchange Rate Interface](#exchange-rate-interface)
        - [Exchange Rates](#exchange-rates)
        - [Composite Exchange Rates](#composite-exchange-rates)
        - [Inverse and Cross Rates](#inverse-and-cross-rates)
        - [Currency Converter](#currency-converter)
        - [Current Currency](#current-currency)
        - [Resolving Current Currency](#resolving-current-currency)
        - [Prices in Other Currencies](#prices-in-other-currencies)
    - [Formatting](#formatting)
        - [Price Formatter](#price-formatter)
        - [Currency Formatter](#currency-formatter)
        - [Price Display](#price-display)
        - [Price Displays](#price-displays)
        - [Customizing the Output](#customizing-the-output)
    - [Exceptions](#exceptions)
    - [Learn More](#learn-more)
        - [Cart Rounding and Discounts](#cart-rounding-and-discounts)
        - [Storing Orders](#storing-orders)
        - [Objects With Prices](#objects-with-prices)
        - [Showing Exchange Rates](#showing-exchange-rates)
    - [Used By](#used-by)
- [Credits](#credits)
___

# Getting started

Add the latest version of the money service running this command.

```
composer require tobento/service-money
```

## Requirements

- PHP 8.4 or greater
- ext-bcmath

## Highlights

- Framework-agnostic, will work with any project
- Decoupled design, immutable objects
- Exact decimal numbers (bcmath), no floats
- Prices with net, gross, discount, tax, currency, quantity and dates
- Price selection by rules (role, country, currency, quantity, dates) and priorities
- Taxes by tax class and location, stacked and compound taxes
- Fixed prices per currency or conversion by exchange rates
- Stored prices keep their tax and exchange rate, e.g. for orders
- Tax breakdown, discount allocation and cash rounding
- Unit prices and price history (EU Omnibus rule)

# Documentation

## Basic Usage

Use only what you need. A price and the calculator work without rules, currencies or a tax setup:

```php
use Tobento\Service\Money\Number\Number;
use Tobento\Service\Money\Price\PriceCalculator;
use Tobento\Service\Money\Price\PriceFactory;
use Tobento\Service\Money\Tax\Tax;

$priceFactory = new PriceFactory(defaultCurrencyKey: 'CHF');
$calculator = new PriceCalculator();

$price = $priceFactory->createPrice(
    gross: '49.90',
    tax: new Tax(id: 1, rate: new Number(value: '8.1'), name: 'Tax 8.1%'),
);

$linePrice = $calculator->multiply(price: $price, quantity: 3);

var_dump($linePrice->gross()->value());
// string(6) "149.70"

var_dump($linePrice->net()->round(precision: 2)->value());
// string(6) "138.48"

var_dump($linePrice->taxAmount()->round(precision: 2)->value());
// string(5) "11.22"
```

## Number

All amounts are numbers implementing the `NumberInterface`. Numbers are immutable: every method returns a new instance.

The default implementation `Number` calculates with bcmath on decimal strings, so `0.1 + 0.2` is exactly `0.3`.

The `NumberInterface` extends `Stringable` and `JsonSerializable`.

```php
use Tobento\Service\Money\Number\Number;
use Tobento\Service\Money\Number\NumberInterface;

$number = new Number(value: '12.50');

var_dump($number instanceof NumberInterface);
// bool(true)
```

An invalid value, e.g. `'abc'`, throws an `InvalidNumberException`.

### Number Factory

The factory creates numbers implementing the [`NumberInterface`](#number-interface), the default `Number`. Classes creating numbers, e.g. the [Price Factory](#price-factory), take a factory implementing the `NumberFactoryInterface`.

```php
use Tobento\Service\Money\Number\NumberFactory;
use Tobento\Service\Money\Number\NumberFactoryInterface;

$numberFactory = new NumberFactory();

var_dump($numberFactory instanceof NumberFactoryInterface);
// bool(true)
```

**createNumber**

Creates a number from a number, a string, an integer, a float or a `Stringable`, e.g. from an api.

```php
use Tobento\Service\Money\Number\Number;
use Tobento\Service\Money\Number\NumberFactory;
use Tobento\Service\Money\Number\NumberInterface;

$numberFactory = new NumberFactory();

var_dump($numberFactory->createNumber(num: '12.50') instanceof NumberInterface);
// bool(true)

// a string:
var_dump($numberFactory->createNumber(num: '12.50')->value());
// string(5) "12.50"

// an integer:
var_dump($numberFactory->createNumber(num: 12)->value());
// string(2) "12"

// a float:
var_dump($numberFactory->createNumber(num: 12.5)->value());
// string(4) "12.5"

// a number:
var_dump($numberFactory->createNumber(num: new Number(value: '12.50'))->value());
// string(5) "12.50"

// a Stringable, e.g. a value object:
$stringable = new class implements Stringable {
    public function __toString(): string
    {
        return '12.50';
    }
};

var_dump($numberFactory->createNumber(num: $stringable)->value());
// string(5) "12.50"
```

A float is converted as PHP prints it, so the float error of `0.1 + 0.2` is gone: `createNumber(num: 0.1 + 0.2)` gives `"0.3"`. Still, prefer strings: a float has only about 15 significant digits.

An invalid value, e.g. `'abc'`, or an infinite float throws a `NumberCreateException`:

```php
use Tobento\Service\Money\Exception\NumberCreateException;
use Tobento\Service\Money\Number\NumberFactory;

try {
    $number = new NumberFactory()->createNumber(num: 'abc');
} catch (NumberCreateException $e) {
    echo $e->getMessage();
    // Invalid number [abc]
}
```

Catch it only where values come from outside, e.g. an api or stored data. Values written in your own code need no try/catch: an invalid one is a mistake in the code, which the exception should reveal, so you can fix it.

**createNumberFromMinorUnits**

Creates a number from minor units, e.g. cents from a payment gateway.

```php
use Tobento\Service\Money\Number\NumberFactory;
use Tobento\Service\Money\Number\NumberInterface;

$number = new NumberFactory()->createNumberFromMinorUnits(amount: 10810, decimals: 2);

var_dump($number instanceof NumberInterface);
// bool(true)

var_dump($number->value());
// string(6) "108.10"
```

A negative amount gives a negative number, e.g. -1050 with 2 decimals gives `"-10.50"`, e.g. a refund. Negative decimals throw a `NumberCreateException`, as a currency has zero or more decimals:

```php
try {
    $number = new NumberFactory()->createNumberFromMinorUnits(amount: 1050, decimals: -1);
} catch (NumberCreateException $e) {
    echo $e->getMessage();
    // Decimals must be zero or greater
}
```

Catch it only where values come from outside, e.g. an api or stored data. Values written in your own code need no try/catch: an invalid one is a mistake in the code, which the exception should reveal, so you can fix it.

### Number Interface

**value**

Returns the number as a decimal string, with its decimals as given, e.g. `"12.50"`. A negative zero becomes zero, e.g. `"-0.00"` becomes `"0.00"`.

```php
var_dump(new Number(value: '12.50')->value());
// string(5) "12.50"
```

**scale**

Returns how many decimals the number has, e.g. `2` for `12.50`. Calculations keep enough decimals, so nothing is lost before you round.

```php
var_dump(new Number(value: '12.50')->scale());
// int(2)
```

**plus**

Returns the sum of the number and the given number.

```php
var_dump(new Number(value: '0.1')->plus(num: '0.2')->value());
// string(3) "0.3"
```

**minus**

Returns the number minus the given number.

```php
var_dump(new Number(value: '19.90')->minus(num: '5.95')->value());
// string(5) "13.95"
```

**multiply**

Returns the number multiplied by the given number, e.g. a unit price by the quantity.

```php
var_dump(new Number(value: '19.90')->multiply(num: 3)->value());
// string(5) "59.70"
```

**divide**

Returns the number divided by the given number, with 16 decimals by default or the given `scale`.

```php
var_dump(new Number(value: '100')->divide(num: 3)->value());
// string(19) "33.3333333333333333"

var_dump(new Number(value: '100')->divide(num: 3, scale: 2)->value());
// string(5) "33.33"
```

Dividing by zero throws an `InvalidArgumentException`.

**round**

Returns the number rounded to the given decimals, half away from zero by default or by the given PHP `RoundingMode`.

```php
var_dump(new Number(value: '2.345')->round(precision: 2)->value());
// string(4) "2.35"

var_dump(new Number(value: '2.345')->round(precision: 2, mode: RoundingMode::HalfEven)->value());
// string(4) "2.34"
```

All modes, rounded to 2 decimals:

| Mode | 2.345 | -2.345 | 2.355 | 2.341 |
| --- | --- | --- | --- | --- |
| `HalfAwayFromZero` (default) | 2.35 | -2.35 | 2.36 | 2.34 |
| `HalfTowardsZero` | 2.34 | -2.34 | 2.35 | 2.34 |
| `HalfEven` | 2.34 | -2.34 | 2.36 | 2.34 |
| `HalfOdd` | 2.35 | -2.35 | 2.35 | 2.34 |
| `TowardsZero` | 2.34 | -2.34 | 2.35 | 2.34 |
| `AwayFromZero` | 2.35 | -2.35 | 2.36 | 2.35 |
| `NegativeInfinity` | 2.34 | -2.35 | 2.35 | 2.34 |
| `PositiveInfinity` | 2.35 | -2.34 | 2.36 | 2.35 |

The modes starting with `Half` only differ at exactly half, e.g. 2.345. The others round every number, e.g. 2.341 up by `AwayFromZero`.

**roundToStep**

Returns the number rounded to a step, e.g. to 0.05 for [cash rounding](#cart-rounding-and-discounts) in CHF.

```php
var_dump(new Number(value: '12.02')->roundToStep(step: '0.05')->value());
// string(5) "12.00"

var_dump(new Number(value: '12.03')->roundToStep(step: '0.05')->value());
// string(5) "12.05"
```

A step of zero throws an `InvalidArgumentException`.

**allocate**

Returns the number split by the ratios, e.g. into installments. The shares add up exactly to the number. The difference from rounding is given out one unit at a time, so no share differs more than one cent or step from its exact share. On a tie the earlier shares get more.

```php
$shares = new Number(value: '8.00')->allocate(ratios: [1, 1, 1], precision: 2, step: '0.05');

foreach ($shares as $share) {
    echo $share->value().PHP_EOL;
}
// 2.70
// 2.65
// 2.65

$shares = new Number(value: '100')->allocate(ratios: ['partner' => 70, 'agent' => 30]);
// ['partner' => 70, 'agent' => 30], keyed like the ratios
```

The `precision` rounds the shares to the decimals, the `step` makes each share a multiple of it, e.g. for [cash rounding](#cart-rounding-and-discounts). To split an amount across prices, keeping their taxes, use `allocate()` of the [Price Calculator](#price-calculator).

**abs**

Returns the number without its sign, e.g. to show a discount as a positive amount.

```php
var_dump(new Number(value: '-5.50')->abs()->value());
// string(4) "5.50"
```

**negate**

Returns the number with the opposite sign, e.g. to turn an amount into a deduction.

```php
var_dump(new Number(value: '5.50')->negate()->value());
// string(5) "-5.50"
```

**compare**

Returns `-1`, `0` or `1` if the number is smaller, equal or greater, e.g. for sorting.

```php
var_dump(new Number(value: '5.50')->compare(num: '10'));
// int(-1)

var_dump(new Number(value: '5.50')->compare(num: '5.5'));
// int(0)
```

**equals**

Returns true if both numbers have the same value, whatever their decimals, e.g. `5.50` and `5.5`.

```php
var_dump(new Number(value: '5.50')->equals(num: '5.5'));
// bool(true)
```

**isZero**

Returns true if the number is zero, e.g. a free shipping.

```php
var_dump(new Number(value: '0')->isZero());
// bool(true)

var_dump(new Number(value: '0.00')->isZero());
// bool(true)
```

**isNegative**

Returns true if the number is below zero, e.g. a discount.

```php
var_dump(new Number(value: '-1')->isNegative());
// bool(true)
```

**isPositive**

Returns true if the number is above zero. Zero is neither positive nor negative.

```php
var_dump(new Number(value: '1')->isPositive());
// bool(true)

var_dump(new Number(value: '0')->isPositive());
// bool(false)
```

**toMinorUnits**

Returns the amount in minor units, e.g. cents for a [payment gateway](#cart-rounding-and-discounts). The number is rounded to the decimals first.

```php
var_dump(new Number(value: '108.105')->toMinorUnits(decimals: 2));
// int(10811)

var_dump(new Number(value: '1500')->toMinorUnits(decimals: 0)); // e.g. JPY
// int(1500)
```

It throws an `OverflowException` if the amount does not fit into an integer.

**toFloat**

Returns the number as float, for display only, e.g. in charts. Never calculate with it.

```php
var_dump(new Number(value: '108.10')->toFloat());
// float(108.1)
```

**__toString**

Returns the value, so a number can be used as a string, e.g. in a template.

```php
echo new Number(value: '12.50');
// 12.50
```

**jsonSerialize**

Returns the value as string, so `json_encode()` outputs the exact amount with its decimals, e.g. `"12.50"` instead of `12.5`.

```php
echo json_encode(['amount' => new Number(value: '12.50')]);
// {"amount":"12.50"}
```

### Numbers Factory

The factory creates collections of numbers implementing the [`NumbersInterface`](#numbers), the default `Numbers`, e.g. to sum amounts.

```php
use Tobento\Service\Money\Number\NumbersFactory;
use Tobento\Service\Money\Number\NumbersFactoryInterface;

$numbersFactory = new NumbersFactory();

var_dump($numbersFactory instanceof NumbersFactoryInterface);
// bool(true)
```

All parameters, optional and set up by default. Customize them if needed:

```php
use Tobento\Service\Money\Number\NumberFactory;
use Tobento\Service\Money\Number\NumbersFactory;

$numbersFactory = new NumbersFactory(
    // Creates each number, e.g. your own number factory:
    numberFactory: new NumberFactory(),
);
```

**createNumbers**

Creates numbers from the same values as `createNumber()` of the [Number Factory](#number-factory): numbers, strings, integers, floats or `Stringable` objects.

```php
use Tobento\Service\Money\Number\NumbersFactory;
use Tobento\Service\Money\Number\NumbersInterface;

$numbers = new NumbersFactory()->createNumbers('19.90', '5.95', 12.4);

var_dump($numbers instanceof NumbersInterface);
// bool(true)

var_dump($numbers->sum()->value());
// string(5) "38.25"
```

An invalid value, e.g. `'abc'`, throws a `NumberCreateException`:

```php
use Tobento\Service\Money\Exception\NumberCreateException;
use Tobento\Service\Money\Number\NumbersFactory;

try {
    $numbers = new NumbersFactory()->createNumbers('19.90', 'abc');
} catch (NumberCreateException $e) {
    echo $e->getMessage();
    // Invalid number [abc]
}
```

Catch it only where values come from outside, e.g. an api or stored data. Values written in your own code need no try/catch: an invalid one is a mistake in the code, which the exception should reveal, so you can fix it.

**createNumbersFromArray**

Creates numbers from an array, e.g. stored amounts.

```php
use Tobento\Service\Money\Number\NumbersFactory;
use Tobento\Service\Money\Number\NumbersInterface;

$numbers = new NumbersFactory()->createNumbersFromArray(numbers: ['19.90', '5.95', '12.40']);

var_dump($numbers instanceof NumbersInterface);
// bool(true)

var_dump($numbers->sum()->value());
// string(5) "38.25"
```

The array values may be the same as for `createNumbers()`. Any other value, e.g. an array or null, throws a `NumberCreateException`, e.g. for broken stored data:

```php
use Tobento\Service\Money\Exception\NumberCreateException;
use Tobento\Service\Money\Number\NumbersFactory;

try {
    $numbers = new NumbersFactory()->createNumbersFromArray(numbers: ['19.90', null]);
} catch (NumberCreateException $e) {
    echo $e->getMessage();
    // Invalid number [null]
}
```

Catch it only where values come from outside, e.g. an api or stored data. Values written in your own code need no try/catch: an invalid one is a mistake in the code, which the exception should reveal, so you can fix it.

**numberFactory**

Returns the [number factory](#number-factory) used to create each number.

```php
use Tobento\Service\Money\Number\NumberFactory;
use Tobento\Service\Money\Number\NumberFactoryInterface;
use Tobento\Service\Money\Number\NumbersFactory;

$numbersFactory = new NumbersFactory(numberFactory: new NumberFactory());

var_dump($numbersFactory->numberFactory() instanceof NumberFactoryInterface);
// bool(true)
```

### Numbers

A collection of numbers implementing the `NumbersInterface`, e.g. to sum amounts. For prices use [Prices](#prices) and the [Price Calculator](#price-calculator).

```php
use Tobento\Service\Money\Number\Number;
use Tobento\Service\Money\Number\NumberInterface;
use Tobento\Service\Money\Number\Numbers;
use Tobento\Service\Money\Number\NumbersInterface;

$numbers = new Numbers(
    new Number(value: '19.90'),
    new Number(value: '5.95'),
);

var_dump($numbers instanceof NumbersInterface);
// bool(true)
```

**withAddedNumber**

Returns a new instance with the given numbers added.

```php
$numbers = $numbers->withAddedNumber(new Number(value: '12.40'));
```

**withoutNumber**

Returns a new instance without the given number instances.

```php
$shipping = new Number(value: '7.00');

$numbers = $numbers->withAddedNumber($shipping)->withoutNumber($shipping);
```

**filter**

Returns a new instance with the numbers for which the callback returns true.

```php
$expensiveNumbers = $numbers->filter(
    callback: fn (NumberInterface $number): bool => $number->compare(num: '10') > 0,
);
```

**map**

Returns a new instance with the numbers returned by the callback.

```php
$doubledNumbers = $numbers->map(
    callback: fn (NumberInterface $number): NumberInterface => $number->multiply(num: 2),
);
```

**sum**

Returns the sum of all numbers, zero if empty.

```php
var_dump($numbers->sum()->value());
// string(5) "38.25"
```

**min**

Returns the smallest number, null if empty.

```php
var_dump($numbers->min()?->value());
// string(4) "5.95"
```

**max**

Returns the largest number, null if empty.

```php
var_dump($numbers->max()?->value());
// string(5) "19.90"
```

**avg**

Returns the average, with 16 decimals by default or the given `scale`, null if empty.

```php
var_dump($numbers->avg(scale: 2)?->value());
// string(5) "12.75"
```

**first**

Returns the first number, null if empty.

```php
var_dump($numbers->first()?->value());
// string(5) "19.90"
```

**all**

Returns all numbers as an array, e.g. for array functions.

```php
$values = array_map(
    callback: fn (NumberInterface $number): string => $number->value(),
    array: $numbers->all(),
);
// ['19.90', '5.95', '12.40']
```

**count**

Returns the number of numbers, also by PHP's `count()`.

```php
var_dump($numbers->count());
// int(3)

var_dump(count($numbers));
// int(3)
```

**Iterating**

The numbers can be iterated with `foreach`, without `all()`.

```php
foreach ($numbers as $number) {
    echo $number->value().PHP_EOL;
}
// 19.90
// 5.95
// 12.40
```

**jsonSerialize**

Returns the numbers, so `json_encode()` outputs the exact amounts as strings, e.g. for an api.

```php
echo json_encode($numbers);
// ["19.90","5.95","12.40"]
```

## Price

A price implements the `PriceInterface`: regular and discount amounts, both net and gross, as [numbers](#number), with a [tax](#taxes) and a [currency](#currencies) key. Prices are immutable and created by the [Price Factory](#price-factory), which calculates the missing amounts.

```php
use Tobento\Service\Money\Number\Number;
use Tobento\Service\Money\Price\PriceFactory;
use Tobento\Service\Money\Price\PriceInterface;
use Tobento\Service\Money\Tax\Tax;

$price = new PriceFactory(defaultCurrencyKey: 'CHF')->createPrice(
    net: '100',
    tax: new Tax(id: 1, rate: new Number(value: '8.1'), name: 'Tax 8.1%'),
    percentage: '20', // a discount of 20%
);

var_dump($price instanceof PriceInterface);
// bool(true)
```

### Price Factory

The price factory implements the `PriceFactoryInterface`. It creates prices implementing the [`PriceInterface`](#price-interface) and calculates the missing amounts: the net from the gross or the other way round, by the tax rate, and the discount amounts from the percentage or the other discount amount.

```php
use Tobento\Service\Money\Number\Number;
use Tobento\Service\Money\Price\PriceFactory;
use Tobento\Service\Money\Tax\Tax;
use Tobento\Service\Money\Tax\Taxes;

$priceFactory = new PriceFactory(defaultCurrencyKey: 'CHF')
    ->withTaxes(taxes: new Taxes(
        new Tax(id: 1, rate: new Number(value: '8.1'), name: 'Tax 8.1%'),
        new Tax(id: 2, rate: new Number(value: '2.6'), name: 'Tax 2.6%'),
    ));
```

All parameters. Only the default currency key is required, the others are set up by default and may be customized:

```php
use Tobento\Service\Money\Currency\CurrencyConverter;
use Tobento\Service\Money\Currency\ExchangeRateFactory;
use Tobento\Service\Money\Currency\ExchangeRates;
use Tobento\Service\Money\Number\NumberFactory;
use Tobento\Service\Money\Price\PriceCalculator;
use Tobento\Service\Money\Price\PriceUnitFactory;
use Tobento\Service\Money\Tax\TaxFactory;

$priceFactory = new PriceFactory(
    // The currency of prices without a currency key, e.g. the shop currency. An empty key throws an InvalidArgumentException:
    defaultCurrencyKey: 'CHF',

    // Creates the numbers of the amounts:
    numberFactory: new NumberFactory(),

    // The taxes the tax ids of prices are resolved from, a TaxesInterface indexed by id.
    // Usually resolved once per request for the customer's location by the Tax Resolver,
    // then set by withTaxes(), so all prices of the request use the same taxes:
    taxes: new Taxes(
        new Tax(id: 1, rate: new Number(value: '8.1'), name: 'Tax 8.1%'),
        new Tax(id: 2, rate: new Number(value: '2.6'), name: 'Tax 2.6%'),
    ),

    // Calculates the missing amounts. With a currency converter, it also converts prices in other currencies:
    calculator: new PriceCalculator(
        currencyConverter: new CurrencyConverter(rates: new ExchangeRates(base: 'CHF', rates: ['EUR' => '0.96'])),
    ),

    // True if get() of the created prices returns gross amounts, false for net amounts, e.g. for business customers:
    usesGross: true,

    // The timezone date strings without offset are parsed in, null for the default timezone of PHP:
    timezone: new DateTimeZone('Europe/Zurich'),

    // Create the stored exchange rates, units and tax snapshots of createPriceFromArray():
    exchangeRateFactory: new ExchangeRateFactory(),
    priceUnitFactory: new PriceUnitFactory(),
    taxFactory: new TaxFactory(),
);
```

In an app, create the factory once, e.g. bound in the container, and inject it where prices are created. Set the taxes of the customer's location once per request, e.g. in a middleware:

```php
use Tobento\Service\Money\Tax\TaxLocation;
use Tobento\Service\Money\Tax\TaxRatesFactory;
use Tobento\Service\Money\Tax\TaxResolver;

$taxResolver = new TaxResolver(rates: new TaxRatesFactory()->createTaxRatesFromArray(rates: [
    ['class_id' => 1, 'rate' => '8.1', 'country_key' => 'CH', 'name' => 'Tax 8.1%'],
    ['class_id' => 1, 'rate' => '19', 'country_key' => 'DE', 'name' => 'Tax 19%'],
]));

// e.g. the country of the delivery address:
$customerPriceFactory = $priceFactory->withTaxes(taxes: $taxResolver->resolve(location: new TaxLocation(countryKey: 'DE')));

var_dump($customerPriceFactory->createPrice(gross: '49.90', tax: 1)->tax()->name());
// string(7) "Tax 19%"
```

**createPrice**

Creates a price implementing the [`PriceInterface`](#price-interface). The `tax` is a [tax](#taxes) or the id of a tax set by `withTaxes()`. An unknown id gives a price without tax.

```php
use Tobento\Service\Money\Price\PriceInterface;

$price = $priceFactory->createPrice(gross: '12.40', tax: 2, discountGross: '9.90');

var_dump($price instanceof PriceInterface);
// bool(true)

var_dump($price->net()->round(precision: 2)->value());
// string(5) "12.09"

var_dump($price->discountPercentage()->round(precision: 2)->value());
// string(5) "20.16"
```

All parameters, each optional:

```php
use Tobento\Service\Money\Currency\ExchangeRate;
use Tobento\Service\Money\Number\Number;
use Tobento\Service\Money\Price\PriceUnit;

$price = $priceFactory->createPrice(
    // The regular price as a number, string, int or float.
    // Give the gross or the net, the other is calculated by the tax rate:
    gross: '49.90',
    // net: '46.16',

    // The tax of the price, e.g. by the tax class of a product.
    // A tax, or the id of a tax set by withTaxes() as an int or a string.
    // Null or an unknown id gives a price without tax:
    tax: 1,

    // A discount on the regular price, e.g. for a sale. The regular price stays, e.g. to show it crossed out.
    // A number, string, int or float. Give one of the three, the others are calculated:
    percentage: '10',
    // discountGross: '44.91',
    // discountNet: '41.54',

    // A free type to group prices, e.g. 'regular', 'sale' or 'break' for a price break.
    // find() prefers a given type. The type 'fallback' is used for the fallback price:
    type: 'sale',

    // The currency of the amounts, e.g. a price set in EUR for customers paying in EUR.
    // Null for the default currency of the factory:
    currencyKey: 'CHF',

    // A price for a country or a role only, e.g. for resellers, found by the Country and Role rules.
    // Null for all:
    countryKey: 'CH',
    roleKey: 'reseller',

    // The quantity the price applies from, e.g. a price break from 10 pieces, found by the Quantity rule:
    quantity: 10,

    // The dates the price is available, e.g. a sale in December, found by the DateFromTo rule.
    // A DateTimeInterface or a string, null for no limit. A string without offset is parsed in the timezone of the factory:
    from: new DateTimeImmutable('2026-12-01 00:00:00'),
    to: '2026-12-31 23:59:59',

    // False to disable the price without deleting it:
    active: true,

    // Prefers the price over other matching prices: the highest priority wins, then the cheapest price:
    priority: 5,

    // Any data the service does not use itself, e.g. a label or the values of a custom rule:
    meta: ['label' => 'Winter sale'],

    // The rate used if the amounts were converted from another currency, e.g. kept in a stored order:
    exchangeRate: new ExchangeRate(from: 'EUR', to: 'CHF', rate: new Number(value: '0.93')),

    // Shows the price per unit, e.g. a pack of 250 g shown per 100 g. For display only:
    unit: new PriceUnit(size: new Number(value: '250'), per: new Number(value: '100'), label: 'g'),
);

var_dump($price->net()->round(precision: 2)->value());
// string(5) "46.16"

var_dump($price->discountGross()->value());
// string(5) "44.91"
```

An invalid value, e.g. an invalid amount or date, throws a `PriceCreateException`:

```php
use Tobento\Service\Money\Exception\PriceCreateException;

try {
    $price = $priceFactory->createPrice(gross: 'abc');
} catch (PriceCreateException $e) {
    echo $e->getMessage();
    // Invalid number [abc]
}
```

Catch it only where values come from outside, e.g. an api or stored data. Values written in your own code need no try/catch: an invalid one is a mistake in the code, which the exception should reveal, so you can fix it.

**createPriceFromArray**

Creates a price implementing the [`PriceInterface`](#price-interface) from an array, e.g. stored product prices or an order.

```php
use Tobento\Service\Money\Price\PriceInterface;

$price = $priceFactory->createPriceFromArray(price: ['gross' => '49.90', 'tax_id' => 1]);

var_dump($price instanceof PriceInterface);
// bool(true)

var_dump($price->tax()->name());
// string(8) "Tax 8.1%"
```

Store a price by `toArray()` and restore it by this method, e.g. for an order. The tax is restored from its snapshot, as shown in [Stored Prices](#stored-prices):

```php
$price = $priceFactory->createPrice(gross: '49.90', tax: 1, percentage: '10');

$storedPrice = $price->toArray();

$restoredPrice = $priceFactory->createPriceFromArray(price: $storedPrice);

var_dump($restoredPrice->discountGross()->value());
// string(5) "44.91"
```

All keys, each optional. Missing, `null` or an empty string is not set:

```php
$price = $priceFactory->createPriceFromArray(price: [
    // The regular price as a number, string, int or float.
    // Give the gross or the net, the other is calculated by the tax rate:
    'gross' => '49.90',
    // 'net' => '46.16',

    // The id of a tax set by withTaxes(), an int or a string. Store it with product prices,
    // so a changed rate applies. Missing or an unknown id gives a price without tax:
    'tax_id' => 1,

    // A snapshot of the tax, written by toArray(). It wins over the 'tax_id',
    // so a stored order keeps its rate, e.g. 7.7% after the rate changed to 8.1%:
    'tax' => ['id' => 1, 'rate' => '7.7', 'name' => 'Tax 7.7%'],

    // A discount on the regular price, e.g. for a sale. Give one of the three, the others are calculated:
    'percentage' => '10',
    // 'discount_gross' => '44.91',
    // 'discount_net' => '41.54',

    // A free type to group prices, e.g. 'regular', 'sale' or 'break' for a price break:
    'type' => 'sale',

    // The currency of the amounts, the default currency of the factory if missing:
    'currency_key' => 'CHF',

    // A price for a country or a role only, e.g. for resellers. Missing for all:
    'country_key' => 'CH',
    'role_key' => 'reseller',

    // The quantity the price applies from, an int or a numeric string:
    'quantity' => '10',

    // The dates the price is available, a string or a DateTimeInterface.
    // A string without offset is parsed in the timezone of the factory:
    'from' => '2026-12-01',
    'to' => '2026-12-31 23:59:59',

    // A bool, or 1, 0, '1' or '0' as stored in a database:
    'active' => '1',

    // Prefers the price over other matching prices, an int or a numeric string:
    'priority' => 5,

    // Any data the service does not use itself:
    'meta' => ['label' => 'Winter sale'],

    // The rate used if the amounts were converted from another currency, as written by toArray():
    'exchange_rate' => ['from' => 'EUR', 'to' => 'CHF', 'rate' => '0.93', 'date' => '2026-12-01T08:00:00+01:00'],

    // Shows the price per unit, as written by toArray():
    'unit' => ['size' => '250', 'per' => '100', 'label' => 'g'],
]);

var_dump($price->tax()->name());
// string(8) "Tax 7.7%"

var_dump($price->net()->round(precision: 2)->value());
// string(5) "46.33"
```

An invalid value or a value of a wrong type, e.g. `'active' => 'yes'` or `'currency_key' => 5`, throws a `PriceCreateException`, so broken stored data does not silently become another price:

```php
use Tobento\Service\Money\Exception\PriceCreateException;

try {
    $price = $priceFactory->createPriceFromArray(price: ['gross' => '49.90', 'active' => 'yes']);
} catch (PriceCreateException $e) {
    echo $e->getMessage();
    // Invalid boolean value for [active]
}
```

Catch it only where values come from outside, e.g. an api or stored data. Values written in your own code need no try/catch: an invalid one is a mistake in the code, which the exception should reveal, so you can fix it.

**withTaxes** and **taxes**

The [taxes](#taxes) tax ids are resolved from, a `TaxesInterface`, e.g. the taxes of the customer's location by the [Tax Resolver](#tax-resolver). `withTaxes()` replaces all taxes. A tax id is an int or a string.

```php
use Tobento\Service\Money\Tax\TaxesInterface;

$reducedPriceFactory = $priceFactory->withTaxes(taxes: new Taxes(
    new Tax(id: 1, rate: new Number(value: '8.1'), name: 'Tax 8.1%'),
    new Tax(id: 'reduced', rate: new Number(value: '2.6'), name: 'Tax 2.6%'),
));

var_dump($reducedPriceFactory->taxes() instanceof TaxesInterface);
// bool(true)

var_dump($reducedPriceFactory->taxes()->get(id: 'reduced')?->name());
// string(8) "Tax 2.6%"

var_dump($reducedPriceFactory->createPrice(gross: '12.40', tax: 'reduced')->tax()->name());
// string(8) "Tax 2.6%"
```

**withUsesGross** and **usesGross**

Whether the created prices return gross or net amounts by `get()`, e.g. net for business customers.

```php
$netPriceFactory = $priceFactory->withUsesGross(usesGross: false);

var_dump($netPriceFactory->createPrice(gross: '108.10', tax: 1)->get()->value());
// string(3) "100"
```

**withDefaultCurrencyKey** and **defaultCurrencyKey**

The [currency](#currencies) of created prices without a currency key. An empty key throws an `InvalidArgumentException`.

```php
var_dump($priceFactory->withDefaultCurrencyKey(currencyKey: 'EUR')->createPrice(gross: '45.00')->currencyKey());
// string(3) "EUR"
```

**withTimezone** and **timezone**

The timezone date strings without offset are parsed in, the default timezone of PHP by default.

```php
$zurichPriceFactory = $priceFactory->withTimezone(timezone: new DateTimeZone('Europe/Zurich'));

var_dump($zurichPriceFactory->timezone()->getName());
// string(13) "Europe/Zurich"
```

**withCalculator** and **calculator**

The [Price Calculator](#price-calculator) used for the amounts, e.g. one with a currency converter for [prices in other currencies](#prices-in-other-currencies).

```php
use Tobento\Service\Money\Price\PriceCalculator;
use Tobento\Service\Money\Price\PriceCalculatorInterface;

$priceFactory = $priceFactory->withCalculator(calculator: new PriceCalculator());

var_dump($priceFactory->calculator() instanceof PriceCalculatorInterface);
// bool(true)
```

### Price Interface

The examples below use this price: CHF 100.00 net, 8.1% tax and a discount of 20%.

```php
use Tobento\Service\Money\Number\Number;
use Tobento\Service\Money\Price\PriceFactory;
use Tobento\Service\Money\Price\PriceInterface;
use Tobento\Service\Money\Tax\Tax;

$price = new PriceFactory(defaultCurrencyKey: 'CHF')->createPrice(
    net: '100',
    tax: new Tax(id: 1, rate: new Number(value: '8.1'), name: 'Tax 8.1%'),
    percentage: '20',
);

var_dump($price instanceof PriceInterface);
// bool(true)
```

**gross**

Returns the regular gross amount.

```php
var_dump($price->gross()->value());
// string(5) "108.1"
```

**net**

Returns the regular net amount.

```php
var_dump($price->net()->value());
// string(3) "100"
```

**get**

Returns the effective amount: the discount amount if any, otherwise the regular one, gross or net by `usesGross()`. Use it for the price to charge.

```php
var_dump($price->get()->round(precision: 2)->value());
// string(5) "86.48"
```

**regular**

Returns the regular amount, gross or net by `usesGross()`, e.g. for the old price next to a discount.

```php
var_dump($price->regular()->value());
// string(5) "108.1"
```

**usesGross** and **withUsesGross**

Whether `get()`, `regular()` and `savings()` return gross amounts, the default, or net amounts, e.g. for business customers.

```php
var_dump($price->usesGross());
// bool(true)

$netPrice = $price->withUsesGross(usesGross: false);

var_dump($netPrice->get()->round(precision: 2)->value());
// string(5) "80.00"
```

**hasDiscount**

Returns true if the price has a discount.

```php
var_dump($price->hasDiscount());
// bool(true)
```

**discountGross**

Returns the discount gross amount, the regular gross amount if no discount.

```php
var_dump($price->discountGross()->round(precision: 2)->value());
// string(5) "86.48"
```

**discountNet**

Returns the discount net amount, the regular net amount if no discount.

```php
var_dump($price->discountNet()->round(precision: 2)->value());
// string(5) "80.00"
```

**percentage**

Returns the percentage the discount was created with, null if the discount amounts were given directly or changed by a [calculation](#price-calculator). A stored price keeps the percentage, so the discount follows a changed regular price.

```php
var_dump($price->percentage()?->value());
// string(2) "20"
```

**discountPercentage**

Returns the discount in percent, also for discounts given as amounts. Zero if no discount.

```php
var_dump($price->discountPercentage()->round(precision: 2)->value());
// string(5) "20.00"
```

**savings**

Returns the regular amount minus the effective amount, e.g. "You save CHF 21.62".

```php
var_dump($price->savings()->round(precision: 2)->value());
// string(5) "21.62"
```

**withoutDiscount**

Returns a new price without the discount.

```php
var_dump($price->withoutDiscount()->get()->value());
// string(5) "108.1"
```

**tax**

Returns the [tax](#taxes), a `NullTax` if none.

```php
use Tobento\Service\Money\Tax\TaxInterface;

var_dump($price->tax() instanceof TaxInterface);
// bool(true)

var_dump($price->tax()->name());
// string(8) "Tax 8.1%"
```

**hasTax**

Returns true if the price has a tax. A 0% tax is a tax, only a `NullTax` is none.

```php
var_dump($price->hasTax());
// bool(true)
```

**taxAmount**

Returns the tax amount of the effective price.

```php
var_dump($price->taxAmount()->round(precision: 2)->value());
// string(4) "6.48"
```

**regularTaxAmount**

Returns the tax amount of the regular price.

```php
var_dump($price->regularTaxAmount()->round(precision: 2)->value());
// string(4) "8.10"
```

**currencyKey**

Returns the key of the [currency](#currencies) the amounts are in.

```php
var_dump($price->currencyKey());
// string(3) "CHF"
```

**exchangeRate** and **withExchangeRate**

The [exchange rate](#exchange-rate-interface) the amounts were converted with, null if not converted. `withExchangeRate()` only records the rate, it does not convert the amounts. To convert a price, use `convert()` of the [Price Calculator](#price-calculator). The rate must convert to the currency of the price, otherwise an `InvalidArgumentException` is thrown.

```php
use Tobento\Service\Money\Currency\ExchangeRate;
use Tobento\Service\Money\Currency\ExchangeRateInterface;

var_dump($price->exchangeRate());
// NULL

$convertedPrice = $price->withExchangeRate(
    exchangeRate: new ExchangeRate(from: 'EUR', to: 'CHF', rate: new Number(value: '1.05')),
);

var_dump($convertedPrice->exchangeRate() instanceof ExchangeRateInterface);
// bool(true)

var_dump($convertedPrice->exchangeRate()?->from());
// string(3) "EUR"
```

**type** and **withType**

The type of the price, `'regular'` by default, e.g. `'sale'` or `'break'` to [find prices](#prices-interface) by type.

```php
var_dump($price->withType(type: 'sale')->type());
// string(4) "sale"
```

**quantity** and **withQuantity**

The quantity the price applies from, `1` by default, e.g. `10` for a price break.

```php
var_dump($price->withQuantity(quantity: 10)->quantity());
// int(10)
```

**countryKey** and **withCountryKey**

The country the price is for, null for all countries.

```php
var_dump($price->withCountryKey(countryKey: 'CH')->countryKey());
// string(2) "CH"
```

**roleKey** and **withRoleKey**

The role the price is for, null for all roles, e.g. `'reseller'`.

```php
var_dump($price->withRoleKey(roleKey: 'reseller')->roleKey());
// string(8) "reseller"
```

**from** and **withFrom**

The date the price is available from, null if not limited.

```php
$availablePrice = $price->withFrom(from: new DateTimeImmutable('2026-12-01'));

var_dump($availablePrice->from() instanceof DateTimeImmutable);
// bool(true)

var_dump($availablePrice->from()?->format('Y-m-d'));
// string(10) "2026-12-01"
```

**to** and **withTo**

The date the price is available to, null if not limited.

```php
$limitedPrice = $price->withTo(to: new DateTimeImmutable('2026-12-24 23:59:59'));

var_dump($limitedPrice->to() instanceof DateTimeImmutable);
// bool(true)

var_dump($limitedPrice->to()?->format('Y-m-d'));
// string(10) "2026-12-24"
```

**active** and **withActive**

Inactive prices are not found by the [rules](#rules), e.g. to disable a price without deleting it.

```php
var_dump($price->withActive(active: false)->active());
// bool(false)
```

**priority** and **withPriority**

A higher priority wins when [finding prices](#priorities).

```php
var_dump($price->withPriority(priority: 10)->priority());
// int(10)
```

The type, quantity, country, role, dates, active and priority are used by the [rules](#rules) of [Prices](#prices).

**unit** and **withUnit**

The [unit](#price-unit) of a unit price, otherwise null. `withUnit()` only labels what the amounts are per, it does not recalculate them. Use `unitPrice()` of the [Price Calculator](#price-calculator) to calculate a unit price.

```php
use Tobento\Service\Money\Price\PriceUnitFactory;
use Tobento\Service\Money\Price\PriceUnitInterface;

var_dump($price->unit());
// NULL

$labeledPrice = $price->withUnit(unit: new PriceUnitFactory()->createPriceUnit(size: '250', per: '100', label: 'g'));

var_dump($labeledPrice->unit() instanceof PriceUnitInterface);
// bool(true)

var_dump($labeledPrice->unit()?->label());
// string(1) "g"
```

**meta**, **metaValue** and **withMeta**

Any data the service does not use itself, e.g. a label or the values of a [custom rule](#rules).

```php
$notedPrice = $price->withMeta(meta: ['note' => 'Christmas']);

var_dump($notedPrice->metaValue(key: 'note', default: ''));
// string(9) "Christmas"

var_dump($notedPrice->meta());
// array(1) { ["note"]=> string(9) "Christmas" }
```

**toArray** and **jsonSerialize**

Returns the price as an array with a snapshot of its tax, e.g. to store it with an order. Restore it by `createPriceFromArray()` of the [Price Factory](#price-factory). Why the snapshot matters is shown in [Stored Prices](#stored-prices). `json_encode()` outputs the same array.

```php
$storedPrice = $price->toArray();

var_dump($storedPrice['tax']);
// array(3) { ["id"]=> int(1) ["rate"]=> string(3) "8.1" ["name"]=> string(8) "Tax 8.1%" }
```

### Price Unit

A unit implements the `PriceUnitInterface` and shows a price per unit, e.g. per 100 g. It is product data: the size of the product, the size to show the price per and a label. The `PriceUnitFactory` creates it, the [Price Calculator](#price-calculator) calculates the unit price and the [Price Formatter](#price-formatter) shows it.

```php
use Tobento\Service\Money\Price\PriceCalculator;
use Tobento\Service\Money\Price\PriceFactory;
use Tobento\Service\Money\Price\PriceUnitFactory;
use Tobento\Service\Money\Price\PriceUnitFactoryInterface;
use Tobento\Service\Money\Price\PriceUnitInterface;

$priceUnitFactory = new PriceUnitFactory();

var_dump($priceUnitFactory instanceof PriceUnitFactoryInterface);
// bool(true)

// a pack of 250 g, shown per 100 g:
$unit = $priceUnitFactory->createPriceUnit(size: '250', per: '100', label: 'g');

var_dump($unit instanceof PriceUnitInterface);
// bool(true)

$price = new PriceFactory(defaultCurrencyKey: 'CHF')->createPrice(gross: '12.40');
$unitPrice = new PriceCalculator()->unitPrice(price: $price, unit: $unit);

var_dump($unitPrice->gross()->round(precision: 2)->value());
// string(4) "4.96"
```

All parameters, optional and set up by default. Customize them if needed:

```php
use Tobento\Service\Money\Number\NumberFactory;
use Tobento\Service\Money\Price\PriceUnitFactory;

$priceUnitFactory = new PriceUnitFactory(
    // Creates the numbers, e.g. your own number factory:
    numberFactory: new NumberFactory(),
);
```

The unit price is for display only. Charge the price, not the unit price.

**createPriceUnit**

Creates a unit implementing the `PriceUnitInterface`. All parameters:

```php
use Tobento\Service\Money\Price\PriceUnitInterface;

$unit = $priceUnitFactory->createPriceUnit(
    // How much of the unit is in one product, e.g. a pack of 250 g.
    // A number, string or int greater than zero:
    size: '250',

    // Per how much the price is shown, e.g. per 100 g. 1 by default:
    per: '100',

    // The label of the unit, a text or a key the app translates:
    label: 'g',
);

var_dump($unit instanceof PriceUnitInterface);
// bool(true)
```

A size or per of zero or less throws a `PriceUnitCreateException`:

```php
use Tobento\Service\Money\Exception\PriceUnitCreateException;

try {
    $unit = $priceUnitFactory->createPriceUnit(size: '0');
} catch (PriceUnitCreateException $e) {
    echo $e->getMessage();
    // Price unit size [0] must be greater than zero
}
```

Catch it only where values come from outside, e.g. an api or stored data. Values written in your own code need no try/catch: an invalid one is a mistake in the code, which the exception should reveal, so you can fix it.

**createPriceUnitFromArray**

Creates a unit from an array, e.g. stored with a product or written by `toArray()`. The keys are the same as the parameters of `createPriceUnit()`. `per` defaults to 1, `label` to an empty string.

```php
use Tobento\Service\Money\Price\PriceUnitInterface;

$unit = $priceUnitFactory->createPriceUnitFromArray(unit: ['size' => '250', 'per' => '100', 'label' => 'g']);

var_dump($unit instanceof PriceUnitInterface);
// bool(true)

var_dump($unit->per()->value());
// string(3) "100"
```

An invalid value, e.g. a missing size, throws a `PriceUnitCreateException`:

```php
use Tobento\Service\Money\Exception\PriceUnitCreateException;

try {
    $unit = $priceUnitFactory->createPriceUnitFromArray(unit: ['per' => '100']);
} catch (PriceUnitCreateException $e) {
    echo $e->getMessage();
    // Invalid number [null]
}
```

Catch it only where values come from outside, e.g. an api or stored data. Values written in your own code need no try/catch: an invalid one is a mistake in the code, which the exception should reveal, so you can fix it.

**size**

Returns how much of the unit is in one product, e.g. 250 (g).

```php
var_dump($unit->size()->value());
// string(3) "250"
```

**per**

Returns per how much the price is shown, e.g. 100 (per 100 g).

```php
var_dump($unit->per()->value());
// string(3) "100"
```

**label**

Returns the label of the unit, e.g. `'g'`, a text or a key the app translates.

```php
var_dump($unit->label());
// string(1) "g"
```

**equals**

Returns true if both units are the same, e.g. to add up unit prices of the same unit only.

```php
var_dump($unit->equals(unit: $unitPrice->unit()));
// bool(true)
```

**toArray** and **jsonSerialize**

Returns the unit as an array, stored with a unit price by its `toArray()`. `json_encode()` outputs the same array.

```php
var_dump($unit->toArray());
// array(3) { ["size"]=> string(3) "250" ["per"]=> string(3) "100" ["label"]=> string(1) "g" }

echo json_encode($unit);
// {"size":"250","per":"100","label":"g"}
```

### Line Prices

Line prices implement the `LinePricesInterface`: prices that add up, e.g. the totals of the lines of a cart or the line prices of a [split price](#split-price). They are keyed like given, e.g. by line key. Unlike [prices](#prices), they are no alternatives to pick one of. The default implementation `LinePrices` is immutable. Prices in different currencies throw a `CurrencyMismatchException`.

```php
use Tobento\Service\Money\Number\Number;
use Tobento\Service\Money\Price\LinePrices;
use Tobento\Service\Money\Price\LinePricesInterface;
use Tobento\Service\Money\Price\PriceFactory;
use Tobento\Service\Money\Tax\Tax;
use Tobento\Service\Money\Tax\Taxes;

$priceFactory = new PriceFactory(defaultCurrencyKey: 'CHF')
    ->withTaxes(taxes: new Taxes(
        new Tax(id: 1, rate: new Number(value: '8.1'), name: 'Tax 8.1%'),
        new Tax(id: 2, rate: new Number(value: '2.6'), name: 'Tax 2.6%'),
    ));

$linePrices = new LinePrices(prices: [
    'shirt' => $priceFactory->createPrice(gross: '89.80', tax: 1),
    'tea' => $priceFactory->createPrice(gross: '37.20', tax: 2),
]);

var_dump($linePrices instanceof LinePricesInterface);
// bool(true)
```

**has** and **get**

Returns whether a price with the key exists, and the [price](#price-interface) by its key, null if none.

```php
use Tobento\Service\Money\Price\PriceInterface;

var_dump($linePrices->has(key: 'tea'));
// bool(true)

$teaPrice = $linePrices->get(key: 'tea');

var_dump($teaPrice instanceof PriceInterface);
// bool(true)

var_dump($teaPrice->gross()->value());
// string(5) "37.20"

var_dump($linePrices->get(key: 'coffee'));
// NULL
```

**withAdded**

Returns a new instance with the prices of the specified line prices added after the prices, e.g. the totals after the item totals. The keys of the prices are kept, the added prices get the next int keys. So prices with the same key never replace each other.

```php
$allLinePrices = $linePrices->withAdded(new LinePrices(prices: [
    'shipping' => $priceFactory->createPrice(gross: '8.50', tax: 1),
]));

var_dump($allLinePrices instanceof LinePricesInterface);
// bool(true)

var_dump(array_keys($allLinePrices->all()));
// array(3) { [0]=> string(5) "shirt" [1]=> string(3) "tea" [2]=> int(0) }
```

**all**

Returns all prices keyed like given, e.g. to work with the array. To add them up, pass them to `sum()` of the [Price Calculator](#price-calculator).

```php
var_dump(array_keys($linePrices->all()));
// array(2) { [0]=> string(5) "shirt" [1]=> string(3) "tea" }

$totalPrice = $priceFactory->calculator()->sum($linePrices);

var_dump($totalPrice->gross()->value());
// string(6) "127.00"
```

**count**

Returns the number of prices, also by `count()`.

```php
var_dump($linePrices->count());
// int(2)

var_dump(count($linePrices));
// int(2)
```

**Iterating**

```php
foreach ($linePrices as $key => $linePrice) {
    echo $key.': '.$linePrice->gross().PHP_EOL;
}
// shirt: 89.80
// tea: 37.20
```

**toArray** and **jsonSerialize**

Return the prices as arrays keyed like given, e.g. to store them.

```php
$storedPrices = $linePrices->toArray();

var_dump($storedPrices['tea']['gross']);
// string(5) "37.20"
```

### Split Price

A split price implements the `SplitPriceInterface`: a price with its [line prices](#line-prices), e.g. a fee split over the lines being paid, each with the tax of its line. The price is for display. With different taxes it has a [MixedTax](#mixed-tax), so it cannot be broken down by tax. The line prices are for the [tax breakdown](#tax-breakdown). The default implementation `SplitPrice` is immutable. Its line prices are usually created by `split()` of the [Price Calculator](#price-calculator) and its price by `sum()`.

```php
use Tobento\Service\Money\Currency\CurrencyFactory;
use Tobento\Service\Money\Price\SplitPrice;
use Tobento\Service\Money\Price\SplitPriceInterface;

$calculator = $priceFactory->calculator();
$chf = new CurrencyFactory()->createCurrency(key: 'CHF', decimals: 2, roundingGross: '0.05');

// a fee of CHF 3.00 split over the line prices from above:
$feeLinePrices = $calculator->split(amount: '3.00', prices: $linePrices, currency: $chf, type: 'payment');

$splitPrice = new SplitPrice(
    // The price, the sum of the line prices:
    price: $calculator->sum($feeLinePrices),

    // The line prices, the price itself if not split:
    linePrices: $feeLinePrices,
);

var_dump($splitPrice instanceof SplitPriceInterface);
// bool(true)
```

No line prices, or one in another currency than the price, throw an `InvalidArgumentException`.

```php
use Tobento\Service\Money\Exception\InvalidArgumentException;
use Tobento\Service\Money\Price\LinePrices;

try {
    new SplitPrice(price: $splitPrice->price(), linePrices: new LinePrices());
} catch (InvalidArgumentException $e) {
    echo $e->getMessage();
    // A split price needs at least one line price
}
```

Catch it only where values come from outside, e.g. an api or stored data. Values written in your own code need no try/catch: an invalid one is a mistake in the code, which the exception should reveal, so you can fix it.

**price**

Returns the [price](#price-interface), the sum of the line prices, e.g. to show the fee.

```php
use Tobento\Service\Money\Price\PriceInterface;

$feePrice = $splitPrice->price();

var_dump($feePrice instanceof PriceInterface);
// bool(true)

var_dump($feePrice->gross()->value());
// string(4) "3.00"
```

**linePrices**

Returns the [line prices](#line-prices), e.g. for the [tax breakdown](#tax-breakdown).

```php
use Tobento\Service\Money\Price\LinePricesInterface;

$feeLinePrices = $splitPrice->linePrices();

var_dump($feeLinePrices instanceof LinePricesInterface);
// bool(true)

var_dump($feeLinePrices->get(key: 'shirt')?->gross()->value());
// string(4) "2.12"

$taxBreakdown = $calculator->taxBreakdown(prices: $feeLinePrices, currency: $chf);

var_dump($taxBreakdown->count());
// int(2)
```

**toArray** and **jsonSerialize**

Return the price and its line prices as arrays, e.g. to store them.

```php
$storedPrice = $splitPrice->toArray();

var_dump(array_keys($storedPrice));
// array(2) { [0]=> string(5) "price" [1]=> string(11) "line_prices" }
```

### Stored Prices

`toArray()` returns the price with a snapshot of its [tax](#taxes), and of the [exchange rate](#exchange-rate-interface) and [unit](#price-unit) if set. `createPriceFromArray()` of the [Price Factory](#price-factory) uses the snapshot instead of the current taxes. So a stored order keeps its tax rate after a change of the rate.

```php
use Tobento\Service\Money\Number\Number;
use Tobento\Service\Money\Price\PriceFactory;
use Tobento\Service\Money\Tax\Tax;
use Tobento\Service\Money\Tax\Taxes;

$priceFactory = new PriceFactory(defaultCurrencyKey: 'CHF')
    ->withTaxes(taxes: new Taxes(new Tax(id: 1, rate: new Number(value: '8.1'), name: 'Tax 8.1%')));

$storedPrice = $priceFactory->createPriceFromArray(price: ['gross' => '49.90', 'tax_id' => 1])->toArray();
// ['type' => 'regular', 'net' => '46.1609620721554117', 'gross' => '49.90', 'tax_id' => 1,
//  'tax' => ['id' => 1, 'rate' => '8.1', 'name' => 'Tax 8.1%'], 'currency_key' => 'CHF', ...]

// later the rate is 8.5%:
$laterPriceFactory = $priceFactory->withTaxes(taxes: new Taxes(new Tax(id: 1, rate: new Number(value: '8.5'), name: 'Tax 8.5%')));

var_dump($laterPriceFactory->createPriceFromArray(price: $storedPrice)->tax()->name());
// string(8) "Tax 8.1%"

var_dump($laterPriceFactory->createPriceFromArray(price: ['gross' => '49.90', 'tax_id' => 1])->tax()->name());
// string(8) "Tax 8.5%"
```

All array keys are listed at `createPriceFromArray()` of the [Price Factory](#price-factory).

## Price Calculator

The calculator implements the `PriceCalculatorInterface`. It is stateless: the price methods return a new [price](#price-interface) implementing the `PriceInterface`, the given prices stay unchanged. Prices in different currencies throw a `CurrencyMismatchException`, a mistake in the code.

The [Price Factory](#price-factory) holds the calculator with your settings, e.g. the currency converter. Use the same instance, e.g. by `$priceFactory->calculator()`, so all prices are calculated alike.

The examples below use this setup:

```php
use Tobento\Service\Money\Currency\CurrencyFactory;
use Tobento\Service\Money\Number\Number;
use Tobento\Service\Money\Price\PriceCalculator;
use Tobento\Service\Money\Price\PriceCalculatorInterface;
use Tobento\Service\Money\Price\PriceFactory;
use Tobento\Service\Money\Tax\Tax;
use Tobento\Service\Money\Tax\Taxes;

$calculator = new PriceCalculator();

var_dump($calculator instanceof PriceCalculatorInterface);
// bool(true)

$priceFactory = new PriceFactory(defaultCurrencyKey: 'CHF')
    ->withTaxes(taxes: new Taxes(
        new Tax(id: 1, rate: new Number(value: '8.1'), name: 'Tax 8.1%'),
        new Tax(id: 2, rate: new Number(value: '2.6'), name: 'Tax 2.6%'),
    ));

// Swiss francs, gross amounts rounded to 0.05:
$chf = new CurrencyFactory()->createCurrency(key: 'CHF', decimals: 2, roundingGross: '0.05');
```

All parameters, optional and set up by default. Customize them if needed:

```php
use Tobento\Service\Money\Number\NumberFactory;
use Tobento\Service\Money\Price\PriceCalculator;
use Tobento\Service\Money\Tax\Breakdown\LineTaxBreakdownStrategy;

$calculator = new PriceCalculator(
    // Converts prices to other currencies by the exchange rates, null for none:
    currencyConverter: null,

    // Creates the numbers:
    numberFactory: new NumberFactory(),

    // How the tax breakdown rounds: LineTaxBreakdownStrategy, GrossTaxBreakdownStrategy or NetTaxBreakdownStrategy:
    taxBreakdownStrategy: new LineTaxBreakdownStrategy(),
);
```

The strategies are explained in [Tax Breakdown Strategies](#tax-breakdown-strategies).

**grossFromNet** and **netFromGross**

Return the gross amount from a net amount or the other way round, by the tax rate. The price factory uses them to calculate the missing amount.

```php
$tax = new Tax(id: 1, rate: new Number(value: '8.1'));

var_dump($calculator->grossFromNet(net: new Number(value: '100'), tax: $tax)->value());
// string(5) "108.1"

var_dump($calculator->netFromGross(gross: new Number(value: '108.1'), tax: $tax)->value());
// string(3) "100"
```

A [MixedTax](#mixed-tax) has no single rate and throws an `InvalidArgumentException`.

**reduceByPercentage**

Returns the amount reduced by the percentage.

```php
var_dump($calculator->reduceByPercentage(amount: new Number(value: '49.90'), percentage: new Number(value: '10'))->value());
// string(5) "44.91"
```

**discount**

Returns the price with a discount in percent of the regular amounts, e.g. for a sale. It replaces an existing discount, a zero percentage removes it.

```php
use Tobento\Service\Money\Price\PriceInterface;

$salePrice = $calculator->discount(price: $priceFactory->createPrice(gross: '49.90', tax: 1), percentage: '10');

var_dump($salePrice instanceof PriceInterface);
// bool(true)

var_dump($salePrice->get()->value());
// string(5) "44.91"
```

**recalculate**

Returns the price with another tax. By default it keeps the gross amounts and recalculates the net amounts, e.g. a shop price including tax that stays the same for all countries. `keepGross: false` keeps the net amounts instead, e.g. for business prices.

```php
$price = $priceFactory->createPrice(gross: '49.90', tax: 1);
$reducedTax = new Tax(id: 2, rate: new Number(value: '2.6'), name: 'Tax 2.6%');

var_dump($calculator->recalculate(price: $price, tax: $reducedTax)->net()->round(precision: 2)->value());
// string(5) "48.64"

var_dump($calculator->recalculate(price: $price, tax: $reducedTax, keepGross: false)->gross()->round(precision: 2)->value());
// string(5) "47.36"
```

A [MixedTax](#mixed-tax) has no single rate and throws an `InvalidArgumentException`.

**multiply**

Returns the price multiplied, e.g. by the quantity for a line price.

```php
$linePrice = $calculator->multiply(price: $priceFactory->createPrice(gross: '19.90', tax: 1), quantity: 3);

var_dump($linePrice->gross()->value());
// string(5) "59.70"
```

**add** and **subtract**

Return the price with the amounts of the other price added or subtracted, e.g. a shipping fee added to a line. The other fields are taken from the first price. Different taxes give a [MixedTax](#mixed-tax).

```php
$shirtPrice = $priceFactory->createPrice(gross: '49.90', tax: 1);
$shippingPrice = $priceFactory->createPrice(gross: '7.00', tax: 1);

var_dump($calculator->add(price: $shirtPrice, other: $shippingPrice)->gross()->value());
// string(5) "56.90"

var_dump($calculator->subtract(price: $shirtPrice, other: $shippingPrice)->gross()->value());
// string(5) "42.90"
```

**sum**

Returns all prices added, e.g. for a cart total. [Line prices](#line-prices) are added by their prices. The tax is kept if all prices have the same tax, otherwise it is a [MixedTax](#mixed-tax). No prices throw an `InvalidArgumentException`.

```php
$totalPrice = $calculator->sum(
    $priceFactory->createPrice(gross: '49.90', tax: 1),
    $priceFactory->createPrice(gross: '12.40', tax: 2),
);

var_dump($totalPrice->gross()->value());
// string(5) "62.30"
```

Pass line prices as they are, not spread, as their keys may be mixed, e.g. item keys:

```php
use Tobento\Service\Money\Price\LinePrices;

$totalPrice = $calculator->sum(
    new LinePrices(prices: [
        'shirt' => $priceFactory->createPrice(gross: '89.80', tax: 1),
        'tea' => $priceFactory->createPrice(gross: '37.20', tax: 2),
    ]),
    $priceFactory->createPrice(gross: '8.50', tax: 1),
);

var_dump($totalPrice->gross()->value());
// string(6) "135.50"
```

**round**

Returns the price rounded by the [currency](#currencies): net amounts by its net rounding step, gross amounts by its gross rounding step, both to its decimals. Round the unit prices before multiplying them, so a line is always the shown unit price times the quantity.

```php
$roundedPrice = $calculator->round(price: $priceFactory->createPrice(gross: '19.98'), currency: $chf);

var_dump($roundedPrice->gross()->value());
// string(5) "20.00"
```

**roundingDifference**

Returns the difference to the rounded effective amount as a price of the type `'rounding'` without tax, e.g. the cash rounding of a total. Adding it to the total gives the rounded total.

```php
$totalPrice = $priceFactory->createPrice(gross: '108.13');

$roundingPrice = $calculator->roundingDifference(price: $totalPrice, currency: $chf);

var_dump($roundingPrice->get()->value());
// string(4) "0.02"
```

**allocate**

Returns an amount split across the prices in proportion to their effective amounts, e.g. a voucher on the cart lines. You get one price per line, with the tax of its line and keyed like the given prices. The shares add up exactly to the amount, the leftover cents are spread one by one across the lines.

```php
$linePrices = [
    'shirt' => $priceFactory->createPrice(gross: '89.80', tax: 1),
    'tea' => $priceFactory->createPrice(gross: '37.20', tax: 2),
];

$discountPrices = $calculator->allocate(
    // The amount to split, e.g. a voucher of CHF 20.00:
    amount: '-20.00',

    // The line prices, the shares are keyed like them:
    prices: $linePrices,

    // True to split the amount as gross by the gross amounts, false as net by the net amounts:
    gross: true,

    // Rounds the shares to the decimals of the currency, null for unrounded shares:
    currency: $chf,

    // Each share a multiple of the step, e.g. for cash rounding. The amount must be a multiple of it:
    step: '0.05',

    // The type of the returned prices:
    type: 'discount',
);

var_dump($discountPrices['shirt']->get()->value(), $discountPrices['tea']->get()->value());
// string(6) "-14.15"
// string(5) "-5.85"
```

No prices, prices with a total of zero or an amount that is no multiple of the step throw an `InvalidArgumentException`. Use the [tax breakdown](#tax-breakdown) on the shares to get them per tax. To get the shares as [line prices](#line-prices), use `split()`.

**split**

Returns an amount split across the prices like `allocate()`, as [line prices](#line-prices) keyed like the given prices, e.g. a fee following the taxes of the lines. It has the same parameters, and the prices may also be line prices. Use it with a [split price](#split-price) to keep the sum and its line prices together.

```php
use Tobento\Service\Money\Price\LinePrices;
use Tobento\Service\Money\Price\LinePricesInterface;

$feeLinePrices = $calculator->split(
    amount: '3.00',
    prices: new LinePrices(prices: [
        'shirt' => $priceFactory->createPrice(gross: '89.80', tax: 1),
        'tea' => $priceFactory->createPrice(gross: '37.20', tax: 2),
    ]),
    currency: $chf,
    type: 'payment',
);

var_dump($feeLinePrices instanceof LinePricesInterface);
// bool(true)

var_dump($feeLinePrices->get(key: 'shirt')?->get()->value(), $feeLinePrices->get(key: 'tea')?->get()->value());
// string(4) "2.12"
// string(4) "0.88"
```

**withRegular**

Returns the price as a discount of the regular price, e.g. a price break shown with its saving on the default price. A price that is not cheaper is returned unchanged.

```php
$defaultPrice = $priceFactory->createPrice(gross: '49.90', tax: 1);
$breakPrice = $priceFactory->createPrice(gross: '42.00', tax: 1, quantity: 10);

$shownPrice = $calculator->withRegular(price: $breakPrice, regular: $defaultPrice);

var_dump($shownPrice->discountPercentage()->round(precision: 2)->value());
// string(5) "15.83"
```

**unitPrice**

Returns the price per [unit](#price-unit), e.g. a pack of 250 g shown per 100 g. The type becomes `'unit_price'` and the unit is set on the price. For display only.

```php
use Tobento\Service\Money\Price\PriceUnitFactory;

$unit = new PriceUnitFactory()->createPriceUnit(size: '250', per: '100', label: 'g');

$unitPrice = $calculator->unitPrice(price: $priceFactory->createPrice(gross: '12.40', tax: 2), unit: $unit);

var_dump($unitPrice->gross()->round(precision: 2)->value());
// string(4) "4.96"
```

**convert**

Returns the price converted to another currency, unrounded. The exchange rate used is set on the price, so an order keeps it. It needs a [currency converter](#currency-converter), otherwise it throws a `LogicException`. A missing rate throws an `ExchangeRateNotFoundException`.

```php
use Tobento\Service\Money\Currency\CurrencyConverter;
use Tobento\Service\Money\Currency\ExchangeRates;

$converterCalculator = $calculator->withCurrencyConverter(
    currencyConverter: new CurrencyConverter(rates: new ExchangeRates(base: 'CHF', rates: ['EUR' => '0.96'])),
);

$eurPrice = $converterCalculator->convert(price: $priceFactory->createPrice(gross: '50.00'), currencyKey: 'EUR');

var_dump($eurPrice->gross()->round(precision: 2)->value());
// string(5) "48.00"

var_dump($eurPrice->exchangeRate()?->rate()->value());
// string(4) "0.96"
```

**withCurrencyConverter** and **currencyConverter**

The [currency converter](#currency-converter) used by `convert()`, null by default. Also settable by the `currencyConverter` parameter of the constructor.

```php
var_dump($calculator->currencyConverter());
// NULL
```

**taxBreakdown**

Returns the net, tax and gross amounts per tax, e.g. for an invoice. Pass the line prices as an array or as [line prices](#line-prices), not a total: a total with different taxes has a [MixedTax](#mixed-tax). More in [Tax Breakdown](#tax-breakdown).

```php
use Tobento\Service\Money\Tax\Breakdown\TaxBreakdownInterface;

$taxBreakdown = $calculator->taxBreakdown(
    prices: [
        $priceFactory->createPrice(gross: '99.80', tax: 1),
        $priceFactory->createPrice(gross: '37.20', tax: 2),
    ],
    // Rounds the amounts to the decimals of the currency, null for unrounded amounts:
    currency: $chf,
);

var_dump($taxBreakdown instanceof TaxBreakdownInterface);
// bool(true)

var_dump($taxBreakdown->taxAmount()->value());
// string(4) "8.42"
```

**withTaxBreakdownStrategy** and **taxBreakdownStrategy**

The [strategy](#tax-breakdown-strategies) deciding how the [tax breakdown](#tax-breakdown) rounds, the `LineTaxBreakdownStrategy` by default.

```php
use Tobento\Service\Money\Tax\Breakdown\NetTaxBreakdownStrategy;

$netCalculator = $calculator->withTaxBreakdownStrategy(taxBreakdownStrategy: new NetTaxBreakdownStrategy());

var_dump($netCalculator->taxBreakdownStrategy() instanceof NetTaxBreakdownStrategy);
// bool(true)
```

**lowestPrice**

Returns the lowest price of the days before a date, e.g. the old price of a sale by the EU Omnibus rule, null if none. The prices are a history: each price applies from its `from` date until the next one. More in [Price History](#price-history).

```php
$historyPrices = [
    $priceFactory->createPrice(gross: '49.90', from: '2026-08-01'),
    $priceFactory->createPrice(gross: '47.90', from: '2026-09-01'),
];

$lowestPrice = $calculator->lowestPrice(prices: $historyPrices, before: new DateTimeImmutable('2026-09-20'), days: 30);

var_dump($lowestPrice?->gross()->value());
// string(5) "47.90"
```

## Prices

A collection of prices implementing the `PricesInterface`, e.g. the prices of a product, with [rules](#rules) choosing the price for the customer. It is immutable and created by the [Prices Factory](#prices-factory).

```php
use Tobento\Service\Money\Price\PriceFactory;
use Tobento\Service\Money\Price\PricesFactory;
use Tobento\Service\Money\Price\PricesInterface;

$prices = new PricesFactory(priceFactory: new PriceFactory(defaultCurrencyKey: 'CHF'))->createPricesFromArray(prices: [
    ['gross' => '49.90'],
    ['gross' => '42.00', 'quantity' => 10],
]);

var_dump($prices instanceof PricesInterface);
// bool(true)

var_dump($prices->find(quantity: 10)->gross()->value());
// string(5) "42.00"
```

### Prices Factory

The factory implements the `PricesFactoryInterface`. It creates prices implementing the [`PricesInterface`](#prices-interface) with its rules and a fallback price. The default rules are `Active`, `Quantity`, `DateFromTo`, `Currency` (the default currency), `Country(null)` and `Role(null)`. The fallback price is zero with the type `'fallback'`, so `find()` never throws for created prices.

```php
use Tobento\Service\Money\Number\Number;
use Tobento\Service\Money\Price\PriceFactory;
use Tobento\Service\Money\Price\PricesFactory;
use Tobento\Service\Money\Price\PricesFactoryInterface;
use Tobento\Service\Money\Tax\Tax;
use Tobento\Service\Money\Tax\Taxes;

$pricesFactory = new PricesFactory(
    priceFactory: new PriceFactory(defaultCurrencyKey: 'CHF')
        ->withTaxes(taxes: new Taxes(new Tax(id: 1, rate: new Number(value: '8.1'), name: 'Tax 8.1%'))),
);

var_dump($pricesFactory instanceof PricesFactoryInterface);
// bool(true)
```

All parameters. Only the price factory is required, the rules are set up by default and may be customized:

```php
use Tobento\Service\Money\Price\PricesFactory;
use Tobento\Service\Money\Price\Rule;

$pricesFactory = new PricesFactory(
    // Creates each price, with the default currency and the taxes. Required:
    priceFactory: $pricesFactory->priceFactory(),

    // The rules given to the created prices, null for these default rules, e.g. new Rule\Rules() for no rules:
    rules: new Rule\Rules(
        new Rule\Active(),
        new Rule\Quantity(),
        new Rule\DateFromTo(),
        new Rule\Currency(currencyKey: 'CHF', defaultCurrencyKey: 'CHF'),
        new Rule\Country(countryKey: null),
        new Rule\Role(roleKey: null),
    ),
);

var_dump(count($pricesFactory->rules()->all()));
// int(6)
```

Each rule is explained in [Rules](#rules).

**createPricesFromArray**

Creates prices implementing the [`PricesInterface`](#prices-interface) from an array of prices, e.g. the stored prices of a product. Each price has the keys of `createPriceFromArray()` of the [Price Factory](#price-factory).

```php
use Tobento\Service\Money\Price\PricesInterface;

$prices = $pricesFactory->createPricesFromArray(prices: [
    ['gross' => '49.90', 'tax_id' => 1],
    ['gross' => '42.00', 'tax_id' => 1, 'quantity' => 10],
]);

var_dump($prices instanceof PricesInterface);
// bool(true)

var_dump($prices->count());
// int(2)
```

An invalid price, or an entry that is not an array, throws a `PriceCreateException`:

```php
use Tobento\Service\Money\Exception\PriceCreateException;

try {
    $prices = $pricesFactory->createPricesFromArray(prices: [['gross' => 'abc']]);
} catch (PriceCreateException $e) {
    echo $e->getMessage();
    // Invalid number [abc]
}
```

Catch it only where values come from outside, e.g. an api or stored data. Values written in your own code need no try/catch: an invalid one is a mistake in the code, which the exception should reveal, so you can fix it.

**createLinePricesFromArray**

Creates [line prices](#line-prices) from an array of prices, e.g. the stored tax totals of an order. The keys are kept. Each price has the keys of `createPriceFromArray()` of the [Price Factory](#price-factory).

```php
use Tobento\Service\Money\Price\LinePricesInterface;

$linePrices = $pricesFactory->createLinePricesFromArray(linePrices: [
    'pen' => ['gross' => '49.90', 'tax_id' => 1],
    'ink' => ['gross' => '12.00', 'tax_id' => 1],
]);

var_dump($linePrices instanceof LinePricesInterface);
// bool(true)

var_dump($linePrices->get(key: 'ink')?->gross()->value());
// string(5) "12.00"
```

An invalid price, an entry that is not an array, or prices in different currencies throw a `PriceCreateException`:

```php
use Tobento\Service\Money\Exception\PriceCreateException;

try {
    $linePrices = $pricesFactory->createLinePricesFromArray(linePrices: [
        ['gross' => '10.00', 'currency_key' => 'CHF'],
        ['gross' => '9.00', 'currency_key' => 'EUR'],
    ]);
} catch (PriceCreateException $e) {
    echo $e->getMessage();
    // Currency mismatch: expected [CHF] but got [EUR]
}
```

**createPrices**

Creates prices implementing the [`PricesInterface`](#prices-interface) from price objects, e.g. created by the [Price Factory](#price-factory).

```php
use Tobento\Service\Money\Price\PricesInterface;

$priceFactory = $pricesFactory->priceFactory();

$prices = $pricesFactory->createPrices(
    $priceFactory->createPrice(gross: '49.90', tax: 1),
    $priceFactory->createPrice(gross: '42.00', tax: 1, quantity: 10),
);

var_dump($prices instanceof PricesInterface);
// bool(true)

var_dump($prices->find()->gross()->value());
// string(5) "49.90"
```

**withAddedRule**, **withoutRule**, **withRules** and **rules**

The [rules](#rules) given to the created prices. Add the customer context once per request, e.g. in a middleware. A rule added with the key of an existing rule replaces it.

```php
use Tobento\Service\Money\Price\Rule\Role;
use Tobento\Service\Money\Price\Rule\RulesInterface;

$resellerPricesFactory = $pricesFactory->withAddedRule(new Role(roleKey: 'reseller'));

var_dump($resellerPricesFactory->rules() instanceof RulesInterface);
// bool(true)

// all prices regardless of the role:
$anyRolePricesFactory = $resellerPricesFactory->withoutRule('role');
```

`withRules()` replaces all rules, e.g. `withRules(rules: new Rules())` for no rules, as for a [price history](#price-history).

**withCurrency**

Returns a factory creating prices for a currency, e.g. the currency of the visitor. A price in that currency is used as is, otherwise the default currency price is converted. More in [Prices in Other Currencies](#prices-in-other-currencies).

**priceFactory**

Returns the [Price Factory](#price-factory) used to create each price.

```php
use Tobento\Service\Money\Price\PriceFactoryInterface;

var_dump($pricesFactory->priceFactory() instanceof PriceFactoryInterface);
// bool(true)
```

### Prices Interface

The examples below use these prices: a regular price, a sale and two price breaks.

```php
use Tobento\Service\Money\Price\PriceFactory;
use Tobento\Service\Money\Price\PricesFactory;

$priceFactory = new PriceFactory(defaultCurrencyKey: 'CHF');

$prices = new PricesFactory(priceFactory: $priceFactory)->createPricesFromArray(prices: [
    ['type' => 'regular', 'gross' => '49.90'],
    ['type' => 'sale', 'gross' => '44.90', 'from' => '2026-01-01', 'to' => '2099-12-31'],
    ['type' => 'break', 'gross' => '42.00', 'quantity' => 10],
    ['type' => 'break', 'gross' => '39.00', 'quantity' => 50],
]);
```

**find**

Returns the price to charge: of the prices matching the [rules](#rules), the cheapest with the highest [priority](#priorities). A given type is preferred, then any type, then the fallback price. With [a currency](#prices-in-other-currencies), the price is converted to it.

```php
use Tobento\Service\Money\Price\PriceInterface;

var_dump($prices->find() instanceof PriceInterface);
// bool(true)

var_dump($prices->find()->gross()->value());
// string(5) "44.90"

var_dump($prices->find(quantity: 10)->gross()->value());
// string(5) "42.00"

var_dump($prices->find(quantity: 10, type: 'sale')->gross()->value());
// string(5) "44.90"
```

The `attributes` are passed to the rules, e.g. a weight for a [custom rule](#rules). Check the fallback by `$price->type() === 'fallback'`. Prices created without a factory have no fallback and throw a `PriceNotFoundException` if none matches.

**findCheapest**

Returns the cheapest price for any quantity by default, e.g. "from CHF 39.00" on a product list.

```php
use Tobento\Service\Money\Price\PriceInterface;

var_dump($prices->findCheapest() instanceof PriceInterface);
// bool(true)

var_dump($prices->findCheapest()->gross()->value());
// string(5) "39.00"
```

**has**

Returns true if a price is available, e.g. to show whether a product can be bought. The fallback price does not count.

```php
var_dump($prices->has());
// bool(true)
```

**filterAvailable**

Returns the prices matching the rules, by default only those with the highest priority, e.g. the price breaks for a table. `quantity: null` matches any quantity.

```php
foreach ($prices->filterAvailable(quantity: null, type: 'break')->sortByQuantity(ascending: true) as $breakPrice) {
    echo $breakPrice->quantity().': '.$breakPrice->gross().PHP_EOL;
}
// 10: 42.00
// 50: 39.00
```

**filterType**

Returns the prices of the types only, e.g. to find a sale price only.

```php
var_dump($prices->filterType('sale')->find()->gross()->value());
// string(5) "44.90"
```

**filter**

Returns the prices the callback returns true for.

```php
use Tobento\Service\Money\Price\PriceInterface;

$cheapPrices = $prices->filter(fn (PriceInterface $price): bool => $price->gross()->compare(num: '45') < 0);

var_dump($cheapPrices->count());
// int(3)
```

**map**

Returns the prices returned by the callback.

```php
$activePrices = $prices->map(fn (PriceInterface $price): PriceInterface => $price->withActive(active: true));
```

**sort**, **sortByPrice** and **sortByQuantity**

Return the prices sorted by the callback, by the effective amount or by the quantity.

```php
var_dump($prices->sortByPrice(ascending: true)->first()?->gross()->value());
// string(5) "39.00"

var_dump($prices->sortByQuantity(ascending: false)->first()?->quantity());
// int(50)

$sortedPrices = $prices->sort(fn (PriceInterface $a, PriceInterface $b): int => $a->priority() <=> $b->priority());
```

**first**, **last** and **all**

Return the first or last price, null if none, or all prices.

```php
use Tobento\Service\Money\Price\PriceInterface;

var_dump($prices->first() instanceof PriceInterface);
// bool(true)

var_dump($prices->first()?->type());
// string(7) "regular"

var_dump($prices->last()?->type());
// string(5) "break"

var_dump(count($prices->all()));
// int(4)
```

**count**

Returns the number of prices, also by `count()`.

```php
var_dump($prices->count());
// int(4)

var_dump(count($prices));
// int(4)
```

**Iterating**

```php
foreach ($prices as $price) {
    echo $price->gross().PHP_EOL;
}
// 49.90
// 44.90
// 42.00
// 39.00
```

**toArray** and **jsonSerialize**

Return the prices as arrays, e.g. to store them. `createPricesFromArray()` of the [Prices Factory](#prices-factory) creates them again.

```php
$storedPrices = $prices->toArray();

var_dump($storedPrices[0]['gross']);
// string(5) "49.90"
```

**withPrices**, **withAddedPrice** and **withoutPrice**

Return new prices with the prices replaced, added or removed.

```php
$giftPrice = $priceFactory->createPrice(gross: '0', type: 'gift');

var_dump($prices->withAddedPrice($giftPrice)->count());
// int(5)

var_dump($prices->withAddedPrice($giftPrice)->withoutPrice($giftPrice)->count());
// int(4)

var_dump($prices->withPrices($giftPrice)->count());
// int(1)
```

**withAddedRule**, **withoutRule**, **withRules** and **rules**

The [rules](#rules) choosing the price, e.g. a role for one call only.

```php
use Tobento\Service\Money\Price\Rule\Role;

var_dump($prices->withAddedRule(new Role(roleKey: 'reseller'))->find()->gross()->value());
// string(5) "44.90"
```

**withFallback** and **fallback**

The price `find()` returns if none matches, null for none. The [Prices Factory](#prices-factory) sets a zero price of the type `'fallback'`.

```php
use Tobento\Service\Money\Price\PriceInterface;

var_dump($prices->fallback() instanceof PriceInterface);
// bool(true)

var_dump($prices->fallback()?->type());
// string(8) "fallback"
```

**withCurrency**

Returns prices for the currency, using a calculator with a currency converter. Usually set by `withCurrency()` of the [Prices Factory](#prices-factory), as shown in [Prices in Other Currencies](#prices-in-other-currencies).

### Rules

A rule implements the `RuleInterface` and decides if a price is available for the customer. Its `match()` returns `null` if the price does not match, otherwise a priority boost, `0` for none. `find()` drops the prices any rule returns `null` for, adds the boosts to the stored priority and takes the cheapest of the prices with the highest priority, as explained in [Priorities](#priorities).

Add the customer context to the factory once per request, e.g. in a middleware:

```php
use Tobento\Service\Money\Price\PriceFactory;
use Tobento\Service\Money\Price\PricesFactory;
use Tobento\Service\Money\Price\Rule;

$pricesFactory = new PricesFactory(priceFactory: new PriceFactory(defaultCurrencyKey: 'CHF'))
    ->withAddedRule(new Rule\Role(roleKey: 'reseller'))
    ->withAddedRule(new Rule\Country(countryKey: 'CH'));

$prices = $pricesFactory->createPricesFromArray(prices: [
    ['gross' => '49.90'],
    ['gross' => '39.90', 'role_key' => 'reseller'],
    ['gross' => '45.00', 'country_key' => 'DE'],
]);

var_dump($prices->find()->gross()->value());
// string(5) "39.90"
```

Each rule has a key. A rule added with the key of an existing rule replaces it, `withoutRule()` removes it by its key, e.g. `withoutRule('role')`.

**Active**

Matches active prices, inactive prices are out, e.g. a price disabled without deleting it. Key `active`, no boost.

```php
// no parameters, part of the default rules of the Prices Factory:
$activeRule = new Rule\Active();

$activePrices = new PricesFactory(priceFactory: new PriceFactory(defaultCurrencyKey: 'CHF'))
    ->createPricesFromArray(prices: [
        ['gross' => '49.90'],
        ['gross' => '29.90', 'active' => false],
    ]);

var_dump($activePrices->find()->gross()->value());
// string(5) "49.90"
```

**Quantity**

Matches prices with a quantity up to the given one, e.g. a price break from 10 pieces for 10 or more. A quantity of null matches all, e.g. to list the price breaks. Key `quantity`, no boost.

```php
// no parameters, part of the default rules of the Prices Factory, the quantity is given by find():
$quantityRule = new Rule\Quantity();

$breakPrices = new PricesFactory(priceFactory: new PriceFactory(defaultCurrencyKey: 'CHF'))
    ->createPricesFromArray(prices: [
        ['gross' => '49.90'],
        ['gross' => '42.00', 'quantity' => 10],
    ]);

var_dump($breakPrices->find(quantity: 9)->gross()->value());
// string(5) "49.90"

var_dump($breakPrices->find(quantity: 10)->gross()->value());
// string(5) "42.00"
```

**DateFromTo**

Matches prices within their `from` and `to` dates, e.g. a sale in December. Prices without dates always match. Key `date.from.to`, no boost.

```php
$saleRule = new Rule\DateFromTo(
    // The date to check, null for now. A fixed date e.g. to preview the prices of a day:
    now: new DateTimeImmutable('2026-12-15'),
);

$salePrices = new PricesFactory(priceFactory: new PriceFactory(defaultCurrencyKey: 'CHF'))
    ->withAddedRule($saleRule)
    ->createPricesFromArray(prices: [
        ['gross' => '49.90'],
        ['gross' => '39.90', 'from' => '2026-12-01', 'to' => '2026-12-31'],
    ]);

var_dump($salePrices->find()->gross()->value());
// string(5) "39.90"
```

**Currency**

Matches prices in the currency of the customer with a boost, and prices in the default currency without, e.g. converted if the customer pays in EUR. Prices in other currencies are out. Key `currency`. The [Prices Factory](#prices-factory) sets it by `withCurrency()`.

```php
$eurRule = new Rule\Currency(
    // The currency of the customer:
    currencyKey: 'EUR',

    // The default currency, its prices are converted:
    defaultCurrencyKey: 'CHF',

    // The boost of prices in the currency of the customer, so a fixed EUR price wins over a converted one:
    priority: 10,
);
```

**Country**

Matches prices for all countries, and prices for the country of the customer with a boost, e.g. a lower price for Germany. Prices for other countries are out. The countries are compared without case, e.g. `'de'` matches `'DE'`, as they come from addresses. Key `country`.

```php
$countryRule = new Rule\Country(
    // The country of the customer, null for prices for all countries only:
    countryKey: 'DE',

    // The boost of prices for the country:
    priority: 10,
);

$countryPrices = new PricesFactory(priceFactory: new PriceFactory(defaultCurrencyKey: 'CHF'))
    ->withAddedRule($countryRule)
    ->createPricesFromArray(prices: [
        ['gross' => '49.90'],
        ['gross' => '45.00', 'country_key' => 'DE'],
        ['gross' => '44.00', 'country_key' => 'AT'],
    ]);

var_dump($countryPrices->find()->gross()->value());
// string(5) "45.00"
```

**Role**

Matches prices for all roles, and prices for the role of the customer with a boost, e.g. resellers. Prices for other roles are out. Key `role`. The boost makes a role price win over the general prices, also over the price breaks. Give the role its own breaks, or a `priority` of 0, so the cheapest of all prices wins.

```php
$resellerRule = new Rule\Role(
    // The role of the customer, null for prices for all roles only:
    roleKey: 'reseller',

    // The boost of prices for the role, 0 to compete by price only:
    priority: 10,
);

$rolePrices = new PricesFactory(priceFactory: new PriceFactory(defaultCurrencyKey: 'CHF'))
    ->createPricesFromArray(prices: [
        ['gross' => '49.90'],
        ['gross' => '42.00', 'quantity' => 10],
        ['gross' => '46.00', 'role_key' => 'reseller'],
    ]);

var_dump($rolePrices->withAddedRule($resellerRule)->find(quantity: 10)->gross()->value());
// string(5) "46.00"

var_dump($rolePrices->withAddedRule(new Rule\Role(roleKey: 'reseller', priority: 0))->find(quantity: 10)->gross()->value());
// string(5) "42.00"
```

**Callback**

Matches prices by a closure, e.g. a weight range of shipping costs. The closure gets the price, the quantity and the attributes of `find()`, and returns null for no match or the boost. The key is free.

```php
use Tobento\Service\Money\Number\Number;
use Tobento\Service\Money\Price\PriceInterface;

$weightRule = new Rule\Callback(
    // The key of the rule, to replace or remove it:
    key: 'weight',

    // Null if the price does not match, otherwise the boost. The range is in the meta of each price:
    callback: function (PriceInterface $price, null|int $quantity, array $attributes): null|int {
        $weight = new Number(value: $attributes['weight'] ?? '0');
        $inRange = $weight->compare(num: $price->metaValue(key: 'min', default: '0')) >= 0
            && $weight->compare(num: $price->metaValue(key: 'max', default: '1000000')) <= 0;

        return $inRange ? 0 : null;
    },
);

$shippingPrices = new PricesFactory(priceFactory: new PriceFactory(defaultCurrencyKey: 'CHF'))
    ->withAddedRule($weightRule)
    ->createPricesFromArray(prices: [
        ['type' => 'shipping', 'gross' => '7.00', 'meta' => ['min' => '0', 'max' => '2']],
        ['type' => 'shipping', 'gross' => '9.70', 'meta' => ['min' => '2.001', 'max' => '30']],
    ]);

var_dump($shippingPrices->find(attributes: ['weight' => '5'])->gross()->value());
// string(4) "9.70"
```

For own rule classes implement the `RuleInterface` with `key()` and `match()`, e.g. to reuse a rule or give it dependencies:

```php
use Tobento\Service\Money\Price\PriceInterface;
use Tobento\Service\Money\Price\Rule\RuleInterface;

// prices with the meta 'weekdays', e.g. [6, 7] for a weekend price, only on these days:
final class Weekdays implements RuleInterface
{
    public function __construct(
        private null|DateTimeImmutable $now = null,
    ) {}

    public function key(): string
    {
        return 'weekdays';
    }

    public function match(PriceInterface $price, null|int $quantity, array $attributes): null|int
    {
        $weekdays = $price->metaValue(key: 'weekdays', default: []);

        if (!is_array($weekdays) || empty($weekdays)) {
            return 0;
        }

        // 1 for monday to 7 for sunday:
        $weekday = (int) ($this->now ?? new DateTimeImmutable())->format('N');

        return in_array($weekday, $weekdays, true) ? 0 : null;
    }
}

$weekendPrices = new PricesFactory(priceFactory: new PriceFactory(defaultCurrencyKey: 'CHF'))
    ->createPricesFromArray(prices: [
        ['gross' => '49.90'],
        ['gross' => '39.90', 'meta' => ['weekdays' => [6, 7]]],
    ]);

// a friday:
var_dump($weekendPrices->withAddedRule(new Weekdays(now: new DateTimeImmutable('2026-12-04')))->find()->gross()->value());
// string(5) "49.90"

// a saturday:
var_dump($weekendPrices->withAddedRule(new Weekdays(now: new DateTimeImmutable('2026-12-05')))->find()->gross()->value());
// string(5) "39.90"
```

**Rules**

The rules of the prices implement the `RulesInterface`, indexed by key. `match()` returns null if any rule does not match, otherwise the sum of the boosts.

```php
$rules = new Rule\Rules(new Rule\Active(), new Rule\Quantity())
    ->withAddedRule(new Rule\Role(roleKey: 'reseller'))
    ->withoutRule('quantity');

var_dump($rules->has(key: 'role'), array_keys($rules->all()));
// bool(true)
// array(2) { [0]=> string(6) "active" [1]=> string(4) "role" }

var_dump($rules->get(key: 'role') instanceof Rule\RuleInterface);
// bool(true)
```

`withRules()` replaces all rules, `get()` returns a rule by key, null if none.

### Priorities

The effective priority is the stored priority plus the boosts of the rules. Only the prices with the highest effective priority compete, then the cheapest wins. So a price for the customer's role wins even if it is more expensive:

```php
use Tobento\Service\Money\Price\PriceFactory;
use Tobento\Service\Money\Price\PricesFactory;
use Tobento\Service\Money\Price\Rule\Role;

$prices = new PricesFactory(priceFactory: new PriceFactory(defaultCurrencyKey: 'CHF'))->createPricesFromArray(prices: [
    ['gross' => '44.90'],
    ['gross' => '42.00', 'quantity' => 10],
    ['gross' => '46.00', 'role_key' => 'reseller'],
]);

var_dump($prices->find(quantity: 10)->gross()->value()); // any customer
// string(5) "42.00"

$resellerPrices = $prices->withAddedRule(new Role(roleKey: 'reseller'));

var_dump($resellerPrices->find(quantity: 10)->gross()->value());
// string(5) "46.00"
```

The boosts are used for the selection only, never stored. Prices in the customer's own currency (+10) beat all default currency prices, so set the price breaks in that currency too.

### Price History

A price history is a prices collection without rules. `lowestPrice()` of the [Price Calculator](#price-calculator) returns the lowest price of the days before a date, e.g. the old price of a sale by the EU Omnibus rule.

```php
use Tobento\Service\Money\Price\PriceCalculator;
use Tobento\Service\Money\Price\PriceFactory;
use Tobento\Service\Money\Price\PricesFactory;
use Tobento\Service\Money\Price\PriceFormatter;
use Tobento\Service\Money\Price\Rule\Rules;

$priceFactory = new PriceFactory(defaultCurrencyKey: 'CHF');

// 'from' is the date the price applied since:
$historyPrices = new PricesFactory(priceFactory: $priceFactory)->withRules(rules: new Rules())->createPricesFromArray(prices: [
    ['gross' => '49.90', 'from' => '2026-08-01'],
    ['gross' => '47.90', 'from' => '2026-09-01'],
    ['gross' => '54.90', 'from' => '2026-10-05'], // raised before the sale
]);

$salePrice = $priceFactory->createPrice(gross: '44.90', from: '2026-10-15');
$lowestPrice = new PriceCalculator()->lowestPrice(prices: $historyPrices->all(), before: $salePrice->from(), days: 30);

var_dump($lowestPrice?->gross()->value());
// string(5) "47.90"

echo new PriceFormatter()->price(price: $salePrice)->get()->old(regular: $lowestPrice);
// <span class="price-regular"><span class="price-currency">CHF</span>&nbsp;<data class="price-number" value="44.90">44.90</data></span>
// <span class="price-old"><span class="price-currency">CHF</span>&nbsp;<data class="price-number" value="47.90">47.90</data></span>
```

The [Price Formatter](#price-formatter) shows the lowest price as the old price. Storing the history, e.g. on every price change, is up to the app.

## Taxes

A tax implements the `TaxInterface`: an id, a rate in percent and a name. A product stores the id of its tax class only, e.g. `'tax_id' => 1`. The location of the customer decides the rate, by the [Tax Resolver](#tax-resolver).

```php
use Tobento\Service\Money\Number\Number;
use Tobento\Service\Money\Tax\Tax;
use Tobento\Service\Money\Tax\TaxInterface;

$tax = new Tax(id: 1, rate: new Number(value: '8.1'), name: 'Tax 8.1%');

var_dump($tax instanceof TaxInterface);
// bool(true)
```

A price without a tax has a `NullTax`, a sum of prices with different taxes a [MixedTax](#mixed-tax).

### Tax Factory

The factory implements the `TaxFactoryInterface`. It creates taxes implementing the [`TaxInterface`](#tax-interface), e.g. from stored snapshots.

```php
use Tobento\Service\Money\Tax\TaxFactory;
use Tobento\Service\Money\Tax\TaxFactoryInterface;

$taxFactory = new TaxFactory();

var_dump($taxFactory instanceof TaxFactoryInterface);
// bool(true)
```

All parameters, optional and set up by default. Customize them if needed:

```php
use Tobento\Service\Money\Number\NumberFactory;
use Tobento\Service\Money\Tax\TaxFactory;

$taxFactory = new TaxFactory(
    // Creates the numbers, e.g. your own number factory:
    numberFactory: new NumberFactory(),
);
```

**createTax**

Creates a tax implementing the [`TaxInterface`](#tax-interface).

```php
use Tobento\Service\Money\Tax\TaxInterface;

$tax = $taxFactory->createTax(
    // The id as an int or a string, e.g. the id of the tax class.
    // Prices find their tax by it:
    id: 1,

    // The rate in percent as a number, string or int, e.g. '8.1' for 8.1%:
    rate: '8.1',

    // The name, e.g. shown next to the tax on an invoice. Empty for no name:
    name: 'Tax 8.1%',
);

var_dump($tax instanceof TaxInterface);
// bool(true)

var_dump($tax->rate()->value());
// string(3) "8.1"
```

An invalid rate throws a `TaxCreateException`:

```php
use Tobento\Service\Money\Exception\TaxCreateException;

try {
    $tax = $taxFactory->createTax(id: 1, rate: 'abc');
} catch (TaxCreateException $e) {
    echo $e->getMessage();
    // Invalid number [abc]
}
```

Catch it only where values come from outside, e.g. an api or stored data. Values written in your own code need no try/catch: an invalid one is a mistake in the code, which the exception should reveal, so you can fix it.

**createTaxFromTaxes**

Creates a [combined tax](#combined-tax) of several taxes on one price, in order, e.g. a provincial tax on top of a federal tax. It implements the [`TaxInterface`](#tax-interface) like any tax.

```php
use Tobento\Service\Money\Tax\Taxes;
use Tobento\Service\Money\Tax\TaxInterface;

$combinedTax = $taxFactory->createTaxFromTaxes(
    // The id as an int or a string, e.g. the id of the tax class:
    id: 1,

    // The taxes in order, at least one:
    taxes: new Taxes(
        $taxFactory->createTax(id: 'gst', rate: '5', name: 'GST 5%'),
        $taxFactory->createTax(id: 'qst', rate: '9.975', name: 'QST 9.975%'),
    ),

    // The ids of the taxes calculated on the net plus the previous taxes, tax on tax.
    // Each an int or a string:
    compound: [],

    // The name, null for the tax names joined:
    name: null,
);

var_dump($combinedTax instanceof TaxInterface);
// bool(true)

var_dump($combinedTax->name());
// string(19) "GST 5% + QST 9.975%"

var_dump($combinedTax->rate()->value());
// string(6) "14.975"
```

No taxes, or a compound id of none of the taxes, throw a `TaxCreateException`:

```php
use Tobento\Service\Money\Exception\TaxCreateException;
use Tobento\Service\Money\Tax\Taxes;

try {
    $combinedTax = $taxFactory->createTaxFromTaxes(id: 1, taxes: new Taxes());
} catch (TaxCreateException $e) {
    echo $e->getMessage();
    // Combined tax requires at least one tax
}
```

Catch it only where values come from outside, e.g. an api or stored data. Values written in your own code need no try/catch: an invalid one is a mistake in the code, which the exception should reveal, so you can fix it.

**createTaxFromArray**

Creates a tax implementing the [`TaxInterface`](#tax-interface) from an array, e.g. a snapshot stored with a price or an order. `toArray()` of a tax writes it. For a combined tax, `'compound'` marks a [compound tax](#combined-tax), a tax on tax.

```php
use Tobento\Service\Money\Tax\TaxInterface;

$tax = $taxFactory->createTaxFromArray(tax: [
    // The type: 'tax' (default), 'combined' or 'mixed':
    'type' => 'tax',

    // The id as an int or a string. Missing or 0 gives no tax, a NullTax:
    'id' => 1,

    // The rate in percent. Missing gives no tax:
    'rate' => '8.1',

    'name' => 'Tax 8.1%',
]);

var_dump($tax instanceof TaxInterface);
// bool(true)

$combinedTax = $taxFactory->createTaxFromArray(tax: [
    'type' => 'combined',
    'id' => 1,
    'name' => 'GST 5% + PST 7%',
    // The taxes in order. 'compound' true for a tax on tax, false by default:
    'taxes' => [
        ['id' => 'gst', 'rate' => '5', 'name' => 'GST 5%', 'compound' => false],
        ['id' => 'pst', 'rate' => '7', 'name' => 'PST 7%', 'compound' => true],
    ],
]);

var_dump($combinedTax->rate()->value());
// string(5) "12.35"
```

An invalid value, or a value of a wrong type such as an id `1.5`, throws a `TaxCreateException`:

```php
use Tobento\Service\Money\Exception\TaxCreateException;

try {
    $tax = $taxFactory->createTaxFromArray(tax: ['id' => 1, 'rate' => 'abc']);
} catch (TaxCreateException $e) {
    echo $e->getMessage();
    // Invalid number [abc]
}
```

Catch it only where values come from outside, e.g. an api or stored data. Values written in your own code need no try/catch: an invalid one is a mistake in the code, which the exception should reveal, so you can fix it.

### Tax Interface

A tax implements the `TaxInterface`. The rate and the taxable amount are [numbers](#number-interface).

The examples below use this tax:

```php
use Tobento\Service\Money\Number\Number;
use Tobento\Service\Money\Tax\Tax;

$tax = new Tax(id: 1, rate: new Number(value: '8.1'), name: 'Tax 8.1%');
```

**id**

Returns the id, e.g. the id of the tax class. Prices find their tax by it.

```php
var_dump($tax->id());
// int(1)
```

**rate**

Returns the rate in percent.

```php
var_dump($tax->rate()->value());
// string(3) "8.1"
```

**identity**

Returns the identity built from the id and the rate. Taxes with the same identity are the same tax, e.g. the [tax breakdown](#tax-breakdown) sums them up into one item. Trailing zeros of the rate don't count, so a rate of 8.10 is the same as 8.1. The same tax with another rate, e.g. after a rate change, has another identity.

```php
var_dump($tax->identity());
// string(5) "1|8.1"

var_dump(new Tax(id: 1, rate: new Number(value: '8.10'), name: 'Tax 8.1%')->identity());
// string(5) "1|8.1"
```

**name**

Returns the name, e.g. for an invoice.

```php
var_dump($tax->name());
// string(8) "Tax 8.1%"
```

**taxes** and **hasTaxes**

The [taxes](#tax-collection) a [combined tax](#combined-tax) is made of, in order. Empty for a single tax.

```php
use Tobento\Service\Money\Tax\TaxesInterface;

var_dump($tax->hasTaxes());
// bool(false)

var_dump($tax->taxes() instanceof TaxesInterface);
// bool(true)

var_dump($tax->taxes()->count());
// int(0)
```

**taxableAmount**

Returns the amount a tax of this tax is calculated on: the net for a single tax, the net plus the previous taxes for a compound tax. You don't call it yourself. The [tax breakdown](#tax-breakdown) strategies use it, so they work with any tax, also your own `TaxInterface` implementation.

```php
use Tobento\Service\Money\Number\NumberInterface;

$taxableAmount = $tax->taxableAmount(tax: $tax, net: new Number(value: '100'), previous: new Number(value: '0'));

var_dump($taxableAmount instanceof NumberInterface);
// bool(true)

var_dump($taxableAmount->value());
// string(3) "100"
```

**toArray** and **jsonSerialize**

Returns the tax as an array, a snapshot stored with prices and orders. `createTaxFromArray()` of the [Tax Factory](#tax-factory) creates it again. A [combined tax](#combined-tax) and a [mixed tax](#mixed-tax) add a `type`, shown in their sections. A `NullTax` has the id 0, so it is created as a `NullTax` again.

```php
use Tobento\Service\Money\Tax\NullTax;

var_dump($tax->toArray());
// array(3) { ["id"]=> int(1) ["rate"]=> string(3) "8.1" ["name"]=> string(8) "Tax 8.1%" }

var_dump(new NullTax()->toArray());
// array(3) { ["id"]=> int(0) ["rate"]=> string(1) "0" ["name"]=> string(0) "" }

// the same array as json, e.g. for an api:
echo json_encode($tax);
// {"id":1,"rate":"8.1","name":"Tax 8.1%"}
```

### Tax Collection

A collection of taxes implementing the `TaxesInterface`, indexed by their ids. The [Price Factory](#price-factory) resolves tax ids from it, the [Tax Resolver](#tax-resolver) returns one per location.

```php
use Tobento\Service\Money\Number\Number;
use Tobento\Service\Money\Tax\Tax;
use Tobento\Service\Money\Tax\Taxes;
use Tobento\Service\Money\Tax\TaxesInterface;

$taxes = new Taxes(
    new Tax(id: 1, rate: new Number(value: '8.1'), name: 'Tax 8.1%'),
    new Tax(id: 2, rate: new Number(value: '2.6'), name: 'Tax 2.6%'),
);

var_dump($taxes instanceof TaxesInterface);
// bool(true)
```

**get** and **has**

Return the tax of the id, null if none, or whether it exists.

```php
use Tobento\Service\Money\Tax\TaxInterface;

var_dump($taxes->get(id: 2) instanceof TaxInterface);
// bool(true)

var_dump($taxes->get(id: 2)?->name());
// string(8) "Tax 2.6%"

var_dump($taxes->has(id: 3));
// bool(false)
```

**withTaxes**, **withAddedTax** and **withoutTax**

Return new taxes with the taxes replaced, added or removed by id. A tax added with an existing id replaces it.

```php
$zeroTax = new Tax(id: 3, rate: new Number(value: '0'), name: 'No tax');

var_dump($taxes->withAddedTax($zeroTax)->count());
// int(3)

var_dump($taxes->withoutTax(1)->count());
// int(1)

var_dump($taxes->withTaxes($zeroTax)->count());
// int(1)
```

**filter**

Returns the taxes the callback returns true for, indexed by their id, e.g. the reduced taxes.

```php
use Tobento\Service\Money\Tax\TaxInterface;

$reducedTaxes = $taxes->filter(fn (TaxInterface $tax): bool => $tax->rate()->compare(num: '5') < 0);

var_dump(array_keys($reducedTaxes->all()));
// array(1) { [0]=> int(2) }
```

Taxes have no `sort()`: their order is the order of a [combined tax](#combined-tax), which matters for compound taxes.

**all**, **count** and iterating

```php
var_dump(array_keys($taxes->all()));
// array(2) { [0]=> int(1) [1]=> int(2) }

var_dump(count($taxes));
// int(2)

foreach ($taxes as $id => $tax) {
    echo $id.': '.$tax->name().PHP_EOL;
}
// 1: Tax 8.1%
// 2: Tax 2.6%
```

**toArray** and **jsonSerialize**

Return the taxes as arrays, indexed by their id, e.g. for an api.

```php
var_dump($taxes->toArray()[2]);
// array(3) { ["id"]=> int(2) ["rate"]=> string(3) "2.6" ["name"]=> string(8) "Tax 2.6%" }

echo json_encode($taxes);
// {"1":{"id":1,"rate":"8.1","name":"Tax 8.1%"},"2":{"id":2,"rate":"2.6","name":"Tax 2.6%"}}
```

### Tax Class Factory

The factory implements the `TaxClassFactoryInterface`. It creates tax classes implementing the [`TaxClassInterface`](#tax-class-interface), e.g. from stored classes.

```php
use Tobento\Service\Money\Tax\TaxClassFactory;
use Tobento\Service\Money\Tax\TaxClassFactoryInterface;

$taxClassFactory = new TaxClassFactory();

var_dump($taxClassFactory instanceof TaxClassFactoryInterface);
// bool(true)
```

**createTaxClass**

Creates a class implementing the [`TaxClassInterface`](#tax-class-interface). All parameters:

```php
use Tobento\Service\Money\Tax\TaxClassInterface;

$taxClass = $taxClassFactory->createTaxClass(
    // The id, the tax_id of prices:
    id: 1,

    // A key for your code, e.g. 'normal':
    key: 'normal',

    // The name, used for rates without a name:
    name: 'Normal',

    // False to disable the class and its rates, if the resolver has the classes:
    active: true,

    // The sort order, e.g. for a select field:
    priority: 0,
);

var_dump($taxClass instanceof TaxClassInterface);
// bool(true)
```

**createTaxClassFromArray**

Creates a class implementing the [`TaxClassInterface`](#tax-class-interface) from an array, e.g. stored tax classes. The keys are the parameters of `createTaxClass()`. `active` and `priority` may be numeric strings as stored.

```php
use Tobento\Service\Money\Tax\TaxClassInterface;

$taxClass = $taxClassFactory->createTaxClassFromArray(class: [
    'id' => 1,
    'key' => 'normal',
    'name' => 'Normal',
    'active' => '1',
    'priority' => '0',
]);

var_dump($taxClass instanceof TaxClassInterface);
// bool(true)

var_dump($taxClass->active());
// bool(true)
```

An invalid value throws a `TaxClassCreateException`:

```php
use Tobento\Service\Money\Exception\TaxClassCreateException;

try {
    $taxClass = $taxClassFactory->createTaxClassFromArray(class: ['name' => 'Normal']);
} catch (TaxClassCreateException $e) {
    echo $e->getMessage();
    // Tax class requires an id
}
```

Catch it only where values come from outside, e.g. an api or stored data. Values written in your own code need no try/catch: an invalid one is a mistake in the code, which the exception should reveal, so you can fix it.

### Tax Class Interface

A tax class implements the `TaxClassInterface`, e.g. "Normal" and "Reduced". Products store its id. The [tax rates](#tax-rate-interface) give each class a rate per location.

The examples below use this class:

```php
use Tobento\Service\Money\Tax\TaxClassFactory;
use Tobento\Service\Money\Tax\TaxClassInterface;

$taxClass = new TaxClassFactory()->createTaxClass(id: 1, key: 'normal', name: 'Normal');

var_dump($taxClass instanceof TaxClassInterface);
// bool(true)
```

**id**, **key**, **name**, **active**, **priority**, **toArray** and **jsonSerialize**

Return the values of a class, `toArray()` all of them, e.g. to store it. `json_encode()` outputs the same array.

```php
var_dump($taxClass->id());
// int(1)

var_dump($taxClass->key());
// string(6) "normal"

var_dump($taxClass->name());
// string(6) "Normal"

var_dump($taxClass->active());
// bool(true)

var_dump($taxClass->priority());
// int(0)

var_dump($taxClass->toArray());
// array(5) { ["id"]=> int(1) ["key"]=> string(6) "normal" ["name"]=> string(6) "Normal" ["active"]=> bool(true) ["priority"]=> int(0) }

echo json_encode($taxClass);
// {"id":1,"key":"normal","name":"Normal","active":true,"priority":0}
```

### Tax Class Collection

A collection of tax classes implementing the `TaxClassesInterface`, indexed by their ids, e.g. the options of a select field. The `TaxClassesFactory` implements the `TaxClassesFactoryInterface` and creates it.

```php
use Tobento\Service\Money\Tax\TaxClassesFactory;
use Tobento\Service\Money\Tax\TaxClassesInterface;

$taxClasses = new TaxClassesFactory()->createTaxClassesFromArray(classes: [
    ['id' => 1, 'key' => 'normal', 'name' => 'Normal'],
    ['id' => 2, 'key' => 'reduced', 'name' => 'Reduced'],
]);

var_dump($taxClasses instanceof TaxClassesInterface);
// bool(true)
```

All parameters of the `TaxClassesFactory`, optional and set up by default. Customize them if needed:

```php
use Tobento\Service\Money\Tax\TaxClassesFactory;
use Tobento\Service\Money\Tax\TaxClassesFactoryInterface;
use Tobento\Service\Money\Tax\TaxClassFactory;

$taxClassesFactory = new TaxClassesFactory(
    // Creates each class, e.g. your own tax class factory:
    taxClassFactory: new TaxClassFactory(),
);

var_dump($taxClassesFactory instanceof TaxClassesFactoryInterface);
// bool(true)
```

**createTaxClasses** and **createTaxClassesFromArray**

Create the collection from classes or from an array of classes, e.g. stored tax classes. An invalid class, or an entry that is not an array, throws a `TaxClassCreateException` of the [Tax Class Factory](#tax-class-factory).

```php
use Tobento\Service\Money\Tax\TaxClassesFactory;
use Tobento\Service\Money\Tax\TaxClassesInterface;
use Tobento\Service\Money\Tax\TaxClassFactory;

$normalTaxClasses = new TaxClassesFactory()->createTaxClasses(
    new TaxClassFactory()->createTaxClass(id: 1, name: 'Normal'),
);

var_dump($normalTaxClasses instanceof TaxClassesInterface);
// bool(true)

var_dump($normalTaxClasses->count());
// int(1)
```

**get**, **has**, **all** and **count**

Return a class by id, null if none, whether it exists, all classes or their number. The collection is iterable.

```php
use Tobento\Service\Money\Tax\TaxClassInterface;

var_dump($taxClasses->get(id: 2) instanceof TaxClassInterface);
// bool(true)

var_dump($taxClasses->get(id: 2)?->name());
// string(7) "Reduced"

var_dump($taxClasses->has(id: 3));
// bool(false)

var_dump($taxClasses->count());
// int(2)
```

**active** and **sortByPriority**

Return the active classes only, or the classes sorted by priority, e.g. for a select field. `active(active: false)` returns the inactive classes instead, `sortByPriority(ascending: true)` the lowest priority first.

```php
var_dump($taxClasses->active()->sortByPriority()->count());
// int(2)

var_dump($taxClasses->active(active: false)->count());
// int(0)
```

**filter** and **sort**

Return the classes the callback returns true for, or sorted by the callback, e.g. by name. Both keep the ids as keys.

```php
use Tobento\Service\Money\Tax\TaxClassInterface;

$reducedClasses = $taxClasses->filter(fn (TaxClassInterface $taxClass): bool => $taxClass->key() === 'reduced');

var_dump(array_keys($reducedClasses->all()));
// array(1) { [0]=> int(2) }

// by name, descending:
$sortedClasses = $taxClasses->sort(fn (TaxClassInterface $a, TaxClassInterface $b): int => $b->name() <=> $a->name());

var_dump(array_keys($sortedClasses->all()));
// array(2) { [0]=> int(2) [1]=> int(1) }
```

**withClasses**, **withAddedClass** and **withoutClass**

Return new classes with the classes replaced, added or removed by id.

```php
use Tobento\Service\Money\Tax\TaxClassFactory;

$zeroClass = new TaxClassFactory()->createTaxClass(id: 3, name: 'Zero');

var_dump($taxClasses->withAddedClass($zeroClass)->count());
// int(3)

var_dump($taxClasses->withoutClass(2)->count());
// int(1)
```

**toArray** and **jsonSerialize**

Return the classes as arrays, indexed by their id, e.g. for an api. `createTaxClassesFromArray()` creates them again.

```php
echo json_encode($taxClasses);
// {"1":{"id":1,"key":"normal","name":"Normal","active":true,"priority":0},"2":{"id":2,"key":"reduced","name":"Reduced","active":true,"priority":0}}
```

### Tax Rate Factory

The factory implements the `TaxRateFactoryInterface`. It creates tax rates implementing the [`TaxRateInterface`](#tax-rate-interface), e.g. from stored rates.

```php
use Tobento\Service\Money\Tax\TaxRateFactory;
use Tobento\Service\Money\Tax\TaxRateFactoryInterface;

$taxRateFactory = new TaxRateFactory();

var_dump($taxRateFactory instanceof TaxRateFactoryInterface);
// bool(true)
```

All parameters, optional and set up by default. Customize them if needed:

```php
use Tobento\Service\Money\Number\NumberFactory;
use Tobento\Service\Money\Tax\TaxRateFactory;

$taxRateFactory = new TaxRateFactory(
    // Creates the numbers, e.g. your own number factory:
    numberFactory: new NumberFactory(),
);
```

**createTaxRate**

Creates a rate implementing the [`TaxRateInterface`](#tax-rate-interface). All parameters:

```php
use Tobento\Service\Money\Tax\TaxRateInterface;

$taxRate = $taxRateFactory->createTaxRate(
    // The tax class the rate is for, the tax_id of prices:
    classId: 1,

    // The rate in percent, a number, string, int or float:
    rate: '7',

    // The location the rate applies to, null for all.
    // The postcodes comma separated, each exact ('8001'), with wildcard ('80*') or a range ('8000-8999'):
    countryKey: 'CA',
    stateKey: 'BC',
    postcode: null,

    // A higher priority wins over other matching rates of the class, e.g. an exception for a postcode:
    priority: 0,

    // The name of the tax, e.g. for an invoice. Empty for the class name, if the resolver has the classes:
    name: 'PST 7%',

    // False to disable the rate without deleting it:
    active: true,

    // A key, used as the id of the tax if the rate is part of a combined tax:
    key: 'pst',

    // True to apply the rate in addition to the winning rate of the class, e.g. a provincial tax:
    stack: true,

    // True to calculate the stacked rate on the net plus the previous taxes, tax on tax:
    compound: false,
);

var_dump($taxRate instanceof TaxRateInterface);
// bool(true)
```

**createTaxRateFromArray**

Creates a rate implementing the [`TaxRateInterface`](#tax-rate-interface) from an array, e.g. stored tax rates. The keys are the parameters of `createTaxRate()` in snake case: `class_id`, `rate`, `country_key`, `state_key`, `postcode`, `priority`, `name`, `active`, `key`, `stack` and `compound`. The `class_id` and the `rate` are required. An empty location key matches all. Stored values may be strings, e.g. `'1'` for true or `'0'` for a priority of 0.

```php
use Tobento\Service\Money\Tax\TaxRateInterface;

$taxRate = $taxRateFactory->createTaxRateFromArray(rate: [
    'class_id' => 1,
    'rate' => '8.1',
    'country_key' => 'CH',
    'state_key' => '',
    'postcode' => '',
    'priority' => '0',
    'name' => 'Tax 8.1%',
    'active' => '1',
    'key' => 'normal-ch',
    'stack' => '0',
    'compound' => '0',
]);

var_dump($taxRate instanceof TaxRateInterface);
// bool(true)

var_dump($taxRate->countryKey());
// string(2) "CH"

var_dump($taxRate->stack());
// bool(false)
```

An invalid value throws a `TaxRateCreateException`:

```php
use Tobento\Service\Money\Exception\TaxRateCreateException;

try {
    $taxRate = $taxRateFactory->createTaxRateFromArray(rate: ['class_id' => 1, 'rate' => 'abc']);
} catch (TaxRateCreateException $e) {
    echo $e->getMessage();
    // Invalid number [abc]
}
```

Catch it only where values come from outside, e.g. an api or stored data. Values written in your own code need no try/catch: an invalid one is a mistake in the code, which the exception should reveal, so you can fix it.

### Tax Rate Interface

A rate implements the `TaxRateInterface`: the rate of a [tax class](#tax-class-interface) for a location, e.g. 8.1% for the class "Normal" in Switzerland.

The examples below use this rate, no tax for a postcode:

```php
use Tobento\Service\Money\Tax\TaxRateFactory;
use Tobento\Service\Money\Tax\TaxRateInterface;

$taxRate = new TaxRateFactory()->createTaxRate(classId: 1, rate: '0', countryKey: 'DE', postcode: '78266', priority: 1, name: 'No tax');

var_dump($taxRate instanceof TaxRateInterface);
// bool(true)
```

**classId**, **rate**, **countryKey**, **stateKey**, **postcode**, **priority**, **name**, **key**, **stack**, **compound** and **active**

Return the values of a rate, as described at `createTaxRate()` of the [Tax Rate Factory](#tax-rate-factory). A location key not set is null. The rate is a [number](#number-interface).

```php
use Tobento\Service\Money\Number\NumberInterface;

var_dump($taxRate->classId());
// int(1)

var_dump($taxRate->rate() instanceof NumberInterface);
// bool(true)

var_dump($taxRate->rate()->value());
// string(1) "0"

var_dump($taxRate->countryKey());
// string(2) "DE"

var_dump($taxRate->stateKey());
// NULL

var_dump($taxRate->postcode());
// string(5) "78266"

var_dump($taxRate->priority());
// int(1)

var_dump($taxRate->name());
// string(6) "No tax"

var_dump($taxRate->key());
// string(0) ""

var_dump($taxRate->stack());
// bool(false)

var_dump($taxRate->compound());
// bool(false)

var_dump($taxRate->active());
// bool(true)
```

**matches** and **specificity**

`matches()` returns true if the rate is active and matches the [location](#tax-resolver). `specificity()` counts the country, state and postcode set. You don't call it yourself: the [Tax Resolver](#tax-resolver) uses it, so the most specific rate wins on equal priority, also with your own `TaxRateInterface` implementation.

```php
use Tobento\Service\Money\Tax\TaxLocation;

var_dump($taxRate->matches(location: new TaxLocation(countryKey: 'DE', postcode: '78266')));
// bool(true)

var_dump($taxRate->specificity());
// int(2)
```

**toTax**

Returns the rate as a [tax](#tax-interface) for prices, with the class id as id.

```php
use Tobento\Service\Money\Tax\TaxInterface;

var_dump($taxRate->toTax() instanceof TaxInterface);
// bool(true)

var_dump($taxRate->toTax()->name());
// string(6) "No tax"
```

**toArray** and **jsonSerialize**

Returns the rate as an array with the keys of `createTaxRateFromArray()`, e.g. to store it. `json_encode()` outputs the same array.

```php
var_dump($taxRate->toArray()['postcode']);
// string(5) "78266"

echo json_encode($taxRate);
// {"class_id":1,"rate":"0","country_key":"DE","state_key":null,"postcode":"78266","priority":1,"name":"No tax","active":true,"key":"","stack":false,"compound":false}
```

### Tax Rate Collection

A collection of tax rates implementing the `TaxRatesInterface`, e.g. all rates of a shop for the [Tax Resolver](#tax-resolver). The `TaxRatesFactory` implements the `TaxRatesFactoryInterface` and creates it.

```php
use Tobento\Service\Money\Tax\TaxRateInterface;
use Tobento\Service\Money\Tax\TaxRatesFactory;
use Tobento\Service\Money\Tax\TaxRatesInterface;

$taxRates = new TaxRatesFactory()->createTaxRatesFromArray(rates: [
    ['class_id' => 1, 'rate' => '8.1', 'country_key' => 'CH', 'name' => 'Tax 8.1%'],
    ['class_id' => 2, 'rate' => '2.6', 'country_key' => 'CH', 'name' => 'Tax 2.6%'],
    ['class_id' => 1, 'rate' => '19', 'country_key' => 'DE', 'name' => 'Tax 19%'],
    ['class_id' => 1, 'rate' => '0', 'country_key' => 'DE', 'postcode' => '78266', 'priority' => 1, 'name' => 'No tax'],
]);

var_dump($taxRates instanceof TaxRatesInterface);
// bool(true)

var_dump($taxRates->all()[0] instanceof TaxRateInterface);
// bool(true)
```

All parameters of the `TaxRatesFactory`, optional and set up by default. Customize them if needed:

```php
use Tobento\Service\Money\Tax\TaxRateFactory;
use Tobento\Service\Money\Tax\TaxRatesFactory;
use Tobento\Service\Money\Tax\TaxRatesFactoryInterface;

$taxRatesFactory = new TaxRatesFactory(
    // Creates each rate, e.g. your own tax rate factory:
    taxRateFactory: new TaxRateFactory(),
);

var_dump($taxRatesFactory instanceof TaxRatesFactoryInterface);
// bool(true)
```

**createTaxRates** and **createTaxRatesFromArray**

Create the collection from rates or from an array of rates, e.g. stored tax rates. An invalid rate, or an entry that is not an array, throws a `TaxRateCreateException` of the [Tax Rate Factory](#tax-rate-factory).

```php
use Tobento\Service\Money\Tax\TaxRateFactory;
use Tobento\Service\Money\Tax\TaxRatesFactory;
use Tobento\Service\Money\Tax\TaxRatesInterface;

$taxRatesFactory = new TaxRatesFactory();

$swissTaxRates = $taxRatesFactory->createTaxRates(
    new TaxRateFactory()->createTaxRate(classId: 1, rate: '8.1', countryKey: 'CH'),
    new TaxRateFactory()->createTaxRate(classId: 2, rate: '2.6', countryKey: 'CH'),
);

var_dump($swissTaxRates instanceof TaxRatesInterface);
// bool(true)

var_dump($swissTaxRates->count());
// int(2)

$storedTaxRates = $taxRatesFactory->createTaxRatesFromArray(rates: [
    ['class_id' => 1, 'rate' => '8.1', 'country_key' => 'CH'],
    ['class_id' => 2, 'rate' => '2.6', 'country_key' => 'CH'],
]);

var_dump($storedTaxRates->count());
// int(2)
```

**filterClass**, **filterLocation** and **all**

Return the rates of a class, the rates matching a location, or all rates. The collection is countable and iterable.

```php
use Tobento\Service\Money\Tax\TaxLocation;

var_dump($taxRates->filterClass(classId: 1)->filterLocation(location: new TaxLocation(countryKey: 'DE'))->count());
// int(1)
```

**filter**

Returns the rates the callback returns true for, e.g. the rates with a priority.

```php
use Tobento\Service\Money\Tax\TaxRateInterface;

$priorityRates = $taxRates->filter(fn (TaxRateInterface $taxRate): bool => $taxRate->priority() > 0);

var_dump($priorityRates->count());
// int(1)
```

**sortByPriority**

Returns the rates sorted by priority, highest first by default, or the lowest first by `ascending: true`. The [Tax Resolver](#tax-resolver) uses it for the order of the stacked rates.

```php
var_dump($taxRates->sortByPriority()->all()[0]->name());
// string(6) "No tax"
```

**withRates**, **withAddedRate** and **withoutRate**

Return new rates with the rates replaced, added or removed.

```php
$noTaxRate = $taxRates->all()[3];

var_dump($taxRates->withoutRate($noTaxRate)->count());
// int(3)
```

**toArray** and **jsonSerialize**

Return the rates as arrays, e.g. to store them or for an api. `createTaxRatesFromArray()` creates them again.

```php
var_dump(count($taxRates->toArray()));
// int(4)

var_dump($taxRates->toArray()[0]['rate']);
// string(3) "8.1"
```

### Tax Resolver

The resolver implements the `TaxResolverInterface` and returns the [taxes](#tax-collection) for a location: per class the matching rate with the highest priority, on equal priority the most specific one.

```php
use Tobento\Service\Money\Price\PriceFactory;
use Tobento\Service\Money\Tax\TaxLocation;
use Tobento\Service\Money\Tax\TaxRatesFactory;
use Tobento\Service\Money\Tax\TaxResolver;
use Tobento\Service\Money\Tax\TaxResolverInterface;
use Tobento\Service\Money\Tax\TaxesInterface;

$taxRates = new TaxRatesFactory()->createTaxRatesFromArray(rates: [
    ['class_id' => 1, 'rate' => '8.1', 'country_key' => 'CH', 'name' => 'Tax 8.1%'],
    ['class_id' => 1, 'rate' => '19', 'country_key' => 'DE', 'name' => 'Tax 19%'],
]);

$taxResolver = new TaxResolver(rates: $taxRates);

var_dump($taxResolver instanceof TaxResolverInterface);
// bool(true)

$taxes = $taxResolver->resolve(location: new TaxLocation(countryKey: 'DE', postcode: '10115'));

var_dump($taxes instanceof TaxesInterface);
// bool(true)

$price = new PriceFactory(defaultCurrencyKey: 'CHF')
    ->withTaxes(taxes: $taxes)
    ->createPrice(gross: '49.90', tax: 1);

var_dump($price->tax()->name());
// string(7) "Tax 19%"

// no rate for the location, e.g. an export:
$taxes = $taxResolver->resolve(location: new TaxLocation(countryKey: 'US'));
$price = new PriceFactory(defaultCurrencyKey: 'CHF')->withTaxes(taxes: $taxes)->createPrice(gross: '49.90', tax: 1);

var_dump($price->hasTax());
// bool(false)
```

All parameters:

```php
use Tobento\Service\Money\Tax\TaxClassesFactory;
use Tobento\Service\Money\Tax\TaxFactory;

$taxResolver = new TaxResolver(
    // The rates of all classes and locations:
    rates: $taxRates,

    // Used per class without a matching rate, e.g. the shop country. Null for no tax:
    fallbackLocation: new TaxLocation(countryKey: 'CH'),

    // If set, only rates of active classes are used and rates without a name get the class name:
    classes: new TaxClassesFactory()->createTaxClassesFromArray(classes: [['id' => 1, 'name' => 'Normal']]),

    // Creates the taxes:
    taxFactory: new TaxFactory(),
);

var_dump($taxResolver->resolve(location: new TaxLocation(countryKey: 'US'))->get(id: 1)?->name());
// string(8) "Tax 8.1%"
```

**resolve**

Returns the taxes for the location, indexed by the class id, e.g. for `withTaxes()` of the [Price Factory](#price-factory). Classes without a matching rate are missing, so their prices get no tax.

**withFallbackLocation**, **fallbackLocation**, **withClasses** and **classes**

Return a resolver with another fallback location or other classes, null for none. These are methods of the `TaxResolver`, not of the [`TaxResolverInterface`](#tax-resolver).

```php
var_dump($taxResolver->withFallbackLocation(fallbackLocation: null)->fallbackLocation());
// NULL

var_dump($taxResolver->withClasses(classes: null)->classes());
// NULL
```

**TaxLocation**

The location of the customer, e.g. the delivery address: a country, a state and a postcode, each optional. A value not given is null.

```php
$taxLocation = new TaxLocation(countryKey: 'CA', stateKey: 'BC', postcode: 'V6B 1A1');

var_dump($taxLocation->countryKey());
// string(2) "CA"

var_dump($taxLocation->stateKey());
// string(2) "BC"

var_dump($taxLocation->postcode());
// string(7) "V6B 1A1"

var_dump(new TaxLocation(countryKey: 'CH')->stateKey());
// NULL
```

### Combined Tax

Rates with `stack` apply in addition to the rate of the class, e.g. a provincial tax on top of a federal tax. The class then gets a `CombinedTax`, a tax made of taxes. Its rate is the combined rate, so prices calculate net and gross as with a single tax. The [tax breakdown](#tax-breakdown) lists each tax.

```php
use Tobento\Service\Money\Price\PriceFactory;
use Tobento\Service\Money\Tax\TaxLocation;
use Tobento\Service\Money\Tax\TaxRatesFactory;
use Tobento\Service\Money\Tax\TaxResolver;

$taxRates = new TaxRatesFactory()->createTaxRatesFromArray(rates: [
    ['class_id' => 1, 'rate' => '5', 'country_key' => 'CA', 'key' => 'gst', 'name' => 'GST 5%'],
    ['class_id' => 1, 'rate' => '7', 'country_key' => 'CA', 'state_key' => 'BC', 'key' => 'pst', 'name' => 'PST 7%', 'stack' => true],
]);

$taxes = new TaxResolver(rates: $taxRates)->resolve(location: new TaxLocation(countryKey: 'CA', stateKey: 'BC'));
$price = new PriceFactory(defaultCurrencyKey: 'CAD', taxes: $taxes)->createPrice(net: '100', tax: 1);

var_dump($price->tax()->name());
// string(15) "GST 5% + PST 7%"

var_dump($price->gross()->value());
// string(3) "112"
```

**Compound taxes**

Each tax of a combined tax is calculated on the net, unless it is compound. A compound tax is calculated on the net plus the taxes before it, a tax on tax, as some regions require. That's why the order of the taxes matters. On a net of 100 with GST 5% and PST 10%:

- Without compound taxes: GST 5.00 + PST 10.00, a rate of 15 and a gross of 115.00.
- With PST compound: GST 5.00 + PST 10% of 105.00 = 10.50, a rate of 15.5 and a gross of 115.50.

From [tax rates](#tax-rate-interface), the [Tax Resolver](#tax-resolver) puts the winning rate of the class first, then the stacked rates by priority, highest first. A stacked rate with `compound` becomes a compound tax. On the first tax it has no effect, as there are no taxes before it.

Create one directly and set the compound taxes by `withCompound()`:

```php
use Tobento\Service\Money\Number\Number;
use Tobento\Service\Money\Tax\CombinedTax;
use Tobento\Service\Money\Tax\Tax;

$combinedTax = new CombinedTax(
    1,
    new Tax(id: 'gst', rate: new Number(value: '5'), name: 'GST 5%'),
    new Tax(id: 'pst', rate: new Number(value: '10'), name: 'PST 10%'),
)->withCompound('pst')->withName(name: 'GST + PST');

var_dump($combinedTax->rate()->value());
// string(4) "15.5"

var_dump($combinedTax->isCompound(tax: $combinedTax->taxes()->get(id: 'pst')));
// bool(true)

var_dump($combinedTax->name());
// string(9) "GST + PST"
```

`withCompound()` replaces the compound taxes set before, `withName(name: null)` joins the tax names again.

The [tax breakdown](#tax-breakdown) of a price with the combined tax shows the amount per tax:

```php
use Tobento\Service\Money\Currency\CurrencyFactory;
use Tobento\Service\Money\Price\PriceCalculator;
use Tobento\Service\Money\Price\PriceFactory;

$price = new PriceFactory(defaultCurrencyKey: 'CAD')->createPrice(net: '100', tax: $combinedTax);

$taxBreakdown = new PriceCalculator()->taxBreakdown(
    prices: [$price],
    currency: new CurrencyFactory()->createCurrency(key: 'CAD', decimals: 2),
);

foreach ($taxBreakdown as $taxBreakdownItem) {
    echo $taxBreakdownItem->tax()->name().': '.$taxBreakdownItem->taxAmount()->value().PHP_EOL;
}
// GST 5%: 5.00
// PST 10%: 10.50

var_dump($price->gross()->value());
// string(5) "115.5"
```

Its `toArray()` has the type `'combined'` and the taxes, each with `compound`:

```php
var_dump($combinedTax->toArray());
// array(5) { ["type"]=> string(8) "combined" ["id"]=> int(1) ["rate"]=> string(4) "15.5" ["name"]=> string(9) "GST + PST" ["taxes"]=> array(2) { [0]=> array(4) { ["id"]=> string(3) "gst" ["rate"]=> string(1) "5" ["name"]=> string(6) "GST 5%" ["compound"]=> bool(false) } [1]=> array(4) { ["id"]=> string(3) "pst" ["rate"]=> string(2) "10" ["name"]=> string(7) "PST 10%" ["compound"]=> bool(true) } } }
```

### Mixed Tax

The sum of prices with different taxes has a `MixedTax`: it has tax, but no single rate. So it cannot be recalculated, allocated or broken down by tax, which throws. Use the line prices for that. Only a sum of prices all without tax has a `NullTax`.

```php
use Tobento\Service\Money\Number\Number;
use Tobento\Service\Money\Price\PriceCalculator;
use Tobento\Service\Money\Price\PriceFactory;
use Tobento\Service\Money\Tax\MixedTax;
use Tobento\Service\Money\Tax\Tax;

$priceFactory = new PriceFactory(defaultCurrencyKey: 'CHF');

$totalPrice = new PriceCalculator()->sum(
    $priceFactory->createPrice(gross: '49.90', tax: new Tax(id: 1, rate: new Number(value: '8.1'))),
    $priceFactory->createPrice(gross: '12.40', tax: new Tax(id: 2, rate: new Number(value: '2.6'))),
);

var_dump($totalPrice->tax() instanceof MixedTax);
// bool(true)

var_dump($totalPrice->taxAmount()->round(precision: 2)->value()); // the sum of the tax amounts
// string(4) "4.05"

var_dump($totalPrice->tax()->toArray()); // e.g. stored with an order total
// array(4) { ["type"]=> string(5) "mixed" ["id"]=> string(5) "mixed" ["rate"]=> string(1) "0" ["name"]=> string(0) "" }
```

### Tax Breakdown

The tax breakdown implements the `TaxBreakdownInterface`: the net, tax and gross amounts per tax, e.g. for an invoice. Create it by `taxBreakdown()` of the [Price Calculator](#price-calculator). Pass the line prices, not the total.

```php
use Tobento\Service\Money\Currency\CurrencyFactory;
use Tobento\Service\Money\Number\Number;
use Tobento\Service\Money\Price\PriceCalculator;
use Tobento\Service\Money\Price\PriceFactory;
use Tobento\Service\Money\Tax\Breakdown\TaxBreakdownInterface;
use Tobento\Service\Money\Tax\Tax;

$chf = new CurrencyFactory()->createCurrency(key: 'CHF', decimals: 2);
$priceFactory = new PriceFactory(defaultCurrencyKey: 'CHF');

$linePrices = [
    $priceFactory->createPrice(gross: '99.80', tax: new Tax(id: 1, rate: new Number(value: '8.1'), name: 'Tax 8.1%')),
    $priceFactory->createPrice(gross: '37.20', tax: new Tax(id: 2, rate: new Number(value: '2.6'), name: 'Tax 2.6%')),
];

$taxBreakdown = new PriceCalculator()->taxBreakdown(prices: $linePrices, currency: $chf);

var_dump($taxBreakdown instanceof TaxBreakdownInterface);
// bool(true)

foreach ($taxBreakdown as $taxBreakdownItem) {
    echo $taxBreakdownItem->tax()->name().': '.$taxBreakdownItem->net().' + '.$taxBreakdownItem->taxAmount().' = '.$taxBreakdownItem->gross().PHP_EOL;
}
// Tax 8.1%: 92.32 + 7.48 = 99.80
// Tax 2.6%: 36.26 + 0.94 = 37.20
```

The [strategy](#tax-breakdown-strategies) of the calculator decides how the amounts are rounded.

**net**, **gross** and **taxAmount**

Return the totals of all taxes.

```php
var_dump($taxBreakdown->net()->value(), $taxBreakdown->taxAmount()->value(), $taxBreakdown->gross()->value());
// string(6) "128.58"
// string(4) "8.42"
// string(6) "137.00"
```

**currencyKey**

Returns the currency of the amounts.

```php
var_dump($taxBreakdown->currencyKey());
// string(3) "CHF"
```

**all**, **count** and iterating

Return the items per tax, their number, or iterate them. Each item implements the `TaxBreakdownItemInterface` with `tax()`, `net()`, `gross()`, `taxAmount()` and `toArray()`. `parent()` returns the [combined tax](#combined-tax) of an item, null for a single tax. `all()` returns the items indexed by their `key()`: the [identity](#tax-interface) of the tax, for a tax of a combined tax with the identity of the combined tax in front, e.g. `5|12>gst|5`.

```php
var_dump($taxBreakdown->count());
// int(2)

var_dump(array_keys($taxBreakdown->all()));
// array(2) { [0]=> string(5) "1|8.1" [1]=> string(5) "2|2.6" }
```

**toLinePrices**

Returns the items as [line prices](#line-prices) of the type `'tax'`, e.g. to store them as order totals or to show them by the [Price Display](#price-display). For a tax of a [combined tax](#combined-tax), the combined tax is kept in the meta `'tax_parent'`, so `createTaxBreakdownFromLinePrices()` creates the breakdown with it again.

```php
use Tobento\Service\Money\Price\LinePricesInterface;

$taxLinePrices = $taxBreakdown->toLinePrices();

var_dump($taxLinePrices instanceof LinePricesInterface);
// bool(true)

var_dump($taxLinePrices->get(key: 0)?->get()->value());
// string(5) "99.80"
```

**toArray** and **jsonSerialize**

Return the breakdown as an array, e.g. to store it with an order. The taxes are snapshots, so the stored breakdown keeps them.

```php
$storedTaxBreakdown = $taxBreakdown->toArray();
```

**createTaxBreakdownFromArray**

The `TaxBreakdownFactory` implements the `TaxBreakdownFactoryInterface` and creates a stored breakdown again.

```php
use Tobento\Service\Money\Tax\Breakdown\TaxBreakdownFactory;
use Tobento\Service\Money\Tax\Breakdown\TaxBreakdownInterface;

$taxBreakdown = new TaxBreakdownFactory()->createTaxBreakdownFromArray(breakdown: $storedTaxBreakdown);

var_dump($taxBreakdown instanceof TaxBreakdownInterface);
// bool(true)

var_dump($taxBreakdown->taxAmount()->value());
// string(4) "8.42"
```

All parameters of the `TaxBreakdownFactory`, optional and set up by default. Customize them if needed:

```php
use Tobento\Service\Money\Number\NumberFactory;
use Tobento\Service\Money\Tax\Breakdown\TaxBreakdownFactory;
use Tobento\Service\Money\Tax\Breakdown\TaxBreakdownFactoryInterface;
use Tobento\Service\Money\Tax\TaxFactory;

$taxBreakdownFactory = new TaxBreakdownFactory(
    // Creates the tax snapshots, e.g. your own tax factory:
    taxFactory: new TaxFactory(),

    // Creates the numbers:
    numberFactory: new NumberFactory(),
);

var_dump($taxBreakdownFactory instanceof TaxBreakdownFactoryInterface);
// bool(true)
```

An invalid value, e.g. a missing currency key, throws a `TaxBreakdownCreateException`:

```php
use Tobento\Service\Money\Exception\TaxBreakdownCreateException;
use Tobento\Service\Money\Tax\Breakdown\TaxBreakdownFactory;

try {
    $taxBreakdown = new TaxBreakdownFactory()->createTaxBreakdownFromArray(breakdown: ['items' => []]);
} catch (TaxBreakdownCreateException $e) {
    echo $e->getMessage();
    // Tax breakdown requires a currency_key
}
```

Catch it only where values come from outside, e.g. an api or stored data. Values written in your own code need no try/catch: an invalid one is a mistake in the code, which the exception should reveal, so you can fix it.

**createTaxBreakdownFromLinePrices**

Creates a breakdown from tax line prices, e.g. those of `toLinePrices()` stored as order totals. Each price becomes an item from its tax, net and gross. The meta `'tax_parent'` gives the combined tax of an item. All prices are used, whatever their type, so pass only the tax prices. Stored line prices are created again by `createLinePricesFromArray()` of the [Prices Factory](#prices-factory).

```php
use Tobento\Service\Money\Tax\Breakdown\TaxBreakdownFactory;
use Tobento\Service\Money\Tax\Breakdown\TaxBreakdownInterface;

$taxLinePrices = $taxBreakdown->toLinePrices();

$taxBreakdown = new TaxBreakdownFactory()->createTaxBreakdownFromLinePrices(
    // The tax line prices, e.g. the stored tax totals of an order:
    linePrices: $taxLinePrices,

    // The currency of the line prices, also used if there are none:
    currencyKey: 'CHF',
);

var_dump($taxBreakdown instanceof TaxBreakdownInterface);
// bool(true)

var_dump($taxBreakdown->gross()->value());
// string(6) "137.00"
```

A price with another currency throws a `TaxBreakdownCreateException`:

```php
use Tobento\Service\Money\Exception\TaxBreakdownCreateException;
use Tobento\Service\Money\Tax\Breakdown\TaxBreakdownFactory;

try {
    $taxBreakdown = new TaxBreakdownFactory()->createTaxBreakdownFromLinePrices(linePrices: $taxLinePrices, currencyKey: 'EUR');
} catch (TaxBreakdownCreateException $e) {
    echo $e->getMessage();
    // Tax breakdown price currency [CHF] is not [EUR]
}
```

Catch it only where values come from outside, e.g. an api or stored data. Values written in your own code need no try/catch: an invalid one is a mistake in the code, which the exception should reveal, so you can fix it.

**createTaxBreakdown**

Creates a breakdown from items, e.g. amounts you have calculated yourself. The items are passed after the currency key without names, as they are a variadic parameter. One item per tax: the same tax twice throws a `TaxBreakdownCreateException`, as the amounts of one would be missing in the totals.

```php
use Tobento\Service\Money\Number\Number;
use Tobento\Service\Money\Tax\Breakdown\TaxBreakdownFactory;
use Tobento\Service\Money\Tax\Breakdown\TaxBreakdownInterface;
use Tobento\Service\Money\Tax\Breakdown\TaxBreakdownItem;
use Tobento\Service\Money\Tax\Tax;

$taxBreakdown = new TaxBreakdownFactory()->createTaxBreakdown(
    'CHF',
    new TaxBreakdownItem(
        tax: new Tax(id: 1, rate: new Number(value: '8.1'), name: 'Tax 8.1%'),
        net: new Number(value: '100'),
        gross: new Number(value: '108.10'),
    ),
);

var_dump($taxBreakdown instanceof TaxBreakdownInterface);
// bool(true)

var_dump($taxBreakdown->taxAmount()->value());
// string(4) "8.10"
```

### Tax Breakdown Strategies

A strategy implements the `TaxBreakdownStrategyInterface` and decides how the [tax breakdown](#tax-breakdown) rounds. Set it on the [Price Calculator](#price-calculator) by its `taxBreakdownStrategy` parameter or `withTaxBreakdownStrategy()`.

On rounded lines, the strategies may differ by a cent. Three lines of CHF 9.95 net with 8.1% tax, each rounded to CHF 10.76:

```php
use Tobento\Service\Money\Currency\CurrencyFactory;
use Tobento\Service\Money\Number\Number;
use Tobento\Service\Money\Price\PriceCalculator;
use Tobento\Service\Money\Price\PriceFactory;
use Tobento\Service\Money\Tax\Breakdown\GrossTaxBreakdownStrategy;
use Tobento\Service\Money\Tax\Breakdown\LineTaxBreakdownStrategy;
use Tobento\Service\Money\Tax\Breakdown\NetTaxBreakdownStrategy;
use Tobento\Service\Money\Tax\Tax;

$chf = new CurrencyFactory()->createCurrency(key: 'CHF', decimals: 2);
$tax = new Tax(id: 1, rate: new Number(value: '8.1'), name: 'Tax 8.1%');
$calculator = new PriceCalculator();

$roundedLinePrice = $calculator->round(
    price: new PriceFactory(defaultCurrencyKey: 'CHF')->createPrice(net: '9.95', tax: $tax),
    currency: $chf,
);
$roundedLinePrices = [$roundedLinePrice, $roundedLinePrice, $roundedLinePrice];

foreach ([new LineTaxBreakdownStrategy(), new GrossTaxBreakdownStrategy(), new NetTaxBreakdownStrategy()] as $strategy) {
    $strategyTaxBreakdown = $calculator
        ->withTaxBreakdownStrategy(taxBreakdownStrategy: $strategy)
        ->taxBreakdown(prices: $roundedLinePrices, currency: $chf);

    echo $strategyTaxBreakdown->net().' + '.$strategyTaxBreakdown->taxAmount().' = '.$strategyTaxBreakdown->gross().PHP_EOL;
}
// 29.85 + 2.43 = 32.28
// 29.86 + 2.42 = 32.28
// 29.85 + 2.42 = 32.27
```

Which method is required depends on the country and the accounting, so ask your accountant once. Tax authorities often allow both the tax per line and per total.

**LineTaxBreakdownStrategy**

Adds up the rounded line amounts per tax, the tax is gross minus net. The breakdown always matches the lines and the totals of the document, which is why it is the default. Use it if the invoice shows each line, e.g. lines rounded by the currency as in [Cart Rounding and Discounts](#cart-rounding-and-discounts).

```php
$lineTaxBreakdown = $calculator
    ->withTaxBreakdownStrategy(taxBreakdownStrategy: new LineTaxBreakdownStrategy())
    ->taxBreakdown(prices: $roundedLinePrices, currency: $chf);

var_dump($lineTaxBreakdown->taxAmount()->value());
// string(4) "2.43"
```

**GrossTaxBreakdownStrategy**

Keeps the gross total per tax and calculates the tax from it: `gross * rate / (100 + rate)`, rounded. The net is gross minus tax. The gross total stays what the customer paid, the net may differ by a cent from the lines. Use it for prices including tax, e.g. for consumers, if the tax is to be calculated on the total per rate.

```php
$grossTaxBreakdown = $calculator
    ->withTaxBreakdownStrategy(taxBreakdownStrategy: new GrossTaxBreakdownStrategy())
    ->taxBreakdown(prices: $roundedLinePrices, currency: $chf);

var_dump($grossTaxBreakdown->net()->value());
// string(5) "29.86"
```

**NetTaxBreakdownStrategy**

Keeps the net total per tax and calculates the tax on it: `net * rate / 100`, rounded. The gross is net plus tax. The net total matches the lines, the gross may differ by a cent. Use it for net prices, e.g. business invoices adding the tax on top of the net total per rate.

```php
$netTaxBreakdown = $calculator
    ->withTaxBreakdownStrategy(taxBreakdownStrategy: new NetTaxBreakdownStrategy())
    ->taxBreakdown(prices: $roundedLinePrices, currency: $chf);

var_dump($netTaxBreakdown->gross()->value());
// string(5) "32.27"
```

**Custom Strategy**

Extend the `AbstractTaxBreakdownStrategy` and return the net and gross for one tax from the summed effective amounts. It groups the prices per tax, checks the currencies and splits [combined taxes](#combined-tax) into one item per tax. For a completely own breakdown, implement the `TaxBreakdownStrategyInterface` instead.

```php
use Tobento\Service\Money\Currency\CurrencyInterface;
use Tobento\Service\Money\Number\NumberInterface;
use Tobento\Service\Money\Tax\Breakdown\AbstractTaxBreakdownStrategy;
use Tobento\Service\Money\Tax\TaxInterface;

// keeps the gross total and rounds the tax down:
final class GrossTaxDownBreakdownStrategy extends AbstractTaxBreakdownStrategy
{
    protected function amounts(
        TaxInterface $tax,
        NumberInterface $net,
        NumberInterface $gross,
        null|CurrencyInterface $currency,
        RoundingMode $mode,
    ): array {
        $roundedGross = $this->round(amount: $gross, currency: $currency, mode: $mode);
        $taxAmount = $this->round(amount: $this->taxFromGross(gross: $roundedGross, tax: $tax), currency: $currency, mode: RoundingMode::TowardsZero);

        return [$roundedGross->minus(num: $taxAmount), $roundedGross];
    }
}

$customTaxBreakdown = $calculator
    ->withTaxBreakdownStrategy(taxBreakdownStrategy: new GrossTaxDownBreakdownStrategy())
    ->taxBreakdown(prices: $roundedLinePrices, currency: $chf);

var_dump($customTaxBreakdown->taxAmount()->value());
// string(4) "2.41"
```

## Currencies

A currency implements the `CurrencyInterface`: its key, decimals, rounding steps and format. The format is set per currency, not per locale: the symbol placement, the separators and the rounding. So an amount looks the same wherever it is shown, e.g. on a page, in an email or in a PDF, and does not depend on the locale data installed on the server.

The currencies are plain data, so an app may store them, e.g. in a database, and let users edit their format.

```php
use Tobento\Service\Money\Currency\CurrencyFactory;
use Tobento\Service\Money\Currency\CurrencyInterface;

$chf = new CurrencyFactory()->createCurrency(key: 'CHF', symbol: 'CHF', roundingGross: '0.05');

var_dump($chf instanceof CurrencyInterface);
// bool(true)
```

### Currency Factory

The factory implements the `CurrencyFactoryInterface`. It creates currencies implementing the [`CurrencyInterface`](#currency-interface).

```php
use Tobento\Service\Money\Currency\CurrencyFactory;
use Tobento\Service\Money\Currency\CurrencyFactoryInterface;

$currencyFactory = new CurrencyFactory();

var_dump($currencyFactory instanceof CurrencyFactoryInterface);
// bool(true)
```

All parameters, optional and set up by default. Customize them if needed:

```php
use Tobento\Service\Money\Currency\CurrencyFactory;
use Tobento\Service\Money\Number\NumberFactory;

$currencyFactory = new CurrencyFactory(
    // Creates the numbers, e.g. your own number factory:
    numberFactory: new NumberFactory(),
);
```

**createCurrency**

Creates a currency implementing the [`CurrencyInterface`](#currency-interface). All parameters:

```php
use Tobento\Service\Money\Currency\CurrencyInterface;
use Tobento\Service\Money\Currency\SymbolPlacement;

$chf = $currencyFactory->createCurrency(
    // The key, e.g. the ISO code. Prices refer to it by their currency key.
    // Keys are compared exactly, e.g. 'chf' does not find 'CHF':
    key: 'CHF',

    // The name, e.g. for a currency switch:
    name: 'Swiss Franc',

    // The decimals amounts are rounded to, e.g. 0 for JPY:
    decimals: 2,

    // The rounding steps for net and gross amounts, e.g. '0.05' for cash rounding.
    // A number or string, null or zero for none:
    roundingNet: null,
    roundingGross: '0.05',

    // The symbol and where it is shown, before or after the amount:
    symbol: 'CHF',
    symbolPlacement: SymbolPlacement::Before,

    // The text between the symbol and the amount, a space by default, e.g. '' for "$1,234.50".
    // "\u{00A0}", a non-breaking space, keeps them on one line:
    symbolSeparator: ' ',

    // The separators of the formatted amounts:
    thousandSeparator: "'",
    decimalSeparator: '.',
);

var_dump($chf instanceof CurrencyInterface);
// bool(true)
```

An empty key or negative decimals throw a `CurrencyCreateException`:

```php
use Tobento\Service\Money\Exception\CurrencyCreateException;

try {
    $currency = $currencyFactory->createCurrency(key: '');
} catch (CurrencyCreateException $e) {
    echo $e->getMessage();
    // Currency key must not be empty
}
```

Catch it only where values come from outside, e.g. an api or stored data. Values written in your own code need no try/catch: an invalid one is a mistake in the code, which the exception should reveal, so you can fix it.

**createCurrencyFromArray**

Creates a currency implementing the [`CurrencyInterface`](#currency-interface) from an array, e.g. stored currencies. The keys are the parameters of `createCurrency()` in snake case. The `symbol_placement` is `0` for before, `1` for after the amount.

```php
use Tobento\Service\Money\Currency\CurrencyInterface;

$eur = $currencyFactory->createCurrencyFromArray(currency: [
    'key' => 'EUR',
    'name' => 'Euro',
    'decimals' => 2,
    'rounding_net' => '0',
    'rounding_gross' => '0',
    'symbol' => '€',
    'symbol_placement' => 1,
    'symbol_separator' => ' ',
    'thousand_separator' => '.',
    'decimal_separator' => ',',
]);

var_dump($eur instanceof CurrencyInterface);
// bool(true)

var_dump($eur->symbolPlacement()->name);
// string(5) "After"
```

An invalid value throws a `CurrencyCreateException`:

```php
use Tobento\Service\Money\Exception\CurrencyCreateException;

try {
    $currency = $currencyFactory->createCurrencyFromArray(currency: ['key' => 'EUR', 'decimals' => 'two']);
} catch (CurrencyCreateException $e) {
    echo $e->getMessage();
    // Invalid integer value for [decimals]
}
```

Catch it only where values come from outside, e.g. an api or stored data. Values written in your own code need no try/catch: an invalid one is a mistake in the code, which the exception should reveal, so you can fix it.

### Currency Interface

The examples below use the `$chf` created by `createCurrency()` of the [Currency Factory](#currency-factory).

**key**, **name** and **decimals**

```php
var_dump($chf->key(), $chf->name(), $chf->decimals());
// string(3) "CHF"
// string(11) "Swiss Franc"
// int(2)
```

**roundingNet** and **roundingGross**

Return the rounding steps as [numbers](#number-interface), null for none, used by `round()` of the [Price Calculator](#price-calculator).

```php
use Tobento\Service\Money\Number\NumberInterface;

var_dump($chf->roundingNet());
// NULL

var_dump($chf->roundingGross() instanceof NumberInterface);
// bool(true)

var_dump($chf->roundingGross()?->value());
// string(4) "0.05"
```

**symbol**, **symbolPlacement**, **symbolSeparator**, **thousandSeparator** and **decimalSeparator**

Return the format, used by the [Currency Formatter](#currency-formatter).

```php
var_dump($chf->symbol());
// string(3) "CHF"

var_dump($chf->symbolPlacement()->name);
// string(6) "Before"

var_dump($chf->symbolSeparator());
// string(1) " "

var_dump($chf->thousandSeparator());
// string(1) "'"

var_dump($chf->decimalSeparator());
// string(1) "."
```

**toMinorUnits** and **fromMinorUnits**

Return an amount in minor units, e.g. cents for a payment gateway, or the other way round. An amount too large for an integer throws an `OverflowException`.

```php
use Tobento\Service\Money\Number\Number;

var_dump($chf->toMinorUnits(number: new Number(value: '108.10')));
// int(10810)

var_dump($chf->fromMinorUnits(amount: 10810)->value());
// string(6) "108.10"
```

**toArray** and **jsonSerialize**

Returns the currency as an array, e.g. to store it. `json_encode()` outputs the same array, e.g. for an api.

```php
var_dump($chf->toArray()['rounding_gross']);
// string(4) "0.05"

echo json_encode($chf);
// {"key":"CHF","name":"Swiss Franc","decimals":2,"rounding_net":null,"rounding_gross":"0.05","symbol":"CHF","symbol_placement":0,"symbol_separator":" ","thousand_separator":"'","decimal_separator":"."}
```

### Currency Collection

A collection of currencies implementing the `CurrenciesInterface`, indexed by their keys, with a default currency. The `CurrenciesFactory` implements the `CurrenciesFactoryInterface` and creates it.

```php
use Tobento\Service\Money\Currency\CurrenciesFactory;
use Tobento\Service\Money\Currency\CurrenciesInterface;

$currencies = new CurrenciesFactory()->createCurrenciesFromArray(currencies: [
    [
        'key' => 'CHF',
        'name' => 'Swiss Franc',
        'symbol' => 'CHF',
        'rounding_gross' => '0.05',
        // the default currency, otherwise the first:
        'default' => true,
    ],
    ['key' => 'EUR', 'name' => 'Euro', 'symbol' => '€', 'symbol_placement' => 1, 'thousand_separator' => '.', 'decimal_separator' => ','],
]);

var_dump($currencies instanceof CurrenciesInterface);
// bool(true)
```

All parameters of the `CurrenciesFactory`, optional and set up by default. Customize them if needed:

```php
use Tobento\Service\Money\Currency\CurrenciesFactory;
use Tobento\Service\Money\Currency\CurrenciesFactoryInterface;
use Tobento\Service\Money\Currency\CurrencyFactory;

$currenciesFactory = new CurrenciesFactory(
    // Creates each currency, e.g. your own currency factory:
    currencyFactory: new CurrencyFactory(),
);

var_dump($currenciesFactory instanceof CurrenciesFactoryInterface);
// bool(true)
```

**createCurrenciesFromArray** and **createCurrencies**

Create the currencies from an array of currencies, with the keys of `createCurrencyFromArray()` of the [Currency Factory](#currency-factory) and `'default'`, or from currency objects. An invalid currency throws a `CurrencyCreateException` of the [Currency Factory](#currency-factory).

```php
use Tobento\Service\Money\Currency\CurrenciesFactory;
use Tobento\Service\Money\Currency\CurrenciesInterface;
use Tobento\Service\Money\Currency\CurrencyFactory;

$singleCurrencies = new CurrenciesFactory()->createCurrencies(
    new CurrencyFactory()->createCurrency(key: 'CHF'),
);

var_dump($singleCurrencies instanceof CurrenciesInterface);
// bool(true)

var_dump($singleCurrencies->count());
// int(1)
```

**default** and **withDefault**

The default currency: the currency of prices without a currency key and the fallback of the [current currency](#current-currency). It is the currency set by `withDefault()`, otherwise the first one. So the first one becomes the default if none was set or the default was removed, e.g. by `except()`. `withDefault()` of an unknown key throws an `InvalidArgumentException`. `default()` without any currency throws a `LogicException`.

```php
use Tobento\Service\Money\Currency\CurrencyInterface;

var_dump($currencies->default() instanceof CurrencyInterface);
// bool(true)

var_dump($currencies->default()->key());
// string(3) "CHF"

var_dump($currencies->withDefault(key: 'EUR')->default()->key());
// string(3) "EUR"

var_dump($currencies->except('CHF')->default()->key()); // the default removed, the first one
// string(3) "EUR"
```

**get** and **has**

Return the currency of the key, null if none, or whether it exists.

```php
use Tobento\Service\Money\Currency\CurrencyInterface;

var_dump($currencies->get(key: 'EUR') instanceof CurrencyInterface);
// bool(true)

var_dump($currencies->get(key: 'EUR')?->symbol());
// string(3) "€"

var_dump($currencies->has(key: 'USD'));
// bool(false)
```

**only** and **except**

Return the currencies of the keys only, or without them, e.g. the currencies a shop accepts.

```php
var_dump(array_keys($currencies->only('CHF')->all()));
// array(1) { [0]=> string(3) "CHF" }

var_dump(array_keys($currencies->except('CHF')->all()));
// array(1) { [0]=> string(3) "EUR" }
```

**filter** and **sort**

Return the currencies the callback returns true for, or sorted by the callback, e.g. by name for a currency switcher. Both keep the keys. If the default currency is filtered out, the first one becomes the default. `sort()` keeps the default, also if it was the first one.

```php
use Tobento\Service\Money\Currency\CurrencyInterface;

$euroCurrencies = $currencies->filter(fn (CurrencyInterface $currency): bool => $currency->symbol() === '€');

var_dump(array_keys($euroCurrencies->all()));
// array(1) { [0]=> string(3) "EUR" }

$sortedCurrencies = $currencies->sort(fn (CurrencyInterface $a, CurrencyInterface $b): int => $a->name() <=> $b->name());

var_dump(array_keys($sortedCurrencies->all()));
// array(2) { [0]=> string(3) "EUR" [1]=> string(3) "CHF" }

var_dump($sortedCurrencies->default()->key());
// string(3) "CHF"
```

**withCurrencies** and **withAddedCurrency**

Return the currencies with all of them replaced, or with currencies added. An added currency with an existing key replaces it. If the default currency is gone, the first one becomes the default.

```php
use Tobento\Service\Money\Currency\CurrencyFactory;

$usd = new CurrencyFactory()->createCurrency(key: 'USD');

var_dump($currencies->withAddedCurrency($usd)->count());
// int(3)

var_dump($currencies->withCurrencies($usd)->default()->key());
// string(3) "USD"
```

**toArray** and **jsonSerialize**

Return the currencies as arrays, indexed by their key, the default one with `'default' => true`. `createCurrenciesFromArray()` creates them again, with the same default.

```php
var_dump($currencies->toArray()['CHF']['default']);
// bool(true)

var_dump(new CurrenciesFactory()->createCurrenciesFromArray(currencies: $currencies->toArray())->default()->key());
// string(3) "CHF"
```

**first**, **all**, **count** and iterating

```php
use Tobento\Service\Money\Currency\CurrencyInterface;

var_dump($currencies->first() instanceof CurrencyInterface);
// bool(true)

var_dump($currencies->first()?->key());
// string(3) "CHF"

foreach ($currencies as $key => $currency) {
    echo $key.': '.$currency->name().PHP_EOL;
}
// CHF: Swiss Franc
// EUR: Euro
```

### Exchange Rate Factory

The factory implements the `ExchangeRateFactoryInterface`. It creates exchange rates implementing the [`ExchangeRateInterface`](#exchange-rate-interface).

```php
use Tobento\Service\Money\Currency\ExchangeRateFactory;
use Tobento\Service\Money\Currency\ExchangeRateFactoryInterface;

$exchangeRateFactory = new ExchangeRateFactory();

var_dump($exchangeRateFactory instanceof ExchangeRateFactoryInterface);
// bool(true)
```

All parameters, optional and set up by default. Customize them if needed:

```php
use Tobento\Service\Money\Currency\ExchangeRateFactory;
use Tobento\Service\Money\Number\NumberFactory;

$exchangeRateFactory = new ExchangeRateFactory(
    // Creates the numbers, e.g. your own number factory:
    numberFactory: new NumberFactory(),
);
```

**createExchangeRate**

Creates an exchange rate implementing the [`ExchangeRateInterface`](#exchange-rate-interface). All parameters:

```php
use Tobento\Service\Money\Currency\ExchangeRateInterface;

$exchangeRate = $exchangeRateFactory->createExchangeRate(
    // The currency converted from and to:
    from: 'CHF',
    to: 'EUR',

    // The rate to multiply an amount of the from currency with, greater than zero.
    // A number, string or int:
    rate: '0.96',

    // The date the rate applies to, a DateTimeInterface or a string, null if unknown:
    date: '2026-12-01',
);

var_dump($exchangeRate instanceof ExchangeRateInterface);
// bool(true)
```

**createExchangeRateFromArray**

Creates an exchange rate from an array, e.g. stored with a price or written by `toArray()`. The keys are `from`, `to`, `rate` and `date`.

```php
use Tobento\Service\Money\Currency\ExchangeRateInterface;

$exchangeRate = $exchangeRateFactory->createExchangeRateFromArray(exchangeRate: [
    'from' => 'CHF',
    'to' => 'EUR',
    'rate' => '0.96',
    'date' => '2026-12-01T00:00:00+00:00',
]);

var_dump($exchangeRate instanceof ExchangeRateInterface);
// bool(true)
```

An invalid value, e.g. a rate of zero, throws an `ExchangeRateCreateException`:

```php
use Tobento\Service\Money\Exception\ExchangeRateCreateException;

try {
    $exchangeRate = $exchangeRateFactory->createExchangeRateFromArray(exchangeRate: ['from' => 'CHF', 'to' => 'EUR', 'rate' => '0']);
} catch (ExchangeRateCreateException $e) {
    echo $e->getMessage();
    // Exchange rate [0] must be greater than zero
}
```

Catch it only where values come from outside, e.g. an api or stored data. Values written in your own code need no try/catch: an invalid one is a mistake in the code, which the exception should reveal, so you can fix it.

### Exchange Rate Interface

An exchange rate implements the `ExchangeRateInterface`: the rate from one currency to another, e.g. stored with an order. The [Exchange Rate Factory](#exchange-rate-factory) creates it.

```php
use Tobento\Service\Money\Currency\ExchangeRateFactory;

$exchangeRate = new ExchangeRateFactory()->createExchangeRate(from: 'CHF', to: 'EUR', rate: '0.96', date: '2026-12-01');
```

**from**

Returns the currency key converted from.

```php
var_dump($exchangeRate->from());
// string(3) "CHF"
```

**to**

Returns the currency key converted to.

```php
var_dump($exchangeRate->to());
// string(3) "EUR"
```

**rate**

Returns the rate as a [number](#number-interface): 1 CHF = 0.96 EUR.

```php
use Tobento\Service\Money\Number\NumberInterface;

var_dump($exchangeRate->rate() instanceof NumberInterface);
// bool(true)

var_dump($exchangeRate->rate()->value());
// string(4) "0.96"
```

**date**

Returns the date the rate applies to, null if unknown.

```php
var_dump($exchangeRate->date() instanceof DateTimeImmutable);
// bool(true)

var_dump($exchangeRate->date()?->format('Y-m-d'));
// string(10) "2026-12-01"
```

**inverse**

Returns the rate the other way round, e.g. EUR to CHF.

```php
use Tobento\Service\Money\Currency\ExchangeRateInterface;

var_dump($exchangeRate->inverse() instanceof ExchangeRateInterface);
// bool(true)

var_dump($exchangeRate->inverse()->rate()->round(precision: 4)->value());
// string(6) "1.0417"
```

**toArray** and **jsonSerialize**

Returns the rate as an array, e.g. stored with a price. The keys are `from`, `to`, `rate` and `date`, the date in the ATOM format. `createExchangeRateFromArray()` of the [Exchange Rate Factory](#exchange-rate-factory) creates it again. `json_encode()` outputs the same array.

```php
$storedRate = $exchangeRate->toArray();

var_dump($storedRate['rate']);
// string(4) "0.96"
```

### Exchange Rates

`ExchangeRates` implements the `ExchangeRatesInterface`: rates relative to a base currency, e.g. the daily rates of a bank. [Inverse and cross rates](#inverse-and-cross-rates) are calculated. The [Currency Converter](#currency-converter) converts by them.

```php
use Tobento\Service\Money\Currency\ExchangeRates;
use Tobento\Service\Money\Currency\ExchangeRatesInterface;

$exchangeRates = new ExchangeRates(
    // The base currency key:
    base: 'CHF',

    // The rates relative to the base by currency key, greater than zero.
    // A number or string, 1 CHF = 0.96 EUR:
    rates: ['EUR' => '0.96', 'USD' => '1.12'],

    // The date the rates apply to, e.g. when they were updated, null if unknown:
    date: new DateTimeImmutable('2026-12-01'),
);

var_dump($exchangeRates instanceof ExchangeRatesInterface);
// bool(true)
```

An empty base or a rate of zero or less throws an `InvalidArgumentException`.

**has** and **rate**

Return whether a rate from one currency to another exists, and the [exchange rate](#exchange-rate-interface) with the date of the rates. The [inverse and cross rates](#inverse-and-cross-rates) are calculated.

```php
use Tobento\Service\Money\Currency\ExchangeRateInterface;

var_dump($exchangeRates->has(from: 'EUR', to: 'USD'));
// bool(true)

$exchangeRate = $exchangeRates->rate(from: 'EUR', to: 'USD');

var_dump($exchangeRate instanceof ExchangeRateInterface);
// bool(true)

var_dump($exchangeRate->rate()->round(precision: 4)->value()); // 1.12 / 0.96
// string(6) "1.1667"
```

A missing rate throws an `ExchangeRateNotFoundException`, a missing configuration. Check it before by `has()`.

**withAddedRate** and **withDate**

Return new rates with the rate of a currency added, replacing the one of the same currency, or with the date replaced.

```php
$exchangeRates = $exchangeRates
    ->withAddedRate(currencyKey: 'GBP', rate: '0.84')
    ->withDate(date: new DateTimeImmutable('2026-12-02'));
```

**base**

Returns the base currency key.

```php
var_dump($exchangeRates->base());
// string(3) "CHF"
```

**date**

Returns the date the rates apply to, null if unknown.

```php
var_dump($exchangeRates->date() instanceof DateTimeImmutable);
// bool(true)

var_dump($exchangeRates->date()?->format('Y-m-d'));
// string(10) "2026-12-02"
```

**all**

Returns all rates relative to the base by currency key, each a [number](#number-interface).

```php
use Tobento\Service\Money\Number\NumberInterface;

var_dump(count($exchangeRates->all()));
// int(3)

var_dump($exchangeRates->all()['GBP'] instanceof NumberInterface);
// bool(true)

var_dump($exchangeRates->all()['GBP']->value());
// string(4) "0.84"
```

### Composite Exchange Rates

`CompositeExchangeRates` implements the `ExchangeRatesInterface` and combines several [exchange rates](#exchange-rates) in order of priority. The first one with the rate wins. Rates are not [chained](#inverse-and-cross-rates) across them.

```php
use Tobento\Service\Money\Currency\CompositeExchangeRates;
use Tobento\Service\Money\Currency\CurrencyConverter;
use Tobento\Service\Money\Currency\ExchangeRates;
use Tobento\Service\Money\Currency\ExchangeRatesInterface;
use Tobento\Service\Money\Price\PriceCalculator;
use Tobento\Service\Money\Price\PriceFactory;

// manual rates, e.g. from the admin. 1 CHF = 0.96 EUR:
$manualRates = new ExchangeRates(base: 'CHF', rates: ['EUR' => '0.96']);

// e.g. stored daily rates of a bank:
$bankRates = new ExchangeRates(base: 'EUR', rates: ['CHF' => '1.05', 'USD' => '1.08'], date: new DateTimeImmutable('today'));

// the manual rates first:
$exchangeRates = new CompositeExchangeRates($manualRates, $bankRates);

var_dump($exchangeRates instanceof ExchangeRatesInterface);
// bool(true)

$calculator = new PriceCalculator(currencyConverter: new CurrencyConverter(rates: $exchangeRates));
$priceFactory = new PriceFactory(defaultCurrencyKey: 'CHF', calculator: $calculator);

$eurPrice = $calculator->convert(price: $priceFactory->createPrice(gross: '50.00'), currencyKey: 'EUR');

var_dump($eurPrice->gross()->round(precision: 2)->value());
// string(5) "48.00"

var_dump($eurPrice->exchangeRate()?->rate()->value()); // kept, e.g. for the order
// string(4) "0.96"
```

**has** and **rate**

Return whether one of the exchange rates has a rate from one currency to another, and the [exchange rate](#exchange-rate-interface) of the first one having it.

```php
var_dump($exchangeRates->has(from: 'EUR', to: 'USD'));
// bool(true)

var_dump($exchangeRates->rate(from: 'EUR', to: 'USD')->rate()->value()); // from the bank rates
// string(4) "1.08"
```

A missing rate throws an `ExchangeRateNotFoundException`, a missing configuration. Check it before by `has()`.

**withRates**, **withAddedRates** and **withoutRates**

Return new composite exchange rates with the exchange rates replaced, added with the lowest priority or removed. `withoutRates()` removes the same instances.

```php
$fallbackRates = new ExchangeRates(base: 'CHF', rates: ['GBP' => '0.84']);

$exchangeRates = $exchangeRates
    ->withAddedRates($fallbackRates)
    ->withoutRates($manualRates);

var_dump($exchangeRates->rate(from: 'CHF', to: 'EUR')->rate()->round(precision: 4)->value()); // from the bank rates
// string(6) "0.9524"

$exchangeRates = $exchangeRates->withRates($manualRates, $bankRates);
```

**all**

Returns all exchange rates in order of priority.

```php
use Tobento\Service\Money\Currency\ExchangeRatesInterface;

var_dump($exchangeRates->all()[0] instanceof ExchangeRatesInterface);
// bool(true)

var_dump(count($exchangeRates->all()));
// int(2)
```

### Inverse and Cross Rates

[Exchange rates](#exchange-rates) store each rate relative to the base currency only. The others are calculated:

- the inverse rate, the other way round, e.g. EUR to CHF from CHF to EUR,
- the cross rate between two other currencies, through the base, e.g. EUR to USD from CHF to EUR and CHF to USD.

So each currency needs one rate only, not one for each pair.

```php
use Tobento\Service\Money\Currency\ExchangeRates;

$chfRates = new ExchangeRates(base: 'CHF', rates: ['EUR' => '0.96', 'USD' => '1.12']);

// stored, 1 CHF = 0.96 EUR:
var_dump($chfRates->rate(from: 'CHF', to: 'EUR')->rate()->value());
// string(4) "0.96"

// the inverse, 1 / 0.96:
var_dump($chfRates->rate(from: 'EUR', to: 'CHF')->rate()->round(precision: 4)->value());
// string(6) "1.0417"

// the cross rate through CHF, 1.12 / 0.96:
var_dump($chfRates->rate(from: 'EUR', to: 'USD')->rate()->round(precision: 4)->value());
// string(6) "1.1667"
```

[Composite exchange rates](#composite-exchange-rates) do not chain rates across their exchange rates. A rate comes from one exchange rates only, so it keeps its date and source, e.g. stored with an order. CHF to USD needs exchange rates having both currencies:

```php
use Tobento\Service\Money\Currency\CompositeExchangeRates;
use Tobento\Service\Money\Currency\ExchangeRates;

$combinedRates = new CompositeExchangeRates(
    new ExchangeRates(base: 'CHF', rates: ['EUR' => '0.96']),
    new ExchangeRates(base: 'EUR', rates: ['USD' => '1.08']),
);

// not chained from CHF to EUR of the first and EUR to USD of the second:
var_dump($combinedRates->has(from: 'CHF', to: 'USD'));
// bool(false)

// with CHF in the second, it is a cross rate of the second, 1.08 / 1.05:
$combinedRates = $combinedRates->withAddedRates(
    new ExchangeRates(base: 'EUR', rates: ['CHF' => '1.05', 'USD' => '1.08']),
);

var_dump($combinedRates->rate(from: 'CHF', to: 'USD')->rate()->round(precision: 4)->value());
// string(6) "1.0286"
```

### Currency Converter

The converter implements the `CurrencyConverterInterface` and converts amounts by the [exchange rates](#exchange-rates). The [Price Calculator](#price-calculator) uses it to convert prices.

```php
use Tobento\Service\Money\Currency\CurrencyConverter;
use Tobento\Service\Money\Currency\CurrencyConverterInterface;
use Tobento\Service\Money\Currency\ExchangeRates;
use Tobento\Service\Money\Number\Number;

$converter = new CurrencyConverter(rates: new ExchangeRates(base: 'CHF', rates: ['EUR' => '0.96']));

var_dump($converter instanceof CurrencyConverterInterface);
// bool(true)
```

**convert**

Returns the converted amount, unrounded. A missing rate throws an `ExchangeRateNotFoundException`.

```php
var_dump($converter->convert(amount: new Number(value: '50'), from: 'CHF', to: 'EUR')->value());
// string(5) "48.00"
```

**canConvert**

Returns whether the converter has a rate from one currency to the other, always true for the same currency. It is not required before `convert()`, which throws an `ExchangeRateNotFoundException` without a rate. Use it where a missing rate is not an error, e.g. to list only the currencies a currency switcher can convert to.

```php
var_dump($converter->canConvert(from: 'CHF', to: 'EUR'));
// bool(true)

var_dump($converter->canConvert(from: 'CHF', to: 'USD'));
// bool(false)

var_dump($converter->canConvert(from: 'CHF', to: 'CHF'));
// bool(true)
```

**rate**

Returns the [exchange rate](#exchange-rate-interface), e.g. to convert several amounts with the same rate and store it with an order. A missing rate throws an `ExchangeRateNotFoundException`.

```php
use Tobento\Service\Money\Currency\ExchangeRateInterface;

var_dump($converter->rate(from: 'CHF', to: 'EUR') instanceof ExchangeRateInterface);
// bool(true)

var_dump($converter->rate(from: 'CHF', to: 'EUR')->rate()->value());
// string(4) "0.96"
```

**rates**

Returns the [exchange rates](#exchange-rates) of the converter. It is a method of the `CurrencyConverter`, not of the `CurrencyConverterInterface`.

```php
use Tobento\Service\Money\Currency\ExchangeRatesInterface;

var_dump($converter->rates() instanceof ExchangeRatesInterface);
// bool(true)
```

### Current Currency

The current currency implements the `CurrentCurrencyInterface`: the currency a visitor sees prices in. Classes showing or calculating prices take the interface, so they need not know where the currency comes from. `CurrentCurrency` is a fixed one, e.g. in a shop with one currency or in a command. The [Resolving Current Currency](#resolving-current-currency) resolves it per request.

```php
use Tobento\Service\Money\Currency\CurrencyFactory;
use Tobento\Service\Money\Currency\CurrentCurrency;
use Tobento\Service\Money\Currency\CurrentCurrencyInterface;

$currentCurrency = new CurrentCurrency(
    // The current currency:
    currency: new CurrencyFactory()->createCurrency(key: 'CHF'),
);

var_dump($currentCurrency instanceof CurrentCurrencyInterface);
// bool(true)
```

**key**

Returns the key of the current currency.

```php
var_dump($currentCurrency->key());
// string(3) "CHF"
```

**currency**

Returns the current [currency](#currency-interface), e.g. to format an amount.

```php
use Tobento\Service\Money\Currency\CurrencyInterface;

var_dump($currentCurrency->currency() instanceof CurrencyInterface);
// bool(true)
```

### Resolving Current Currency

`ResolvingCurrentCurrency` implements the `CurrentCurrencyInterface` and resolves the current currency from sources, e.g. the choice of the visitor in the session, the preference of the user or the country.

- Each source is a callable returning a currency key or null. The first key of an existing currency wins.
- Keys of currencies not in the collection are ignored, e.g. an old key in the session. So only the specified currencies can be current, e.g. those of a domain.
- If no source matches, the [default currency](#currency-collection) is current.
- The sources are called once on first use, not on creating. So the request and session only need to exist by then, and every place gets the same currency.

```php
use Tobento\Service\Money\Currency\CurrenciesFactory;
use Tobento\Service\Money\Currency\CurrentCurrencyInterface;
use Tobento\Service\Money\Currency\ResolvingCurrentCurrency;

$currencies = new CurrenciesFactory()->createCurrenciesFromArray(currencies: [
    ['key' => 'CHF', 'default' => true],
    ['key' => 'EUR'],
]);

$session = ['currency' => 'USD'];
$userCurrencyKey = 'EUR';

$currentCurrency = new ResolvingCurrentCurrency(
    // The allowed currencies, the default is current if no source matches:
    $currencies,

    // The sources in order of priority, each returning a currency key or null.
    // The choice of the visitor, 'USD' is ignored as not allowed:
    fn (): null|string => $session['currency'] ?? null,
    // then the preference of the user:
    fn (): null|string => $userCurrencyKey,
);

var_dump($currentCurrency instanceof CurrentCurrencyInterface);
// bool(true)

var_dump($currentCurrency->key());
// string(3) "EUR"
```

A source can be an invokable class, e.g. the currency of the country of the visitor:

```php
final class CountryCurrency
{
    public function __construct(
        private null|string $countryKey,
        private array $currencyKeys = ['DE' => 'EUR', 'AT' => 'EUR'],
    ) {}

    public function __invoke(): null|string
    {
        return $this->currencyKeys[$this->countryKey] ?? null;
    }
}

$currentCurrency = new ResolvingCurrentCurrency($currencies, new CountryCurrency(countryKey: 'AT'));

var_dump($currentCurrency->key());
// string(3) "EUR"

$currentCurrency = new ResolvingCurrentCurrency($currencies, new CountryCurrency(countryKey: 'CH'));

var_dump($currentCurrency->key()); // no source matches, the default
// string(3) "CHF"
```

**key** and **currency**

The same as of the [Current Currency](#current-currency). The first call resolves the currency.

### Prices in Other Currencies

`withCurrency()` of the [Prices Factory](#prices-factory) selects the prices in the currency. A price in that currency is a fixed price, used as is. Otherwise the default currency price is converted and rounded by the currency.

```php
use Tobento\Service\Money\Currency\CurrenciesFactory;
use Tobento\Service\Money\Currency\CurrencyConverter;
use Tobento\Service\Money\Currency\ExchangeRates;
use Tobento\Service\Money\Price\PriceCalculator;
use Tobento\Service\Money\Price\PriceFactory;
use Tobento\Service\Money\Price\PricesFactory;

$eur = new CurrenciesFactory()->createCurrenciesFromArray(currencies: [
    ['key' => 'CHF', 'default' => true],
    ['key' => 'EUR', 'decimals' => 2],
])->get(key: 'EUR');

$calculator = new PriceCalculator(currencyConverter: new CurrencyConverter(rates: new ExchangeRates(base: 'CHF', rates: ['EUR' => '0.95'])));
$pricesFactory = new PricesFactory(priceFactory: new PriceFactory(defaultCurrencyKey: 'CHF', calculator: $calculator))
    ->withCurrency(currency: $eur);

$fixedPrices = $pricesFactory->createPricesFromArray(prices: [
    ['gross' => '49.90'],
    ['gross' => '47.00', 'currency_key' => 'EUR'],
]);

var_dump($fixedPrices->find()->gross()->value());
// string(5) "47.00"

$convertedPrices = $pricesFactory->createPricesFromArray(prices: [['gross' => '49.90']]);

var_dump($convertedPrices->find()->gross()->value());
// string(5) "47.41"
```

Without a currency converter in the calculator of the [Price Factory](#price-factory), a price that needs converting throws a `LogicException` on `find()`, a missing configuration.

## Formatting

### Price Formatter

The formatter implements the `PriceFormatterInterface` and builds the html of a price from parts. Each part is a span with a class for styling. It is immutable: each method returns a new formatter, the output is rendered by `__toString()`. All values are escaped, e.g. the currency symbols, the unit labels and the messages. So output it as is in a view, without escaping it again, which would show the elements as text.

Each number is a `data` element with its value for scripts, e.g. `value="1249.90"` for "1.249,90", rounded like the shown number. A space between the currency and the number is a non-breaking space, so they do not break apart in a narrow column. The [raw](#price-formatter) text keeps the normal space.

```php
use Tobento\Service\Money\Currency\CurrenciesFactory;
use Tobento\Service\Money\Number\Number;
use Tobento\Service\Money\Price\PriceFactory;
use Tobento\Service\Money\Price\PriceFormatter;
use Tobento\Service\Money\Price\PriceFormatterInterface;
use Tobento\Service\Money\Tax\Tax;

$priceFormatter = new PriceFormatter(
    currencies: new CurrenciesFactory()->createCurrenciesFromArray(currencies: [['key' => 'CHF', 'symbol' => 'CHF']]),
);

var_dump($priceFormatter instanceof PriceFormatterInterface);
// bool(true)

// CHF 108.10 with 8.1% tax and a discount of 20%:
$price = new PriceFactory(defaultCurrencyKey: 'CHF')->createPrice(
    gross: '108.10',
    tax: new Tax(id: 1, rate: new Number(value: '8.1')),
    percentage: '20',
);

echo $priceFormatter->price(price: $price)->get()->tax(withRate: true)->old()->savings();
// <span class="price-discount"><span class="price-currency">CHF</span>&nbsp;<data class="price-number" value="86.48">86.48</data></span>
// <span class="price-tax">incl. 8.1% tax</span>
// <span class="price-old"><span class="price-currency">CHF</span>&nbsp;<data class="price-number" value="108.10">108.10</data></span>
// <span class="price-savings">-20%</span>
```

The parts are separated by a space. The examples below show one part each, with `raw()` or without the currency where the html would repeat.

All parameters:

```php
use Tobento\Service\Money\Currency\CurrencyFormatter;

$priceFormatter = new PriceFormatter(
    // The currencies formatting the amounts, by the currency key of the price.
    // A currency missing is formatted with its key as symbol:
    currencies: new CurrenciesFactory()->createCurrenciesFromArray(currencies: [['key' => 'CHF', 'symbol' => 'CHF']]),

    // Formats the amounts by the currency:
    currencyFormatter: new CurrencyFormatter(),

    // The texts, already translated, e.g. by the app:
    messages: [
        'inclTax' => 'incl. tax',
        'inclTaxRate' => 'incl. :rate% tax',
        'exclTax' => 'excl. tax',
        'exclTaxRate' => 'excl. :rate% tax',
        'savingsPercentage' => '-:percentage%',
        'savingsAmount' => '-:amount',
        'unit' => '/ :unit',
        'taxAmount' => ':amount',
    ],

    // The rounding of the amounts to the currency decimals:
    mode: RoundingMode::HalfAwayFromZero,
);
```

**price**

Returns a formatter for the price, with an empty output. Start every price with it.

```php
echo $priceFormatter->price(price: $price)->raw();
// CHF 86.48
```

**get**

Adds the effective price: the discount if any, highlighted by the class `price-discount`, otherwise the regular price. `discount: false` always uses `price-regular`, e.g. without the old price next to it. The amount is gross or net by `usesGross()` of the price, or `'gross'` or `'net'`.

```php
echo $priceFormatter->price(price: $price)->currency(show: false)->get(amount: 'net');
// <span class="price-discount"><data class="price-number" value="80.00">80.00</data></span>
```

**old**

Adds the regular price as old price on a discount, class `price-old`. With a `regular` price, e.g. the [lowest price](#price-history) of the last 30 days, its effective amount is shown instead, only if higher. A `regular` price in another currency is not comparable and shows no old price, e.g. a history price from before a currency change.

```php
echo $priceFormatter->price(price: $price)->currency(show: false)->old();
// <span class="price-old"><data class="price-number" value="108.10">108.10</data></span>
```

**regular** and **discount**

Add the regular or the discount amount, classes `price-regular` and `price-discount`.

```php
echo $priceFormatter->price(price: $price)->currency(show: false)->regular()->discount();
// <span class="price-regular"><data class="price-number" value="108.10">108.10</data></span>
// <span class="price-discount"><data class="price-number" value="86.48">86.48</data></span>
```

**savings**

Adds the saving on a discount, class `price-savings`: the percentage, or the amount by `amount: true`. The `quantity` multiplies the amount, e.g. for a line.

```php
echo $priceFormatter->price(price: $price)->savings(amount: true, quantity: 2);
// <span class="price-savings">-<span class="price-currency">CHF</span>&nbsp;<data class="price-number" value="43.24">43.24</data></span>
```

**tax**

Adds "incl. tax" for gross or "excl. tax" for net amounts, class `price-tax`. With the rate, the messages `inclTaxRate` and `exclTaxRate` are used. Nothing for a price without tax, no rate for a [MixedTax](#mixed-tax).

```php
echo $priceFormatter->price(price: $price)->tax(withRate: true, amount: 'net');
// <span class="price-tax">excl. 8.1% tax</span>
```

**taxAmount**

Adds the tax amount of the effective price, class `price-tax-amount`, with the message `taxAmount`, e.g. "VAT :amount".

```php
echo $priceFormatter->price(price: $price)->currency(show: false)->taxAmount();
// <span class="price-tax-amount"><data class="price-number" value="6.48">6.48</data></span>

echo $priceFormatter->withMessages(messages: ['taxAmount' => 'VAT :amount'])->price(price: $price)->currency(show: false)->taxAmount();
// <span class="price-tax-amount">VAT <data class="price-number" value="6.48">6.48</data></span>
```

**unit**

Adds the [unit](#price-unit) of a unit price, e.g. "/ 100 g", class `price-unit`. Nothing for a price without unit.

```php
use Tobento\Service\Money\Price\PriceCalculator;
use Tobento\Service\Money\Price\PriceUnitFactory;

$unitPrice = new PriceCalculator()->unitPrice(
    price: new PriceFactory(defaultCurrencyKey: 'CHF')->createPrice(gross: '12.40'),
    unit: new PriceUnitFactory()->createPriceUnit(size: '250', per: '100', label: 'g'),
);

echo $priceFormatter->price(price: $unitPrice)->get()->unit();
// <span class="price-regular"><span class="price-currency">CHF</span>&nbsp;<data class="price-number" value="4.96">4.96</data></span>
// <span class="price-unit">/ 100 g</span>
```

**raw**

Adds the effective price as plain text without html, escaped, e.g. for a text email or a payment page.

```php
echo $priceFormatter->price(price: $price)->raw(amount: 'gross');
// CHF 86.48
```

**amount**

Adds an amount which is no price, e.g. a tax amount of a [tax breakdown](#tax-breakdown) or a surcharge, formatted by its currency, class `price-amount`. It is rounded to the currency decimals only, not by the rounding step of the currency, so a tax amount of 1.54 is not shown as 1.55. It needs no price. With `plain: true` it is escaped plain text without html, e.g. in an `option` element.

```php
echo $priceFormatter->amount(amount: new Number(value: '6.48'), currencyKey: 'CHF');
// <span class="price-amount"><span class="price-currency">CHF</span>&nbsp;<data class="price-number" value="6.48">6.48</data></span>

echo $priceFormatter->amount(amount: new Number(value: '6.48'), currencyKey: 'CHF', plain: true);
// CHF 6.48
```

**currency**

Shows or hides the currency symbol for the following parts, e.g. in a table with the currency in the heading.

```php
echo $priceFormatter->price(price: $price)->currency(show: false)->raw();
// 86.48
```

**wrap**

Wraps the output in an element, e.g. for a class on the whole price. The element gets the attributes `data-price-type` with the [type](#price-interface) and `data-price-currency` with the currency key of the price, unless the attributes contain them. The values are escaped. A value `null` or `true`, or a name without a key such as `['hidden']`, gives the name only, `false` skips it. A `class` array is joined, another array is JSON encoded, other values than strings, numbers and `Stringable` are skipped. An invalid element or attribute name throws an `InvalidArgumentException`, e.g. a name with a space.

```php
echo $priceFormatter->price(price: $price)->wrap(attributes: ['class' => 'price'])->raw();
// <span class="price" data-price-type="regular" data-price-currency="CHF">CHF 86.48</span>
```

**withMessages**

Returns a formatter with the messages merged, e.g. translated by the app. Each message is a whole text, so the message decides the spacing and the signs:

- `inclTax` and `exclTax`, without the rate.
- `inclTaxRate` and `exclTaxRate`, `:rate` replaced with the number only, e.g. "8.1".
- `savingsPercentage` with `:percentage`, `savingsAmount` and `taxAmount` with `:amount`, and `unit` with `:unit`.

```php
echo $priceFormatter->withMessages(messages: ['inclTaxRate' => 'incl. :rate% VAT'])->price(price: $price)->tax(withRate: true);
// <span class="price-tax">incl. 8.1% VAT</span>
```

**render** and **__toString**

Return the output, e.g. `render()` for a string type.

```php
var_dump($priceFormatter->price(price: $price)->raw()->render());
// string(9) "CHF 86.48"
```

### Currency Formatter

The formatter implements the `CurrencyFormatterInterface` and formats an amount by the [currency](#currency-interface): its decimals, separators, symbol, symbol placement and the separator between the symbol and the amount. The [Price Formatter](#price-formatter) uses it.

```php
use Tobento\Service\Money\Currency\CurrencyFactory;
use Tobento\Service\Money\Currency\CurrencyFormatter;
use Tobento\Service\Money\Currency\CurrencyFormatterInterface;
use Tobento\Service\Money\Currency\SymbolPlacement;
use Tobento\Service\Money\Number\Number;

$currencyFormatter = new CurrencyFormatter();

var_dump($currencyFormatter instanceof CurrencyFormatterInterface);
// bool(true)

$eur = new CurrencyFactory()->createCurrency(
    key: 'EUR',
    symbol: '€',
    symbolPlacement: SymbolPlacement::After,
    thousandSeparator: '.',
    decimalSeparator: ',',
);
```

**format**

Returns the amount rounded to the decimals and formatted with the symbol.

```php
echo $currencyFormatter->format(amount: new Number(value: '1234.5'), currency: $eur);
// 1.234,50 €

// the separator between symbol and amount is set per currency, e.g. none for the dollar:
$usd = new CurrencyFactory()->createCurrency(key: 'USD', symbol: '$', symbolSeparator: '', thousandSeparator: ',');

echo $currencyFormatter->format(amount: new Number(value: '1234.5'), currency: $usd);
// $1,234.50
```

**formatNumber**

Returns the amount formatted without the symbol.

```php
echo $currencyFormatter->formatNumber(amount: new Number(value: '1234.5'), currency: $eur);
// 1.234,50
```

**combine**

Returns a formatted number and a symbol combined by the symbol placement, e.g. for html around each.

```php
echo $currencyFormatter->combine(number: '<b>1.234,50</b>', symbol: '€', currency: $eur);
// <b>1.234,50</b> €
```

### Price Display

The price display implements the `PriceDisplayInterface` and renders a price by its settings, so the views do not decide how prices are shown. Bind it once, e.g. a net display for business customers, or one per place by the [price displays](#price-displays). It is immutable: the views adjust it by the `show*()` methods, each returning a new display.

```php
use Tobento\Service\Money\Currency\CurrenciesFactory;
use Tobento\Service\Money\Number\Number;
use Tobento\Service\Money\Price\PriceDisplay;
use Tobento\Service\Money\Price\PriceDisplayInterface;
use Tobento\Service\Money\Price\PriceFactory;
use Tobento\Service\Money\Price\PriceFormatter;
use Tobento\Service\Money\Tax\Tax;

$priceDisplay = new PriceDisplay(
    formatter: new PriceFormatter(currencies: new CurrenciesFactory()->createCurrenciesFromArray(currencies: [['key' => 'CHF', 'symbol' => 'CHF']])),
    tax: true,
    taxRate: true,
);

var_dump($priceDisplay instanceof PriceDisplayInterface);
// bool(true)

$price = new PriceFactory(defaultCurrencyKey: 'CHF')->createPrice(gross: '49.90', tax: new Tax(id: 1, rate: new Number(value: '8.1')));

echo $priceDisplay->render(price: $price);
// <span class="price price-gross" data-price-type="regular" data-price-currency="CHF"><span class="price-regular"><span class="price-currency">CHF</span>&nbsp;<data class="price-number" value="49.90">49.90</data></span>
// <span class="price-tax">incl. 8.1% tax</span></span>
```

All parameters, the defaults of the `show*()` methods:

```php
$priceDisplay = new PriceDisplay(
    // Formats the prices:
    formatter: new PriceFormatter(),

    // Shows the net or the gross prices, both on two lines:
    net: false,
    gross: true,

    // Shows the currency symbol:
    currency: true,

    // Shows "incl. tax" or "excl. tax", with the rate:
    tax: false,
    taxRate: false,

    // Shows the tax amount:
    taxAmount: false,

    // For the views: a tax breakdown per rate, detailed with net, tax and gross per rate, e.g. an invoice:
    taxBreakdown: false,
    taxBreakdownDetailed: false,

    // Shows the old price on a discount and highlights the price:
    discount: true,

    // Shows the saving on a discount, as amount or percentage:
    savings: false,
    savingsAmount: false,

    // Shows the unit of a unit price:
    unitPrice: false,

    // The text between the net and the gross price, an empty string for none:
    separator: ' ',
);
```

**render**

Returns the price as html by the settings. Each price is wrapped in a span with the class `price price-net` or `price price-gross`, so css decides if net and gross are shown below each other, e.g. `.price-net, .price-gross { display: block; }`. The `quantity` multiplies the savings amount, e.g. for a line. Neither net nor gross shown throws a `LogicException`.

```php
echo $priceDisplay->showGross(show: true)->showCurrency(show: false)->render(price: $price, quantity: 2);
// <span class="price price-gross" data-price-type="regular" data-price-currency="CHF"><span class="price-regular"><data class="price-number" value="49.90">49.90</data></span></span>
```

The span has the attribute `data-price-type` with the [type](#price-interface) of the price from the [formatter](#price-formatter), and the class `price-negative` if its shown amount is negative, so css styles them, e.g. `.price[data-price-type="unit_price"] { font-size: 0.85rem; }` or `.price-negative { color: green; }` for a voucher:

```php
$voucherPrice = new PriceFactory(defaultCurrencyKey: 'CHF')->createPrice(gross: '-20.00', type: 'voucher');

echo $priceDisplay->showGross(show: true)->showCurrency(show: false)->render(price: $voucherPrice);
// <span class="price price-gross price-negative" data-price-type="voucher" data-price-currency="CHF"><span class="price-regular"><data class="price-number" value="-20.00">-20.00</data></span></span>
```

The numbers are `data` elements with their value and the wrapper has `data-price-currency`, so scripts read the amounts without parsing the text, e.g. to update a line total when the quantity changes:

```js
const priceElement = document.querySelector('.price-gross');
const amount = Number(priceElement.querySelector('.price-number').value); // 49.9
const currency = priceElement.dataset.priceCurrency; // "CHF"

new Intl.NumberFormat('de-CH', {style: 'currency', currency: currency}).format(amount * 3);
// "CHF 149.70"
```

In a table, e.g. a cart or an invoice, `.price-number { font-variant-numeric: tabular-nums; }` gives all digits the same width, so the numbers line up.

**renderAmount**

Returns an amount which is no price, e.g. a tax amount of a [tax breakdown](#tax-breakdown), a saving or a surcharge, formatted by its currency with the [amount](#price-formatter) part of the formatter. The currency symbol follows `showsCurrency()`. The amount is shown once, whatever net and gross, and the other settings do not apply. With `plain: true` it is escaped plain text, e.g. in an `option` element.

```php
echo $priceDisplay->renderAmount(amount: new Number(value: '3.73'), currencyKey: 'CHF');
// <span class="price-amount"><span class="price-currency">CHF</span>&nbsp;<data class="price-number" value="3.73">3.73</data></span>

echo $priceDisplay->showCurrency(show: false)->renderAmount(amount: new Number(value: '3.73'), currencyKey: 'CHF', plain: true);
// 3.73
```

**showNet** and **showsNet**, **showGross** and **showsGross**

Show or hide the net and gross prices, independent of each other. Both are shown, the net price first, separated by the [separator](#price-display), so css decides if they are on two lines, e.g. for business customers. The `shows*()` methods return the settings, e.g. for two price columns in a table.

```php
$businessDisplay = new PriceDisplay(formatter: new PriceFormatter())->showNet(show: true);

var_dump($businessDisplay->showsNet(), $businessDisplay->showsGross());
// bool(true)
// bool(true)

echo $businessDisplay->showGross(show: false)->render(price: $price);
// <span class="price price-net" data-price-type="regular" data-price-currency="CHF"><span class="price-regular"><span class="price-currency">CHF</span>&nbsp;<data class="price-number" value="46.16">46.16</data></span></span>
```

**showCurrency** and **showsCurrency**

Show or hide the currency symbol, e.g. hidden in a table with the currency in the heading.

```php
var_dump($priceDisplay->showCurrency(show: false)->showsCurrency());
// bool(false)
```

**showTax** and **showsTax**, **showsTaxRate**

Show or hide "incl. tax" or "excl. tax", with or without the rate, e.g. hidden with the tax in the column headings.

```php
var_dump($priceDisplay->showTax(show: true, withRate: false)->showsTaxRate());
// bool(false)
```

**showTaxAmount** and **showsTaxAmount**

Show or hide the tax amount.

```php
var_dump($priceDisplay->showTaxAmount()->showsTaxAmount());
// bool(true)
```

**showTaxBreakdown** and **showsTaxBreakdown**, **showsDetailedTaxBreakdown**

For the views: whether to show the [tax breakdown](#tax-breakdown) per rate, e.g. under the cart total, and detailed with net, tax and gross per rate, e.g. an invoice. `render()` does not render it.

```php
var_dump($priceDisplay->showTaxBreakdown(show: true, detailed: true)->showsDetailedTaxBreakdown());
// bool(true)
```

**showDiscount** and **showsDiscount**

Show or hide the old price on a discount, hidden also not highlighting the price, e.g. for cart totals.

```php
var_dump($priceDisplay->showDiscount(show: false)->showsDiscount());
// bool(false)
```

**showSavings** and **showsSavings**, **showsSavingsAmount**

Show or hide the saving on a discount, as amount or percentage.

```php
var_dump($priceDisplay->showSavings(show: true, amount: true)->showsSavingsAmount());
// bool(true)
```

**showUnitPrice** and **showsUnitPrice**

For the views: whether to show the [unit price](#price-unit) next to a price, e.g. "CHF 4.96 / 100 g". `render()` does not calculate it, but shows the unit of a price that is a unit price already.

```php
var_dump($priceDisplay->showUnitPrice()->showsUnitPrice());
// bool(true)
```

**withSeparator** and **separator**

With net and gross shown, the separator is put between them in a span with the class `price-separator`, a space by default, e.g. `' / '` to show them on one line. An empty string for none.

```php
$separatedDisplay = $priceDisplay->showNet(show: true)->showCurrency(show: false)->showTax(show: false)->withSeparator(separator: ' / ');

echo $separatedDisplay->render(price: $price);
// <span class="price price-net" data-price-type="regular" data-price-currency="CHF"><span class="price-regular"><data class="price-number" value="46.16">46.16</data></span></span>
// <span class="price-separator"> / </span>
// <span class="price price-gross" data-price-type="regular" data-price-currency="CHF"><span class="price-regular"><data class="price-number" value="49.90">49.90</data></span></span>

var_dump($separatedDisplay->separator());
// string(3) " / "
```

### Price Displays

The price displays implement the `PriceDisplaysInterface` and hold a [price display](#price-display) per place, e.g. a shop showing net and gross in the cart, but only the gross in the product list. Each place asks for its display by name. A name not added uses the default display, so a place can be configured later without changing its code. In an app, type-hint the `PriceDisplaysInterface` rather than a single display.

```php
use Tobento\Service\Money\Number\Number;
use Tobento\Service\Money\Price\PriceDisplay;
use Tobento\Service\Money\Price\PriceDisplayInterface;
use Tobento\Service\Money\Price\PriceDisplays;
use Tobento\Service\Money\Price\PriceDisplaysInterface;
use Tobento\Service\Money\Price\PriceFactory;
use Tobento\Service\Money\Price\PriceFormatter;
use Tobento\Service\Money\Tax\Tax;

$priceDisplays = new PriceDisplays(
    // The display of the names not added:
    default: new PriceDisplay(formatter: new PriceFormatter(), tax: true),
    // The displays by name, a callable gets the default display, so it follows a changed default:
    displays: [
        'product-list' => fn (PriceDisplayInterface $default): PriceDisplayInterface => $default->showTax(show: false),
        'mini-cart' => new PriceDisplay(formatter: new PriceFormatter()),
    ],
);

var_dump($priceDisplays instanceof PriceDisplaysInterface);
// bool(true)

$price = new PriceFactory(defaultCurrencyKey: 'CHF')->createPrice(gross: '49.90', tax: new Tax(id: 1, rate: new Number(value: '8.1')));

echo $priceDisplays->get(name: 'product-list')->render(price: $price);
// <span class="price price-gross" data-price-type="regular" data-price-currency="CHF"><span class="price-regular"><span class="price-currency">CHF</span>&nbsp;<data class="price-number" value="49.90">49.90</data></span></span>

// a name not added, the default with the tax text:
var_dump($priceDisplays->get(name: 'cart')->showsTax());
// bool(true)
```

**add**

Adds a display by name, a display or a callable returning one, replacing a display of the same name. The callable is called once, when the display is requested.

```php
$priceDisplays->add(
    name: 'cart',
    display: fn (PriceDisplayInterface $default): PriceDisplayInterface => $default->showSavings(show: true),
);

var_dump($priceDisplays->get(name: 'cart')->showsSavings());
// bool(true)
```

**get**, **has** and **names**

`get()` returns the display by name, the default display if the name is not added. `has()` returns false for such a name, `names()` returns the added names.

```php
var_dump($priceDisplays->has(name: 'order'));
// bool(false)

var_dump($priceDisplays->names());
// array(3) { [0]=> string(12) "product-list" [1]=> string(9) "mini-cart" [2]=> string(4) "cart" }
```

**withDefault** and **default**

Return the price displays with another default display, e.g. net and gross for business customers. The displays added as callable follow it, the others keep their settings.

```php
$businessDisplays = $priceDisplays->withDefault(default: $priceDisplays->default()->showNet(show: true));

var_dump($businessDisplays->get(name: 'product-list')->showsNet());
// bool(true)

var_dump($businessDisplays->get(name: 'mini-cart')->showsNet());
// bool(false)
```

### Customizing the Output

The formatter and the display are built from small protected methods. Override only the one to change, the rounding, escaping and messages stay:

- `element()`: every element and class, also the wrapper.
- `amountHtml()`: the old, regular and discount amounts.
- `formatAmount()`: the currency and the number inside an amount.
- `roundForDisplay()`: the display rounding.
- `glue()`: the text between the parts, a space by default.
- `message()`: the texts, mostly the [messages](#price-formatter) are enough.
- `PriceDisplay::renderAmount()`: the parts of a price and their order.
- `PriceDisplay::wrapAttributes()`: the classes and attributes of the element wrapping a price, e.g. a class for a discount.

```php
use Tobento\Service\Money\Number\NumberInterface;
use Tobento\Service\Money\Price\PriceDisplay;
use Tobento\Service\Money\Price\PriceFactory;
use Tobento\Service\Money\Price\PriceFormatter;

class SemanticPriceFormatter extends PriceFormatter
{
    // the old price as del and the discount price as ins element:
    protected function amountHtml(NumberInterface $amount, null|bool $gross, string $class): string
    {
        $element = match ($class) {
            'price-old' => 'del',
            'price-discount' => 'ins',
            default => 'span',
        };

        return $this->element($element, ['class' => $class], $this->formatAmount($amount, $gross, html: true));
    }

    // no space between the parts, css sets the gaps:
    protected function glue(): string
    {
        return '';
    }
}

$price = new PriceFactory(defaultCurrencyKey: 'CHF')->createPrice(gross: '49.90', percentage: '20');

$priceDisplay = new PriceDisplay(formatter: new SemanticPriceFormatter())->showCurrency(show: false);

echo $priceDisplay->render(price: $price);
// <span class="price price-gross" data-price-type="regular" data-price-currency="CHF"><del class="price-old"><data class="price-number" value="49.90">49.90</data></del><ins class="price-discount"><data class="price-number" value="39.92">39.92</data></ins></span>
```

Bind the own formatter for the `PriceFormatterInterface`, the display uses it unchanged.

## Exceptions

All exceptions implement `MoneyExceptionInterface`. Each factory throws one create exception with the cause as `getPrevious()`. Created by a `...FromArray()` method, the create exception also has the array as `data()`, e.g. to log which stored price is broken. In a collection it is the broken entry. Otherwise `data()` is empty.

```php
use Tobento\Service\Money\Exception\PriceCreateException;
use Tobento\Service\Money\Price\PriceFactory;

try {
    new PriceFactory(defaultCurrencyKey: 'CHF')->createPriceFromArray(price: ['gross' => 'abc']);
} catch (PriceCreateException $e) {
    echo $e->getPrevious()?->getMessage();
    // Invalid number [abc]

    var_dump($e->data());
    // array(1) { ["gross"]=> string(3) "abc" }
}
```

| Exception | Thrown by | Getters |
| --- | --- | --- |
| `NumberCreateException` | The [Number Factory](#number-factory) and [Numbers Factory](#numbers-factory). | `data()` |
| `PriceCreateException` | The [Price Factory](#price-factory) and [Prices Factory](#prices-factory). | `data()` |
| `PriceUnitCreateException` | The `PriceUnitFactory` of the [Price Unit](#price-unit). | `data()` |
| `TaxCreateException` | The [Tax Factory](#tax-factory). | `data()` |
| `TaxClassCreateException`, `TaxRateCreateException` | The [Tax Class Factory](#tax-class-factory) and the [Tax Rate Factory](#tax-rate-factory). | `data()` |
| `TaxBreakdownCreateException` | The `TaxBreakdownFactory` of the [Tax Breakdown](#tax-breakdown). | `data()` |
| `CurrencyCreateException` | The [Currency Factory](#currency-factory) and the `CurrenciesFactory`. | `data()` |
| `ExchangeRateCreateException` | The [Exchange Rate Factory](#exchange-rate-factory). | `data()` |
| `InvalidNumberException` | A [number](#number) of an invalid value. | `number()` |
| `CurrencyMismatchException` | A calculation with prices in different currencies, or [line prices](#line-prices) in different currencies. | `expected()`, `actual()` |
| `ExchangeRateNotFoundException` | A conversion without an exchange rate. | `from()`, `to()` |
| `PriceNotFoundException` | `find()` of prices without a match and without a fallback price. | |
| `InvalidArgumentException`, `LogicException`, `OverflowException` | An invalid argument, a missing setup or an amount too large for an integer. | |

Catch the create exceptions where values come from outside. The others point to a mistake in the code or a missing configuration, e.g. a missing exchange rate, and are usually not caught.

## Learn More

### Cart Rounding and Discounts

Round the unit prices by the currency, multiply them by the quantity, add the discounts, then round the total to the cash step. The payment gateway gets exactly that total.

```php
use Tobento\Service\Money\Currency\CurrenciesFactory;
use Tobento\Service\Money\Number\Number;
use Tobento\Service\Money\Price\PriceCalculator;
use Tobento\Service\Money\Price\PriceFactory;
use Tobento\Service\Money\Tax\Tax;

$chf = new CurrenciesFactory()->createCurrenciesFromArray(currencies: [
    ['key' => 'CHF', 'decimals' => 2, 'rounding_gross' => '0.05'],
])->get(key: 'CHF');

$calculator = new PriceCalculator();
$priceFactory = new PriceFactory(defaultCurrencyKey: 'CHF');

$shirtPrice = $priceFactory->createPrice(gross: '44.90', tax: new Tax(id: 1, rate: new Number(value: '8.1')));
$teaPrice = $priceFactory->createPrice(gross: '12.40', tax: new Tax(id: 2, rate: new Number(value: '2.6')));

$linePrices = [
    'shirt' => $calculator->multiply(price: $calculator->round(price: $shirtPrice, currency: $chf), quantity: 2),
    'tea' => $calculator->multiply(price: $calculator->round(price: $teaPrice, currency: $chf), quantity: 3),
];

// a discount of CHF 20.00 split across the lines, each share with the tax of its line:
$discountPrices = $calculator->allocate(amount: '-20.00', prices: $linePrices, currency: $chf, step: '0.05');

$totalPrice = $calculator->sum(...array_values($linePrices), ...array_values($discountPrices));
$roundingPrice = $calculator->roundingDifference(price: $totalPrice, currency: $chf);
$toPayPrice = $calculator->add(price: $totalPrice, other: $roundingPrice);

var_dump($discountPrices['shirt']->get()->value(), $discountPrices['tea']->get()->value());
// string(6) "-14.15"
// string(5) "-5.85"

var_dump($toPayPrice->get()->value());
// string(6) "107.00"

var_dump($chf->toMinorUnits(number: $toPayPrice->get())); // e.g. for the payment gateway
// int(10700)

// the taxes per rate, from the lines and their discounts:
$taxBreakdown = $calculator->taxBreakdown(
    prices: [...array_values($linePrices), ...array_values($discountPrices)],
    currency: $chf,
);
```

The shares add up exactly to the amount, the leftover cents are spread one by one across the lines. `allocate()` splits gross amounts by default, `gross: false` net amounts.

### Storing Orders

Store each line by `toArray()` and the tax breakdown in its own column. Both keep their taxes and exchange rates, as explained in [Stored Prices](#stored-prices).

```php
use Tobento\Service\Money\Number\Number;
use Tobento\Service\Money\Price\PriceCalculator;
use Tobento\Service\Money\Price\PriceFactory;
use Tobento\Service\Money\Tax\Breakdown\TaxBreakdownFactory;
use Tobento\Service\Money\Tax\Tax;

$priceFactory = new PriceFactory(defaultCurrencyKey: 'CHF');
$linePrice = $priceFactory->createPrice(gross: '49.90', tax: new Tax(id: 1, rate: new Number(value: '8.1'), name: 'Tax 8.1%'));

$order = [
    'items' => [['title' => 'Shirt', 'price' => $linePrice->toArray()]],
    'tax_breakdown' => new PriceCalculator()->taxBreakdown(prices: [$linePrice])->toArray(),
];

// later:
$linePrice = $priceFactory->createPriceFromArray(price: $order['items'][0]['price']);
$taxBreakdown = new TaxBreakdownFactory()->createTaxBreakdownFromArray(breakdown: $order['tax_breakdown']);

var_dump($taxBreakdown->taxAmount()->round(precision: 2)->value());
// string(4) "3.74"
```

### Objects With Prices

Interfaces for objects having prices, e.g. a product or a shipping method:

- `HasPriceInterface::price()` and `HasPricesInterface::prices()` for objects holding them.
- `HasLinePricesInterface::linePrices()` for objects holding [line prices](#line-prices), e.g. an amount from the order lines.
- `PriceAwareInterface::toPrice()` and `PricesAwareInterface::toPrices()` for objects creating them.

```php
use Tobento\Service\Money\Price\HasPricesInterface;
use Tobento\Service\Money\Price\PricesInterface;

final class Product implements HasPricesInterface
{
    public function __construct(
        private PricesInterface $prices,
    ) {}

    public function prices(): PricesInterface
    {
        return $this->prices;
    }
}
```

An object creating its prices, e.g. an entity with the stored price data, creates them by the [Prices Factory](#prices-factory) on each call:

```php
use Tobento\Service\Money\Price\PriceFactory;
use Tobento\Service\Money\Price\PricesAwareInterface;
use Tobento\Service\Money\Price\PricesFactory;
use Tobento\Service\Money\Price\PricesFactoryInterface;
use Tobento\Service\Money\Price\PricesInterface;

final class ProductEntity implements PricesAwareInterface
{
    public function __construct(
        private PricesFactoryInterface $pricesFactory,
        private array $storedPrices,
    ) {}

    public function toPrices(): PricesInterface
    {
        return $this->pricesFactory->createPricesFromArray(prices: $this->storedPrices);
    }
}

$productEntity = new ProductEntity(
    pricesFactory: new PricesFactory(priceFactory: new PriceFactory(defaultCurrencyKey: 'CHF')),
    storedPrices: [['gross' => '49.90'], ['gross' => '45.00', 'quantity' => 10]],
);

var_dump($productEntity->toPrices() instanceof PricesInterface);
// bool(true)

var_dump($productEntity->toPrices()->find(quantity: 10)->gross()->value());
// string(5) "45.00"
```

`HasPriceInterface` and `PriceAwareInterface` are the same for a single price, e.g. a cart line holding its price or a shipping method creating it from its settings.

### Showing Exchange Rates

To show the current rates, e.g. to business customers, ask the [exchange rates](#exchange-rates) for each [currency](#currency-collection) of the shop. It works with any exchange rates, e.g. [composite exchange rates](#composite-exchange-rates) or rates of an api. So it shows the rates prices are converted with, each with its date.

```php
use Tobento\Service\Money\Currency\CompositeExchangeRates;
use Tobento\Service\Money\Currency\CurrenciesFactory;
use Tobento\Service\Money\Currency\ExchangeRates;

$currencies = new CurrenciesFactory()->createCurrenciesFromArray(currencies: [
    ['key' => 'CHF', 'default' => true],
    ['key' => 'EUR'],
    ['key' => 'USD'],
    ['key' => 'GBP'],
]);

$exchangeRates = new CompositeExchangeRates(
    // manual rates first:
    new ExchangeRates(base: 'CHF', rates: ['EUR' => '0.96'], date: new DateTimeImmutable('2026-12-03')),
    // then the rates of a bank:
    new ExchangeRates(base: 'EUR', rates: ['CHF' => '1.05', 'USD' => '1.08'], date: new DateTimeImmutable('2026-12-01')),
);

$defaultCurrency = $currencies->default();

foreach ($currencies->except($defaultCurrency->key()) as $currency) {
    // skip currencies without a rate, e.g. GBP:
    if (!$exchangeRates->has(from: $defaultCurrency->key(), to: $currency->key())) {
        continue;
    }

    $exchangeRate = $exchangeRates->rate(from: $defaultCurrency->key(), to: $currency->key());

    echo sprintf(
        '1 %s = %s %s, as of %s',
        $defaultCurrency->key(),
        $exchangeRate->rate()->round(precision: 4)->value(),
        $currency->key(),
        $exchangeRate->date()?->format('d.m.Y') ?? '-',
    );
}
// 1 CHF = 0.9600 EUR, as of 03.12.2026
// 1 CHF = 1.0286 USD, as of 01.12.2026
```

## Used By

These services and apps use the money service. They are in development and will be linked once released.

- **Cart Service:** the prices and totals of the cart items, with discounts and rounding.
- **Checkout Service:** the checkout steps, with the prices and totals of the cart.
- **Order Service:** stores the prices and the tax breakdown with each order.
- **Payment Service:** payments, refunds and transactions with their amounts.
- **Shipping Service:** shipping methods and their costs.
- **Promotion Service:** promotions with or without a voucher code, e.g. a cart discount or free shipping.
- **App Payment:** payment providers, transactions and payment links in an app.
- **App Commerce:** a complete shop using all of them, e.g. as a reference for the setup.

# Credits

- [Tobias Strub](https://www.tobento.ch)
- [All Contributors](../../contributors)