# Bếp Nhà - tài liệu đồng hành cho AI

Phạm vi: toàn bộ repository chứa file này, là thư mục có `artisan`, `composer.json` và `package.json`.
Tài liệu ghi định hướng xuyên suốt, các quyết định cần giữ và cách tiếp tục công việc. Phần trạng thái được tổng hợp từ source và những lần kiểm tra đã thực hiện, cập nhật ngày 16/12/2026; không phải nhật ký được ghi từ ngày đầu dự án.

## 1. Mục tiêu và cách cộng tác

- Xây dựng website chia sẻ công thức nấu ăn tiếng Việt: đọc, tìm món, đăng công thức, đánh giá, bình luận và kiểm duyệt nội dung.
- Giữ sản phẩm dễ sử dụng, phù hợp đồ án và trình diễn thực tế. Giao diện ấm áp, gần gũi với bếp gia đình Việt; nền kem, nâu gỗ, điểm nhấn vàng trầm. Admin dùng cùng ngôn ngữ thiết kế và ưu tiên điều hướng rõ ràng.
- Trao đổi bằng tiếng Việt. Khi người dùng hỏi để học, giải thích mục đích trước, dùng ví dụ trong dự án rồi mới đi vào cú pháp; đi từng phần theo nhịp người dùng.
- Khi được yêu cầu sửa/chạy dự án, kiểm tra hiện trạng, thực hiện và xác minh kết quả. Phân biệt kết quả đã chạy với dự đoán hoặc việc chưa kiểm tra.
- Làm từng nhiệm vụ có phạm vi rõ. Đọc file liên quan, sửa trên cấu trúc hiện có, tránh tái tạo toàn bộ source. Giữ file này ngắn và dẫn đến tài liệu chi tiết để giảm ngữ cảnh lặp lại.

## 2. Kiến trúc và bản đồ source

Stack: Laravel 12, PHP >= 8.2, Blade, CSS/JavaScript thuần, Vite, Composer, npm và PHPUnit 11. Dùng `composer.lock` và `package-lock.json` để cài dependency.

| Nơi cần đọc | Trách nhiệm |
| --- | --- |
| `routes/web.php` | Route công khai, thành viên, admin và đăng nhập |
| `app/Http/Controllers/RecipeController.php` | Đọc, tạo, sửa, xóa công thức; xử lý ảnh và dữ liệu liên quan |
| `app/Http/Controllers/AdminController.php` | Dashboard, duyệt/từ chối, ẩn/khôi phục công thức |
| `app/Http/Requests/` | Validation và quyền ở request |
| `app/Http/Middleware/` | Phân quyền admin/member |
| `app/Models/`, `database/migrations/`, `database/seeders/` | Quan hệ dữ liệu, schema và dữ liệu mẫu |
| `resources/views/` | Blade; layout admin ở `admin/layouts/app.blade.php` |
| `resources/css/app.css`, `resources/js/app.js` | Assets dùng chung, có style/hành vi admin |
| `config/recipe.php` | Đơn vị nguyên liệu, độ khó và cấu hình catalog |

Giữ MVC hiện có. Nghiệp vụ công thức nằm trực tiếp trong controller; không có `app/Services/RecipeService`. Không tự thêm tầng kiến trúc hay framework giao diện để giải quyết thay đổi nhỏ. Controller hiện ghi dữ liệu công thức tuần tự; không mô tả thao tác đó là transaction nguyên tử.

## 3. Quy tắc nghiệp vụ cần giữ

- Khách đọc nội dung công khai. Route `/admin/*` yêu cầu admin; nhóm thao tác thành viên yêu cầu đăng nhập và vai trò member. Theo thiết kế hiện tại, admin không thực hiện các thao tác dành riêng cho member.
- Đăng ký thông thường không được tự cấp quyền admin. Việc cấp quyền phải do người phụ trách chủ động thực hiện; source không tự tạo admin mặc định.
- Bài tạo mới hoặc chỉnh sửa chuyển sang `reviewStatus=pending`. Nội dung công khai phải `approved` và `isHidden=false`. Chủ bài/admin có quyền đọc nội dung riêng theo code hiện tại; chỉ chủ được sửa/xóa bài.
- `pending`, `approved`, `rejected` là trạng thái duyệt; `isHidden` là cờ riêng. Giữ tên cột camelCase và quan hệ hiện có, thay đổi schema bằng migration mới.
- Validation quan trọng: tên 3-150 ký tự; khẩu phần 1-100; thời gian mỗi phần 0-1440 phút và tổng lớn hơn 0; phải có nguyên liệu/bước nấu. Xem Form Request để biết toàn bộ giới hạn.
- Điểm đánh giá 1-5, không tự đánh giá món của mình. Giữ kiểm tra quyền và CSRF của ứng dụng.
- Đánh giá chỉ được tạo/cập nhật, không còn chức năng gỡ đánh giá. Vòng quay giữ chỗ bánh xe, kết quả và nút khi tải để popup không nhảy bố cục giữa các lượt.
- Ảnh dùng Laravel public disk tại `storage/app/public/recipes`, URL `/storage/recipes/...`; không phụ thuộc Cloudinary/API ảnh. JPEG/PNG/WebP tối đa 2 MB; không vừa thay vừa gỡ ảnh. Món thiếu ảnh dùng `public/images/recipe-default.png`.

## 4. Chạy local và giữ dữ liệu

Đọc `.env` theo nhu cầu để xác định môi trường thực tế; không in secret. Máy phát triển đã dùng SQLite `storage/preview.sqlite`, website tại `http://127.0.0.1:8000`. Đây là cấu hình theo máy, không mặc định cho mọi checkout.

Chạy lệnh tại gốc source. Trên Windows, PHP đã dùng thành công là `C:\xampp\php\php.exe`; PHP trên PATH có thể khác phiên bản.

```powershell
# Khởi động website sau khi dependency, .env và database đã sẵn sàng.
& C:\xampp\php\php.exe artisan serve --host=127.0.0.1 --port=8000 --no-reload

# Build lại khi sửa frontend hoặc assets cũ không khớp source.
npm.cmd run build
```

- Kiểm tra dependency, database, assets và server đang chạy trước khi cài lại. Hướng dẫn cài mới đầy đủ ở [README.md](README.md).
- Giữ `.env`, APP_KEY, tài khoản, công thức và ảnh đã có. Kiểm tra DB đích và sao lưu trước khi thay schema trên dữ liệu cần giữ; chỉ chạy migration còn thiếu khi phù hợp với nhiệm vụ.
- Không dùng `migrate:fresh/reset/rollback`, truncate hoặc seed lại dữ liệu cần giữ để xử lý lỗi chạy web. Không tự chuyển SQLite sang MySQL.
- `SampleRecipeSeeder` có 10 món mẫu; ảnh gốc ở `public/images/recipe-samples`. `scripts/import-recipe-photos.php` gắn ảnh cho demo SQLite. Chỉ seed/import khi có nhu cầu, không chạy mỗi lần khởi động.
- Khi giao diện mất CSS, kiểm tra `@vite`, `public/hot`, `public/build/manifest.json` và bundle thực tế. Đã gặp trường hợp source có style admin nhưng bundle cũ; build lại đã khôi phục layout.
- Không đưa `.env`, mật khẩu, token, database SQLite, backup, session hay ảnh upload riêng vào Git hoặc tài liệu. Tài khoản tạo trên local không tự có trên máy khác hay trong Docker.

## 5. Unit test và xác minh thay đổi

Theo phạm vi người dùng đã chọn, `tests/Unit` có đúng hai file nghiệp vụ:

- `StoreRecipeRequestTest.php`: dữ liệu tạo/sửa món, giá trị biên, trường hệ thống và thao tác ảnh.
- `AccessMiddlewareTest.php`: vai trò được phép/bị chặn, mã 403 và việc có gọi `$next` hay không.

`tests/Support/UnitTestCase.php` là lớp hỗ trợ, không phải nhóm test. Test dùng Arrange-Act-Assert, tên rõ hành vi/điều kiện/kết quả; data provider cho các tình huống tương tự. Stub catalog/file để không kết nối database hoặc upload thật. Không mock chính logic đang kiểm tra.

Unit test tìm kiếm/bộ lọc và nhóm quyền sở hữu/bảo vệ tài khoản riêng đã được bỏ theo yêu cầu; không tự thêm lại các nhóm đó. Chức năng và kiểm tra quyền trong ứng dụng vẫn được giữ.

```powershell
& C:\xampp\php\php.exe vendor/bin/phpunit --testsuite Unit --testdox
```

Lần kiểm tra gần nhất: 60 test, 120 assertions đạt. Đây là mốc tham khảo, không thay thế việc chạy kiểm tra phù hợp sau thay đổi code. Không suy ra phần trăm coverage từ số test.

Feature test dùng MySQL/MariaDB riêng `recipe_test`; xem [docs/unit-tests.md](docs/unit-tests.md) và phần kiểm thử trong README. Không chạy Feature suite trên DB ứng dụng. Thay đổi giao diện cần build và kiểm tra trang thực tế; sửa tài liệu chỉ cần kiểm tra nội dung, đường dẫn và diff. Không tuyên bố đã chạy những bước chưa thực hiện.

## 6. Docker và CI/CD

- `Dockerfile`: build frontend bằng Node, chuẩn bị PHP, cài dependency và tạo image ứng dụng.
- `compose.yaml`: chạy app + MySQL riêng; truy cập tại `http://127.0.0.1:8080`. Database/ảnh Docker dùng volume, không tự mang dữ liệu từ SQLite local sang.
- `scripts/start-docker.ps1`: chuẩn bị `.docker-local` riêng và chạy Compose. Cần Docker Desktop/Engine ở chế độ Linux containers; xem [docs/docker-local.md](docs/docker-local.md).
- `scripts/ci.sh`: build image, chạy Unit Test, tạo MySQL tạm, chuẩn bị `recipe_test`, chạy Feature Test và dọn database container tạm.
- `.github/workflows/cookingweb.yml`: chạy kiểm tra khi push, PR vào main hoặc chạy thủ công. Khi job test đạt trên main và không phải sự kiện PR, job publish đăng đúng image đã kiểm thử lên `ghcr.io/kencd58/cookingweb:<commit-SHA>`.
- 02/01/2027 — Sau publish trên main, job deploy cập nhật cookingweb.free.je qua FTPS. Đã xác minh thư mục bằng File Manager. Xem docs/ci-cd.md và kết quả từng lần chạy trên Actions.
- Chạy toàn bộ CI local bằng `bash scripts/ci.sh` trong Git Bash với Docker đang chạy. Không tự xóa volume dữ liệu của người dùng để làm sạch môi trường test.

Chi tiết ở [docs/ci-cd.md](docs/ci-cd.md). Khi người dùng hỏi để báo cáo, phân biệt rõ unit test, build image, phát hành image và triển khai website.

## 7. Cách duy trì tài liệu và tiếp tục công việc

- Bắt đầu bằng file này, `git status` và các file liên quan trực tiếp. Ưu tiên source, lockfile, cấu hình và kết quả thực tế khi tài liệu lịch sử mâu thuẫn.
- [docs/implementation-state.md](docs/implementation-state.md), [docs/contracts.md](docs/contracts.md) và tài liệu kế hoạch có phần cũ, gồm Cloudinary/schema chưa có kiểm duyệt; không dùng chúng làm hiện trạng duy nhất.
- Giữ thay đổi hiện có của người dùng. Chỉ commit/push/phát hành theo phạm vi người dùng đã yêu cầu hoặc cho phép; rà soát diff và chỉ chọn các file thuộc công việc đó.
- Sau thay đổi quan trọng, cập nhật ngắn quyết định, lệnh chạy hoặc trạng thái liên quan tại đây; chi tiết đưa vào `docs`. Ghi ngày và phân biệt đã xác minh/chưa kiểm tra. Không tích lũy nguyên hội thoại hay log dài.
- Khi bàn giao, nêu đã đổi gì, xác minh bằng cách nào và việc nào còn chưa làm. Tránh thêm việc ngoài yêu cầu chỉ để mở rộng phạm vi.
 
- 24/12/2026 — Vòng quay trang chủ dùng GET /recipes/spin lấy tối đa 6 công thức công khai mỗi lượt. Đã build Vite và kiểm tra HTTP qua Laravel với SQLite, chưa kiểm tra trực quan trên trình duyệt.
 - 25/12/2026 — Bộ lọc /recipes thu gọn thẻ và nguyên liệu, hỗ trợ tìm không dấu và bỏ từng lựa chọn. Giữ tagIds[] và ingredientIds[]. Đã build Vite và kiểm tra Chrome ở 375px và 1280px.
- 27/12/2026 — Admin có thêm danh sách/thêm/xóa danh mục và nguyên liệu tại `/admin/categories`, `/admin/ingredients`, xử lý trong `AdminCatalogController`. Tên duy nhất, nguyên liệu bắt buộc đơn vị mặc định; mỗi trang 15 mục. Chặn xóa mục được bất kỳ công thức nào sử dụng, giữ khóa ngoại restrict; dùng popup xác nhận hiện có. Đã build Vite và đạt 23 kiểm tra tích hợp qua HTTP kernel trên SQLite in-memory tách biệt. Feature test mới ở `tests/Feature/AdminCatalogTest.php`; PHPUnit chưa chạy được vì `is_readable()` không đọc được bootstrap trên máy này. Chưa kiểm tra trực quan vì trình duyệt không được cấp quyền truy cập origin local.
- Bổ sung `/admin/tags` trong cùng controller/giao diện: danh sách/thêm/xóa thẻ món ăn, tên duy nhất tối đa 60 ký tự, chặn xóa thẻ có liên kết công thức. Thẻ cũ thuộc `recipe.hidden_tags` được ghi rõ đang ẩn; giữ nguyên cấu hình này. Đã kiểm tra thêm thẻ mới xuất hiện ở form tạo công thức của member; tổng 37 kiểm tra tích hợp SQLite in-memory đạt.
