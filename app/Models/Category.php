<?php

namespace App\Models;

use App\Models\Concerns\HasUniqueSlug;
use Database\Factories\CategoryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

#[Fillable(['parent_id', 'name', 'slug', 'icon_path', 'status'])]
class Category extends Model
{
    /** @use HasFactory<CategoryFactory> */
    use HasFactory, HasUniqueSlug;

    public const string STATUS_ACTIVE = 'active';

    public const string STATUS_INACTIVE = 'inactive';

    /**
     * How deep the tree is allowed to go: category, sub category, sub sub category.
     */
    public const int MAX_DEPTH = 3;

    /**
     * Uploaded icons are cropped to this square and stored as WebP.
     */
    public const int ICON_SIZE = 256;

    public const string ICON_DIRECTORY = 'categories';

    /**
     * The level this category sits at, filled in by tree() and flattenLoaded().
     * It is resolved in memory, never stored.
     */
    public int $depth = 1;

    /**
     * The category this one sits under.
     *
     * @return BelongsTo<Category, $this>
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    /**
     * The categories directly under this one.
     *
     * @return HasMany<Category, $this>
     */
    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    /**
     * The products sitting in this category.
     *
     * @return HasMany<Product, $this>
     */
    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    /**
     * The statuses a category can hold.
     *
     * @return list<string>
     */
    public static function statuses(): array
    {
        return [self::STATUS_ACTIVE, self::STATUS_INACTIVE];
    }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    /**
     * The stored icon, cropped to ICON_SIZE and encoded as WebP.
     */
    public function iconUrl(): ?string
    {
        return $this->icon_path === null
            ? null
            : Storage::disk('public')->url($this->icon_path);
    }

    /**
     * The name of this category's level, for the console's badges and captions.
     */
    public function levelLabel(): string
    {
        return match (true) {
            $this->depth <= 1 => __('Category'),
            $this->depth === 2 => __('Sub category'),
            default => __('Sub sub category'),
        };
    }

    public function canHaveChildren(): bool
    {
        return $this->depth < self::MAX_DEPTH;
    }

    /**
     * This category's name prefixed by its ancestors. Needs `parent.parent` loaded.
     */
    public function path(): string
    {
        $names = [$this->name];
        $node = $this->parent;

        while ($node !== null) {
            array_unshift($names, $node->name);
            $node = $node->parent;
        }

        return implode(' / ', $names);
    }

    /**
     * The ids of every category beneath this one.
     *
     * @return list<int>
     */
    public function descendantIds(): array
    {
        $ids = [];
        $frontier = $this->children()->pluck('id')->all();

        for ($generation = 0; $generation < self::MAX_DEPTH && $frontier !== []; $generation++) {
            $ids = [...$ids, ...$frontier];
            $frontier = static::query()->whereIn('parent_id', $frontier)->pluck('id')->all();
        }

        return $ids;
    }

    /**
     * How many levels the given category sits at, following parents up. Null is level 0.
     */
    public static function depthOf(?int $id): int
    {
        $depth = 0;

        for ($step = 0; $id !== null && $step < self::MAX_DEPTH; $step++) {
            $depth++;
            $id = static::query()->whereKey($id)->value('parent_id');
        }

        return $depth;
    }

    /**
     * What to call the slug when the name has nothing the slugger can read.
     */
    protected static function slugFallback(): string
    {
        return 'category';
    }

    /**
     * Whether a subtree of the given height fits under the given parent.
     */
    public static function fitsInTree(?int $parentId, int $subtreeHeight = 1): bool
    {
        return static::depthOf($parentId) + $subtreeHeight <= self::MAX_DEPTH;
    }

    /**
     * How many levels this category's own subtree fills, itself included.
     */
    public function subtreeHeight(): int
    {
        return $this->children()->exists() ? 2 : 1;
    }

    /**
     * Every category as one ordered list, each parent before its children, with
     * `depth` filled in. One query, and the level is never stored.
     *
     * @return Collection<int, Category>
     */
    public static function tree(): Collection
    {
        $grouped = static::query()
            ->orderBy('name')
            ->get()
            ->groupBy(fn (self $category): int => $category->parent_id ?? 0);

        $flat = new Collection;

        $walk = function (int $parentId, int $depth) use (&$walk, $grouped, $flat): void {
            foreach ($grouped[$parentId] ?? [] as $category) {
                $category->depth = $depth;
                $flat->push($category);

                $walk($category->id, $depth + 1);
            }
        };

        $walk(0, 1);

        return $flat;
    }

    /**
     * Flatten roots whose descendants are already loaded, with `depth` filled in.
     *
     * @param  Collection<int, Category>  $roots
     * @return Collection<int, Category>
     */
    public static function flattenLoaded(Collection $roots, int $depth = 1): Collection
    {
        $flat = new Collection;

        foreach ($roots as $category) {
            $category->depth = $depth;
            $flat->push($category);
            $flat->push(...static::flattenLoaded($category->children, $depth + 1)->all());
        }

        return $flat;
    }
}
