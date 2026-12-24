<?php

namespace Tests\Unit;

use App\Http\Middleware\EnsureUserIsAdmin;
use App\Http\Middleware\EnsureUserIsMember;
use App\Models\User;
use Illuminate\Http\Request;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\Support\UnitTestCase;

/** Nghiệp vụ: chỉ đúng vai trò mới được đi tiếp vào chức năng được bảo vệ. */
class AccessMiddlewareTest extends UnitTestCase
{
    #[DataProvider('allowedRoles')]
    public function test_handle_authorized_role_calls_next_once_and_returns_response(string $middleware, int $admin): void
    {
        // Arrange: người dùng có đúng vai trò, callback ghi nhận việc được đi tiếp.
        $user = (new User)->forceFill(['id' => 12, 'isAdmin' => $admin]);
        $request = Request::create('/protected');
        $request->setUserResolver(fn () => $user);
        $response = new Response('Allowed', 202);
        $calls = 0;
        $forwardedRequest = null;
        $next = function (Request $passedRequest) use ($response, &$calls, &$forwardedRequest): Response {
            $calls++;
            $forwardedRequest = $passedRequest;

            return $response;
        };

        // Act
        $actual = (new $middleware)->handle($request, $next);

        // Assert: đi tiếp đúng một lần, giữ nguyên request và response.
        $this->assertSame(1, $calls);
        $this->assertSame($request, $forwardedRequest);
        $this->assertSame($response, $actual);
    }

    public static function allowedRoles(): array
    {
        return [
            'admin được vào trang quản trị' => [EnsureUserIsAdmin::class, 1],
            'thành viên được vào chức năng đăng bài' => [EnsureUserIsMember::class, 0],
        ];
    }

    #[DataProvider('deniedRoles')]
    public function test_handle_unauthorized_role_throws_403_and_never_calls_next(string $middleware, ?int $admin): void
    {
        // Arrange: khách hoặc người dùng sai vai trò.
        $user = $admin === null ? null : (new User)->forceFill(['id' => 12, 'isAdmin' => $admin]);
        $request = Request::create('/protected');
        $request->setUserResolver(fn () => $user);
        $calls = 0;
        $next = function () use (&$calls): Response {
            $calls++;

            return new Response('Must not be reached');
        };
        $caught = null;

        // Act
        try {
            (new $middleware)->handle($request, $next);
        } catch (HttpException $exception) {
            $caught = $exception;
        }

        // Assert: bị từ chối và không thực hiện chức năng phía sau.
        $this->assertInstanceOf(HttpException::class, $caught);
        $this->assertSame(403, $caught->getStatusCode());
        $this->assertSame(0, $calls);
    }

    public static function deniedRoles(): array
    {
        return [
            'unknown role denied admin access' => [EnsureUserIsAdmin::class, 2],
            'unknown role denied member access' => [EnsureUserIsMember::class, 2],
            'khách không được vào quản trị' => [EnsureUserIsAdmin::class, null],
            'thành viên không được vào quản trị' => [EnsureUserIsAdmin::class, 0],
            'khách không được đăng bài' => [EnsureUserIsMember::class, null],
            'admin không đăng bài bằng vai trò thành viên' => [EnsureUserIsMember::class, 1],
        ];
    }
}
