<?php

declare(strict_types=1);

namespace App\Http;

use App\Identity\Infrastructure\PdoUserRepository;
use App\Shared\Domain\CustomerId;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Controller\ValueResolverInterface;
use Symfony\Component\HttpKernel\ControllerMetadata\ArgumentMetadata;
use Symfony\Component\HttpKernel\Exception\UnauthorizedHttpException;

/**
 * Any controller argument typed "CustomerId $customer" is filled from the X-User-Id header.
 * No valid user -> 401. Routes without a CustomerId argument (GET /products) stay public.
 *
 * Still FAKE auth (the client picks its id). Real version: Symfony Security + a JWT authenticator,
 * and this resolver would read the logged-in user instead of a header.
 */
final class CurrentCustomerResolver implements ValueResolverInterface
{
    public function __construct(private readonly PdoUserRepository $users)
    {
    }

    /** @return iterable<CustomerId> */
    public function resolve(Request $request, ArgumentMetadata $argument): iterable
    {
        if ($argument->getType() !== CustomerId::class) {
            return []; // not our job, let other resolvers try
        }

        // only a positive whole number: "25 OR 1=1" is rejected here
        $id = filter_var($request->headers->get('X-User-Id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($id === false || !$this->users->exists($id)) {
            throw new UnauthorizedHttpException('X-User-Id', 'Send an X-User-Id header with a valid user id');
        }

        return [new CustomerId($id)];
    }
}
