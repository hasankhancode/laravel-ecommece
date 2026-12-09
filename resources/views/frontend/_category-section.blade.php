<section class="flex flex-col gap-3.5" aria-labelledby="home-department-{{ $section->id }}">
    <x-frontend.section-heading
        :id="'home-department-'.$section->id"
        :title="$section->name"
        :href="route('frontend.category', ['category' => $section->slug])"
        :link-label="__('View all :department', ['department' => $section->name])"
    />

    @php
        $subtree = $section->relationLoaded('subtree') ? $section->subtree : collect();
    @endphp

    @if ($subtree->isNotEmpty())
        <nav aria-label="{{ __(':name categories', ['name' => $section->name]) }}" class="flex flex-wrap justify-center gap-1.5">
            @foreach ($subtree as $child)
                <a
                    href="{{ route('frontend.category', ['category' => $child->slug]) }}"
                    @class([
                        'inline-flex items-center rounded-full border border-line bg-white px-2.5 py-1 font-medium transition-colors hover:border-accent hover:text-accent',
                        'text-[11.5px] text-ink-soft' => (int) $child->parent_id === (int) $section->getKey(),
                        'text-[11px] text-ink-muted' => (int) $child->parent_id !== (int) $section->getKey(),
                    ])
                >{{ $child->name }}</a>
            @endforeach
        </nav>
    @endif

    <div class="grid grid-cols-2 gap-3 md:grid-cols-3 md:gap-4 lg:grid-cols-5">
        @foreach ($section->products as $product)
            <x-frontend.product-card :product="$product" />
        @endforeach
    </div>
</section>
