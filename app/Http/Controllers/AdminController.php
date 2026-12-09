<?php

namespace App\Http\Controllers;

use App\Models\Comment;
use App\Models\Rating;
use App\Models\Recipe;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AdminController extends Controller
{
    public function dashboard(): View
    {
        return view('admin.dashboard', [
            'userCount' => User::count(),
            'pendingCount' => Recipe::where('reviewStatus', 'pending')->count(),
            'recipeCount' => Recipe::where('reviewStatus', 'approved')->where('isHidden', false)->count(),
            'hiddenRecipeCount' => Recipe::where('isHidden', true)->count(),
            'recentRecipes' => Recipe::with('user', 'category')->latest('updatedAt')->latest('id')->limit(6)->get(),
        ]);
    }

    public function recipes(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:pending,approved,rejected,hidden,all'],
        ]);
        $status = $filters['status'] ?? 'pending';
        $recipes = Recipe::query()->with(['user', 'category', 'tags'])->withCount(['comments', 'ratings'])->withAvg('ratings', 'score')
            ->when($filters['q'] ?? null, fn ($query, $q) => $query->where('title', 'like', '%'.addcslashes($q, '%_\\').'%'))
            ->when($status === 'pending', fn ($query) => $query->where('reviewStatus', 'pending'))
            ->when($status === 'approved', fn ($query) => $query->where('reviewStatus', 'approved')->where('isHidden', false))
            ->when($status === 'rejected', fn ($query) => $query->where('reviewStatus', 'rejected'))
            ->when($status === 'hidden', fn ($query) => $query->where('isHidden', true))
            ->when($status === 'all', fn ($query) => $query->where('reviewStatus', '!=', 'pending'))
            ->latest('updatedAt')->latest('id')->paginate(15)->withQueryString();
        $statusCounts = [
            'pending' => Recipe::where('reviewStatus', 'pending')->count(),
            'approved' => Recipe::where('reviewStatus', 'approved')->where('isHidden', false)->count(),
            'rejected' => Recipe::where('reviewStatus', 'rejected')->count(),
            'hidden' => Recipe::where('isHidden', true)->count(),
            'all' => Recipe::where('reviewStatus', '!=', 'pending')->count(),
        ];

        return view('admin.recipes', compact('recipes', 'filters', 'status', 'statusCounts') + [
            'pendingCount' => $statusCounts['pending'],
        ]);
    }

    public function showRecipe(Recipe $recipe): View
    {
        $recipe->load([
            'user', 'category', 'ingredients.ingredient', 'steps', 'tags',
        ]);
        $recipe->loadCount(['comments', 'ratings'])->loadAvg('ratings', 'score');
        $comments = $recipe->comments()->with('user')->latest('createdAt')->latest('id')
            ->paginate(10, ['*'], 'comments_page')->withQueryString();

        return view('admin.recipe-show', compact('recipe', 'comments') + [
            'pendingCount' => Recipe::where('reviewStatus', 'pending')->count(),
        ]);
    }

    public function reviewRecipe(Request $request, Recipe $recipe): RedirectResponse
    {
        $data = $request->validate(['status' => ['required', 'in:approved,rejected']]);
        $recipe->update(['reviewStatus' => $data['status']]);

        return back()->with('success', $data['status'] === 'approved'
            ? 'Đã duyệt công thức. Bài viết hiện đã hiển thị công khai.'
            : 'Đã từ chối công thức. Bài viết chưa được hiển thị công khai.');
    }

    public function updateRecipeVisibility(Request $request, Recipe $recipe): RedirectResponse
    {
        $data = $request->validate(['isHidden' => ['required', 'boolean']]);
        $recipe->update(['isHidden' => (bool) $data['isHidden']]);

        return back()->with('success', $recipe->isHidden
            ? 'Đã ẩn công thức khỏi trang công khai.'
            : 'Đã khôi phục công thức lên trang công khai.');
    }

}
