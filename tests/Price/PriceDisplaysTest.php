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
use Tobento\Service\Money\Exception\LogicException;
use Tobento\Service\Money\Price\PriceDisplay;
use Tobento\Service\Money\Price\PriceDisplayInterface;
use Tobento\Service\Money\Price\PriceDisplays;
use Tobento\Service\Money\Price\PriceDisplaysInterface;
use Tobento\Service\Money\Price\PriceFormatter;

class PriceDisplaysTest extends TestCase
{
    public function testThatImplementsInterfaces()
    {
        $this->assertInstanceOf(PriceDisplaysInterface::class, new PriceDisplays(default: $this->display()));
    }

    public function testConstructorWithDisplays()
    {
        $display = $this->display();

        $displays = new PriceDisplays(
            default: $this->display()->showNet(),
            displays: [
                'mini-cart' => $display,
                'product-list' => fn (PriceDisplayInterface $default): PriceDisplayInterface => $default->showGross(false),
            ],
        );

        $this->assertSame(['mini-cart', 'product-list'], $displays->names());
        $this->assertSame($display, $displays->get(name: 'mini-cart'));
        // created from the default, net and gross, then the gross hidden:
        $this->assertTrue($displays->get(name: 'product-list')->showsNet());
        $this->assertFalse($displays->get(name: 'product-list')->showsGross());
    }

    public function testAddMethod()
    {
        $display = $this->display()->showNet();
        $displays = new PriceDisplays(default: $this->display());

        $displays->add(name: 'cart', display: $display);

        $this->assertSame($display, $displays->get(name: 'cart'));
    }

    public function testAddMethodWithCallable()
    {
        $displays = new PriceDisplays(default: $this->display());
        $displays->add(name: 'product-list', display: fn (PriceDisplayInterface $default): PriceDisplayInterface => $default->showTax());

        $this->assertTrue($displays->get(name: 'product-list')->showsTax());
        // the default unchanged:
        $this->assertFalse($displays->default()->showsTax());
    }

    public function testAddMethodReplacesDisplay()
    {
        $display = $this->display()->showNet();

        $displays = new PriceDisplays(default: $this->display());
        $displays->add(name: 'cart', display: fn (PriceDisplayInterface $default): PriceDisplayInterface => $default->showTax());

        // requested once, then replaced:
        $displays->get(name: 'cart');
        $displays->add(name: 'cart', display: $display);

        $this->assertSame($display, $displays->get(name: 'cart'));
        $this->assertSame(['cart'], $displays->names());
    }

    public function testGetMethodReturnsDefaultIfNotAdded()
    {
        $default = $this->display();

        $this->assertSame($default, new PriceDisplays(default: $default)->get(name: 'cart'));
    }

    public function testGetMethodCallsCallableOnce()
    {
        $calls = 0;

        $displays = new PriceDisplays(default: $this->display());
        $displays->add(name: 'product-list', display: function (PriceDisplayInterface $default) use (&$calls): PriceDisplayInterface {
            $calls++;
            return $default->showTax();
        });

        $this->assertSame($displays->get(name: 'product-list'), $displays->get(name: 'product-list'));
        $this->assertSame(1, $calls);
    }

    public function testGetMethodThrowsLogicExceptionIfCallableReturnsNoDisplay()
    {
        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('The price display [product-list] must return a PriceDisplayInterface');

        new PriceDisplays(
            default: $this->display(),
            displays: ['product-list' => fn (PriceDisplayInterface $default): string => 'invalid'],
        )->get(name: 'product-list');
    }

    public function testHasMethod()
    {
        $displays = new PriceDisplays(default: $this->display(), displays: [
            'cart' => $this->display(),
            'product-list' => fn (PriceDisplayInterface $default): PriceDisplayInterface => $default,
        ]);

        $this->assertTrue($displays->has(name: 'cart'));
        $this->assertTrue($displays->has(name: 'product-list'));
        // not added, even if get() returns the default:
        $this->assertFalse($displays->has(name: 'order'));
    }

    public function testNamesMethod()
    {
        $displays = new PriceDisplays(default: $this->display(), displays: [
            'cart' => $this->display(),
            'product-list' => fn (PriceDisplayInterface $default): PriceDisplayInterface => $default,
        ]);

        $this->assertSame(['cart', 'product-list'], $displays->names());
        $this->assertSame([], new PriceDisplays(default: $this->display())->names());
    }

    public function testWithDefaultMethod()
    {
        $displays = new PriceDisplays(default: $this->display(), displays: ['cart' => $this->display()]);
        $default = $this->display()->showNet();

        $newDisplays = $displays->withDefault($default);

        $this->assertNotSame($displays, $newDisplays);
        $this->assertSame($default, $newDisplays->default());
        $this->assertNotSame($default, $displays->default());
        // the displays are kept:
        $this->assertSame(['cart'], $newDisplays->names());
    }

    public function testWithDefaultMethodChangesCallableDisplays()
    {
        $displays = new PriceDisplays(default: $this->display(), displays: [
            'product-list' => fn (PriceDisplayInterface $default): PriceDisplayInterface => $default->showTax(),
        ]);

        // requested before, created again from the new default:
        $this->assertFalse($displays->get(name: 'product-list')->showsNet());

        // e.g. for business customers net and gross:
        $newDisplays = $displays->withDefault($displays->default()->showNet());

        $this->assertTrue($newDisplays->get(name: 'product-list')->showsNet());
        $this->assertTrue($newDisplays->get(name: 'product-list')->showsTax());
        // the original unchanged:
        $this->assertFalse($displays->get(name: 'product-list')->showsNet());
    }

    public function testWithDefaultMethodKeepsAddedDisplays()
    {
        $display = $this->display();

        $displays = new PriceDisplays(default: $this->display(), displays: ['mini-cart' => $display]);
        $newDisplays = $displays->withDefault($displays->default()->showCurrency(false));

        // a display of its own does not follow the default:
        $this->assertSame($display, $newDisplays->get(name: 'mini-cart'));
        $this->assertTrue($newDisplays->get(name: 'mini-cart')->showsCurrency());
    }

    public function testDefaultMethod()
    {
        $default = $this->display();

        $this->assertSame($default, new PriceDisplays(default: $default)->default());
    }

    private function display(): PriceDisplay
    {
        return new PriceDisplay(formatter: new PriceFormatter());
    }
}