<?php

namespace App\Http\Requests\Api\V1\Admin\Staff;

use App\Models\Admin;
use Illuminate\Foundation\Http\FormRequest;

class UpdateStaffRolesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() instanceof Admin && $this->user()->hasPermission('staff.update');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'role_ids' => ['required', 'array'],
            'role_ids.*' => ['integer', 'exists:roles,id'],
            'position' => ['sometimes', 'nullable', 'string', 'max:255'],
        ];
    }
}
