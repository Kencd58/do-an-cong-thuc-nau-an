<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\AdminCatalogController;
use App\Http\Controllers\CommentController;
use App\Http\Controllers\MyRecipeController;
use App\Http\Controllers\RatingController;
use App\Http\Controllers\RecipeController;
use App\Http\Controllers\RecipeRankingController;
use Illuminate\Support\Facades\Route;

Route::get('/', [RecipeController::class, 'home'])->name('home');
Route::get('/recipes/spin', [RecipeController::class, 'spin'])->name('recipes.spin');
Route::get('/recipes', [RecipeController::class, 'index'])->name('recipes.index');
Route::get('/rankings', RecipeRankingController::class)->name('recipes.rankings');

Route::middleware(['auth', 'member'])->group(function () {
    Route::put('/recipes/{recipe}/rating', [RatingController::class, 'update'])->whereNumber('recipe')->name('recipes.rating.update');
    Route::post('/recipes/{recipe}/comments', [CommentController::class, 'store'])->whereNumber('recipe')->name('recipes.comments.store');
    Route::put('/recipes/{recipe}/comments/{comment}', [CommentController::class, 'update'])->whereNumber(['recipe', 'comment'])->name('recipes.comments.update');
    Route::delete('/recipes/{recipe}/comments/{comment}', [CommentController::class, 'destroy'])->whereNumber(['recipe', 'comment'])->name('recipes.comments.destroy');
    Route::get('/recipes/create', [RecipeController::class, 'create'])->name('recipes.create');
    Route::post('/recipes', [RecipeController::class, 'store'])->name('recipes.store');
    Route::get('/recipes/{recipe}/edit', [RecipeController::class, 'edit'])->whereNumber('recipe')->name('recipes.edit');
    Route::put('/recipes/{recipe}', [RecipeController::class, 'update'])->whereNumber('recipe')->name('recipes.update');
    Route::delete('/recipes/{recipe}', [RecipeController::class, 'destroy'])->whereNumber('recipe')->name('recipes.destroy');
    Route::get('/my/recipes', [MyRecipeController::class, 'index'])->name('my.recipes.index');
});

Route::prefix('admin')->name('admin.')->middleware(['auth', 'admin'])->controller(AdminController::class)->group(function () {
    Route::get('/', 'dashboard')->name('dashboard');
    Route::get('/recipes', 'recipes')->name('recipes.index');
    Route::get('/recipes/{recipe}', 'showRecipe')->whereNumber('recipe')->name('recipes.show');
    Route::patch('/recipes/{recipe}/review', 'reviewRecipe')->whereNumber('recipe')->name('recipes.review');
    Route::patch('/recipes/{recipe}/visibility', 'updateRecipeVisibility')->whereNumber('recipe')->name('recipes.visibility');
});

Route::prefix('admin')->name('admin.')->middleware(['auth', 'admin'])->controller(AdminCatalogController::class)->group(function () {
    Route::get('/tags', 'tags')->name('tags.index');
    Route::post('/tags', 'storeTag')->name('tags.store');
    Route::delete('/tags/{tag}', 'destroyTag')->whereNumber('tag')->name('tags.destroy');
    Route::get('/categories', 'categories')->name('categories.index');
    Route::post('/categories', 'storeCategory')->name('categories.store');
    Route::delete('/categories/{category}', 'destroyCategory')->whereNumber('category')->name('categories.destroy');
    Route::get('/ingredients', 'ingredients')->name('ingredients.index');
    Route::post('/ingredients', 'storeIngredient')->name('ingredients.store');
    Route::delete('/ingredients/{ingredient}', 'destroyIngredient')->whereNumber('ingredient')->name('ingredients.destroy');
});

Route::get('/recipes/{recipe}', [RecipeController::class, 'show'])->whereNumber('recipe')->name('recipes.show');

Route::middleware('guest')->controller(AuthController::class)->group(function () {
    Route::get('/register', 'showRegister')->name('register');
    Route::post('/register', 'register')->name('register.store');
    Route::get('/login', 'showLogin')->name('login');
    Route::post('/login', 'login')->name('login.store');
});

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');
