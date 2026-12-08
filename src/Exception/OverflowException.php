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

namespace Tobento\Service\Money\Exception;

/**
 * Thrown if a value does not fit, e.g. minor units into an integer.
 */
class OverflowException extends \OverflowException implements MoneyExceptionInterface
{
}