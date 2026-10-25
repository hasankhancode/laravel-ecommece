<?php

namespace App\Http\Controllers\Frontend\Account;

use App\Http\Controllers\Controller;
use App\Http\Requests\Frontend\Account\LoginRequest;
use App\Http\Requests\Frontend\Account\RegisterRequest;
use App\Models\Customer;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function showLogin(): View|RedirectResponse
    {
        if (Auth::guard('customer')->check()) {
            return redirect()->route('frontend.account.dashboard');
        }

        return view('frontend.account.login');
    }

    public function login(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();
        $request->session()->regenerate();

        return redirect()->intended(route('frontend.account.dashboard'));
    }

    public function showRegister(): View|RedirectResponse
    {
        if (Auth::guard('customer')->check()) {
            return redirect()->route('frontend.account.dashboard');
        }

        return view('frontend.account.register');
    }

    /**
     * A phone with no password is a guest row and is claimed here; a phone already
     * carrying a password belongs to an account and is refused.
     */
    public function register(RegisterRequest $request): RedirectResponse
    {
        $customer = Customer::findByPhone($request->string('phone')->value());

        if ($customer?->password !== null) {
            throw ValidationException::withMessages([
                'phone' => __('This number already has an account. Log in instead.'),
            ]);
        }

        $attributes = [
            'name' => $request->string('name')->value(),
            'password' => $request->string('password')->value(),
        ];

        if ($customer === null) {
            $customer = Customer::query()->create([
                'phone' => $request->string('phone')->value(),
                ...$attributes,
            ]);
        } else {
            $customer->update($attributes);
        }

        Auth::guard('customer')->login($customer);
        $request->session()->regenerate();

        return redirect()
            ->route('frontend.account.dashboard')
            ->with('status', __('Welcome, :name.', ['name' => $customer->name]));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('customer')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('frontend.account.login');
    }
}
