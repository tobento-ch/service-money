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
 * Thrown if a method is used in a wrong way, e.g. a missing dependency.
 */
class LogicException extends \LogicException implements MoneyExceptionInterface
{
}