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
use Tobento\Service\Money\Tax\TaxLocation;

class TaxLocationTest extends TestCase
{
    public function testDefaultValues()
    {
        $location = new TaxLocation();

        // unknown, so only rates without a country, state and postcode match:
        $this->assertNull($location->countryKey());
        $this->assertNull($location->stateKey());
        $this->assertNull($location->postcode());
    }

    public function testCountryKeyMethod()
    {
        $this->assertSame('CH', new TaxLocation(countryKey: 'CH')->countryKey());
    }

    public function testStateKeyMethod()
    {
        $this->assertSame('ZH', new TaxLocation(countryKey: 'CH', stateKey: 'ZH')->stateKey());
    }

    public function testPostcodeMethod()
    {
        $this->assertSame('8001', new TaxLocation(countryKey: 'CH', postcode: '8001')->postcode());
    }

    public function testValuesAreKeptAsGiven()
    {
        // e.g. from an address form, the tax rates compare them case-insensitive and the postcode without spaces:
        $location = new TaxLocation(countryKey: 'gb', stateKey: 'eng', postcode: 'sw1a 1aa');

        $this->assertSame('gb', $location->countryKey());
        $this->assertSame('eng', $location->stateKey());
        $this->assertSame('sw1a 1aa', $location->postcode());
    }
}