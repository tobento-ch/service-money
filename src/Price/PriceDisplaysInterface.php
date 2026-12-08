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

namespace Tobento\Service\Money\Price;

use Tobento\Service\Money\Exception\LogicException;

/**
 * Price displays by name, one per place, e.g. a shop showing net and gross in the cart, but only one in the product list.
 * A name not added uses the default display, so a place can always ask for its name.
 */
interface PriceDisplaysInterface
{
    /**
     * Adds a display by name, replacing a display of the same name. A callable gets the default display and is called
     * once when the display is requested, so it follows a changed default, e.g. per customer role.
     *
     * @param string $name
     * @param PriceDisplayInterface|callable(PriceDisplayInterface): PriceDisplayInterface $display
     * @return void
     */
    public function add(string $name, PriceDisplayInterface|callable $display): void;

    /**
     * Returns the display by name, the default display if the name is not added.
     *
     * @param string $name
     * @return PriceDisplayInterface
     * @throws LogicException If a callable does not return a display.
     */
    public function get(string $name): PriceDisplayInterface;

    /**
     * Returns true if a display is added by the name, otherwise false.
     *
     * @param string $name
     * @return bool
     */
    public function has(string $name): bool;

    /**
     * Returns the names of the added displays.
     *
     * @return array<int, string>
     */
    public function names(): array;

    /**
     * Returns a new instance with the specified default display, the displays added as callable follow it.
     *
     * @param PriceDisplayInterface $default
     * @return static
     */
    public function withDefault(PriceDisplayInterface $default): static;

    /**
     * Returns the default display.
     *
     * @return PriceDisplayInterface
     */
    public function default(): PriceDisplayInterface;
}