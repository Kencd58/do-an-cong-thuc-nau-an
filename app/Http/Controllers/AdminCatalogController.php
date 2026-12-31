<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Ingredient;
use App\Models\Recipe;
use App\Models\Tag;
use Illuminate\Contracts\View\View;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class AdminCatalogController extends Controller
{
    public function tags(): View
    {
        return view('admin.catalog', [
            'type' => 'tags',
            'title' => 'Thẻ món ăn',
            'items' => Tag::withCount('recipes')->orderBy('name')->orderBy('id')->paginate(15),
            'pendingCount' => Recipe::where('reviewStatus', 'pending')->count(),
        ]);
    }

    public function storeTag(Request $request): RedirectResponse
    {
        $this->trimFields($request, ['name']);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:60', 'unique:tags,name'],
        ], ['name.unique' => 'Thẻ món ăn này đã tồn tại.'], ['name' => 'tên thẻ món ăn']);

        try {
            $tag = new Tag;
            $tag->name = $data['name'];
            $tag->save();
        } catch (UniqueConstraintViolationException $exception) {
            return back()->withErrors(['name' => 'Thẻ món ăn này đã tồn tại.'])->withInput($data);
        } catch (QueryException $exception) {
            $this->logFailure($exception, 'create-tag');

            return back()->with('error', 'Chưa thêm được thẻ món ăn. Vui lòng thử lại.')->withInput($data);
        }

        return redirect()->route('admin.tags.index')->with('success', 'Đã thêm thẻ món ăn.');
    }

    public function destroyTag(Tag $tag): RedirectResponse
    {
        if ($tag->recipes()->exists()) {
            return back()->with('error', 'Không thể xóa thẻ món ăn đang được công thức sử dụng.');
        }

        try {
            $tag->delete();
        } catch (QueryException $exception) {
            $this->logFailure($exception, 'delete-tag');

            return back()->with('error', 'Chưa xóa được thẻ món ăn. Thẻ này có thể đang được sử dụng.');
        }

        return redirect()->route('admin.tags.index')->with('success', 'Đã xóa thẻ món ăn.');
    }

    public function categories(): View
    {
        return view('admin.catalog', [
            'type' => 'categories',
            'title' => 'Danh mục',
            'items' => Category::withCount('recipes')->orderBy('name')->orderBy('id')->paginate(15),
            'pendingCount' => Recipe::where('reviewStatus', 'pending')->count(),
        ]);
    }

    public function ingredients(): View
    {
        return view('admin.catalog', [
            'type' => 'ingredients',
            'title' => 'Nguyên liệu',
            'items' => Ingredient::withCount('recipeIngredients')->orderBy('name')->orderBy('id')->paginate(15),
            'pendingCount' => Recipe::where('reviewStatus', 'pending')->count(),
        ]);
    }

    public function storeCategory(Request $request): RedirectResponse
    {
        $this->trimFields($request, ['name']);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:categories,name'],
        ], ['name.unique' => 'Danh mục này đã tồn tại.'], ['name' => 'tên danh mục']);

        try {
            $category = new Category;
            $category->name = $data['name'];
            $category->save();
        } catch (UniqueConstraintViolationException $exception) {
            return back()->withErrors(['name' => 'Danh mục này đã tồn tại.'])->withInput($data);
        } catch (QueryException $exception) {
            $this->logFailure($exception, 'create-category');

            return back()->with('error', 'Chưa thêm được danh mục. Vui lòng thử lại.')->withInput($data);
        }

        return redirect()->route('admin.categories.index')->with('success', 'Đã thêm danh mục.');
    }

    public function storeIngredient(Request $request): RedirectResponse
    {
        $this->trimFields($request, ['name', 'defaultUnit']);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:ingredients,name'],
            'defaultUnit' => ['required', 'string', 'max:20'],
        ], ['name.unique' => 'Nguyên liệu này đã tồn tại.'], [
            'name' => 'tên nguyên liệu', 'defaultUnit' => 'đơn vị mặc định',
        ]);

        try {
            $ingredient = new Ingredient;
            $ingredient->name = $data['name'];
            $ingredient->defaultUnit = $data['defaultUnit'];
            $ingredient->save();
        } catch (UniqueConstraintViolationException $exception) {
            return back()->withErrors(['name' => 'Nguyên liệu này đã tồn tại.'])->withInput($data);
        } catch (QueryException $exception) {
            $this->logFailure($exception, 'create-ingredient');

            return back()->with('error', 'Chưa thêm được nguyên liệu. Vui lòng thử lại.')->withInput($data);
        }

        return redirect()->route('admin.ingredients.index')->with('success', 'Đã thêm nguyên liệu.');
    }

    public function destroyCategory(Category $category): RedirectResponse
    {
        if ($category->recipes()->exists()) {
            return back()->with('error', 'Không thể xóa danh mục đang được công thức sử dụng.');
        }

        try {
            $category->delete();
        } catch (QueryException $exception) {
            $this->logFailure($exception, 'delete-category');

            return back()->with('error', 'Chưa xóa được danh mục. Mục này có thể đang được sử dụng.');
        }

        return redirect()->route('admin.categories.index')->with('success', 'Đã xóa danh mục.');
    }

    public function destroyIngredient(Ingredient $ingredient): RedirectResponse
    {
        if ($ingredient->recipeIngredients()->exists()) {
            return back()->with('error', 'Không thể xóa nguyên liệu đang được công thức sử dụng.');
        }

        try {
            $ingredient->delete();
        } catch (QueryException $exception) {
            $this->logFailure($exception, 'delete-ingredient');

            return back()->with('error', 'Chưa xóa được nguyên liệu. Mục này có thể đang được sử dụng.');
        }

        return redirect()->route('admin.ingredients.index')->with('success', 'Đã xóa nguyên liệu.');
    }

    private function trimFields(Request $request, array $fields): void
    {
        foreach ($fields as $field) {
            if (is_string($request->input($field))) {
                $request->merge([$field => trim($request->input($field))]);
            }
        }
    }

    private function logFailure(QueryException $exception, string $operation): void
    {
        Log::error('Admin catalog write failed.', [
            'operation' => $operation,
            'sqlState' => $exception->errorInfo[0] ?? null,
            'driverCode' => $exception->errorInfo[1] ?? null,
        ]);
    }
}
