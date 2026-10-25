<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Category\StoreCategoryRequest;
use App\Http\Requests\Admin\Category\UpdateCategoryRequest;
use App\Models\Category;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Image\ImageException;
use Illuminate\Support\Facades\Image;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CategoryController extends Controller
{
    /**
     * WebP quality for a stored icon.
     */
    private const int ICON_QUALITY = 80;

    /**
     * List the category tree, or a flat list of search matches.
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search'));

        if ($search !== '') {
            $paginator = Category::query()
                ->with('parent.parent')
                ->where(fn (Builder $group) => $group
                    ->where('name', 'like', "%{$search}%")
                    ->orWhere('slug', 'like', "%{$search}%"))
                ->orderBy('name')
                ->paginate(20)
                ->withQueryString();

            $rows = $paginator->getCollection();

            foreach ($rows as $category) {
                $category->depth = 1
                    + (int) ($category->parent !== null)
                    + (int) ($category->parent?->parent !== null);
            }

            return view('admin.categories.index', [
                'rows' => $rows,
                'paginator' => $paginator,
                'search' => $search,
            ]);
        }

        $paginator = Category::query()
            ->whereNull('parent_id')
            ->with([
                'children' => fn ($query) => $query->orderBy('name'),
                'children.children' => fn ($query) => $query->orderBy('name'),
            ])
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('admin.categories.index', [
            'rows' => Category::flattenLoaded($paginator->getCollection()),
            'paginator' => $paginator,
            'search' => '',
        ]);
    }

    /**
     * Show the form for a new category.
     */
    public function create(): View
    {
        return view('admin.categories.create', [
            'parents' => Category::tree()->filter(fn (Category $category): bool => $category->canHaveChildren()),
        ]);
    }

    /**
     * Store a new category.
     */
    public function store(StoreCategoryRequest $request): RedirectResponse
    {
        $attributes = $request->safe()->only(['parent_id', 'name', 'status']);

        $attributes['slug'] = $this->resolveSlug($request);

        $category = Category::query()->create($attributes);

        if ($request->hasFile('icon')) {
            $category->update(['icon_path' => $this->storeIcon($request->file('icon'))]);
        }

        return redirect()
            ->route('admin.categories.index')
            ->with('status', __(':name created.', ['name' => $category->name]));
    }

    /**
     * Show the form for an existing category.
     */
    public function edit(Category $category): View
    {
        $blocked = [$category->getKey(), ...$category->descendantIds()];

        return view('admin.categories.edit', [
            'category' => $category,
            'parents' => Category::tree()
                ->filter(fn (Category $candidate): bool => $candidate->canHaveChildren())
                ->reject(fn (Category $candidate): bool => in_array($candidate->getKey(), $blocked, true))
                ->values(),
        ]);
    }

    /**
     * Update an existing category.
     */
    public function update(UpdateCategoryRequest $request, Category $category): RedirectResponse
    {
        $attributes = $request->safe()->only(['parent_id', 'name', 'status']);

        $attributes['slug'] = $this->resolveSlug($request, $category);

        $category->update($attributes);

        if ($request->hasFile('icon')) {
            $category->update(['icon_path' => $this->storeIcon($request->file('icon'), $category->icon_path)]);
        }

        return redirect()
            ->route('admin.categories.index')
            ->with('status', __(':name updated.', ['name' => $category->name]));
    }

    /**
     * Delete a category. Its icon goes with it.
     */
    public function destroy(Category $category): RedirectResponse
    {
        if ($category->products()->exists()) {
            return back()->with('error', __(
                ':name still has products in it. Move them to another category first.',
                ['name' => $category->name],
            ));
        }

        if ($category->children()->exists()) {
            return back()->with('error', __(
                ':name still has sub categories under it. Delete or move them first.',
                ['name' => $category->name],
            ));
        }

        $name = $category->name;

        if ($category->icon_path !== null) {
            Storage::disk('public')->delete($category->icon_path);
        }

        $category->delete();

        return redirect()
            ->route('admin.categories.index')
            ->with('status', __(':name deleted.', ['name' => $name]));
    }

    /**
     * Use the slug the user typed, or build a free one from the name.
     */
    private function resolveSlug(FormRequest $request, ?Category $category = null): string
    {
        $typed = $request->string('slug')->trim()->value();

        return $typed !== ''
            ? $typed
            : Category::uniqueSlug($request->string('name')->value(), $category?->getKey());
    }

    /**
     * Crop the upload to a square, encode it as WebP, store it, and drop the icon it replaces.
     */
    private function storeIcon(UploadedFile $file, ?string $previousPath = null): string
    {
        try {
            $path = Image::fromUpload($file)
                ->orient()
                ->cover(Category::ICON_SIZE, Category::ICON_SIZE)
                ->toWebp()
                ->quality(self::ICON_QUALITY)
                ->storePublicly(Category::ICON_DIRECTORY, 'public');
        } catch (ImageException) {
            throw ValidationException::withMessages([
                'icon' => __('That file could not be read as an image. Upload a JPG, PNG or WebP file.'),
            ]);
        }

        if ($path === false) {
            throw ValidationException::withMessages([
                'icon' => __('The icon could not be saved. Check that the storage folder is writable.'),
            ]);
        }

        if ($previousPath !== null && $previousPath !== $path) {
            Storage::disk('public')->delete($previousPath);
        }

        return $path;
    }
}
