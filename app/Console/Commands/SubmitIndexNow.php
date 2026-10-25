<?php

namespace App\Console\Commands;

use App\Models\Category;
use App\Models\Page;
use App\Models\Product;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;

class SubmitIndexNow extends Command
{
    protected $signature = 'seo:indexnow
        {--url=* : Submit only these absolute URLs}
        {--dry-run : Print the URLs without calling IndexNow}';

    protected $description = 'Submit the storefront URLs to IndexNow (Bing, Yandex and partners)';

    public function handle(): int
    {
        $key = (string) config('services.indexnow.key');

        if ($key === '') {
            $this->error('INDEXNOW_KEY is empty. Add it to .env and serve /{key}.txt from this app.');

            return self::FAILURE;
        }

        $host = parse_url((string) config('app.url'), PHP_URL_HOST);

        if (! is_string($host) || $host === '') {
            $this->error('APP_URL must be an absolute URL so IndexNow receives a host.');

            return self::FAILURE;
        }

        $urls = collect($this->option('url'))
            ->filter(fn ($url): bool => is_string($url) && str_starts_with($url, 'http'))
            ->values();

        if ($urls->isEmpty()) {
            $urls = $this->storefrontUrls();
        }

        $urls = $urls->unique()->values();

        if ($urls->isEmpty()) {
            $this->info('No URLs to submit.');

            return self::SUCCESS;
        }

        if ($this->option('dry-run')) {
            $urls->each(fn (string $url) => $this->line($url));
            $this->info($urls->count().' URL(s) prepared.');

            return self::SUCCESS;
        }

        $endpoint = (string) config('services.indexnow.endpoint');
        $keyLocation = rtrim((string) config('app.url'), '/')
            .route('indexnow.key', ['indexNowKey' => $key], false);

        foreach ($urls->chunk(10000) as $chunk) {
            $response = Http::acceptJson()
                ->timeout(15)
                ->post($endpoint, [
                    'host' => $host,
                    'key' => $key,
                    'keyLocation' => $keyLocation,
                    'urlList' => $chunk->values()->all(),
                ]);

            if (! $response->successful()) {
                $this->error('IndexNow rejected the batch: HTTP '.$response->status());
                $this->line($response->body());

                return self::FAILURE;
            }
        }

        $this->info($urls->count().' URL(s) submitted to IndexNow.');

        return self::SUCCESS;
    }

    /**
     * Public, indexable storefront URLs. Private and noindex routes are never sent.
     *
     * @return Collection<int, string>
     */
    private function storefrontUrls(): Collection
    {
        $urls = collect([
            route('home'),
            route('frontend.search'),
        ]);

        $categories = Category::query()
            ->where('status', Category::STATUS_ACTIVE)
            ->get();
        $byId = $categories->keyBy('id');
        $carries = [];
        $publishedCategoryIds = Product::query()
            ->where('published', true)
            ->distinct()
            ->pluck('category_id')
            ->filter();

        foreach ($publishedCategoryIds as $categoryId) {
            $node = $byId->get((int) $categoryId);

            while ($node !== null) {
                $carries[$node->id] = true;
                $node = $byId->get($node->parent_id);
            }
        }

        $categories
            ->filter(fn (Category $category): bool => isset($carries[$category->id]))
            ->each(function (Category $category) use ($urls): void {
                $urls->push(route('frontend.category', ['category' => $category->slug]));
            });

        Product::query()
            ->where('published', true)
            ->pluck('slug')
            ->each(function (string $slug) use ($urls): void {
                $urls->push(route('frontend.product', ['product' => $slug]));
            });

        Page::query()
            ->get()
            ->filter(fn (Page $page): bool => $page->hasContent())
            ->each(function (Page $page) use ($urls): void {
                $urls->push(route('frontend.page', ['slug' => $page->slug]));
            });

        return $urls;
    }
}
