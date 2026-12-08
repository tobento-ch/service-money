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

use RuntimeException;
use Throwable;

/**
 * Thrown if no price is available and no fallback price is set.
 */
class PriceNotFoundException extends RuntimeException implements MoneyExceptionInterface
{
    /**
     * Create a new PriceNotFoundException.
     *
     * @param string $message
     * @param int $code
     * @param null|Throwable $previous
     */
    public function __construct(
        string $message = '',
        int $code = 0,
        null|Throwable $previous = null
    ) {
        if ($message === '') {
            $message = 'No price available and no fallback price set';
        }

        parent::__construct($message, $code, $previous);
    }
}