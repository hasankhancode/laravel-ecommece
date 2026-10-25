<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Profile\UpdateProfileRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Show the signed in administrator's own account.
     */
    public function edit(): View
    {
        return view('admin.profile.edit', [
            'admin' => auth('admin')->user(),
        ]);
    }

    /**
     * Update the signed in administrator's own account. Roles are not touched here:
     * only somebody else can hand them out.
     */
    public function update(UpdateProfileRequest $request): RedirectResponse
    {
        $admin = $request->user('admin');

        $attributes = $request->safe()->only(['name', 'position', 'email']);

        if ($request->filled('password')) {
            $attributes['password'] = $request->string('password')->value();
        }

        $admin->update($attributes);

        return redirect()
            ->route('admin.profile.edit')
            ->with('status', __('Profile updated.'));
    }
}
