# CI/CD cho CookingWeb

Workflow nằm trong `.github/workflows/cookingweb.yml`. GitHub Actions chạy job
`test` khi push lên nhánh, mở hoặc cập nhật pull request vào `main`, hoặc chạy
thủ công từ thẻ Actions. Nếu nhánh đã có pull request, một lần push có thể tạo hai lượt kiểm tra.

## Chạy thử trên máy

Mở Docker Desktop rồi chạy trong Git Bash ở thư mục dự án.

```bash
bash scripts/ci.sh
```

Script build image từ Dockerfile, chạy Unit Test, tạo MySQL 8.4 tạm với database
`recipe_test`, chạy migration và seeder rồi chạy Feature Test. Container test dùng
chung mạng với MySQL tạm để có thể kết nối qua `127.0.0.1`. Script dọn MySQL tạm
khi kết thúc. Không cần dừng website chính. Các bài kiểm thử trình duyệt chưa nằm trong CI.

## Phát hành image

Khi job test đạt trên `main` sau push hoặc chạy thủ công, job `publish` lấy đúng
image đã kiểm thử và đẩy lên GitHub Container Registry bằng `GITHUB_TOKEN`.
Chỉ job này có quyền ghi package. Nếu GitHub từ chối ghi, kiểm tra quyền Actions
của repository và quyền của repository đối với package đã tồn tại.

Xem kết quả trong Actions → CookingWeb CI/CD. Dùng SHA đầy đủ của commit đã đạt
để chọn bản phát hành. Ví dụ trong Git Bash, sau khi đăng nhập GHCR nếu package riêng tư,
thay SHA bên dưới bằng mã commit thực tế.

```bash
docker pull ghcr.io/kencd58/cookingweb:SHA
```

Image dùng cấu hình phát triển của CookingWeb. Bước phát hành không cập nhật
website đang chạy trên máy, không gửi dữ liệu MySQL lên GitHub và không triển khai VPS.

## Triển khai cookingweb.free.je

Sau khi publish thành công trên main, job deploy lấy public/build từ image đã kiểm thử.
Chỉ SHA còn là đầu nhánh main mới bắt đầu upload. Các lượt upload chạy lần lượt.
Đặt FTP_USERNAME và FTP_PASSWORD của tài khoản hosting trong Settings → Secrets and
variables → Actions → Repository secrets. Giới hạn quyền ghi repository cho người tin cậy.

Script scripts/deploy-infinityfree.py dùng FTPS cổng 21, kiểm tra file nhận diện rồi
ghi app, config, lang, Blade, bootstrap và routes vào /htdocs/bep-core, ảnh tĩnh và
build vào /htdocs. Giữ bộ ảnh demo images/recipe-samples trên hosting, index.php riêng,
.htaccess, .env, vendor và storage.
Không tự xóa file cũ, cập nhật Composer, xóa cache hoặc chạy migration. Nếu thay đổi
những phần này, chuẩn bị riêng trước khi merge. Sao lưu trước thay đổi lớn vì upload
từng file có thể dở dang nếu mất kết nối. Sau khi sửa lỗi, chạy lại CookingWeb CI/CD
trên main từ Actions → Run workflow và kiểm tra trang web.
