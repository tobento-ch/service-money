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

namespace Tobento\Service\Money\Test\Currency;

use BackedEnum;
use PHPUnit\Framework\TestCase;
use Tobento\Service\Money\Currency\SymbolPlacement;

class SymbolPlacementTest extends TestCase
{
    public function testThatImplementsInterfaces()
    {
        $this->assertInstanceOf(BackedEnum::class, SymbolPlacement::Before);
    }

    public function testCases()
    {
        $this->assertSame([SymbolPlacement::Before, SymbolPlacement::After], SymbolPlacement::cases());
    }

    public function testValues()
    {
        // stored, e.g. in a database, so they must not change:
        $this->assertSame(0, SymbolPlacement::Before->value);
        $this->assertSame(1, SymbolPlacement::After->value);
    }

    public function testFromStoredValues()
    {
        $this->assertSame(SymbolPlacement::Before, SymbolPlacement::from(0));
        $this->assertSame(SymbolPlacement::After, SymbolPlacement::from(1));
        $this->assertNull(SymbolPlacement::tryFrom(2));
    }
}