<?php

namespace Tests\Unit;

use App\Http\Requests\ListRecipeRequest;
use PHPUnit\Framework\Attributes\DataProvider;

class ListRecipeRequestTest extends UnitTestCase
{
    public function test_empty_filters_receive_defaults(): void
    {
        foreach ([[], ['tagIds' => '', 'ingredientIds' => '', 'sort' => '', 'order' => '', 'page' => '']] as $query) {
            $request = ListRecipeRequest::create('/recipes', 'GET', $query);
            $this->assertSame(['tagIds' => [], 'ingredientIds' => [], 'sort' => 'time', 'order' => 'asc', 'page' => 1], $request->validationData());
        }
    }

    public function test_filters_use_query_parameters_and_trim_only_the_keyword(): void
    {
        $request = ListRecipeRequest::create('/recipes?keyword=%20Canh%20c%E1%BA%A3i%20&sort=rating&order=desc&page=2', 'POST', ['keyword' => 'Body ignored']);
        $data = $request->validationData();
        $this->assertSame('Canh cải', $data['keyword']);
        $this->assertSame('rating', $data['sort']);
        $this->assertSame('desc', $data['order']);
        $this->assertSame('2', $data['page']);
    }

    #[DataProvider('invalidFilters')]
    public function test_invalid_filters_are_rejected(array $query, string $field): void
    {
        $request = ListRecipeRequest::create('/recipes', 'GET', $query);
        $validator = $this->validator->make($request->validationData(), $request->rules());
        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey($field, $validator->errors()->toArray());
    }

    public static function invalidFilters(): array
    {
        return [
            'keyword too long' => [['keyword' => str_repeat('ế', 101)], 'keyword'],
            'keyword array' => [['keyword' => ['bad']], 'keyword'],
            'unknown category' => [['categoryId' => 999], 'categoryId'],
            'tags must be an array' => [['tagIds' => '1'], 'tagIds'],
            'duplicate tags' => [['tagIds' => [1, 1]], 'tagIds.0'],
            'unknown tag' => [['tagIds' => [999]], 'tagIds.0'],
            'too many tags' => [['tagIds' => range(1, 11)], 'tagIds'],
            'ingredients must be an array' => [['ingredientIds' => 7], 'ingredientIds'],
            'duplicate ingredients' => [['ingredientIds' => [7, 7]], 'ingredientIds.0'],
            'unknown ingredient' => [['ingredientIds' => [999]], 'ingredientIds.0'],
            'too many ingredients' => [['ingredientIds' => range(1, 31)], 'ingredientIds'],
            'unknown difficulty' => [['difficulty' => 'expert'], 'difficulty'],
            'zero total time' => [['maxTotalTime' => 0], 'maxTotalTime'],
            'total time above maximum' => [['maxTotalTime' => 2881], 'maxTotalTime'],
            'fractional total time' => [['maxTotalTime' => 1.5], 'maxTotalTime'],
            'unknown sort' => [['sort' => 'title'], 'sort'],
            'unsafe order' => [['order' => 'desc; drop table recipes'], 'order'],
            'zero page' => [['page' => 0], 'page'],
            'fractional page' => [['page' => 1.5], 'page'],
        ];
    }

    #[DataProvider('validFilters')]
    public function test_supported_filters_and_boundaries_are_accepted(array $query): void
    {
        $request = ListRecipeRequest::create('/recipes', 'GET', $query);
        $validator = $this->validator->make($request->validationData(), $request->rules());
        $this->assertTrue($validator->passes(), $validator->errors()->toJson());
    }

    public static function validFilters(): array
    {
        return [
            'defaults' => [[]],
            'minimum time' => [['maxTotalTime' => 1]],
            'maximum time' => [['keyword' => str_repeat('ế', 100), 'maxTotalTime' => 2880]],
            'combined filters' => [['categoryId' => '1', 'tagIds' => [1, 2], 'ingredientIds' => [7, 11], 'difficulty' => 'hard', 'sort' => 'rating', 'order' => 'desc', 'page' => 2]],
            'difficulty sorting' => [['difficulty' => 'medium', 'sort' => 'difficulty']],
            'nullable optional filters' => [['keyword' => null, 'categoryId' => null, 'difficulty' => null, 'maxTotalTime' => null]],
        ];
    }
}
