# Unit test nghiệp vụ Bếp Nhà

Bộ test áp dụng các nguyên tắc trong tài liệu **Hướng dẫn viết Unit Test**, Khoa Công nghệ Thông tin, Trường Đại học Xây dựng Hà Nội (2026), do người phụ trách cung cấp. Tài liệu dùng C#/.NET, xUnit và Moq; Bếp Nhà dùng PHP/Laravel nên triển khai tương ứng bằng PHPUnit. Không cần cài .NET để chạy các test này.

## Hai file nghiệp vụ

| File trong `tests/Unit` | Đơn vị được kiểm thử | Hành vi chính |
| --- | --- | --- |
| `StoreRecipeRequestTest.php` | `StoreRecipeRequest`, `UpdateRecipeRequest` | Dữ liệu tạo/sửa món hợp lệ; biên thời gian, khẩu phần, định lượng; nguyên liệu/bước nấu bắt buộc; bỏ trường hệ thống giả mạo; xung đột thay và gỡ ảnh |
| `AccessMiddlewareTest.php` | `EnsureUserIsAdmin`, `EnsureUserIsMember` | Đúng vai trò được đi tiếp một lần; khách/sai vai trò nhận lỗi 403 và không chạy chức năng phía sau |

Quyền tạo bài đầy đủ gồm cả middleware và request. `StoreRecipeRequest::authorize()` chỉ kiểm tra đăng nhập; quy tắc admin không được đăng bài bằng vai trò thành viên được kiểm tra riêng ở middleware. Unit test gọi trực tiếp các đơn vị này, không gửi HTTP thật.

`tests/Support/UnitTestCase.php` là lớp hỗ trợ, nằm ngoài hai file test. Lớp này tạo container tối thiểu và validator mới cho mỗi test, sau đó khôi phục container trước đó. Không boot ứng dụng, nạp `.env`, kết nối SQLite/MySQL hoặc thay đổi dữ liệu website.

## Cách đọc một test theo AAA

Trong `StoreRecipeRequestTest.php`, helper `$this->request()` chuẩn bị một request với dữ liệu món hợp lệ và chưa truyền thẻ:

```php
public function test_validate_creation_without_tags_defaults_to_empty_tags(): void
{
    // Arrange: chuẩn bị công thức không truyền thẻ.
    $request = $this->request();

    // Act: gọi đúng hàm cần kiểm tra.
    $request->validateResolved();

    // Assert: đối chiếu với kết quả nghiệp vụ mong đợi.
    $this->assertSame([], $request->validated('tagIds'));
}
```

Tên test mô tả **phương thức/hành vi + điều kiện + kết quả mong đợi**. Khi test lỗi, tên này giúp xác định ngay tình huống bị vi phạm. Mỗi test chỉ kiểm tra một hành vi; có thể có nhiều assertion nếu chúng cùng xác nhận hành vi đó, ví dụ sai quyền phải vừa trả lỗi 403 vừa không đi tiếp.

## Đối chiếu với tài liệu hướng dẫn

| Nguyên tắc trong PDF | Áp dụng trong dự án |
| --- | --- |
| AAA và tên rõ nghĩa (phần 2) | Mỗi phương thức test có ba bước Arrange, Act, Assert và tên thể hiện điều kiện/kết quả |
| `[Fact]` (phần 3) | Phương thức `test_...()` cho một tình huống cụ thể |
| `[Theory]` + dữ liệu tham số (phần 3–4) | `#[DataProvider(...)]` cho các trường hợp cùng hành vi |
| Giá trị biên, ca đúng và ca lỗi (phần 4, 9) | Tên món ngắn/dài, thời gian bằng 0/vượt giới hạn, khẩu phần, định lượng, danh sách rỗng/trùng |
| Stub phụ thuộc ngoài (phần 5) | `PresenceVerifierInterface` trả catalog cố định cho rule `exists`, không truy vấn DB |
| Không thực hiện hành động khi sai quyền (phần 6) | Callback `$next` được đếm: đúng quyền một lần, sai quyền không lần nào |
| Độc lập và lặp lại được (F.I.R.S.T, phần 9) | Tạo đối tượng riêng mỗi test, không dùng dữ liệu website, thời gian chờ hay giá trị ngẫu nhiên làm đầu vào |

Catalog giả lập gồm danh mục `1`, nguyên liệu `1` đến `51`, thẻ `1` đến `11`. Các ID ngoài catalog bị từ chối bởi stub. Đây là dữ liệu để kiểm tra quy tắc, không phải khẳng định những ID đó tồn tại trong SQLite thật.

Quy tắc xung đột ảnh dùng stub `UploadedFile` và gọi validator với callback `after()` thật. Bốn trường hợp gồm giữ ảnh, chỉ thay, chỉ gỡ, vừa thay vừa gỡ. Test này không đọc hay ghi ảnh thật; xác thực định dạng, dung lượng và lưu file thuộc feature test.

## Chạy test

Chạy tại thư mục `code` chứa `artisan`:

```powershell
# Toàn bộ hai nhóm.
php vendor/bin/phpunit --testsuite Unit

# Riêng một nhóm, có tên từng tình huống.
php vendor/bin/phpunit --testsuite Unit --filter StoreRecipeRequestTest --testdox

# Kiểm tra tính độc lập bằng thứ tự khác, seed cố định để tái hiện.
php vendor/bin/phpunit --testsuite Unit --order-by=random --random-order-seed=20261215
```

Nếu PHP trên PATH khác phiên bản dự án, thay `php` bằng `& C:\xampp\php\php.exe`. Cũng có thể dùng `composer test:unit`. Không cần bật MySQL hoặc khởi động website để chạy suite `Unit`.

## Thêm một ca kiểm thử

1. Viết quy tắc mong đợi trước, ví dụ: khẩu phần bằng `0` phải bị từ chối.
2. Chọn đúng file nghiệp vụ. Nếu chỉ khác dữ liệu so với ca đã có, thêm dòng vào data provider tương ứng.
3. Chuẩn bị dữ liệu còn lại hợp lệ để lỗi chỉ thuộc tình huống đang kiểm tra.
4. Gọi code thật, rồi assert kết quả hoặc trường lỗi cụ thể; không mock chính hàm đang kiểm tra.
5. Chạy nhóm vừa sửa, sau đó chạy toàn bộ suite `Unit`.

Suite này kiểm tra logic cô lập. Luồng HTTP, truy vấn SQL, lưu công thức và upload thật vẫn nằm trong `tests/Feature`. Không suy ra phần trăm code coverage chỉ từ số test đạt; muốn đo coverage cần công cụ tương ứng như Xdebug/PCOV.
