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
 * A name not added uses the default display. A changed default, e.g. net and gross for business customers,
 * changes the displays added as callable too: $priceDisplays->withDefault($priceDisplays->default()->showNet()).
 */
class PriceDisplays implements PriceDisplaysInterface
{
    /**
     * @var array<string, PriceDisplayInterface|callable(PriceDisplayInterface): PriceDisplayInterface>
     */
    protected array $displays = [];

    /**
     * @var array<string, PriceDisplayInterface> The displays created from the callables, by name.
     */
    protected array $created = [];

    /**
     * Create a new PriceDisplays.
     *
     * @param PriceDisplayInterface $default Used for the names not added.
     * @param array<string, PriceDisplayInterface|callable(PriceDisplayInterface): PriceDisplayInterface> $displays
     *     The displays by name, a callable gets the default display.
     */
    public function __construct(
        protected PriceDisplayInterface $default,
        array $displays = [],
    ) {
        foreach ($displays as $name => $display) {
            $this->add($name, $display);
        }
    }

    /**
     * Adds a display by name, replacing a display of the same name. A callable gets the default display and is called
     * once when the display is requested, so it follows a changed default, e.g. per customer role.
     *
     * @param string $name
     * @param PriceDisplayInterface|callable(PriceDisplayInterface): PriceDisplayInterface $display
     * @return void
     */
    public function add(string $name, PriceDisplayInterface|callable $display): void
    {
        $this->displays[$name] = $display;
        unset($this->created[$name]);
    }

    /**
     * Returns the display by name, the default display if the name is not added.
     *
     * @param string $name
     * @return PriceDisplayInterface
     * @throws LogicException If a callable does not return a display.
     */
    public function get(string $name): PriceDisplayInterface
    {
        $display = $this->displays[$name] ?? null;

        if ($display === null) {
            return $this->default();
        }

        if ($display instanceof PriceDisplayInterface) {
            return $display;
        }

        if (isset($this->created[$name])) {
            return $this->created[$name];
        }

        $created = $display($this->default());

        if (!$created instanceof PriceDisplayInterface) {
            throw new LogicException(sprintf('The price display [%s] must return a PriceDisplayInterface', $name));
        }

        return $this->created[$name] = $created;
    }

    /**
     * Returns true if a display is added by the name, otherwise false.
     *
     * @param string $name
     * @return bool
     */
    public function has(string $name): bool
    {
        return isset($this->displays[$name]);
    }

    /**
     * Returns the names of the added displays.
     *
     * @return array<int, string>
     */
    public function names(): array
    {
        return array_keys($this->displays);
    }

    /**
     * Returns a new instance with the specified default display, the displays added as callable follow it.
     *
     * @param PriceDisplayInterface $default
     * @return static
     */
    public function withDefault(PriceDisplayInterface $default): static
    {
        $new = clone $this;
        $new->default = $default;
        $new->created = [];
        return $new;
    }

    /**
     * Returns the default display.
     *
     * @return PriceDisplayInterface
     */
    public function default(): PriceDisplayInterface
    {
        return $this->default;
    }
}