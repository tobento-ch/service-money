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

use Throwable;

/**
 * Implemented by all exceptions of the money service, to catch any of them.
 */
interface MoneyExceptionInterface extends Throwable
{
}