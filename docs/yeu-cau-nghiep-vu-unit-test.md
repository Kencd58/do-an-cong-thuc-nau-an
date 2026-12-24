# Yêu cầu nghiệp vụ làm căn cứ viết Unit Test — Bếp Nhà

## 1. Mục đích và phạm vi

Tài liệu mô tả điều kiện nghiệp vụ và kết quả mong đợi để người viết kiểm thử có thể xây dựng các ca kiểm tra độc lập. Nội dung không phụ thuộc ngôn ngữ lập trình, cấu trúc mã nguồn hoặc công cụ kiểm thử.

Phạm vi gồm hai nhóm: kiểm tra dữ liệu tạo/chỉnh sửa công thức và phân quyền theo vai trò. Các luồng tìm kiếm, đánh giá, bình luận, kiểm duyệt và kiểm tra quyền sở hữu riêng không thuộc bộ yêu cầu kiểm thử này.

Các yêu cầu dưới đây được đối chiếu với quy tắc hiện tại của dự án. Đây là căn cứ thiết kế kiểm thử, không phải báo cáo các ca đã chạy hoặc đã đạt.

## 2. Vai trò và dữ liệu chuẩn

- Khách: người chưa đăng nhập.
- Thành viên: người đăng nhập bằng tài khoản thành viên thông thường.
- Quản trị viên: người đăng nhập bằng tài khoản quản trị.
- Danh mục, nguyên liệu và thẻ hợp lệ: giá trị có trong danh sách được hệ thống quản lý.

Công thức chuẩn dùng làm nền cho các ca kiểm thử:

| Thông tin | Giá trị mẫu |
| --- | --- |
| Tên công thức | Canh rau củ |
| Mô tả | Món canh rau củ dùng trong bữa cơm gia đình. |
| Danh mục | Một danh mục hợp lệ đã được chuẩn bị |
| Thời gian chuẩn bị | 10 phút |
| Thời gian nấu | 20 phút |
| Khẩu phần | 4 người |
| Độ khó | Dễ |
| Nguyên liệu | Một nguyên liệu hợp lệ, định lượng 200 g, không có ghi chú |
| Bước nấu | Rửa nguyên liệu và nấu chín. |
| Thẻ | Không chọn |
| Ảnh | Không cung cấp |

Mỗi ca chỉ thay đổi thông tin đang được kiểm tra; các thông tin còn lại giữ hợp lệ. Với danh sách, chuẩn bị đủ số phần tử hợp lệ và khác nhau khi cần kiểm tra số lượng.

## 3. Yêu cầu về dữ liệu công thức

Các quy tắc áp dụng chung khi tạo mới và chỉnh sửa, trừ trường hợp được ghi rõ.

| Mã | Thông tin | Yêu cầu nghiệp vụ |
| --- | --- | --- |
| DL-01 | Tên công thức | Bắt buộc có nội dung văn bản, từ 3 đến 150 ký tự, tính cả hai giới hạn. |
| DL-02 | Mô tả | Bắt buộc có nội dung văn bản, tối đa 2.000 ký tự. |
| DL-03 | Danh mục | Bắt buộc chọn một danh mục hợp lệ; không chấp nhận danh mục không tồn tại. |
| DL-04 | Thời gian | Thời gian chuẩn bị và thời gian nấu đều bắt buộc, là số nguyên từ 0 đến 1.440 phút. Tổng hai thời gian phải lớn hơn 0. |
| DL-05 | Khẩu phần | Bắt buộc, là số nguyên từ 1 đến 100. |
| DL-06 | Độ khó | Bắt buộc chọn Dễ, Trung bình hoặc Khó. |
| DL-07 | Danh sách nguyên liệu | Có từ 1 đến 50 nguyên liệu; mỗi nguyên liệu phải có trong danh sách hợp lệ và chỉ xuất hiện một lần. |
| DL-08 | Định lượng | Mỗi nguyên liệu phải có định lượng là số từ 0,001 đến 99.999,999; tối đa 3 chữ số sau dấu thập phân. |
| DL-09 | Đơn vị | Bắt buộc thuộc một trong các đơn vị: g, kg, ml, l, muỗng cà phê, muỗng canh, cái, quả, nhánh, lát. |
| DL-10 | Ghi chú nguyên liệu | Không bắt buộc; nếu có phải là văn bản tối đa 255 ký tự. |
| DL-11 | Bước nấu | Có từ 1 đến 30 bước; mỗi bước bắt buộc có hướng dẫn bằng văn bản, tối đa 2.000 ký tự. |
| DL-12 | Thẻ | Không bắt buộc. Nếu không chọn thì hiểu là danh sách rỗng. Tối đa 10 thẻ, tất cả phải hợp lệ và không trùng nhau. |
| DL-13 | Thông tin hệ thống | Người dùng không được tự quyết định tác giả, trạng thái duyệt hoặc trạng thái ẩn bằng dữ liệu gửi thêm. Những thông tin này không được đưa vào dữ liệu nghiệp vụ do người dùng cung cấp. |
| DL-14 | Chi tiết nguyên liệu và bước nấu | Chỉ chấp nhận các thông tin được quy định ở trên; từ chối thông tin bổ sung ngoài phạm vi trong từng nguyên liệu hoặc bước nấu. |

Khi một quy tắc không được đáp ứng, kết quả kiểm tra dữ liệu phải là không hợp lệ và xác định được thông tin vi phạm. Khi tất cả quy tắc được đáp ứng, kết quả kiểm tra dữ liệu là hợp lệ; kết quả này chưa xác nhận công thức đã được lưu hoặc công khai.

## 4. Yêu cầu về thao tác ảnh

| Mã | Tình huống | Kết quả mong đợi |
| --- | --- | --- |
| AN-01 | Tạo công thức không có ảnh | Hợp lệ về yêu cầu ảnh. |
| AN-02 | Khi tạo mới, gửi yêu cầu gỡ ảnh | Không chấp nhận yêu cầu gỡ ảnh. |
| AN-03 | Chỉnh sửa, không gửi ảnh mới và không yêu cầu gỡ ảnh | Không có yêu cầu thay đổi ảnh. |
| AN-04 | Chỉnh sửa, chỉ gửi ảnh mới hợp lệ | Chấp nhận yêu cầu thay ảnh. |
| AN-05 | Chỉnh sửa, chỉ yêu cầu gỡ ảnh | Chấp nhận yêu cầu gỡ ảnh. |
| AN-06 | Chỉnh sửa, vừa gửi ảnh mới vừa yêu cầu gỡ ảnh | Không hợp lệ vì hai yêu cầu xung đột. |

Ảnh được phép là JPEG, PNG hoặc WebP, dung lượng tối đa 2 MB. Việc xác minh tệp thật, lưu ảnh, thay ảnh và hiển thị ảnh cần kiểm thử tích hợp riêng; phạm vi unit test ở đây tập trung vào quy tắc lựa chọn thao tác ảnh.

## 5. Yêu cầu phân quyền theo vai trò

| Mã | Người thực hiện | Nhóm chức năng | Kết quả mong đợi |
| --- | --- | --- | --- |
| PQ-01 | Thành viên | Chức năng dành riêng cho thành viên | Được phép tiếp tục đúng một lần. |
| PQ-02 | Quản trị viên | Chức năng dành riêng cho thành viên | Bị từ chối; không thực hiện chức năng phía sau. |
| PQ-03 | Khách | Chức năng dành riêng cho thành viên | Bị từ chối; không thực hiện chức năng phía sau. |
| PQ-04 | Quản trị viên | Chức năng quản trị | Được phép tiếp tục đúng một lần. |
| PQ-05 | Thành viên | Chức năng quản trị | Bị từ chối; không thực hiện chức năng phía sau. |
| PQ-06 | Khách | Chức năng quản trị | Bị từ chối; không thực hiện chức năng phía sau. |
| PQ-07 | Tài khoản có vai trò ngoài hai vai trò quy định | Chức năng giới hạn theo vai trò | Bị từ chối; không thực hiện chức năng phía sau. |

Quyền quản trị không đồng thời cấp quyền sử dụng nhóm chức năng dành riêng cho thành viên. Các kết quả trên mô tả quyết định phân quyền độc lập; cách trang web chuyển người chưa đăng nhập đến màn hình đăng nhập thuộc kiểm thử luồng sử dụng.

## 6. Bộ tình huống để thiết kế kiểm thử

Mỗi giá trị hoặc tổ hợp trong một hàng dưới đây được triển khai thành một ca riêng, với kết quả suy ra từ yêu cầu tương ứng.

| Nhóm | Các trường hợp cần kiểm tra | Căn cứ |
| --- | --- | --- |
| Dữ liệu chuẩn | Tạo mới hợp lệ; chỉnh sửa hợp lệ; không chọn thẻ | DL-01 đến DL-12 |
| Tên | Bỏ trống; 2; 3; 150; 151 ký tự | DL-01 |
| Mô tả | Bỏ trống; 2.000; 2.001 ký tự | DL-02 |
| Danh mục | Không chọn; chọn hợp lệ; chọn giá trị không tồn tại | DL-03 |
| Mỗi trường thời gian | Bỏ trống; -1; 0; 1.440; 1.441; số thập phân; văn bản | DL-04 |
| Tổng thời gian | Chuẩn bị/nấu lần lượt là 0/0; 0/1; 1/0; 1.440/1.440 | DL-04 |
| Khẩu phần | Bỏ trống; 0; 1; 100; 101; số thập phân; văn bản | DL-05 |
| Độ khó | Không chọn; từng mức hợp lệ; giá trị ngoài danh sách | DL-06 |
| Nguyên liệu | Không có; 1; 50; 51 dòng; nguyên liệu không tồn tại; nguyên liệu trùng | DL-07 |
| Định lượng | Bỏ trống; 0; 0,0009; 0,001; 99.999,999; 100.000; 1,2345; văn bản | DL-08 |
| Đơn vị | Bỏ trống; từng đơn vị hợp lệ; đơn vị ngoài danh sách | DL-09 |
| Ghi chú | Không có; 255; 256 ký tự | DL-10 |
| Bước nấu | Không có; 1; 30; 31 bước; hướng dẫn rỗng; hướng dẫn 2.000 và 2.001 ký tự | DL-11 |
| Thẻ | Không cung cấp; danh sách rỗng; 1; 10; 11 thẻ; thẻ không tồn tại; thẻ trùng | DL-12 |
| Dữ liệu bổ sung | Tự gửi tác giả/trạng thái; thêm thông tin ngoài quy định vào nguyên liệu hoặc bước nấu | DL-13, DL-14 |
| Ảnh | Từng tình huống trong bảng thao tác ảnh | AN-01 đến AN-06 |
| Vai trò | Từng tổ hợp người thực hiện và nhóm chức năng trong bảng phân quyền | PQ-01 đến PQ-07 |

Khi kiểm tra thời gian bằng 0, đặt thời gian còn lại bằng 1 để tách riêng quy tắc giới hạn từng trường khỏi quy tắc tổng thời gian. Khi kiểm tra độ chính xác định lượng, dùng số nằm trong khoảng cho phép nhưng có 4 chữ số thập phân để xác định đúng nguyên nhân bị từ chối.

## 7. Mẫu mô tả một ca kiểm thử

| Nội dung | Ví dụ |
| --- | --- |
| Mã ca | TC-DL05-01 |
| Yêu cầu liên quan | DL-05 |
| Tên tình huống | Từ chối công thức có khẩu phần bằng 0 |
| Điều kiện ban đầu | Có bộ dữ liệu công thức chuẩn hợp lệ |
| Dữ liệu thay đổi | Khẩu phần bằng 0 |
| Hành động | Kiểm tra tính hợp lệ của dữ liệu công thức |
| Kết quả mong đợi | Dữ liệu không hợp lệ; xác định khẩu phần là thông tin vi phạm |

Một ca kiểm thử hoàn thành khi có điều kiện ban đầu rõ ràng, dữ liệu cụ thể, hành động cần kiểm tra và kết quả mong đợi có thể đối chiếu. Các ca phải độc lập với dữ liệu website thật và không cần thực hiện thao tác lưu công thức hoặc tải ảnh thật.
