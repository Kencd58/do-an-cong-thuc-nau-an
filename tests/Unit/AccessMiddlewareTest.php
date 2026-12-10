<?php

namespace Tests\Unit;

use App\Http\Middleware\EnsureUserIsAdmin;
use App\Http\Middleware\EnsureUserIsMember;
use App\Models\User;
use Illuminate\Http\Request;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpException;

class AccessMiddlewareTest extends UnitTestCase
{
    #[DataProvider('accessCases')]
    public function test_access_depends_on_the_authenticated_role(string $middleware, ?int $admin, bool $allowed): void
    {
        $user = $admin === null ? null : (new User)->forceFill(['id' => 12, 'isAdmin' => $admin]);
        $request = Request::create('/protected');
        $request->setUserResolver(fn () => $user);
        $response = new Response('Allowed', 202);
        $called = false;
        $next = function (Request $passedRequest) use ($request, $response, &$called): Response {
            $this->assertSame($request, $passedRequest);
            $called = true;

            return $response;
        };

        try {
            $actual = (new $middleware)->handle($request, $next);
            $this->assertTrue($allowed, 'Unauthorized requests must be rejected.');
            $this->assertSame($response, $actual);
        } catch (HttpException $exception) {
            $this->assertFalse($allowed, 'Authorized requests must reach the next middleware.');
            $this->assertSame(403, $exception->getStatusCode());
        }
        $this->assertSame($allowed, $called);
    }

    public static function accessCases(): array
    {
        return [
            'guest cannot access admin pages' => [EnsureUserIsAdmin::class, null, false],
            'member cannot access admin pages' => [EnsureUserIsAdmin::class, 0, false],
            'admin can access admin pages' => [EnsureUserIsAdmin::class, 1, true],
            'guest cannot write as a member' => [EnsureUserIsMember::class, null, false],
            'member can write' => [EnsureUserIsMember::class, 0, true],
            'admin cannot write as a member' => [EnsureUserIsMember::class, 1, false],
        ];
    }
}
