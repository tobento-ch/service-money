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

namespace Tobento\Service\Money\Currency;

/**
 * The currency a visitor sees prices in, e.g. chosen by the visitor. The app resolves it per request,
 * e.g. from the session, a cookie, the url or the user, and falls back to the default currency.
 */
interface CurrentCurrencyInterface
{
    /**
     * Returns the current currency.
     *
     * @return CurrencyInterface
     */
    public function currency(): CurrencyInterface;

    /**
     * Returns the key of the current currency such as 'CHF'.
     *
     * @return string
     */
    public function key(): string;
}