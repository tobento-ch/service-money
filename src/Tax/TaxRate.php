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

namespace Tobento\Service\Money\Tax;

use Tobento\Service\Money\Exception\InvalidArgumentException;
use Tobento\Service\Money\Number\NumberInterface;

/**
 * A tax rate of a tax class for a location.
 */
class TaxRate implements TaxRateInterface
{
    /**
     * Create a new TaxRate.
     *
     * @param int|string $classId The tax class id, the tax_id of prices.
     * @param NumberInterface $rate The rate in percent such as 8.1.
     * @param null|string $countryKey Null for all countries.
     * @param null|string $stateKey Null for all states.
     * @param null|string $postcode Null for all postcodes, see postcode().
     * @param int $priority
     * @param string $name
     * @param bool $active
     * @param string $key Such as 'gst', the id of the tax if the rate is a component of a combined tax.
     * @param bool $stack True if the rate applies in addition to the winning rate of the class (stacked taxes).
     * @param bool $compound True if the stacked rate is calculated on the net plus the previous taxes.
     * @throws InvalidArgumentException If the class id is empty or 0, the rate is negative or a location key is empty.
     */
    public function __construct(
        protected int|string $classId,
        protected NumberInterface $rate,
        protected null|string $countryKey = null,
        protected null|string $stateKey = null,
        protected null|string $postcode = null,
        protected int $priority = 0,
        protected string $name = '',
        protected bool $active = true,
        protected string $key = '',
        protected bool $stack = false,
        protected bool $compound = false,
    ) {
        // as no tax class has it, the rate would never be used:
        if ($classId === 0 || (is_string($classId) && (trim($classId) === '' || $classId === '0'))) {
            throw new InvalidArgumentException('Tax rate class id must not be empty or 0');
        }

        if ($rate->isNegative()) {
            throw new InvalidArgumentException(sprintf('Tax rate [%s] must not be negative', $rate->value()));
        }

        // not silently matching no location, the prices would be without tax:
        foreach (['country key' => $countryKey, 'state key' => $stateKey, 'postcode' => $postcode] as $name => $value) {
            if ($value !== null && trim($value) === '') {
                throw new InvalidArgumentException(sprintf('Tax rate %s must not be empty, null for all', $name));
            }
        }
    }

    /**
     * Returns the tax class id the rate belongs to, the tax_id of prices.
     *
     * @return int|string
     */
    public function classId(): int|string
    {
        return $this->classId;
    }

    /**
     * Returns the rate in percent such as 8.1.
     *
     * @return NumberInterface
     */
    public function rate(): NumberInterface
    {
        return $this->rate;
    }

    /**
     * Returns the country key or null for all countries.
     *
     * @return null|string
     */
    public function countryKey(): null|string
    {
        return $this->countryKey;
    }

    /**
     * Returns the state key or null for all states.
     *
     * @return null|string
     */
    public function stateKey(): null|string
    {
        return $this->stateKey;
    }

    /**
     * Returns the postcodes or null for all postcodes. Comma separated, each exact ('8001'),
     * with wildcard ('80*') or a range ('8000-8999').
     *
     * @return null|string
     */
    public function postcode(): null|string
    {
        return $this->postcode;
    }

    /**
     * Returns the priority.
     *
     * @return int
     */
    public function priority(): int
    {
        return $this->priority;
    }

    /**
     * Returns the name such as 'MWST 8.1%'.
     *
     * @return string
     */
    public function name(): string
    {
        return $this->name;
    }

    /**
     * Returns the key such as 'gst', used as id of the tax if the rate is a component of a combined tax.
     *
     * @return string
     */
    public function key(): string
    {
        return $this->key;
    }

    /**
     * Returns true if the rate applies in addition to the winning rate of the class (stacked taxes such as GST + PST), otherwise false.
     *
     * @return bool
     */
    public function stack(): bool
    {
        return $this->stack;
    }

    /**
     * Returns true if the stacked rate is calculated on the net plus the previous taxes (tax on tax), otherwise false.
     *
     * @return bool
     */
    public function compound(): bool
    {
        return $this->compound;
    }

    /**
     * Returns true if the rate is active, otherwise false.
     *
     * @return bool
     */
    public function active(): bool
    {
        return $this->active;
    }

    /**
     * Returns true if the rate is active and matches the location, otherwise false.
     *
     * @param TaxLocation $location
     * @return bool
     */
    public function matches(TaxLocation $location): bool
    {
        if (!$this->active()) {
            return false;
        }

        $countryKey = $this->countryKey();

        if ($countryKey !== null && !$this->sameKey($countryKey, $location->countryKey())) {
            return false;
        }

        $stateKey = $this->stateKey();

        if ($stateKey !== null && !$this->sameKey($stateKey, $location->stateKey())) {
            return false;
        }

        if ($this->postcode() !== null) {
            return $location->postcode() !== null && $this->matchesPostcode($location->postcode());
        }

        return true;
    }

    /**
     * Returns how specific the rate is: 1 for each of country, state and postcode set.
     *
     * @return int
     */
    public function specificity(): int
    {
        $keys = [$this->countryKey(), $this->stateKey(), $this->postcode()];

        return count(array_filter($keys, fn (null|string $key): bool => $key !== null));
    }

    /**
     * Returns the rate as tax for prices.
     *
     * @return TaxInterface
     */
    public function toTax(): TaxInterface
    {
        return new Tax(id: $this->classId(), rate: $this->rate(), name: $this->name());
    }

    /**
     * Returns the rate as an array with the keys of createTaxRateFromArray(), e.g. to store it.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'class_id' => $this->classId(),
            'rate' => $this->rate()->value(),
            'country_key' => $this->countryKey(),
            'state_key' => $this->stateKey(),
            'postcode' => $this->postcode(),
            'priority' => $this->priority(),
            'name' => $this->name(),
            'active' => $this->active(),
            'key' => $this->key(),
            'stack' => $this->stack(),
            'compound' => $this->compound(),
        ];
    }

    /**
     * Returns the rate as array for json.
     *
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }

    /**
     * Returns true if both keys are the same, case-insensitive.
     *
     * @param string $key
     * @param null|string $other
     * @return bool
     */
    protected function sameKey(string $key, null|string $other): bool
    {
        return $other !== null && strtoupper(trim($key)) === strtoupper(trim($other));
    }

    /**
     * Returns true if the postcode matches one of the patterns.
     *
     * @param string $postcode
     * @return bool
     */
    protected function matchesPostcode(string $postcode): bool
    {
        $postcode = $this->normalizePostcode($postcode);

        foreach (explode(',', $this->postcode() ?? '') as $pattern) {
            $pattern = $this->normalizePostcode($pattern);

            if ($pattern === '') {
                continue;
            }

            // wildcard such as 80*:
            if (str_ends_with($pattern, '*')) {
                if (str_starts_with($postcode, rtrim($pattern, '*'))) {
                    return true;
                }
                continue;
            }

            // range such as 8000-8999:
            if (preg_match('/^(\d+)-(\d+)$/', $pattern, $matches)) {
                if (ctype_digit($postcode)
                    && strlen($postcode) === strlen($matches[1])
                    && (int)$postcode >= (int)$matches[1]
                    && (int)$postcode <= (int)$matches[2]
                ) {
                    return true;
                }
                continue;
            }

            if ($postcode === $pattern) {
                return true;
            }
        }

        return false;
    }

    /**
     * Returns the postcode uppercased without spaces, e.g. 'sw1a 1aa' to 'SW1A1AA'.
     *
     * @param string $postcode
     * @return string
     */
    protected function normalizePostcode(string $postcode): string
    {
        return strtoupper(str_replace(' ', '', trim($postcode)));
    }
}