<?php

namespace Database\Seeders;

use App\Models\Page;
use Illuminate\Database\Seeder;

class PageSeeder extends Seeder
{
    /**
     * The four policy pages. Seeded, never created from the console: the set is fixed and
     * only the body of each is the shop's to write.
     */
    public function run(): void
    {
        foreach (Page::PAGES as $slug => $title) {
            Page::query()->firstOrCreate(['slug' => $slug], ['title' => $title]);
        }
    }
}
