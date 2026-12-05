<?php

declare(strict_types=1);

namespace App\Payment\UI\Request;

/** JSON body of POST /orders/{id}/payments (fake provider: the client says if it worked). */
final readonly class PayRequest
{
    public function __construct(
        public bool $succeed = true,
    ) {
    }
}
