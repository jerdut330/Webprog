<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    // GET /admin/categories
    public function index()
    {
        $categories = Category::query()->withCount('materials')->orderBy('name')->paginate(20);

        return view('admin.categories.index', ['categories' => $categories]);
    }

    // GET /admin/categories/create
    public function create()
    {
        return view('admin.categories.form', ['category' => new Category]);
    }

    // POST /admin/categories
    public function store(Request $request)
    {
        $validateData = $request->validate([
            'name' => 'required|string|max:255|unique:categories,name',
        ]);

        Category::create($validateData);

        return redirect()->route('admin.categories.index')->with('status', __('Category added.'));
    }

    // GET /admin/categories/{category}/edit
    public function edit(Category $category)
    {
        return view('admin.categories.form', ['category' => $category]);
    }

    // PUT /admin/categories/{category}
    public function update(Request $request, Category $category)
    {
        $validateData = $request->validate([
            'name' => 'required|string|max:255|unique:categories,name,'.$category->id,
        ]);

        $category->update($validateData);

        return redirect()->route('admin.categories.index')->with('status', __('Category updated.'));
    }

    // DELETE /admin/categories/{category}
    public function destroy(Category $category)
    {
        $category->deleteIfUnused();

        return redirect()->route('admin.categories.index')->with('status', __('Category removed.'));
    }
}
