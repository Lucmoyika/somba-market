<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Store;
use App\Support\PaginationSize;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CategoryController extends Controller
{
    public function index(Request $request): View
    {
        $categories = Category::query()
            ->withCount(['products', 'stores'])
            ->with('parent:id,name')
            ->orderBy('name')
            ->paginate(PaginationSize::fromRequest($request))
            ->withQueryString();
        $activeStoreCategoryCount = Category::query()
            ->where('is_active', true)
            ->where('is_store_category', true)
            ->count();

        return view('admin.categories.index', compact('categories', 'activeStoreCategoryCount'));
    }

    public function create(): View
    {
        return view('admin.categories.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:2000'],
            'is_active' => ['required', 'boolean'],
            'is_store_category' => ['sometimes', 'boolean'],
        ]);

        $validated['slug'] = $this->uniqueSlug($validated['name']);
        Category::create($validated);

        return redirect()
            ->route('admin.categories.index')
            ->with('success', __('La catégorie a été créée.'));
    }

    public function edit(Category $category): View
    {
        return view('admin.categories.edit', compact('category'));
    }

    public function update(Request $request, Category $category): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:2000'],
            'is_active' => ['required', 'boolean'],
            'is_store_category' => ['sometimes', 'boolean'],
        ]);

        if (! ($validated['is_store_category'] ?? $category->is_store_category)
            && $category->stores()->exists()) {
            return back()->withErrors([
                'category' => __('A category used by stores cannot be removed from business categories.'),
            ]);
        }

        if (! ($validated['is_active'] ?? $category->is_active)
            && $category->is_store_category
            && $category->stores()->where('status', Store::STATUS_ACTIVE)->exists()) {
            return back()->withErrors([
                'category' => __('Suspend stores using this category before deactivating it.'),
            ]);
        }

        $validated['slug'] = $this->uniqueSlug($validated['name'], $category);
        $category->update($validated);

        return redirect()
            ->route('admin.categories.index')
            ->with('success', __('La catégorie a été mise à jour.'));
    }

    public function destroy(Category $category): RedirectResponse
    {
        if ($category->products()->exists() || $category->stores()->exists()) {
            return back()->withErrors([
                'category' => __('Cette catégorie contient des produits ou des boutiques. Désactivez-la au lieu de la supprimer.'),
            ]);
        }

        $category->delete();

        return redirect()
            ->route('admin.categories.index')
            ->with('success', __('La catégorie a été supprimée.'));
    }

    private function uniqueSlug(string $name, ?Category $category = null): string
    {
        $base = Str::slug($name) ?: Str::random(8);
        $slug = $base;
        $suffix = 2;

        while (Category::query()
            ->where('slug', $slug)
            ->when($category, fn ($query) => $query->whereKeyNot($category->id))
            ->exists()) {
            $slug = $base.'-'.$suffix++;
        }

        return $slug;
    }
}
