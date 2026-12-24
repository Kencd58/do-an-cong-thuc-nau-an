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
use Tests\Support\UnitTestCase;

/** Nghiệp vụ: dữ liệu tạo/sửa món, định lượng, thời gian và thao tác ảnh. */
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

    public function test_validate_creation_without_tags_defaults_to_empty_tags(): void
    {
        // Arrange
        $request = $this->request();

        // Act
        $request->validateResolved();

        // Assert
        $this->assertSame([], $request->validated('tagIds'));
    }

    public function test_validate_creation_with_forged_system_fields_excludes_them_from_validated_data(): void
    {
        // Arrange: người gửi cố gán chủ bài, trạng thái duyệt và quyền quản trị.
        $forged = ['userId' => 99, 'reviewStatus' => 'approved', 'isHidden' => false,
            'imageUrl' => 'https://example.test/forged.png', 'isAdmin' => true];
        $request = $this->request($forged);

        // Act
        $request->validateResolved();
        $actual = $request->validated();

        // Assert
        foreach (array_keys($forged) as $field) {
            $this->assertArrayNotHasKey($field, $actual);
        }
    }

    public function test_update_keeps_valid_edits_and_excludes_system_fields(): void
    {
        $changes = ['title' => 'Canh rau củ', 'tagIds' => [1]];
        $request = $this->request($changes + ['userId' => 99, 'reviewStatus' => 'approved', 'isHidden' => false], 'PUT');

        $request->validateResolved();

        $this->assertEquals($this->payload($changes), $request->validated());
    }

    #[DataProvider('validBoundaries')]
    public function test_validate_recipe_with_valid_boundary_accepts_data(array $changes): void
    {
        // Arrange
        $request = $this->request($changes);

        // Act
        $request->validateResolved();
        $actual = $request->validated();

        // Assert: toàn bộ dữ liệu hợp lệ được giữ lại, kể cả các giá trị biên.
        $this->assertEquals($this->payload($changes) + ['tagIds' => []], $actual);
    }

    private static function ingredients(int $count): array
    {
        return array_map(fn (int $id) => [
            'ingredientId' => $id, 'quantity' => 1, 'unit' => 'g',
        ], range(1, $count));
    }

    public static function validBoundaries(): array
    {
        $units = [];
        foreach (['g', 'kg', 'ml', 'l', 'muỗng cà phê', 'muỗng canh', 'cái', 'quả', 'nhánh', 'lát'] as $unit) {
            $units["unit $unit"] = [['ingredients' => [['ingredientId' => 7, 'quantity' => 1, 'unit' => $unit]]]];
        }

        return $units + [
            '50 distinct ingredients' => [['ingredients' => self::ingredients(50)]],
            'explicit empty tags' => [['tagIds' => []]],
            'one tag' => [['tagIds' => [1]]],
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
    public function test_validate_recipe_with_invalid_data_throws_error_for_expected_field(array $changes, string $field): void
    {
        // Arrange
        $request = $this->request($changes);
        $caught = null;

        // Act
        try {
            $request->validateResolved();
        } catch (ValidationException $exception) {
            $caught = $exception;
        }

        // Assert
        $this->assertInstanceOf(ValidationException::class, $caught);
        $this->assertArrayHasKey($field, $caught->errors());
    }

    public static function invalidInputs(): array
    {
        return [
            'category required' => [['categoryId' => null], 'categoryId'],
            'difficulty required' => [['difficulty' => ''], 'difficulty'],
            'preparation required' => [['prepTime' => null], 'prepTime'],
            'cooking required' => [['cookTime' => null], 'cookTime'],
            'negative cooking' => [['cookTime' => -1], 'cookTime'],
            'fractional preparation' => [['prepTime' => 1.5], 'prepTime'],
            'text preparation' => [['prepTime' => 'abc'], 'prepTime'],
            'text cooking' => [['cookTime' => 'abc'], 'cookTime'],
            'servings required' => [['servings' => null], 'servings'],
            'fractional servings' => [['servings' => 1.5], 'servings'],
            'text servings' => [['servings' => 'abc'], 'servings'],
            'ingredient required' => [['ingredients' => [['quantity' => 1, 'unit' => 'g']]], 'ingredients.0.ingredientId'],
            'quantity required' => [['ingredients' => [['ingredientId' => 7, 'unit' => 'g']]], 'ingredients.0.quantity'],
            'tiny quantity' => [['ingredients' => [['ingredientId' => 7, 'quantity' => '0.0009', 'unit' => 'g']]], 'ingredients.0.quantity'],
            'text quantity' => [['ingredients' => [['ingredientId' => 7, 'quantity' => 'abc', 'unit' => 'g']]], 'ingredients.0.quantity'],
            'unit required' => [['ingredients' => [['ingredientId' => 7, 'quantity' => 1]]], 'ingredients.0.unit'],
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
            'too many ingredients' => [['ingredients' => self::ingredients(51)], 'ingredients'],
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

    public function test_validate_invalid_time_types_returns_type_errors_without_total_time_error(): void
    {
        // Arrange
        $request = $this->request(['prepTime' => ['bad'], 'cookTime' => 'bad']);
        $caught = null;

        // Act
        try {
            $request->validateResolved();
        } catch (ValidationException $exception) {
            $caught = $exception;
        }

        // Assert
        $this->assertInstanceOf(ValidationException::class, $caught);
        $this->assertArrayHasKey('prepTime', $caught->errors());
        $this->assertArrayHasKey('cookTime', $caught->errors());
        $this->assertNotContains('Tổng thời gian chuẩn bị và nấu phải lớn hơn 0.', $caught->errors()['cookTime']);
    }

    #[DataProvider('validImageRemovalValues')]
    public function test_validate_update_with_boolean_image_removal_accepts_value(mixed $value): void
    {
        // Arrange
        $request = $this->request(['removeImage' => $value], 'PUT');

        // Act
        $request->validateResolved();

        // Assert
        $this->assertSame($value, $request->validated('removeImage'));
    }

    public static function validImageRemovalValues(): array
    {
        return [[true], [false], [1], [0], ['1'], ['0']];
    }

    #[DataProvider('invalidImageRemovalValues')]
    public function test_validate_update_with_non_boolean_image_removal_throws_validation_exception(mixed $value): void
    {
        // Arrange
        $request = $this->request(['removeImage' => $value], 'PUT');
        $caught = null;

        // Act
        try {
            $request->validateResolved();
        } catch (ValidationException $exception) {
            $caught = $exception;
        }

        // Assert
        $this->assertInstanceOf(ValidationException::class, $caught);
        $this->assertArrayHasKey('removeImage', $caught->errors());
    }

    public static function invalidImageRemovalValues(): array
    {
        return [['yes'], [[]]];
    }

    #[DataProvider('imageActionCases')]
    public function test_after_update_with_image_actions_rejects_only_replace_and_remove_together(bool $replace, bool $remove, bool $conflict): void
    {
        // Arrange: stub file chỉ biểu diễn có ảnh mới, không đọc/ghi file thật.
        $file = $this->createStub(UploadedFile::class);
        $file->method('getPath')->willReturn('virtual');
        $request = $this->request(['removeImage' => $remove], 'PUT', $replace ? ['image' => $file] : []);
        // Kiểm tra riêng rule nghiệp vụ after(); định dạng/upload thật thuộc feature test.
        $validator = $this->validator->make($request->all(), []);
        foreach ($request->after() as $callback) {
            $validator->after($callback);
        }

        // Act
        $failed = $validator->fails();

        // Assert
        $this->assertSame($conflict, $failed);
        $expected = $conflict ? ['Không thể vừa tải ảnh mới vừa gỡ ảnh hiện tại.'] : [];
        $this->assertSame($expected, $validator->errors()->get('image'));
    }

    public static function imageActionCases(): array
    {
        return [
            'giữ ảnh hiện tại' => [false, false, false],
            'chỉ thay ảnh' => [true, false, false],
            'chỉ gỡ ảnh' => [false, true, false],
            'vừa thay vừa gỡ bị từ chối' => [true, true, true],
        ];
    }
}
