<?php

namespace App\Http\Controllers\Admin\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Auth\ResetPasswordRequest;
use App\Models\Admin;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ResetPasswordController extends Controller
{
    /**
     * Where the address a link was sent to is kept between the page and the submit. The
     * form never says which account it resets; this does, and only the session can read it.
     */
    public const string SESSION_KEY = 'admin.password.reset';

    /**
     * The form a reset link opens.
     *
     * The token is checked before the form is shown, against the address in the link, so a
     * link that is spent, expired or invented says so instead of offering a form that
     * cannot work.
     */
    public function create(Request $request, string $token): View
    {
        $email = Str::lower(trim((string) $request->query('email', '')));
        $admin = $email === '' ? null : Admin::query()->where('email', $email)->first();

        if ($admin === null || ! Password::broker('admins')->tokenExists($admin, $token)) {
            return view('admin.auth.reset-password', [
                'expired' => true,
                'email' => $email,
            ]);
        }

        // The token is bound to this session in both halves: the address it was mailed to,
        // and a digest of the token. A submit that names another address, or carries a
        // token this session was not opened with, cannot reach the broker.
        $request->session()->put(self::SESSION_KEY, [
            'email' => $email,
            'token' => hash('sha256', $token),
        ]);

        return view('admin.auth.reset-password', [
            'expired' => false,
            'email' => $email,
            'token' => $token,
        ]);
    }

    /**
     * Spend the token and set the new password.
     */
    public function store(ResetPasswordRequest $request): RedirectResponse
    {
        $bound = $request->session()->get(self::SESSION_KEY);

        if (
            ! is_array($bound)
            || ! isset($bound['email'], $bound['token'])
            || ! hash_equals($bound['token'], hash('sha256', (string) $request->input('token')))
        ) {
            return $this->expired();
        }

        $status = Password::broker('admins')->reset(
            [
                // The address comes from the session, never from the request. Somebody who
                // edits the form to name a colleague gets the colleague's account nowhere
                // near this call.
                'email' => $bound['email'],
                'token' => (string) $request->input('token'),
                'password' => (string) $request->input('password'),
                'password_confirmation' => (string) $request->input('password_confirmation'),
            ],
            function (Admin $admin, string $password): void {
                // One save: the new password, and a new remember token so every device the
                // old password was trusted on has to sign in again.
                $admin->forceFill([
                    'password' => $password,
                    'remember_token' => Str::random(60),
                ])->save();
            },
        );

        $request->session()->forget(self::SESSION_KEY);

        if ($status !== Password::PASSWORD_RESET) {
            return $this->expired();
        }

        return redirect()
            ->route('admin.login')
            ->with('status', __('Your password has been reset. Sign in with it.'));
    }

    /**
     * The answer to a link that cannot be spent, whichever half of it gave way.
     */
    private function expired(): RedirectResponse
    {
        return redirect()
            ->route('admin.password.request')
            ->with('error', __('That link has expired. Ask for a new one.'));
    }
}
