# Thiết kế dữ liệu catalogue và báo giá

Bản để duyệt · Laravel 13 và MySQL · [Luồng nghiệp vụ](luong-nghiep-vu.md) · [Đặc tả màn hình](dac-ta-man-hinh-antigravity.md)

Phần này chi tiết hóa bảy bảng của luồng ưu tiên trong [thiết kế tổng quan](thiet-ke-banigroup.md). Một yêu cầu báo giá gắn với một sản phẩm và tối đa một quy cách. Yêu cầu tư vấn chung dùng cùng bảng. Màn hình xử lý đọc bản chụp để tái hiện thông tin khách đã gửi.

## 1. Quan hệ

```mermaid
erDiagram
    PRODUCT_CATEGORIES ||..o{ PRODUCTS : groups
    PRODUCTS ||..o{ PRODUCT_VARIANTS : offers
    MEDIA_FILES o|..o{ PRODUCTS : cover
    MEDIA_FILES o|..o{ PRODUCTS : catalogue
    PRODUCTS o|..o{ INQUIRIES : referenced_product
    PRODUCT_VARIANTS o|..o{ INQUIRIES : referenced_variant
    USERS o|..o{ INQUIRIES : assignee
    INQUIRIES ||..o{ INQUIRY_EVENTS : history
    USERS o|..o{ INQUIRY_EVENTS : actor
    USERS o|..o{ INQUIRY_EVENTS : previous_assignee
    USERS o|..o{ INQUIRY_EVENTS : next_assignee
```

## 2. Bảng và ràng buộc

MySQL dùng InnoDB và `utf8mb4`. Mỗi bảng có khóa chính `id BIGINT UNSIGNED` tự tăng. Ký hiệu `ID` tương ứng với kiểu khóa chính, `?` cho phép `NULL` và `T` gồm `created_at` và `updated_at` kiểu `DATETIME`. Lưu thời gian theo UTC, hiển thị cho nhân viên theo `Asia/Ho_Chi_Minh`.

| Bảng | Cột | Quy tắc |
| --- | --- | --- |
| `users` | `name VARCHAR(120)`, `email VARCHAR(254)`, `password VARCHAR(255)`, `role VARCHAR(16)`, `is_active BOOLEAN`, `T`. | Email duy nhất, mật khẩu lưu dạng băm. Vai trò `admin/editor/sales`. Tài khoản bị khóa mất quyền truy cập quản trị. Chuyển các hồ sơ đang xử lý trước khi khóa tài khoản phụ trách hoặc đổi vai trò. |
| `product_categories` | `name VARCHAR(150)`, `slug VARCHAR(160)`, `description TEXT?`, `is_active BOOLEAN`, `sort_order INT UNSIGNED`, `T`. | Slug duy nhất. Ẩn nhóm làm sản phẩm trong nhóm mất hiệu lực công khai. Khóa ngoại từ sản phẩm chặn xóa nhóm đang có sản phẩm. |
| `products` | `category_id ID`, `name VARCHAR(180)`, `slug VARCHAR(190)`, `summary TEXT?`, `body MEDIUMTEXT?`, `unit VARCHAR(40)?`, `cover_file_id ID?`, `catalogue_file_id ID?`, `status VARCHAR(16)`, `published_at DATETIME?`, `T`. | Slug duy nhất, giữ ổn định sau lần xuất bản đầu. Trạng thái `draft/published/hidden`, mặc định `draft`. Ghi `published_at` lúc xuất bản lần đầu. Khóa ngoại nhóm và tệp dùng `RESTRICT`. |
| `product_variants` | `product_id ID`, `label VARCHAR(160)`, `code VARCHAR(64)?`, `specs JSON?`, `unit VARCHAR(40)?`, `is_active BOOLEAN`, `sort_order INT UNSIGNED`, `T`. | Nhãn duy nhất trong sản phẩm. `specs` là danh sách có thứ tự, mỗi mục gồm `label`, `value` và `unit` nếu có. Khóa ngoại sản phẩm dùng `CASCADE`. |
| `media_files` | `storage_path VARCHAR(255)`, `original_name VARCHAR(255)`, `mime_type VARCHAR(100)`, `size_bytes BIGINT UNSIGNED`, `alt_text VARCHAR(255)?`, `T`. | Đường dẫn lưu duy nhất. Tệp nằm trên ổ lưu trữ ứng dụng. Kiểm tra loại và dung lượng khi tải lên. Khi phục vụ tệp, kiểm tra quyền công khai của sản phẩm hoặc quyền xem trước. |

### Yêu cầu và lịch sử

| Nhóm | Cột trong `inquiries` | Quy tắc |
| --- | --- | --- |
| Loại và liên hệ | `type VARCHAR(16)`, `name VARCHAR(120)`, `phone VARCHAR(32)?`, `email VARCHAR(254)?`, `message TEXT?`. | Loại `quote/general`. Chuẩn hóa khoảng trắng và giá trị trống về `NULL` ở trường tùy chọn. Ít nhất một kênh liên hệ hợp lệ, giới hạn nội dung 4.000 ký tự. |
| Liên kết catalogue | `product_id ID?`, `product_variant_id ID?`. | Khóa ngoại `SET NULL` khi bản ghi catalogue bị xóa. Với yêu cầu mới, kiểm tra quy cách thuộc sản phẩm và đang công khai. |
| Bản chụp | `product_name_snapshot VARCHAR(180)?`, `variant_label_snapshot VARCHAR(160)?`, `variant_specs_snapshot JSON?`, `unit_snapshot VARCHAR(40)?`. | Báo giá bắt buộc có tên sản phẩm. Đơn vị lấy từ quy cách, dự phòng bằng đơn vị sản phẩm nếu có. Báo giá cấp sản phẩm để trống bản chụp quy cách. Tư vấn chung để trống cả liên kết và bản chụp. Các bản chụp giữ giá trị lúc gửi khi catalogue thay đổi. |
| Xử lý | `status VARCHAR(16)`, `assignee_id ID?`, `T`. | Trạng thái `new/in_progress/completed`. Khởi tạo `new` và chưa phân công. Hồ sơ đang xử lý phải có người phụ trách. Khóa ngoại người phụ trách dùng `SET NULL` khi xóa tài khoản theo chính sách lưu trữ, sau khi chuyển giao hồ sơ đang xử lý. |
| Chống gửi trùng | `submission_token CHAR(36)`, `submission_hash CHAR(64)`. | Khóa duy nhất trên `submission_token`. Hash SHA-256 của nội dung gửi đã chuẩn hóa, gồm loại, ID sản phẩm/quy cách từ lượt gửi và các trường liên hệ, phục vụ đối chiếu khi gửi lại. |
| Email nội bộ | `notification_status VARCHAR(16)`, `notification_attempts INT UNSIGNED`, `notification_started_at DATETIME?`, `notification_sent_at DATETIME?`, `notification_last_error VARCHAR(255)?`. | Trạng thái `pending/sending/sent/failed`, mặc định `pending`, số lượt bắt đầu từ 0. Chỉ lưu thông tin lỗi đã lọc dữ liệu nhạy cảm. |

`inquiry_events` gồm `inquiry_id ID`, `actor_id ID?`, `kind VARCHAR(16)` với `note/assignment/status`, `note TEXT?`, `from_assignee_id ID?`, `to_assignee_id ID?`, `from_status VARCHAR(16)?`, `to_status VARCHAR(16)?` và `created_at DATETIME`. Sự kiện phân công có thể ghi cả đổi người phụ trách và đổi trạng thái. Ghi chú là văn bản thường, giới hạn 4.000 ký tự. Lịch sử được thêm mới theo từng thao tác. Khóa ngoại yêu cầu dùng `CASCADE` khi xóa hồ sơ, các khóa ngoại người dùng dùng `SET NULL`.

### Chỉ mục cho các truy vấn ưu tiên

| Bảng | Chỉ mục đề xuất | Truy vấn |
| --- | --- | --- |
| `products` | `(status, published_at, id)`, `(category_id, status, published_at, id)` | Catalogue chung và theo nhóm. |
| `product_variants` | `(product_id, is_active, sort_order, id)` | Danh sách quy cách đang hiển thị của một sản phẩm. |
| `inquiries` | `(status, created_at, id)`, `(assignee_id, status, created_at, id)` | Hộp yêu cầu theo trạng thái và theo người phụ trách. |
| `inquiry_events` | `(inquiry_id, created_at, id)` | Lịch sử của một yêu cầu theo trình tự. |

## 3. Giao dịch tiếp nhận và cập nhật

1. Kiểm tra CSRF, giới hạn tần suất, khóa gửi gắn với phiên và các trường nhập. Khi khóa đã có hồ sơ, so nội dung chuẩn hóa với hash đã lưu để trả cùng mã hoặc yêu cầu mở biểu mẫu mới. So sánh trước khi kiểm tra lại catalogue để lượt gửi lại hợp lệ vẫn nhận được mã cũ sau khi sản phẩm đổi.
2. Với khóa mới, mở giao dịch. Đọc và khóa dữ liệu catalogue cần dùng theo thứ tự nhóm → sản phẩm → quy cách. Khi sửa nhóm, sản phẩm hoặc quy cách, dùng cùng thứ tự khóa. Thao tác thêm, ẩn hoặc sửa quy cách khóa sản phẩm cha trước để giữ ổn định tập lựa chọn trong lúc tiếp nhận. Kiểm tra lại điều kiện công khai, chụp dữ liệu và ghi yêu cầu. Nếu hai giao dịch cùng dùng một khóa, ràng buộc duy nhất chọn lượt ghi thành công. Lượt còn lại đọc bản ghi đã commit và đối chiếu hash. Nếu kiểm tra catalogue thất bại sau khi chờ khóa, kiểm tra lại khóa gửi trước khi trả lỗi.
3. Khi tự nhận, giao, hoàn tất hoặc mở lại, khóa dòng yêu cầu và kiểm tra lại quyền, người phụ trách hiện tại và trạng thái. Ghi cập nhật và sự kiện lịch sử trong cùng giao dịch. Form quản trị gửi `expected_status` và `expected_assignee_id` mà người dùng vừa thấy để phát hiện thay đổi đồng thời. Ghi chú cũng kiểm tra lại quyền và trạng thái trên dữ liệu hiện tại.
4. Sau khi giao dịch tiếp nhận commit, gửi mail theo một lượt được xác lập nguyên tử từ `pending` sang `sending`. Khi xác lập lượt, tăng `notification_attempts` và ghi thời điểm bắt đầu. Chỉ lượt có số lần thử tương ứng mới được cập nhật kết quả. Quản trị viên hoặc nhân viên phụ trách có thể gửi lại khi `failed`, `pending` hoặc `sending` đã vượt ngưỡng cấu hình lớn hơn thời gian chờ SMTP. SMTP có thể tạo hai thư cùng mã khi lượt trước đã được nhận nhưng kết quả bị mất. Hồ sơ trong MySQL vẫn duy nhất.

Mã hiển thị đề xuất có dạng `BG-12345` từ ID hồ sơ. Trang xác nhận dùng khóa ngẫu nhiên gắn với phiên và chỉ cung cấp mã hiển thị. Các trang quản trị kiểm tra tài khoản đang hoạt động, vai trò và quyền trên từng hồ sơ. Giữ họ tên, số điện thoại, email, ghi chú và khóa gửi ngoài URL và log ứng dụng.

Laravel 13 yêu cầu PHP từ 8.3. Việc lưu nhiều bản ghi dùng giao dịch Laravel. Đặt khóa khi đọc trong giao dịch. [Yêu cầu Laravel 13](https://laravel.com/framework/docs/13.x/releases) · [Giao dịch cơ sở dữ liệu](https://laravel.com/framework/docs/13.x/database#database-transactions) · [Khóa dữ liệu trong Query Builder](https://laravel.com/framework/docs/13.x/queries#pessimistic-locking)
