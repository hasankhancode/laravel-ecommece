<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Api\V1\Admin\Concerns\SerializesAdminData;
use App\Http\Requests\Admin\Page\UpdatePageRequest;
use App\Models\Page;
use Illuminate\Http\JsonResponse;

class PageController extends ApiController
{
    use SerializesAdminData;

    public function index(): JsonResponse
    {
        return $this->ok(
            Page::query()->orderBy('title')->get()
                ->map(fn (Page $page): array => $this->pageData($page))
                ->values()
                ->all(),
        );
    }

    public function update(UpdatePageRequest $request, Page $page): JsonResponse
    {
        $page->update($request->validated());

        return $this->ok($this->pageData($page->refresh()));
    }
}
