<?php

namespace App\Http\Requests\Admin\Page;

use App\Http\Requests\Admin\Concerns\CleansEditorHtml;
use Illuminate\Foundation\Http\FormRequest;

class UpdatePageRequest extends FormRequest
{
    use CleansEditorHtml;

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * The body is HTML from the editor, so it is rebuilt from the console's allowlist before
     * it ever reaches validation.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'content' => $this->cleanEditorHtml($this->input('content')),
        ]);
    }

    /**
     * The title and the slug are the application's; only the body is written here.
     *
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'content' => ['nullable', 'string', 'max:60000'],
        ];
    }
}
