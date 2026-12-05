<?php

declare(strict_types=1);

namespace App;

use Symfony\Bundle\FrameworkBundle\Kernel\MicroKernelTrait;
use Symfony\Component\HttpKernel\Kernel as BaseKernel;

/**
 * Symfony's kernel. MicroKernelTrait loads:
 *   config/packages/*.yaml  (framework, messenger, ...)
 *   config/services.yaml    (which class implements which port, event handlers)
 *   config/routes.yaml      (#[Route] attributes on the UI controllers)
 *
 * Compare with stage 4: everything the old hand-made Kernel did by hand
 * (new-ing objects, subscribing handlers, registering routes, catching errors)
 * is now configuration + the Symfony container.
 */
final class Kernel extends BaseKernel
{
    use MicroKernelTrait;

    /** @return list<string> */
    private function getAllowedEnvs(): array
    {
        return ['prod', 'dev', 'test'];
    }
}
