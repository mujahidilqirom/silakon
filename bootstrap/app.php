<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Console\Scheduling\Schedule;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withSchedule(function (Schedule $schedule): void {
        $schedule->command('telegram:reminders')->everyTenMinutes()->withoutOverlapping();
    })
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'role' => \App\Http\Middleware\EnsureUserHasRole::class,
        ]);
        $middleware->append(\App\Http\Middleware\SecurityHeaders::class);
        $middleware->append(\App\Http\Middleware\LogUnauthorizedAccess::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (TokenMismatchException $e, $request) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Sesi telah berakhir. Silakan masuk kembali.'], 419);
            }
            // Pengajuan konseling bersifat publik. Jika tab dibiarkan terlalu
            // lama atau session berganti di tab/browser lain, kembalikan ke
            // formulir agar draft localStorage dapat dipulihkan, bukan
            // menampilkan halaman "Page Expired".
            if ($request->is('konseling') || $request->is('konseling/*')) {
                return redirect()->route('konseling.create')
                    ->withErrors(['session' => 'Sesi formulir berakhir. Data isian yang tersimpan di browser dapat dilanjutkan kembali.']);
            }
            return redirect()->route('login')->withErrors(['session' => 'Sesi telah berakhir. Silakan masuk kembali.']);
        });
    })->create();
