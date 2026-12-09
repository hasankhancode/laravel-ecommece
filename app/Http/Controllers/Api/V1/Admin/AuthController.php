<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Api\V1\Admin\Concerns\SerializesAdminData;
use App\Http\Requests\Api\V1\Admin\Auth\LoginRequest;
use App\Http\Requests\Api\V1\Admin\Auth\UpdatePasswordRequest;
use App\Http\Requests\Api\V1\Admin\Auth\UpdateProfileRequest;
use App\Models\Admin;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends ApiController
{
    use SerializesAdminData;

    public function login(LoginRequest $request): JsonResponse
    {
        $data = $request->validated();

        $admin = Admin::query()->where('email', $data['email'])->first();

        if ($admin === null || ! Hash::check($data['password'], $admin->password)) {
            throw ValidationException::withMessages([
                'email' => __('These credentials do not match our records.'),
            ]);
        }

        $token = $admin->createToken($data['device_name'] ?? 'android-admin')->plainTextToken;

        return $this->ok([
            'token' => $token,
            'admin' => $this->adminData($admin),
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        /** @var Admin $admin */
        $admin = $request->user();

        return $this->ok($this->adminData($admin));
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()?->currentAccessToken()?->delete();

        return $this->message(__('Signed out.'));
    }

    public function updateProfile(UpdateProfileRequest $request): JsonResponse
    {
        /** @var Admin $admin */
        $admin = $request->user();

        $admin->update($request->validated());

        return $this->ok($this->adminData($admin->refresh()));
    }

    public function updatePassword(UpdatePasswordRequest $request): JsonResponse
    {
        /** @var Admin $admin */
        $admin = $request->user();

        $data = $request->validated();

        if (! Hash::check($data['current_password'], $admin->password)) {
            throw ValidationException::withMessages([
                'current_password' => __('The current password is not correct.'),
            ]);
        }

        $admin->update(['password' => $data['password']]);

        return $this->message(__('Password updated.'));
    }
}
