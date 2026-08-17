<?php

namespace App\Exceptions;

use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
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

        /* خطای ۴۱۹ (توکن CSRF منقضی — مثلاً باز ماندن طولانی صفحه ورود یا کش هاست):
         * به‌جای صفحه خطای خام انگلیسی، کاربر با پیام فارسی به همان فرم برمی‌گردد
         * و می‌تواند بلافاصله دوباره تلاش کند. */
        $this->renderable(function (\Illuminate\Session\TokenMismatchException $e, $request) {
            return redirect()->back()
                ->withInput($request->except(['password', 'password_confirmation', '_token']))
                ->with('err', 'نشست شما منقضی شده بود — لطفاً دوباره تلاش کنید.');
        });
    }
}
