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
 * ExchangeRateNotFoundException
 */
class ExchangeRateNotFoundException extends RuntimeException implements MoneyExceptionInterface
{
    /**
     * Create a new ExchangeRateNotFoundException.
     *
     * @param string $from
     * @param string $to
     * @param string $message
     * @param int $code
     * @param null|Throwable $previous
     */
    public function __construct(
        protected string $from,
        protected string $to,
        string $message = '',
        int $code = 0,
        null|Throwable $previous = null
    ) {
        if ($message === '') {
            $message = sprintf('No exchange rate found from [%s] to [%s]', $from, $to);
        }

        parent::__construct($message, $code, $previous);
    }

    /**
     * Returns the from currency key.
     *
     * @return string
     */
    public function from(): string
    {
        return $this->from;
    }

    /**
     * Returns the to currency key.
     *
     * @return string
     */
    public function to(): string
    {
        return $this->to;
    }
}