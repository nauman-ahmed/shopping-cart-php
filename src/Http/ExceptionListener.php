<?php

declare(strict_types=1);

namespace App\Http;

use App\Shared\Domain\DomainException;
use Psr\Log\LoggerInterface;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Validator\Exception\ValidationFailedException;

/**
 * Turns EVERY exception into our JSON error format {"error": ..., "message": ..., ...details}.
 * Replaces the try/catch of the stage-4 Kernel::handle().
 *
 *   DomainException        -> ExceptionMapper decides status + code (409 INSUFFICIENT_STOCK, ...)
 *   Symfony HttpException  -> its status (404 unknown route, 401 from CurrentCustomerResolver,
 *                             400 invalid JSON payload from #[MapRequestPayload])
 *   anything else          -> logged, generic 500 (no internals leak to the client)
 */
#[AsEventListener(event: KernelEvents::EXCEPTION)]
final class ExceptionListener
{
    private const array HTTP_CODES = [
        400 => 'INVALID_INPUT',
        401 => 'UNAUTHENTICATED',
        403 => 'FORBIDDEN',
        404 => 'NOT_FOUND',
        405 => 'METHOD_NOT_ALLOWED',
        415 => 'UNSUPPORTED_MEDIA_TYPE',
        422 => 'INVALID_INPUT',
    ];

    public function __construct(
        private readonly ExceptionMapper $mapper,
        private readonly LoggerInterface $logger,
    ) {
    }

    public function __invoke(ExceptionEvent $event): void
    {
        $e = $event->getThrowable();

        if ($e instanceof DomainException) {
            [$status, $code] = $this->mapper->map($e);
            $event->setResponse(self::error($status, $code, $e->getMessage(), $e->context()));

            return;
        }

        if ($e instanceof HttpExceptionInterface) {
            $status = $e->getStatusCode();
            $response = self::error($status, self::HTTP_CODES[$status] ?? 'HTTP_ERROR', self::messageOf($e));
            $response->headers->add($e->getHeaders());
            $event->setResponse($response);

            return;
        }

        $this->logger->error($e->getMessage(), ['exception' => $e]);
        $event->setResponse(self::error(500, 'SERVER_ERROR', 'Something went wrong'));
    }

    /** For invalid payloads, list the field errors: "quantity: This value should be of type int." */
    private static function messageOf(\Throwable $e): string
    {
        $validation = $e->getPrevious();
        if (!$validation instanceof ValidationFailedException) {
            return $e->getMessage();
        }

        $messages = [];
        foreach ($validation->getViolations() as $violation) {
            $messages[] = $violation->getPropertyPath() . ': ' . $violation->getMessage();
        }

        return implode(' ', $messages);
    }

    /** @param array<string, mixed> $details */
    private static function error(int $status, string $code, string $message, array $details = []): JsonResponse
    {
        return new JsonResponse(['error' => $code, 'message' => $message, ...$details], $status);
    }
}
