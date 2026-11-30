# Phối hợp phát triển banigroup.vn

Dự án dùng Laravel 13, Blade và MySQL. Hai công cụ làm việc trong hai Git worktree của cùng một repo. Nhánh `main` là điểm tích hợp.

## Phân công và thư mục làm việc

| Công cụ | Thư mục trên Windows | Nhánh | Phụ trách |
| --- | --- | --- | --- |
| Codex | `E:\xampp\htdocs\bani-codex` | `feature/backend` | Luồng nghiệp vụ, đặc tả màn hình, dữ liệu MySQL, backend Laravel và kiểm thử. |
| Antigravity | `E:\xampp\htdocs\bani-antigravity` | `feature/ui` | Giao diện Blade, CSS, JavaScript và responsive theo đặc tả màn hình do Codex cung cấp. |

Thư mục gốc của repo là `E:\xampp\htdocs\banigroup`. Mở đúng thư mục tương ứng trong từng công cụ và dùng `git status --short --branch` để kiểm tra nhánh trước khi làm việc.

## Bàn giao giữa backend và giao diện

- Với từng màn hình, Codex ghi đường dẫn, trường dữ liệu Blade nhận, hành động biểu mẫu và trạng thái thành công, lỗi hoặc thiếu dữ liệu. Bản thiết kế hiện có ở [thiet-ke-banigroup.md](thiet-ke-banigroup.md).
- Antigravity dựa vào đặc tả đã chốt để dựng và nối giao diện. Khi thay đổi dữ liệu hoặc hành động mà Blade dùng, Codex cập nhật đặc tả để Antigravity đối chiếu khi tích hợp.
- Mỗi bên commit trên nhánh phụ trách. Đưa các thay đổi đã kiểm tra vào `main`, rồi cập nhật từng nhánh tính năng từ `main` trước khi tiếp tục phần việc phụ thuộc.
- Đặt cấu hình môi trường và thông tin đăng nhập trong `.env` cục bộ của từng worktree. Dùng `.env.example` cho tên biến và giá trị mẫu an toàn.
