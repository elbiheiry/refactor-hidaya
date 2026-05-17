<?php

namespace App\Exceptions;

use Throwable;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;

class Handler extends ExceptionHandler
{
    /**
     * A list of the exception types that should not be reported.
     *
     * @var array
     */
    protected $dontReport = [
        \Illuminate\Auth\AuthenticationException::class,
        \Illuminate\Auth\Access\AuthorizationException::class,
        \Symfony\Component\HttpKernel\Exception\HttpException::class,
        \Illuminate\Database\Eloquent\ModelNotFoundException::class,
        \Illuminate\Session\TokenMismatchException::class,
        \Illuminate\Validation\ValidationException::class,
    ];

    /**
     * Report or log an exception.
     *
     * This is a great spot to send exceptions to Sentry, Bugsnag, etc.
     *
     * @param  \Exception  $exception
     * @return void
     */
    public function report(Throwable $exception)
    {
        parent::report($exception);
    }

    /**
     * Render an exception into an HTTP response.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Exception  $exception
     * @return \Illuminate\Http\Response
     */
    public function render($request, Throwable $exception)
    {
        if (
            $exception instanceof ModelNotFoundException &&
            !$request->expectsJson() &&
            ($request->is('admin') || $request->is('admin/*')) &&
            Auth::guard('admin')->check()
        ) {
            $previousUrl = url()->previous();

            // Redirect back to the last page so admins can restore the prior tenant context.
            if ($previousUrl && $previousUrl !== $request->fullUrl()) {
                return redirect()->to($previousUrl)->with(
                    'alert-warning',
                    'You need to switch back to the correct tenant to continue browsing this page.'
                );
            }

            $moduleSegment = $request->segment(2);
            $moduleIndexUrl = $moduleSegment ? url('admin/' . $moduleSegment) : url('admin');

            return redirect()->to($moduleIndexUrl)->with(
                'alert-warning',
                'You need to switch back to the correct tenant to continue browsing this page.'
            );
        }

        return parent::render($request, $exception);
    }

    /**
     * Convert an authentication exception into an unauthenticated response.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Illuminate\Auth\AuthenticationException  $exception
     * @return \Illuminate\Http\Response
     */
    protected function unauthenticated($request, AuthenticationException $exception)
    {
        if ($request->expectsJson()) {
            return response()->json(['message' => trans('api_common.session_expired'), 'status' => 'unauthenticated', 'error' => 401], 401);
        }

        // Check if the request is for admin guard
        $guard = $exception->guards()[0] ?? null;

        if ($guard === 'admin') {
            return redirect()->guest(route('admin.login'));
        }

        return redirect()->guest(route('login'));
    }
}
