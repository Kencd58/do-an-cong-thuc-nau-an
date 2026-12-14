# Chạy CookingWeb bằng Docker Desktop trên Windows

Mở Docker Desktop ở chế độ Linux containers và đợi Engine running.
Trong PowerShell tại thư mục gốc dự án, chạy

```powershell
powershell.exe -NoProfile -ExecutionPolicy Bypass -File .\scripts\start-docker.ps1
```

Script tạo khóa Laravel và mật khẩu MySQL riêng trong `.docker-local` ở lần đầu,
build frontend và PHP, khởi động Compose rồi kiểm tra HTTP tại http://127.0.0.1:8080/.
Giữ thư mục này để dùng lại khóa và mật khẩu với volume hiện có. Không chia sẻ hoặc commit nó.

MySQL 8.4 chạy trong mạng Compose với database `cookingweb`.
Mỗi lần app khởi động, Laravel chạy migration còn thiếu và cập nhật danh mục mẫu
bằng CatalogSeeder. Database mới chưa có tài khoản hay công thức từ máy Windows.
Ảnh tải lên và dữ liệu MySQL được lưu trong hai volume riêng.

Thay đổi trong `app`, `routes`, `resources/views` được gắn trực tiếp vào container.
Sau khi đổi CSS, JS, migration, config hoặc dependency, chạy lại script để build lại.
Môi trường này dùng máy chủ phát triển của Laravel, chỉ phục vụ trên máy cá nhân.

```powershell
docker compose ps
docker compose logs --tail 50 app
docker compose exec app php vendor/bin/phpunit --testsuite Unit
docker compose down
```

Lệnh cuối dừng và gỡ container nhưng giữ volume. Tránh thêm `-v` nếu cần giữ dữ liệu.
