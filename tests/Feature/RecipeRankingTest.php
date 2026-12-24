<?php

namespace Tests\Feature;

use App\Models\Recipe;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class RecipeRankingTest extends TestCase
{
    use DatabaseTransactions;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        Recipe::query()->delete();
        $this->travelTo(now()->setDateTime(2026, 12, 24, 5, 0));
        $this->owner = $this->user();
    }

    private function user(): User
    {
        return User::create(['name' => 'Bếp Nhà', 'email' => uniqid('rank-').'@example.test', 'password' => 'unused']);
    }

    private function dish(string $title): Recipe
    {
        return Recipe::create(['userId' => $this->owner->id, 'title' => $title, 'description' => 'Món ngon',
            'categoryId' => 1, 'difficulty' => 'easy', 'prepTime' => 5, 'cookTime' => 15, 'servings' => 2]);
    }

    private function rate(Recipe $dish, int $score, string $utc): void
    {
        DB::table('ratings')->insert(['recipeId' => $dish->id, 'userId' => $this->user()->id,
            'score' => $score, 'createdAt' => $utc, 'updatedAt' => $utc]);
    }

    public function test_periods_use_vietnam_midnight_and_average_only_scores_in_range(): void
    {
        $dish = $this->dish('Canh bí');
        $this->rate($dish, 5, '2026-12-23 17:00:00');
        $this->rate($dish, 3, '2026-12-23 16:59:59');
        $this->rate($dish, 4, '2026-12-20 17:00:00');
        $this->rate($dish, 1, '2026-12-20 16:59:59');
        $this->rate($dish, 2, '2026-11-30 17:00:00');
        $this->rate($dish, 5, '2026-11-30 16:59:59');
        $this->rate($dish, 1, '2026-12-24 05:00:01');
        $this->rate($this->dish('Cơm gà'), 4, '2026-12-24 05:00:00');

        $this->get('/rankings')->assertOk()->assertSeeInOrder(['Canh bí', '5,00', '1 đánh giá', 'Cơm gà']);
        $this->get('/rankings?period=week')->assertOk()->assertSeeInOrder(['Canh bí', '4,00', '3 đánh giá', 'Cơm gà']);
        $this->get('/rankings?period=month')->assertOk()->assertSeeInOrder(['Cơm gà', 'Canh bí', '3,00', '5 đánh giá']);
    }

    public function test_only_public_dishes_with_current_ratings_appear_and_edits_count_once(): void
    {
        $dish = $this->dish('Bánh cuốn');
        $this->rate($dish, 2, '2026-11-30 16:59:59');
        $this->dish('Không có điểm');
        foreach ([['isHidden' => true], ['reviewStatus' => 'pending'], ['reviewStatus' => 'rejected']] as $attributes) {
            $private = $this->dish('Món riêng');
            $private->update($attributes);
            $this->rate($private, 5, '2026-12-24 01:00:00');
        }
        $this->get('/rankings')->assertOk()->assertSee('Chưa có món ăn nào')->assertDontSee('Món riêng');
        $this->actingAs($dish->ratings()->first()->user)->put(route('recipes.rating.update', $dish), ['score' => 4])->assertRedirect();
        $this->get('/rankings')->assertOk()->assertSee(route('recipes.show', $dish))
            ->assertSeeInOrder(['Bánh cuốn', '4,00', '1 đánh giá'])->assertDontSee('Món riêng')->assertDontSee('Không có điểm');
    }

    public function test_pagination_preserves_period_and_continues_ranks_for_ties(): void
    {
        for ($i = 1; $i <= 11; $i++) {
            $this->rate($this->dish("Món số $i"), 5, '2026-12-21 02:00:00');
        }
        $this->get('/rankings?period=week')->assertOk()->assertSee('period=week&amp;page=2', false);
        $this->get('/rankings?period=week&page=2')->assertOk()->assertSee('data-rank="11"', false)->assertSee('Món số 11');
    }
}
