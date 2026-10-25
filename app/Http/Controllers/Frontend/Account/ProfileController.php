<?php

namespace App\Http\Controllers\Frontend\Account;

use App\Http\Controllers\Controller;
use App\Http\Requests\Frontend\Account\UpdatePasswordRequest;
use App\Http\Requests\Frontend\Account\UpdateProfileRequest;
use App\Models\Customer;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('frontend.account.profile', [
            'customer' => $request->user('customer'),
        ]);
    }

    /**
     * The phone is the account key and is never taken from this form.
     */
    public function update(UpdateProfileRequest $request): RedirectResponse
    {
        /** @var Customer $customer */
        $customer = $request->user('customer');
        $customer->update(['name' => $request->string('name')->value()]);

        return redirect()
            ->route('frontend.account.profile.edit')
            ->with('status', __('Your profile was saved.'));
    }

    public function password(UpdatePasswordRequest $request): RedirectResponse
    {
        /** @var Customer $customer */
        $customer = $request->user('customer');
        $customer->update(['password' => $request->string('password')->value()]);

        return redirect()
            ->route('frontend.account.profile.edit')
            ->with('status', __('Your password was changed.'));
    }
}
