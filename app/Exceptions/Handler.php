<?php

namespace App\Exceptions;

use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Throwable;

class Handler extends ExceptionHandler
{
    /**
     * A list of exception types with their corresponding custom log levels.
     *
     * @var array<class-string<\Throwable>, \Psr\Log\LogLevel::*>
     */
    protected $levels = [
        //
    ];

    /**
     * A list of the exception types that are not reported.
     *
     * @var array<int, class-string<\Throwable>>
     */
    protected $dontReport = [
        //
    ];

    /**
     * A list of the inputs that are never flashed to the session on validation exceptions.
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

    public function render($request, Throwable $exception)
    {
        if ($this->isHttpException($exception) && in_array($exception->getStatusCode(), [403, 404])) {
            $code = $exception->getStatusCode();
            $message = $exception->getMessage();

            // permintaan AJAX / API: kembalikan JSON agar pesan tampil di notifikasi
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['message' => $message ?: ($code === 403 ? 'Akses ditolak.' : 'Data tidak ditemukan.')], $code);
            }

            $tag = $code === 403 ? 'not-allowed' : 'not-found';
            $vue = $message ? "<{$tag} :message='" . e(json_encode($message)) . "'/>" : "<{$tag}/>";
            $title = $code === 403 ? 'Akses Ditolak' : 'Tidak Ditemukan';

            // pengguna admin yang login memakai layout admin, selain itu layout portal publik
            $layout = auth()->check() && ! $request->is('alumni-portal*', 'pengguna-lulusan*', 'survei*') ? 'layouts.antd' : 'layouts.portal';

            return response()->view($layout, compact('vue', 'title'), $code);
        }

        return parent::render($request, $exception);
    }
}
