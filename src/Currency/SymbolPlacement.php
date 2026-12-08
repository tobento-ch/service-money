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
 * Where the currency symbol is placed relative to the amount.
 */
enum SymbolPlacement: int
{
    /**
     * Before the amount such as 'CHF 10.00'.
     */
    case Before = 0;

    /**
     * After the amount such as '10.00 €'.
     */
    case After = 1;
}