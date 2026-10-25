<?php

namespace App\Http\Controllers\Admin\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Auth\ForgotPasswordRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;

class ForgotPasswordController extends Controller
{
    /**
     * Ask for the address a reset link should go to.
     */
    public function create(): View
    {
        return view('admin.auth.forgot-password');
    }

    /**
     * Send the link, and say the same thing whatever happened to it.
     *
     * Whether an address belongs to an admin is not something this form tells anyone: the
     * reply is one sentence for an address that exists, one that does not, and one the broker
     * refused to send to again so soon.
     */
    public function store(ForgotPasswordRequest $request): RedirectResponse
    {
        $request->ensureIsNotRateLimited();

        Password::broker('admins')->sendResetLink($request->only('email'));

        RateLimiter::hit($request->throttleKey());

        return back()->with('status', __('If that address belongs to an admin, a reset link is on its way.'));
    }
}
