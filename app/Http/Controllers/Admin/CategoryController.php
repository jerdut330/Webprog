<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CategoryController extends Controller
{
    public function index(): View
    {
        $categories = Category::query()->withCount('materials')->orderBy('name')->paginate(20);

        return view('admin.categories.index', compact('categories'));
    }

    public function create(): View
    {
        return view('admin.categories.form', ['category' => new Category]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:255', Rule::unique(Category::class)]]);
        Category::create($data);

        return to_route('admin.categories.index')->with('status', 'Category added.');
    }

    public function edit(Category $category): View
    {
        return view('admin.categories.form', compact('category'));
    }

    public function update(Request $request, Category $category): RedirectResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:255', Rule::unique(Category::class)->ignore($category)]]);
        $category->update($data);

        return to_route('admin.categories.index')->with('status', 'Category updated.');
    }

    public function destroy(Category $category): RedirectResponse
    {
        DB::transaction(function () use ($category) {
            $currentCategory = Category::query()->lockForUpdate()->findOrFail($category->id);

            if ($currentCategory->materials()->exists()) {
                throw ValidationException::withMessages(['category' => 'Categories with Materials cannot be removed.']);
            }

            $currentCategory->delete();
        });

        return to_route('admin.categories.index')->with('status', 'Category removed.');
    }
}
