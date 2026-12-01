<?php

namespace App\Http\Controllers;

use App\Models\Comment;
use App\Models\Rating;
use App\Models\Recipe;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminController extends Controller
{
    public function dashboard(): View
    {
        return view('admin.dashboard', [
            'userCount' => User::count(),
            'adminCount' => User::where('isAdmin', true)->count(),
            'pendingCount' => Recipe::where('reviewStatus', 'pending')->count(),
            'recipeCount' => Recipe::where('reviewStatus', 'approved')->where('isHidden', false)->count(),
            'hiddenRecipeCount' => Recipe::where('isHidden', true)->count(),
            'commentCount' => Comment::count(),
            'ratingCount' => Rating::count(),
            'recentRecipes' => Recipe::with('user', 'category')->latest('updatedAt')->latest('id')->limit(6)->get(),
            'recentUsers' => User::latest('createdAt')->latest('id')->limit(6)->get(),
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

        return view('admin.recipe-show', compact('recipe', 'comments'));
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

    public function users(Request $request): View
    {
        $filters = $request->validate(['q' => ['nullable', 'string', 'max:100']]);
        $users = User::query()->withCount('recipes')
            ->when($filters['q'] ?? null, function ($query, $q) {
                $escaped = addcslashes($q, '%_\\');
                $query->where(fn ($search) => $search->where('name', 'like', '%'.$escaped.'%')
                    ->orWhere('email', 'like', '%'.$escaped.'%'));
            })
            ->orderByDesc('isAdmin')->latest('createdAt')->latest('id')->paginate(20)->withQueryString();

        return view('admin.users', compact('users', 'filters') + [
            'pendingCount' => Recipe::where('reviewStatus', 'pending')->count(),
        ]);
    }

    public function updateUserRole(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate(['isAdmin' => ['required', 'boolean']]);
        $makeAdmin = (bool) $data['isAdmin'];
        $actor = $request->user();

        if (! $makeAdmin && $actor->is($user)) {
            return back()->with('error', 'Bạn không thể tự gỡ quyền quản trị của mình.');
        }

        if (! $makeAdmin && $user->isAdmin && User::where('isAdmin', true)->count() <= 1) {
            return back()->with('error', 'Không thể gỡ quyền của quản trị viên cuối cùng.');
        }

        DB::table('users')->where('id', $user->id)->update(['isAdmin' => $makeAdmin]);

        return back()->with('success', $makeAdmin ? 'Đã cấp quyền quản trị.' : 'Đã gỡ quyền quản trị.');
    }
}
