<?php

namespace App\Exceptions;

use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Throwable;

class Handler extends ExceptionHandler
{
    /**
     * The list of the inputs that are never flashed to the session on validation exceptions.
     *
     * @var array<int, string>
     */
    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation',
    ];

    /**
     * Register the exception handling callbacks for the application.
     */
    public function register(): void
    {
        $this->reportable(function (Throwable $e) {
            //
        });
    }

    /** Statuts HTTP qui disposent d'une page Inertia dédiée (resources/js/Pages/Errors). */
    private const ERROR_PAGES = [403, 404, 419, 429, 500, 503];

    public function render($request, Throwable $e)
    {
        $response = parent::render($request, $e);

        return $this->errorPage($request, $e, $response) ?? $response;
    }

    private function errorPage(Request $request, Throwable $e, $response)
    {
        $status = $response->getStatusCode();

        if ($request->expectsJson() || !in_array($status, self::ERROR_PAGES, true)) {
            return null;
        }
        // En développement, on garde la page de debug Laravel pour les erreurs 500.
        if ($status === 500 && config('app.debug')) {
            return null;
        }

        try {
            // On n'expose le message que pour les erreurs volontaires (abort(403, '...')).
            $message = $e instanceof \Symfony\Component\HttpKernel\Exception\HttpExceptionInterface && in_array($status, [403, 503], true)
                ? $e->getMessage() : null;

            return Inertia::render("Errors/{$status}", ['message' => $message ?: null])
                ->toResponse($request)
                ->setStatusCode($status);
        } catch (Throwable) {
            return null; // la page d'erreur elle-même a échoué : on retombe sur la réponse standard
        }
    }
}
