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
 * Thrown if prices with different currencies are combined, e.g. added.
 */
class CurrencyMismatchException extends RuntimeException implements MoneyExceptionInterface
{
    /**
     * Create a new CurrencyMismatchException.
     *
     * @param string $expected
     * @param string $actual
     * @param string $message
     * @param int $code
     * @param null|Throwable $previous
     */
    public function __construct(
        protected string $expected,
        protected string $actual,
        string $message = '',
        int $code = 0,
        null|Throwable $previous = null
    ) {
        if ($message === '') {
            $message = sprintf('Currency mismatch: expected [%s] but got [%s]', $expected, $actual);
        }

        parent::__construct($message, $code, $previous);
    }

    /**
     * Returns the expected currency key.
     *
     * @return string
     */
    public function expected(): string
    {
        return $this->expected;
    }

    /**
     * Returns the actual currency key.
     *
     * @return string
     */
    public function actual(): string
    {
        return $this->actual;
    }
}