<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Page\UpdatePageRequest;
use App\Models\Page;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class PageController extends Controller
{
    /**
     * The four policy pages, in the order the shop lists them. There is no create and no
     * delete: the set is fixed, and a page is only ever written.
     */
    public function index(): View
    {
        return view('admin.settings.pages.index', [
            'pages' => Page::query()->orderBy('id')->get(),
        ]);
    }

    /**
     * Write one page.
     */
    public function edit(Page $page): View
    {
        return view('admin.settings.pages.edit', [
            'page' => $page,
            'action' => route('admin.settings.pages.update', $page),
        ]);
    }

    /**
     * Save one page's body.
     */
    public function update(UpdatePageRequest $request, Page $page): RedirectResponse
    {
        $page->update(['content' => $request->input('content')]);

        return redirect()
            ->route('admin.settings.pages.edit', $page)
            ->with('status', __(':title saved.', ['title' => $page->title]));
    }
}
