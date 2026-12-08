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
 * InvalidNumberException
 */
class InvalidNumberException extends InvalidArgumentException
{
    /**
     * Create a new InvalidNumberException.
     *
     * @param mixed $number
     * @param string $message
     * @param int $code
     * @param null|Throwable $previous
     */
    public function __construct(
        protected mixed $number,
        string $message = '',
        int $code = 0,
        null|Throwable $previous = null
    ) {
        if ($message === '') {
            // NAN and INF named, as casting NAN to string gives a warning:
            $text = match (true) {
                is_float($number) && is_nan($number) => 'NAN',
                is_float($number) && is_infinite($number) => $number > 0 ? 'INF' : '-INF',
                is_scalar($number) || $number instanceof \Stringable => (string)$number,
                default => get_debug_type($number),
            };

            $message = sprintf('Invalid number [%s]', $text);
        }

        parent::__construct($message, $code, $previous);
    }

    /**
     * Returns the invalid number.
     *
     * @return mixed
     */
    public function number(): mixed
    {
        return $this->number;
    }
}