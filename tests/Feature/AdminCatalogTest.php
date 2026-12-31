<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Ingredient;
use App\Models\Recipe;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AdminCatalogTest extends TestCase
{
    private bool $transactionStarted = false;

    protected function setUp(): void
    {
        // The base test verifies the connection is the isolated recipe_test DB.
        parent::setUp();
        DB::beginTransaction();
        $this->transactionStarted = true;

        // Catalog tests need an empty catalog, but must restore the seeded IDs
        // used by the other Feature tests. Never rebuild the shared schema here.
        Recipe::query()->delete();
        Category::query()->delete();
        Ingredient::query()->delete();
        Tag::query()->delete();
    }

    protected function tearDown(): void
    {
        try {
            if ($this->transactionStarted) {
                DB::rollBack();
            }
        } finally {
            parent::tearDown();
        }
    }

    public function test_tags_require_admin_and_validate_names(): void
    {
        $tag = new Tag;
        $tag->name = 'Ít dầu mỡ';
        $tag->save();
        foreach ([['GET', '/admin/tags'], ['POST', '/admin/tags'], ['DELETE', '/admin/tags/'.$tag->id]] as [$method, $url]) {
            $this->call($method, $url)->assertRedirect('/login');
        }
        $this->actingAs($this->account());
        foreach ([['GET', '/admin/tags'], ['POST', '/admin/tags'], ['DELETE', '/admin/tags/'.$tag->id]] as [$method, $url]) {
            $this->call($method, $url)->assertForbidden();
        }
        $this->actingAs($this->account(true));
        $this->post('/admin/tags', ['name' => ' Ít dầu mỡ '])->assertSessionHasErrors('name');
        $this->post('/admin/tags', ['name' => ' '])->assertSessionHasErrors('name');
        $this->post('/admin/tags', ['name' => str_repeat('a', 61)])->assertSessionHasErrors('name');
        $this->post('/admin/tags', ['name' => '  Nhiều rau  '])->assertRedirect('/admin/tags');
        $newTag = Tag::where('name', 'Nhiều rau')->firstOrFail();
        $this->get('/admin/tags')->assertOk()->assertSee('Nhiều rau');
        $this->delete('/admin/tags/'.$newTag->id)->assertSessionHas('success');
        $this->assertDatabaseMissing('tags', ['id' => $newTag->id]);
    }

    public function test_in_use_tags_are_preserved_and_new_tags_appear_in_recipe_form(): void
    {
        $owner = $this->account();
        $this->actingAs($this->account(true));
        $this->post('/admin/categories', ['name' => 'Món chính']);
        $this->post('/admin/tags', ['name' => 'Nhiều rau']);
        $category = Category::firstOrFail();
        $tag = Tag::firstOrFail();
        $recipe = $owner->recipes()->create([
            'title' => 'Rau xào', 'description' => 'Rau tại nhà', 'categoryId' => $category->id,
            'prepTime' => 5, 'cookTime' => 10, 'servings' => 2, 'difficulty' => 'easy',
            'reviewStatus' => 'pending', 'isHidden' => true,
        ]);
        $recipe->tags()->attach($tag->id);
        $this->delete('/admin/tags/'.$tag->id)->assertSessionHas('error');
        $this->assertDatabaseHas('tags', ['id' => $tag->id]);
        $this->assertDatabaseHas('recipe_tag', ['recipeId' => $recipe->id, 'tagId' => $tag->id]);
        $this->actingAs($owner)->get('/recipes/create')->assertOk()->assertSee('Nhiều rau');
    }

    private function account(bool $admin = false): User
    {
        $user = User::create(['name' => 'Catalog tester', 'email' => uniqid().'@example.test', 'password' => 'unused']);
        $user->forceFill(['isAdmin' => $admin])->save();

        return $user;
    }

    public function test_catalog_routes_require_admin_for_read_create_and_delete(): void
    {
        $category = new Category;
        $category->name = 'Món chính';
        $category->save();
        $ingredient = new Ingredient;
        $ingredient->name = 'Gạo';
        $ingredient->defaultUnit = 'g';
        $ingredient->save();
        $routes = [
            ['GET', '/admin/categories'], ['POST', '/admin/categories'],
            ['DELETE', '/admin/categories/'.$category->id],
            ['GET', '/admin/ingredients'], ['POST', '/admin/ingredients'],
            ['DELETE', '/admin/ingredients/'.$ingredient->id],
        ];
        foreach ($routes as [$method, $url]) {
            $this->call($method, $url)->assertRedirect('/login');
        }
        $this->actingAs($this->account());
        foreach ($routes as [$method, $url]) {
            $this->call($method, $url)->assertForbidden();
        }
        $this->assertDatabaseHas('categories', ['id' => $category->id]);
        $this->assertDatabaseHas('ingredients', ['id' => $ingredient->id]);
    }

    public function test_admin_can_add_list_and_delete_unused_catalog_items(): void
    {
        $this->actingAs($this->account(true));
        $this->post('/admin/categories', ['name' => '  Món chính  '])->assertRedirect('/admin/categories');
        $category = Category::where('name', 'Món chính')->firstOrFail();
        $this->get('/admin/categories')->assertOk()->assertSee('Món chính');
        $this->post('/admin/ingredients', ['name' => '  Gạo  ', 'defaultUnit' => ' g '])->assertRedirect('/admin/ingredients');
        $ingredient = Ingredient::where('name', 'Gạo')->firstOrFail();
        $this->assertSame('g', $ingredient->defaultUnit);
        $this->get('/admin/ingredients')->assertOk()->assertSee('Gạo');
        $this->delete('/admin/categories/'.$category->id)->assertSessionHas('success');
        $this->delete('/admin/ingredients/'.$ingredient->id)->assertSessionHas('success');
        $this->assertDatabaseMissing('categories', ['id' => $category->id]);
        $this->assertDatabaseMissing('ingredients', ['id' => $ingredient->id]);
    }

    public function test_invalid_or_duplicate_names_and_units_are_rejected(): void
    {
        $this->actingAs($this->account(true));
        $this->post('/admin/categories', ['name' => 'Món chính'])->assertSessionHasNoErrors();
        $this->post('/admin/categories', ['name' => ' Món chính '])->assertSessionHasErrors('name');
        $this->post('/admin/categories', ['name' => '   '])->assertSessionHasErrors('name');
        $this->post('/admin/ingredients', ['name' => 'Gạo', 'defaultUnit' => 'g'])->assertSessionHasNoErrors();
        $this->post('/admin/ingredients', ['name' => ' Gạo ', 'defaultUnit' => 'kg'])->assertSessionHasErrors('name');
        $this->post('/admin/ingredients', ['name' => 'Muối', 'defaultUnit' => ' '])->assertSessionHasErrors('defaultUnit');
        $this->post('/admin/ingredients', ['name' => str_repeat('a', 101), 'defaultUnit' => str_repeat('g', 21)])->assertSessionHasErrors(['name', 'defaultUnit']);
        $this->assertDatabaseCount('categories', 1);
        $this->assertDatabaseCount('ingredients', 1);
    }

    public function test_in_use_items_cannot_be_deleted_even_for_pending_or_hidden_recipes(): void
    {
        $owner = $this->account();
        $this->actingAs($this->account(true));
        $this->post('/admin/categories', ['name' => 'Món chính']);
        $this->post('/admin/ingredients', ['name' => 'Gạo', 'defaultUnit' => 'g']);
        $category = Category::firstOrFail();
        $ingredient = Ingredient::firstOrFail();
        $recipe = $owner->recipes()->create([
            'title' => 'Cơm trắng', 'description' => 'Cơm nấu tại nhà', 'categoryId' => $category->id,
            'prepTime' => 5, 'cookTime' => 20, 'servings' => 2, 'difficulty' => 'easy',
            'reviewStatus' => 'pending', 'isHidden' => true,
        ]);
        $recipe->ingredients()->create(['ingredientId' => $ingredient->id, 'quantity' => 100, 'unit' => 'g']);
        $this->delete('/admin/categories/'.$category->id)->assertSessionHas('error');
        $this->delete('/admin/ingredients/'.$ingredient->id)->assertSessionHas('error');
        $this->assertDatabaseHas('categories', ['id' => $category->id]);
        $this->assertDatabaseHas('ingredients', ['id' => $ingredient->id]);
        $this->assertDatabaseHas('recipes', ['id' => $recipe->id]);
        $this->assertDatabaseHas('recipe_ingredients', ['recipeId' => $recipe->id, 'ingredientId' => $ingredient->id]);
        $this->get('/admin/ingredients')->assertSee('Đang sử dụng, không thể xóa');
    }

    public function test_catalog_lists_are_paginated(): void
    {
        $this->actingAs($this->account(true));
        for ($i = 1; $i <= 16; $i++) {
            $category = new Category;
            $category->name = sprintf('Danh mục %02d', $i);
            $category->save();
        }
        $this->get('/admin/categories')->assertOk()->assertSee('Danh mục 01')->assertDontSee('Danh mục 16');
        $this->get('/admin/categories?page=2')->assertOk()->assertSee('Danh mục 16')->assertDontSee('Danh mục 01');
    }
}
