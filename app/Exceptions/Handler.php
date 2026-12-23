<?php

namespace App\Exceptions;

use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Throwable;
use Illuminate\Auth\AuthenticationException;
use App\Errorlog;
use Carbon\Carbon;
use Exception;

class Handler extends ExceptionHandler
{
    /**
     * A list of the exception types that are not reported.
     *
     * @var array
     */
    protected $dontReport = [
        //
    ];

    /**
     * A list of the inputs that are never flashed for validation exceptions.
     *
     * @var array
     */
    protected $dontFlash = [
        'password',
        'password_confirmation',
        'api_token',
        'code',
        'current_password',
    ];

    /**
     * Report or log an exception.
     *
     * @param  \Throwable  $exception
     * @return void
     *
     * @throws \Exception
     */
    public function report(Throwable $exception)
    {
        // Invalid hosts and central setup errors must never query a company's error table.
        if (config('tenancy.enabled')) {
            parent::report($exception);
            return;
        }
        if ($exception instanceof \Illuminate\Http\Exceptions\PostTooLargeException || $exception instanceof \Illuminate\Session\TokenMismatchException) {
            return;
        }

        $dir = substr(__DIR__, 0, -14);
        $backtrace =  $exception->getTraceAsString();
        $backtrace = str_replace([$dir], "", $backtrace);
        $backtrace = preg_replace('^(.*vendor.*)\n^', '', $backtrace);
        $today = Carbon::now()->toDateTimeString();
        $today = Carbon::parse($today);
        // This will logs the errors occured during the run time in in table errors
        $error = '**Error:** ' . $exception->getMessage() . PHP_EOL . '**Line:** ' . $exception->getLine() . PHP_EOL . '**File:** ' . $exception->getFile() . PHP_EOL . '**Trace:**' . PHP_EOL . $backtrace;
        $errors = Errorlog::where('error', $error)->First();
        if ($errors === null)
            Errorlog::insert(['error' => $error, 'logged_date' => $today, 'solved' => 0, 'occurence' => 1]);
        else {
            $id = $errors->id;
            $errors->occurence += 1;
            Errorlog::where('id', $id)->update(['logged_date' => $today, 'occurence' => $errors->occurence]);
        }
        parent::report($exception);
    }

    /**
     * Render an exception into an HTTP response.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Throwable  $exception
     * @return \Symfony\Component\HttpFoundation\Response
     *
     * @throws \Throwable
     */
    public function render($request, Throwable $exception)
    {
        if ($exception instanceof \Illuminate\Session\TokenMismatchException) {
            $message = 'Your session expired. Please sign in again. Your previous request was not submitted.';
            if ($request->expectsJson()) return response()->json(['message' => $message, 'login_url' => route('login')], 419)->header('Cache-Control', 'no-store');
            if ($request->isMethod('POST') && in_array($request->path(), ['user/login', 'login'], true)) {
                // Never replay credentials or exempt login from CSRF protection.
                $request->session()->regenerateToken();
                return redirect()->route('login')->with('session_expired', 'This sign-in page expired. Please enter your password again to continue.')
                    ->withInput($request->only('email'))->header('Cache-Control', 'no-store');
            }
            return response()->view('errors.419', ['loginUrl' => route('login')], 419)->header('Cache-Control', 'no-store');
        }

        if ($exception instanceof \Illuminate\Http\Exceptions\PostTooLargeException) {
            $limitLabel = \App\Services\AuditUploadLimits::label(\App\Services\AuditUploadLimits::bytes(ini_get('post_max_size')));
            $returnUrl = url('/user/auditmgmt');
            if (preg_match('#^user/audit-management/findings/(\d+)/files$#', $request->path(), $match)) {
                $returnUrl = route('user.actionsystem.detailopen', $match[1]);
            } else {
                $referer = $request->headers->get('referer');
                $parts = $referer ? parse_url($referer) : null;
                if (is_array($parts) && ($parts['host'] ?? '') === $request->getHost() && isset($parts['path']) && strpos($parts['path'], '/user/') === 0) {
                    $returnUrl = url($parts['path']);
                }
            }
            if ($request->expectsJson()) {
                return response()->json(['message' => 'The upload exceeds this server’s request limit ('.$limitLabel.'). No files were saved. Send smaller files or fewer files in one batch.', 'return_url' => $returnUrl], 413);
            }
            return response()->view('errors.413', compact('limitLabel', 'returnUrl'), 413)->header('Cache-Control', 'no-store');
        }
        // Check out Error Handling #render for more information
        // render method is responsible for converting a given exception into an HTTP response
        // Catch AthenticationException and redirect back to somewhere else....
        if ($exception instanceof AuthenticationException) {
            $guard = $exception->guards()[0] ?? null;
            if ($guard) {
                return redirect(route('login'));
            }
        }
        return parent::render($request, $exception);
    }
}
