<?php

declare(strict_types=1);

namespace App\Shared\Domain;

/**
 * Shared kernel: ids that several modules use to REFER to each other.
 * Modules never hold another module's objects, only its ids.
 */
final readonly class CustomerId extends IntegerId
{
}
