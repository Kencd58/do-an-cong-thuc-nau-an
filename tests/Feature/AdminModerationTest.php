<?php

namespace Tests\Feature;

use App\Models\Recipe;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AdminModerationTest extends TestCase
{
    private User $admin;

    private User $owner;

    private bool $transactionStarted = false;

    protected function setUp(): void
    {
        parent::setUp();
        DB::beginTransaction();
        $this->transactionStarted = true;
        Recipe::query()->delete();
        $this->owner = $this->user('Member');
        $this->admin = $this->user('Admin');
        $this->admin->forceFill(['isAdmin' => true])->save();
    }

    protected function tearDown(): void
    {
        if ($this->transactionStarted) {
            DB::rollBack();
        }
        parent::tearDown();
    }

    private function user(string $name): User
    {
        return User::create(['name' => $name, 'email' => bin2hex(random_bytes(10)).'@example.test', 'password' => 'unused']);
    }

    private function recipe(string $status = 'pending', bool $hidden = false, string $title = 'Công thức kiểm duyệt'): Recipe
    {
        return $this->owner->recipes()->create([
            'title' => $title, 'description' => 'Nội dung cần kiểm duyệt', 'categoryId' => 1,
            'prepTime' => 5, 'cookTime' => 10, 'servings' => 2, 'difficulty' => 'easy',
            'reviewStatus' => $status, 'isHidden' => $hidden,
        ]);
    }

    public function test_guests_and_members_cannot_access_any_admin_route(): void
    {
        $recipe = $this->recipe();
        $routes = [['GET', '/admin'], ['GET', '/admin/recipes'], ['GET', '/admin/recipes/'.$recipe->id],
            ['PATCH', '/admin/recipes/'.$recipe->id.'/review'], ['PATCH', '/admin/recipes/'.$recipe->id.'/visibility']];
        foreach ($routes as [$method, $url]) {
            $this->call($method, $url)->assertRedirect('/login');
        }
        $this->actingAs($this->owner);
        foreach ($routes as [$method, $url]) {
            $this->call($method, $url)->assertForbidden();
        }
        $this->assertSame('pending', $recipe->fresh()->reviewStatus);
        $this->assertFalse($recipe->fresh()->isHidden);
    }

    public function test_admin_cannot_use_member_writes_or_my_recipes(): void
    {
        $recipe = $this->recipe('approved');
        $comment = $recipe->comments()->create(['userId' => $this->owner->id, 'content' => 'Bình luận']);
        $this->actingAs($this->admin);
        foreach ([['GET', '/recipes/create'], ['POST', '/recipes'], ['GET', '/recipes/'.$recipe->id.'/edit'],
            ['PUT', '/recipes/'.$recipe->id], ['DELETE', '/recipes/'.$recipe->id], ['GET', '/my/recipes'],
            ['PUT', '/recipes/'.$recipe->id.'/rating'], ['DELETE', '/recipes/'.$recipe->id.'/rating'],
            ['POST', '/recipes/'.$recipe->id.'/comments'], ['PUT', '/recipes/'.$recipe->id.'/comments/'.$comment->id],
            ['DELETE', '/recipes/'.$recipe->id.'/comments/'.$comment->id]] as [$method, $url]) {
            $this->call($method, $url)->assertForbidden();
        }
        $this->assertNotNull($recipe->fresh());
        $this->assertSame(1, $recipe->comments()->count());
        $this->assertSame(0, $recipe->ratings()->count());
    }

    public function test_admin_login_goes_to_dashboard_even_with_a_member_intended_url(): void
    {
        $this->admin->update(['password' => Hash::make('AdminTest123!')]);
        $this->withSession(['url.intended' => url('/my/recipes')])
            ->post('/login', ['email' => $this->admin->email, 'password' => 'AdminTest123!'])
            ->assertRedirect('/admin');
        $this->assertAuthenticatedAs($this->admin);
    }

    #[DataProvider('visibilityCases')]
    public function test_recipe_visibility_depends_on_review_and_reader(string $status, bool $hidden, string $reader, bool $visible): void
    {
        $recipe = $this->recipe($status, $hidden);
        if ($reader !== 'guest') {
            $this->actingAs(match ($reader) {
                'owner' => $this->owner,
                'admin' => $this->admin,
                default => $this->user('Other'),
            });
        }
        $response = $this->get('/recipes/'.$recipe->id);
        if ($visible) {
            $response->assertOk()->assertViewHas('recipe', fn ($shown) => $shown->is($recipe));
        } else {
            $response->assertNotFound();
        }
    }

    public static function visibilityCases(): array
    {
        $cases = [];
        foreach (['pending', 'approved', 'rejected'] as $status) {
            foreach ([false, true] as $hidden) {
                foreach (['guest', 'member', 'owner', 'admin'] as $reader) {
                    $cases[$status.($hidden ? ' hidden ' : ' visible ').$reader] = [
                        $status, $hidden, $reader, in_array($reader, ['owner', 'admin']) || ($status === 'approved' && ! $hidden),
                    ];
                }
            }
        }

        return $cases;
    }

    public function test_public_lists_only_include_approved_visible_recipes(): void
    {
        $public = $this->recipe('approved', false, 'Món công khai');
        $this->recipe('pending');
        $this->recipe('rejected');
        $this->recipe('approved', true);
        foreach (['/', '/recipes'] as $url) {
            $this->get($url)->assertOk()->assertViewHas('recipes', fn ($recipes) => $recipes->pluck('id')->all() === [$public->id]);
        }
        $this->actingAs($this->owner)->get('/my/recipes')->assertOk()
            ->assertViewHas('recipes', fn ($recipes) => $recipes->total() === 4);
    }

    public function test_dashboard_counts_and_admin_status_filters(): void
    {
        $pending = $this->recipe();
        $approved = $this->recipe('approved');
        $rejected = $this->recipe('rejected');
        $hidden = $this->recipe('approved', true);
        $this->actingAs($this->admin)->get('/admin')->assertOk()
            ->assertViewHas('userCount', User::count())->assertViewHas('pendingCount', 1)
            ->assertViewHas('recipeCount', 1)->assertViewHas('hiddenRecipeCount', 1)
            ->assertViewHas('recentRecipes', fn ($recipes) => $recipes->modelKeys() === [$hidden->id, $rejected->id, $approved->id, $pending->id]);
        foreach (['pending' => [$pending->id], 'approved' => [$approved->id], 'rejected' => [$rejected->id],
            'hidden' => [$hidden->id], 'all' => [$hidden->id, $rejected->id, $approved->id]] as $status => $ids) {
            $this->get('/admin/recipes?status='.$status)->assertOk()
                ->assertViewHas('recipes', fn ($recipes) => $recipes->pluck('id')->all() === $ids);
        }
        $this->get('/admin/recipes')->assertViewHas('status', 'pending');
    }

    public function test_admin_can_inspect_pending_content_and_search_by_title(): void
    {
        $recipe = $this->recipe('pending', false, 'Trứng chiên hành');
        $this->recipe('pending', false, 'Canh rau');
        $this->actingAs($this->admin)->get('/admin/recipes/'.$recipe->id)->assertOk()
            ->assertViewHas('recipe', fn ($shown) => $shown->is($recipe))->assertSee('Trứng chiên hành');
        $this->get('/admin/recipes?q='.urlencode('Trứng'))->assertOk()
            ->assertViewHas('recipes', fn ($recipes) => $recipes->pluck('id')->all() === [$recipe->id]);
        $this->get('/admin/recipes?status=invalid')->assertSessionHasErrors('status');
        $this->get('/admin/recipes?q='.str_repeat('a', 101))->assertSessionHasErrors('q');
    }

    public function test_approval_rejection_and_visibility_changes_control_public_access(): void
    {
        $recipe = $this->recipe();
        $reviewUrl = '/admin/recipes/'.$recipe->id.'/review';
        $visibilityUrl = '/admin/recipes/'.$recipe->id.'/visibility';
        $this->actingAs($this->admin)->from('/admin/recipes')->patch($reviewUrl, ['status' => 'approved', 'userId' => $this->admin->id])
            ->assertRedirect('/admin/recipes')->assertSessionHas('success');
        $this->assertSame('approved', $recipe->fresh()->reviewStatus);
        $this->assertEquals($this->owner->id, $recipe->fresh()->userId);
        Auth::logout();
        $this->get('/recipes/'.$recipe->id)->assertOk();

        $this->actingAs($this->admin)->patch($visibilityUrl, ['isHidden' => '1'])->assertSessionHas('success');
        $this->assertTrue($recipe->fresh()->isHidden);
        Auth::logout();
        $this->get('/recipes/'.$recipe->id)->assertNotFound();
        $this->actingAs($this->admin)->patch($visibilityUrl, ['isHidden' => '0'])->assertSessionHas('success');
        $this->assertFalse($recipe->fresh()->isHidden);
        Auth::logout();
        $this->get('/recipes/'.$recipe->id)->assertOk();

        $this->actingAs($this->admin)->patch($reviewUrl, ['status' => 'rejected'])->assertSessionHas('success');
        $this->assertSame('rejected', $recipe->fresh()->reviewStatus);
        Auth::logout();
        $this->get('/recipes/'.$recipe->id)->assertNotFound();
    }

    public function test_invalid_moderation_payloads_and_missing_recipes_do_not_write(): void
    {
        $recipe = $this->recipe();
        $this->actingAs($this->admin);
        foreach ([[], ['status' => 'pending'], ['status' => 'invalid'], ['status' => ['approved']]] as $input) {
            $this->patch('/admin/recipes/'.$recipe->id.'/review', $input)->assertSessionHasErrors('status');
        }
        foreach ([[], ['isHidden' => 'yes'], ['isHidden' => []]] as $input) {
            $this->patch('/admin/recipes/'.$recipe->id.'/visibility', $input)->assertSessionHasErrors('isHidden');
        }
        $this->assertSame('pending', $recipe->fresh()->reviewStatus);
        $this->assertFalse($recipe->fresh()->isHidden);
        $this->get('/admin/recipes/999999999')->assertNotFound();
        $this->patch('/admin/recipes/999999999/review', ['status' => 'approved'])->assertNotFound();
        $this->patch('/admin/recipes/999999999/visibility', ['isHidden' => true])->assertNotFound();
    }
}
