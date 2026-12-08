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

/**
 * Resolves the taxes for a location: per tax class the matching rate with the highest priority,
 * on equal priority the most specific one (country, state, postcode). Without a match the
 * fallback location is used if set, e.g. the shop country.
 *
 * If tax classes are set, rates of inactive or unknown classes are not used and
 * rates without a name get the class name.
 *
 * Rates marked as stack apply in addition to the winning rate of the class (e.g. PST on top of GST);
 * if more than one rate applies, the class gets a tax made of the rates (TaxFactory::createTaxFromTaxes()).
 * The taxes are created by the tax factory.
 */
class TaxResolver implements TaxResolverInterface
{
    /**
     * Create a new TaxResolver.
     *
     * @param TaxRatesInterface $rates
     * @param null|TaxLocation $fallbackLocation Used per tax class without a matching rate, null for none (NullTax).
     * @param null|TaxClassesInterface $classes If set, only rates of active classes are used.
     * @param TaxFactoryInterface $taxFactory Used to create the taxes.
     */
    public function __construct(
        protected TaxRatesInterface $rates,
        protected null|TaxLocation $fallbackLocation = null,
        protected null|TaxClassesInterface $classes = null,
        protected TaxFactoryInterface $taxFactory = new TaxFactory(),
    ) {}

    /**
     * Returns the rates.
     *
     * @return TaxRatesInterface
     */
    public function rates(): TaxRatesInterface
    {
        return $this->rates;
    }

    /**
     * Returns a new instance with the specified tax classes, null to use all rates.
     *
     * @param null|TaxClassesInterface $classes
     * @return static
     */
    public function withClasses(null|TaxClassesInterface $classes): static
    {
        $new = clone $this;
        $new->classes = $classes;
        return $new;
    }

    /**
     * Returns the tax classes or null if not set.
     *
     * @return null|TaxClassesInterface
     */
    public function classes(): null|TaxClassesInterface
    {
        return $this->classes;
    }

    /**
     * Returns a new instance with the specified fallback location.
     *
     * @param null|TaxLocation $fallbackLocation
     * @return static
     */
    public function withFallbackLocation(null|TaxLocation $fallbackLocation): static
    {
        $new = clone $this;
        $new->fallbackLocation = $fallbackLocation;
        return $new;
    }

    /**
     * Returns the fallback location or null if not set.
     *
     * @return null|TaxLocation
     */
    public function fallbackLocation(): null|TaxLocation
    {
        return $this->fallbackLocation;
    }

    /**
     * Returns the taxes for the location, indexed by tax class id, to be used by the PriceFactory.
     * Tax classes without a matching rate are missing, so prices with them get a NullTax.
     *
     * @param TaxLocation $location
     * @return TaxesInterface
     */
    public function resolve(TaxLocation $location): TaxesInterface
    {
        $rates = $this->rates();
        $fallbackLocation = $this->fallbackLocation();
        $classIds = [];

        foreach ($rates as $rate) {
            if ($this->isUsableClass($rate->classId())) {
                $classIds[(string)$rate->classId()] = $rate->classId();
            }
        }

        $taxes = [];

        foreach ($classIds as $classId) {
            $applyingRates = $this->applyingRates($rates->filterClass($classId)->filterLocation($location));

            if (empty($applyingRates) && $fallbackLocation !== null) {
                $applyingRates = $this->applyingRates($rates->filterClass($classId)->filterLocation($fallbackLocation));
            }

            if (count($applyingRates) === 1) {
                $taxes[] = $this->createTax($applyingRates[0]);
            } elseif (!empty($applyingRates)) {
                $taxes[] = $this->createCombinedTax($classId, $applyingRates);
            }
        }

        return new Taxes(...$taxes);
    }

    /**
     * Returns true if the rates of the class are used: always without classes set,
     * otherwise only if the class exists and is active.
     *
     * @param int|string $classId
     * @return bool
     */
    protected function isUsableClass(int|string $classId): bool
    {
        $classes = $this->classes();

        if ($classes === null) {
            return true;
        }

        return $classes->get($classId)?->active() === true;
    }

    /**
     * Returns the tax for the rate, created by the tax factory, named by the class if the rate has no name.
     *
     * @param TaxRateInterface $rate
     * @return TaxInterface
     */
    protected function createTax(TaxRateInterface $rate): TaxInterface
    {
        $name = $rate->name();

        if ($name === '') {
            $name = $this->classes()?->get($rate->classId())?->name() ?? '';
        }

        return $this->taxFactory->createTax(id: $rate->classId(), rate: $rate->rate(), name: $name);
    }

    /**
     * Returns the rates that apply: the winning rate (not stacked) and all stacked rates, highest priority first.
     *
     * @param TaxRatesInterface $rates The matching rates of one class.
     * @return array<int, TaxRateInterface>
     */
    protected function applyingRates(TaxRatesInterface $rates): array
    {
        $winner = $this->bestRate($rates->filter(fn (TaxRateInterface $rate): bool => !$rate->stack()));

        // highest priority first, the order of the taxes of a combined tax:
        $stacked = $rates->filter(fn (TaxRateInterface $rate): bool => $rate->stack())->sortByPriority()->all();

        return $winner === null ? $stacked : [$winner, ...$stacked];
    }

    /**
     * Returns the tax made of the rates, with the compound rates as compound taxes.
     * The tax ids are the rate keys, or the class id with the position if a rate has no key.
     *
     * @param int|string $classId
     * @param array<int, TaxRateInterface> $rates
     * @return TaxInterface
     */
    protected function createCombinedTax(int|string $classId, array $rates): TaxInterface
    {
        $taxes = [];
        $compound = [];

        foreach ($rates as $index => $rate) {
            $tax = $this->createTax($rate);
            $id = $rate->key() !== '' ? $rate->key() : $classId.'.'.($index + 1);

            // checked here, as Taxes would replace a tax with the same id:
            if (isset($taxes[$id])) {
                throw new InvalidArgumentException(sprintf('Tax rates of class [%s] have the same key [%s]', $classId, $id));
            }

            $taxes[$id] = $this->taxFactory->createTax(id: $id, rate: $tax->rate(), name: $tax->name());

            if ($rate->compound()) {
                $compound[] = $id;
            }
        }

        return $this->taxFactory->createTaxFromTaxes($classId, new Taxes(...array_values($taxes)), $compound);
    }

    /**
     * Returns the rate with the highest priority, on equal priority the most specific one, or null if none.
     *
     * @param TaxRatesInterface $rates
     * @return null|TaxRateInterface
     */
    protected function bestRate(TaxRatesInterface $rates): null|TaxRateInterface
    {
        $best = null;

        foreach ($rates as $rate) {
            if ($best === null
                || $rate->priority() > $best->priority()
                || ($rate->priority() === $best->priority() && $rate->specificity() > $best->specificity())
            ) {
                $best = $rate;
            }
        }

        return $best;
    }
}