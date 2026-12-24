<?php

namespace Tests\Support;

use Illuminate\Config\Repository;
use Illuminate\Container\Container;
use Illuminate\Contracts\Validation\Factory as ValidationFactory;
use Illuminate\Foundation\Application;
use Illuminate\Http\Request;
use Illuminate\Routing\Redirector;
use Illuminate\Routing\RouteCollection;
use Illuminate\Routing\UrlGenerator;
use Illuminate\Translation\ArrayLoader;
use Illuminate\Translation\Translator;
use Illuminate\Validation\Factory;
use Illuminate\Validation\PresenceVerifierInterface;
use PHPUnit\Framework\TestCase;

/** Container tối thiểu dùng chung; không boot ứng dụng, đọc .env hay kết nối database. */
abstract class UnitTestCase extends TestCase
{
    protected Factory $validator;

    protected Application $app;

    private Container $previousContainer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->previousContainer = Container::getInstance();
        $this->app = new Application(dirname(__DIR__, 2));
        $this->app->instance('config', new Repository([
            'recipe' => require __DIR__.'/../../config/recipe.php',
        ]));

        $this->validator = new Factory(new Translator(new ArrayLoader, 'en'), $this->app);
        // Stub danh mục thay cho truy vấn database của các rule exists.
        $catalog = ['categories' => [1], 'ingredients' => range(1, 51), 'tags' => range(1, 11)];
        $presence = $this->createStub(PresenceVerifierInterface::class);
        $presence->method('getCount')->willReturnCallback(
            fn ($table, $column, $value) => $column === 'id' && in_array($value, $catalog[$table] ?? []) ? 1 : 0
        );
        $presence->method('getMultiCount')->willReturnCallback(
            fn ($table, $column, $values) => $column === 'id' ? count(array_intersect($values, $catalog[$table] ?? [])) : 0
        );
        $this->validator->setPresenceVerifier($presence);
        $this->app->instance(ValidationFactory::class, $this->validator);
    }

    protected function redirector(): Redirector
    {
        return new Redirector(new UrlGenerator(new RouteCollection, Request::create('http://localhost')));
    }

    protected function tearDown(): void
    {
        Container::setInstance($this->previousContainer);
        parent::tearDown();
    }
}
