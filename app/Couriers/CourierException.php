<?php

namespace App\Couriers;

use RuntimeException;

/**
 * A booking the console could not complete, whichever courier it was for.
 *
 * `ambiguous` is the only thing that matters to the caller: a refusal means nothing was
 * booked and may be tried again, while a timeout or a server fault may have booked a parcel
 * that the console never saw.
 */
class CourierException extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly bool $ambiguous = false,
        public readonly ?int $status = null,
    ) {
        parent::__construct($message);
    }

    /**
     * Whether the courier said the credentials are no good.
     */
    public function authFailure(): bool
    {
        return in_array($this->status, [401, 403], true);
    }
}
