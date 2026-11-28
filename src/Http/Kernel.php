<?php

declare(strict_types=1);

namespace PageCarton\Http;

use PageCarton\Application\Exception\ConfigurationException;
use PageCarton\Application\Exception\NotFoundException;
use PageCarton\Application\Exception\VersionConflictException;
use PageCarton\Http\Security\Auth;
use PageCarton\Http\Security\TooManyAttemptsException;

/** Applies security checks and headers, dispatches the route, and turns exceptions into JSON errors. */
final class Kernel
{
    /** Reachable without a session: the login handshake itself. */
    private const PUBLIC_ROUTES = ['GET /api/session', 'POST /api/login'];

    /** @param null|callable(\Throwable):void $reportError */
    public function __construct(
        private readonly Router $router,
        private readonly Auth $auth,
        private readonly mixed $reportError = null,
    ) {}

    public function handle(Request $request): Response
    {
        try {
            $response = $this->guard($request) ?? $this->router->dispatch($request);
        } catch (\Throwable $error) {
            $response = $this->errorResponse($error);
        }
        foreach (['X-Content-Type-Options' => 'nosniff', 'Referrer-Policy' => 'same-origin', 'X-Frame-Options' => 'SAMEORIGIN'] as $name => $value) {
            $response->headers[$name] ??= $value;
        }
        if (str_starts_with($request->path, '/api/')) {
            $response->headers['Cache-Control'] ??= 'no-store';
        }

        return $response;
    }

    private function guard(Request $request): ?Response
    {
        $protected = str_starts_with($request->path, '/api/') || str_starts_with($request->path, '/media/');
        if (!$protected) {
            return null;
        }
        if (!$request->isSafeMethod() && !$this->auth->isValidCsrfToken($request->header('X-CSRF-Token'))) {
            return Response::error(403, 'CSRF_TOKEN_INVALID', 'Your session expired. Reload the page and try again.');
        }
        if (in_array($request->method . ' ' . $request->path, self::PUBLIC_ROUTES, true)) {
            return null;
        }
        if (!$this->auth->isAllowed($request->clientIp)) {
            $message = $this->auth->passwordRequired() ? 'Log in to continue.' : 'Set STUDIO_PASSWORD on the server to use the studio from another machine.';

            return Response::error(401, 'AUTH_REQUIRED', $message, ['password_required' => $this->auth->passwordRequired()]);
        }

        return null;
    }

    private function errorResponse(\Throwable $error): Response
    {
        return match (true) {
            $error instanceof NotFoundException => Response::error(404, 'NOT_FOUND', $error->getMessage()),
            $error instanceof VersionConflictException => Response::error(409, 'VERSION_CONFLICT', $error->getMessage(), ['current_version' => $error->currentVersion]),
            $error instanceof TooManyAttemptsException => Response::error(429, 'TOO_MANY_ATTEMPTS', $error->getMessage()),
            $error instanceof ConfigurationException => Response::error(503, 'NOT_CONFIGURED', $error->getMessage()),
            $error instanceof \JsonException => Response::error(400, 'INVALID_JSON', 'The request body is not valid JSON.'),
            $error instanceof \InvalidArgumentException => Response::error(422, 'INVALID_REQUEST', $error->getMessage()),
            $error instanceof \RuntimeException => Response::error(422, 'REQUEST_FAILED', $error->getMessage()),
            default => $this->unexpected($error),
        };
    }

    private function unexpected(\Throwable $error): Response
    {
        if ($this->reportError !== null) {
            ($this->reportError)($error);
        }

        return Response::error(500, 'SERVER_ERROR', 'Something went wrong on the server. The error has been logged.');
    }
}
