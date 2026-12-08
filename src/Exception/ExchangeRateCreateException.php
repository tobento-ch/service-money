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
 * Thrown if an exchange rate cannot be created, e.g. from invalid stored data. The cause is the previous exception.
 */
class ExchangeRateCreateException extends InvalidArgumentException
{
    /**
     * Create a new ExchangeRateCreateException.
     *
     * @param array<array-key, mixed> $data The data the exchange rate was created from, e.g. the stored array.
     * @param string $message
     * @param int $code
     * @param null|Throwable $previous
     */
    public function __construct(
        protected array $data = [],
        string $message = '',
        int $code = 0,
        null|Throwable $previous = null
    ) {
        parent::__construct($message, $code, $previous);
    }

    /**
     * Returns the data the exchange rate was created from, e.g. to log which stored data is invalid.
     * Empty if not created from an array.
     *
     * @return array<array-key, mixed>
     */
    public function data(): array
    {
        return $this->data;
    }
}