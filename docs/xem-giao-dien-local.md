# Duyệt giao diện Bani Group trên local

Mở [trang chủ](http://127.0.0.1:8091/) và dùng menu, liên kết hoặc nút trên trang để duyệt. Khi bàn giao giao diện, chụp từ URL mặc định ở 1280 px và 390 px.

Quy tắc duyệt dựa trên môi trường Laravel. Với `APP_ENV=local`, trang ưu tiên nội dung đã công bố và dùng mẫu trong `config/bani-home-preview.php` khi thiếu nội dung cần duyệt. Các mẫu có nhãn trên giao diện và có thể mở bằng liên kết bình thường từ danh sách hoặc trang chủ. Kênh liên hệ thiếu URL có mô tả “Chưa cấu hình liên kết”.

Trên hosting, dùng `APP_ENV=production`. Các URL cũ có tham số xem trước vẫn tuân theo môi trường đang chạy. Production áp dụng quy tắc xuất bản, chỉ hiện icon có URL và chỉ hiện trang Giới thiệu sau khi bài chính thức được công bố. Các bản ghi có sẵn vẫn tuân theo trạng thái xuất bản của chúng.

Luồng tư vấn và báo giá dùng cùng validation, quy cách, hồ sơ và mã xác nhận trên local. Dùng cơ sở dữ liệu kiểm thử riêng cho các lần gửi thử.
