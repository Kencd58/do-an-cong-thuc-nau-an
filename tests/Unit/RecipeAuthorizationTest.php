<?php

namespace Tests\Unit;

use App\Http\Requests\StoreRecipeRequest;
use App\Http\Requests\UpdateRecipeRequest;
use App\Models\Recipe;
use App\Models\User;
use Illuminate\Routing\Route;
use PHPUnit\Framework\Attributes\DataProvider;

class RecipeAuthorizationTest extends UnitTestCase
{
    #[DataProvider('ownershipCases')]
    public function test_only_the_owner_can_update_a_recipe(?int $userId, int|string $ownerId, bool $allowed): void
    {
        $request = UpdateRecipeRequest::create('/recipes/42', 'PUT');
        $user = $userId === null ? null : (new User)->forceFill(['id' => $userId]);
        $request->setUserResolver(fn () => $user);
        $route = new Route('PUT', 'recipes/{recipe}', fn () => null);
        $route->bind($request);
        $route->setParameter('recipe', new Recipe(['userId' => $ownerId]));
        $request->setRouteResolver(fn () => $route);

        $this->assertSame($allowed, $request->authorize());
    }

    public static function ownershipCases(): array
    {
        return [
            'guest' => [null, 7, false],
            'owner' => [7, 7, true],
            'owner id from database as string' => [7, '7', true],
            'other member' => [8, 7, false],
        ];
    }

    public function test_creating_a_recipe_requires_an_authenticated_user(): void
    {
        $request = StoreRecipeRequest::create('/recipes', 'POST');
        $request->setUserResolver(fn () => null);
        $this->assertFalse($request->authorize());
        $request->setUserResolver(fn () => new User);
        $this->assertTrue($request->authorize());
    }

    public function test_user_input_cannot_grant_admin_privileges_or_expose_credentials(): void
    {
        $user = new User(['name' => 'Bếp Nhà', 'email' => 'member@example.test', 'password' => 'secret',
            'isAdmin' => true, 'id' => 99, 'rememberToken' => 'private-token']);
        $this->assertNull($user->isAdmin);
        $this->assertNull($user->id);
        $user->forceFill(['isAdmin' => 0, 'rememberToken' => 'private-token']);
        $this->assertFalse($user->isAdmin);
        $user->forceFill(['isAdmin' => 1]);
        $this->assertTrue($user->isAdmin);
        $this->assertArrayNotHasKey('password', $user->toArray());
        $this->assertArrayNotHasKey('rememberToken', $user->toArray());
    }
}
