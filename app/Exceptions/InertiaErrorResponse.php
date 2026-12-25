<?php

namespace App\Exceptions;

use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Registered with $exceptions->respond(...) in bootstrap/app.php.
 *
 * - 403, 404, 500 and 503 show the friendly "Error" page, keeping the status
 *   code. Switched by config('rabt.error_pages'): off in local and testing so
 *   developers keep the framework's detailed error output.
 * - 419 (expired session or CSRF token) goes back with a message instead of
 *   a dead end.
 */
final class InertiaErrorResponse
{
    private const PAGE_STATUSES = [403, 404, 500, 503];

    public function __invoke(Response $response, Throwable $exception, Request $request): Response
    {
        $status = $response->getStatusCode();

        if (config('rabt.error_pages') && in_array($status, self::PAGE_STATUSES, true)) {
            return Inertia::render('Error', ['status' => $status])
                ->toResponse($request)
                ->setStatusCode($status);
        }

        if ($status === 419) {
            return back()->with('error', __('The page expired, please try again.'));
        }

        return $response;
    }
}
