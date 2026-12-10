<?php

namespace Tests\Unit;

use App\Http\Requests\StoreRecipeRequest;
use App\Http\Requests\UpdateRecipeRequest;
use App\Models\Recipe;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Routing\Route;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;

class StoreRecipeRequestTest extends UnitTestCase
{
    private function payload(array $changes = []): array
    {
        return array_replace([
            'title' => 'Trứng chiên hành', 'description' => 'Món ăn cho bữa sáng.', 'categoryId' => 1,
            'prepTime' => 5, 'cookTime' => 5, 'servings' => 2, 'difficulty' => 'easy',
            'ingredients' => [['ingredientId' => 7, 'quantity' => '2.125', 'unit' => 'quả']],
            'steps' => [['instruction' => 'Đánh trứng rồi chiên chín']],
        ], $changes);
    }

    private function request(array $changes = [], string $method = 'POST', array $files = []): StoreRecipeRequest
    {
        $class = $method === 'POST' ? StoreRecipeRequest::class : UpdateRecipeRequest::class;
        $request = $class::create('/recipes/42', $method, $this->payload($changes), [], $files);
        $request->setContainer($this->app)->setRedirector($this->redirector());
        $request->setUserResolver(fn () => (new User)->forceFill(['id' => 7]));
        $route = new Route($method, 'recipes/{recipe}', fn () => null);
        $route->bind($request);
        $route->setParameter('recipe', new Recipe(['userId' => 7]));
        $request->setRouteResolver(fn () => $route);

        return $request;
    }

    public function test_valid_creation_applies_defaults_and_discards_unvalidated_fields(): void
    {
        $request = $this->request(['userId' => 99, 'reviewStatus' => 'approved', 'isHidden' => false,
            'imageUrl' => 'https://example.test/forged.png', 'isAdmin' => true]);
        $request->validateResolved();
        $expected = $this->payload() + ['tagIds' => []];
        $actual = $request->validated();
        ksort($expected);
        ksort($actual);
        $this->assertSame($expected, $actual);
    }

    #[DataProvider('validBoundaries')]
    public function test_valid_boundaries_are_accepted(array $changes): void
    {
        $request = $this->request($changes);
        $request->validateResolved();
        $this->assertSame($request->input('title'), $request->validated('title'));
    }

    public static function validBoundaries(): array
    {
        return [
            'minimum fields' => [['title' => 'Món', 'prepTime' => 0, 'cookTime' => 1, 'servings' => 1,
                'ingredients' => [['ingredientId' => 7, 'quantity' => '0.001', 'unit' => 'g']]]],
            'maximum fields' => [['title' => str_repeat('ế', 150), 'description' => str_repeat('ế', 2000),
                'prepTime' => 1440, 'cookTime' => 1440, 'servings' => 100, 'difficulty' => 'hard',
                'ingredients' => [['ingredientId' => 7, 'quantity' => '99999.999', 'unit' => 'kg', 'note' => str_repeat('ế', 255)]],
                'steps' => array_fill(0, 30, ['instruction' => str_repeat('ế', 2000)]), 'tagIds' => range(1, 10)]],
            'preparation without cooking' => [['prepTime' => 1, 'cookTime' => 0]],
            'integer quantity and nullable note' => [['difficulty' => 'medium', 'ingredients' => [
                ['ingredientId' => 7, 'quantity' => 2, 'unit' => 'quả', 'note' => null],
                ['ingredientId' => 11, 'quantity' => '1.25', 'unit' => 'nhánh'],
            ]]],
        ];
    }

    #[DataProvider('invalidInputs')]
    public function test_invalid_recipe_data_is_rejected(array $changes, string $field): void
    {
        $request = $this->request($changes);
        try {
            $request->validateResolved();
            $this->fail('Invalid recipe data was accepted.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey($field, $exception->errors());
        }
    }

    public static function invalidInputs(): array
    {
        return [
            'title required' => [['title' => ''], 'title'],
            'short title' => [['title' => 'ab'], 'title'],
            'long title' => [['title' => str_repeat('ế', 151)], 'title'],
            'title type' => [['title' => ['bad']], 'title'],
            'description required' => [['description' => null], 'description'],
            'long description' => [['description' => str_repeat('ế', 2001)], 'description'],
            'unknown category' => [['categoryId' => 999], 'categoryId'],
            'fractional category' => [['categoryId' => 1.5], 'categoryId'],
            'negative preparation' => [['prepTime' => -1], 'prepTime'],
            'preparation above maximum' => [['prepTime' => 1441], 'prepTime'],
            'cooking above maximum' => [['cookTime' => 1441], 'cookTime'],
            'fractional cooking time' => [['cookTime' => 1.5], 'cookTime'],
            'zero total time' => [['prepTime' => 0, 'cookTime' => 0], 'cookTime'],
            'zero servings' => [['servings' => 0], 'servings'],
            'too many servings' => [['servings' => 101], 'servings'],
            'unknown difficulty' => [['difficulty' => 'expert'], 'difficulty'],
            'ingredients required' => [['ingredients' => []], 'ingredients'],
            'too many ingredients' => [['ingredients' => array_fill(0, 51, ['ingredientId' => 7, 'quantity' => 1, 'unit' => 'g'])], 'ingredients'],
            'duplicate ingredient' => [['ingredients' => array_fill(0, 2, ['ingredientId' => 7, 'quantity' => 1, 'unit' => 'g'])], 'ingredients.0.ingredientId'],
            'unknown ingredient' => [['ingredients' => [['ingredientId' => 999, 'quantity' => 1, 'unit' => 'g']]], 'ingredients.0.ingredientId'],
            'quantity below minimum' => [['ingredients' => [['ingredientId' => 7, 'quantity' => 0, 'unit' => 'g']]], 'ingredients.0.quantity'],
            'quantity above maximum' => [['ingredients' => [['ingredientId' => 7, 'quantity' => 100000, 'unit' => 'g']]], 'ingredients.0.quantity'],
            'too many decimal places' => [['ingredients' => [['ingredientId' => 7, 'quantity' => '1.1234', 'unit' => 'g']]], 'ingredients.0.quantity'],
            'unknown unit' => [['ingredients' => [['ingredientId' => 7, 'quantity' => 1, 'unit' => 'bucket']]], 'ingredients.0.unit'],
            'long ingredient note' => [['ingredients' => [['ingredientId' => 7, 'quantity' => 1, 'unit' => 'g', 'note' => str_repeat('ế', 256)]]], 'ingredients.0.note'],
            'forged ingredient recipe id' => [['ingredients' => [['ingredientId' => 7, 'quantity' => 1, 'unit' => 'g', 'recipeId' => 99]]], 'ingredients.0'],
            'steps required' => [['steps' => []], 'steps'],
            'too many steps' => [['steps' => array_fill(0, 31, ['instruction' => 'Nấu chín'])], 'steps'],
            'empty instruction' => [['steps' => [['instruction' => '']]], 'steps.0.instruction'],
            'long instruction' => [['steps' => [['instruction' => str_repeat('ế', 2001)]]], 'steps.0.instruction'],
            'forged step order' => [['steps' => [['instruction' => 'Nấu chín', 'stepOrder' => 99]]], 'steps.0'],
            'duplicate tags' => [['tagIds' => [1, 1]], 'tagIds.0'],
            'unknown tag' => [['tagIds' => [999]], 'tagIds.0'],
            'too many tags' => [['tagIds' => range(1, 11)], 'tagIds'],
            'cannot remove image during creation' => [['removeImage' => true], 'removeImage'],
        ];
    }

    public function test_invalid_time_types_do_not_trigger_the_total_time_error(): void
    {
        $request = $this->request(['prepTime' => ['bad'], 'cookTime' => 'bad']);
        try {
            $request->validateResolved();
            $this->fail('Invalid time types were accepted.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('prepTime', $exception->errors());
            $this->assertArrayHasKey('cookTime', $exception->errors());
            $this->assertNotContains('Tổng thời gian chuẩn bị và nấu phải lớn hơn 0.', $exception->errors()['cookTime']);
        }
    }

    #[DataProvider('imageRemovalCases')]
    public function test_image_removal_on_update_accepts_only_boolean_values(mixed $value, bool $valid): void
    {
        $request = $this->request(['removeImage' => $value], 'PUT');
        try {
            $request->validateResolved();
            $this->assertTrue($valid);
            $this->assertSame($value, $request->validated('removeImage'));
        } catch (ValidationException $exception) {
            $this->assertFalse($valid);
            $this->assertArrayHasKey('removeImage', $exception->errors());
        }
    }

    public static function imageRemovalCases(): array
    {
        return [[true, true], [false, true], [1, true], [0, true], ['1', true], ['0', true], ['yes', false], [[], false]];
    }

    public function test_replacing_and_removing_an_image_together_is_rejected(): void
    {
        // No bytes need to be written: presence of an UploadedFile exercises the cross-field rule.
        $file = new UploadedFile(__FILE__, 'dish.png', 'image/png', null, true);
        $request = $this->request(['removeImage' => true], 'PUT', ['image' => $file]);
        try {
            $request->validateResolved();
            $this->fail('Conflicting image actions were accepted.');
        } catch (ValidationException $exception) {
            $this->assertContains('Không thể vừa tải ảnh mới vừa gỡ ảnh hiện tại.', $exception->errors()['image']);
        }
    }
}
