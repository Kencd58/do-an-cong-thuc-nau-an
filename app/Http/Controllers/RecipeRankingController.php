<?php

namespace App\Http\Controllers;

use App\Models\Rating;
use App\Models\Recipe;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RecipeRankingController extends Controller
{
    public function __invoke(Request $request): View
    {
        $periods = ['day' => 'Hôm nay', 'week' => 'Tuần này', 'month' => 'Tháng này'];
        $period = $request->query('period', 'day');
        if (! in_array($period, array_keys($periods), true)) {
            $period = 'day';
        }

        $now = CarbonImmutable::now('Asia/Ho_Chi_Minh');
        $start = match ($period) {
            'week' => $now->startOfWeek(CarbonImmutable::MONDAY),
            'month' => $now->startOfMonth(),
            default => $now->startOfDay(),
        };

        // Each user has one current score per recipe. An edit moves it to the latest period.
        $scores = Rating::query()
            ->selectRaw('recipeId, AVG(score) AS average_score, COUNT(*) AS rating_count')
            ->whereBetween('updatedAt', [$start->utc(), $now->utc()])
            ->groupBy('recipeId');

        $recipes = Recipe::query()
            ->joinSub($scores, 'scores', 'scores.recipeId', '=', 'recipes.id')
            ->where('reviewStatus', 'approved')->where('isHidden', false)
            ->with('user:id,name')
            ->orderByDesc('average_score')->orderByDesc('rating_count')->orderBy('recipes.id')
            ->paginate(10)->appends(['period' => $period]);

        return view('recipes.rankings', compact('periods', 'period', 'start', 'now', 'recipes'));
    }
}
