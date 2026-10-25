<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Page;
use App\Seo\SeoManager;
use Illuminate\Contracts\View\View;

class PageController extends Controller
{
    /**
     * One of the shop's fixed pages. The four slugs are the only addresses this answers;
     * a page that has not been written yet still opens and says so.
     */
    public function __invoke(string $slug): View
    {
        abort_unless(array_key_exists($slug, Page::PAGES), 404);

        $page = Page::query()->firstOrCreate(
            ['slug' => $slug],
            ['title' => Page::PAGES[$slug]],
        );

        app(SeoManager::class)->share(app(SeoManager::class)->page($page));

        return view('frontend.page', ['page' => $page]);
    }
}
