# Đặc tả màn hình cho Antigravity

Bản để duyệt · banigroup.vn · Laravel 13 và Blade

Bàn giao giao diện cho luồng catalogue bê tông khí chưng áp → yêu cầu báo giá → nhân viên xử lý. Xem các quy tắc trong [luồng nghiệp vụ](luong-nghiep-vu.md), [thiết kế dữ liệu](thiet-ke-du-lieu.md) và [thiết kế tổng quan](thiet-ke-banigroup.md).

## 1. Giao diện công khai

| Màn hình và tuyến | Bố cục và thao tác chính | Khi thiếu dữ liệu hoặc có lỗi |
| --- | --- | --- |
| Catalogue · `GET /san-pham` và `GET /san-pham/nhom/{slug}` | Tiêu đề, nhóm sản phẩm, lưới thẻ ảnh/tên/mô tả ngắn và phân trang. Chọn nhóm để lọc, mở thẻ để xem chi tiết. | Nhóm hợp lệ nhưng chưa có sản phẩm hiện “Chưa có sản phẩm trong nhóm này” và nút “Liên hệ tư vấn”. Nhóm đã ẩn hoặc không tồn tại trả 404. Dùng thẻ chữ khi thiếu ảnh. |
| Chi tiết sản phẩm · `GET /san-pham/{slug}` | Đường dẫn điều hướng, tên, mô tả, ảnh, lựa chọn quy cách, thông số và PDF nếu có. Đặt “Nhận báo giá” cạnh lựa chọn. Trên điện thoại đặt nút sau bộ chọn theo thứ tự đọc. | Ẩn vùng ảnh, bảng thông số hoặc nút tải nếu thiếu dữ liệu tương ứng. Khi chưa có quy cách, nút nhận báo giá chuyển thẳng sang biểu mẫu cấp sản phẩm. Sản phẩm đã ẩn trả 404. |
| Báo giá · `GET /bao-gia`, `POST /bao-gia` | Hiện tên sản phẩm và lựa chọn quy cách đã chọn. Nếu vào thẳng form hoặc cần sửa lựa chọn, dùng bộ chọn quy cách hiện hành trên form. Nhập thông tin liên hệ và nhu cầu rồi bấm “Gửi yêu cầu”. | Khi quy cách hết hiệu lực, giữ dữ liệu đã nhập, bỏ giá trị không hợp lệ và báo khách chọn lại. Nếu hết quy cách, hiện thông báo và cho khách gửi lại ở cấp sản phẩm. Nếu sản phẩm hết hiệu lực, hiện thông báo và nút “Liên hệ tư vấn”. |
| Liên hệ · `GET /lien-he`, `POST /lien-he` | Hiện thông tin liên hệ công khai nếu có và dùng lại biểu mẫu yêu cầu ở chế độ “Tư vấn chung”. | Ẩn từng mục địa chỉ, số điện thoại hoặc email chưa được cung cấp. Biểu mẫu vẫn sử dụng được. |
| Xác nhận · `GET /yeu-cau/da-tiep-nhan/{receipt}` | Hiện “Bani Group đã nhận yêu cầu của bạn”, mã yêu cầu và nút “Quay lại sản phẩm”. Sau khi lưu thành công hoặc gửi lại đúng nội dung, POST chuyển hướng 303 đến trang này. | Nếu phiên không có xác nhận tương ứng, hiện trang 404 có lối về catalogue hoặc Liên hệ. Dữ liệu hiển thị chỉ gồm mã, lời xác nhận và điều hướng. |

### Dữ liệu Blade nhận cho khu vực công khai

Tên trường bên dưới là hợp đồng đề xuất. Backend cung cấp URL, danh sách đã lọc và trạng thái biểu mẫu. Giao diện dùng các giá trị đó để hiển thị.

| Màn hình | Dữ liệu |
| --- | --- |
| Catalogue | `categories[] {name, url, isCurrent}`, `activeCategory {name, description?} hoặc null`, `products` là danh sách phân trang với `{name, summary?, url, cover?}`. `cover` có `{url, alt}`. |
| Chi tiết | `product {id, name, category: {name, url}, summary?, bodyHtml?, unit?, cover?, catalogueUrl?}`, `variants[] {id, label, specs[], effectiveUnit?}`, `quoteUrl`. Một mục `specs` gồm `{label, value, unit?}`. `bodyHtml` do backend làm sạch trước khi render. |
| Báo giá và Liên hệ | `form {mode, action, submissionToken, old, errors, contextState}`, `product` hoặc `null`, `variantOptions[] {id, label, specs[], effectiveUnit?}`, `selectedVariantId`, `catalogueUrl` và `contactUrl`. `mode` là `quote/general`. `contextState` là `ready/variant_changed/product_unavailable`. Liên hệ có thêm `contactInfo` theo cấu hình. |
| Xác nhận | `code` và `catalogueUrl`. Khóa `receipt` trên URL chỉ dùng để đối chiếu trong phiên. |

Trang chi tiết dùng form GET đến `quoteUrl` với `product_id` và trường `product_variant_id` khi có quy cách. Dùng `select` có nhãn và phương án rỗng “Chọn quy cách”. JavaScript có thể cập nhật bảng thông số theo lựa chọn. Khi JavaScript tắt, khách vẫn đọc được thông số của các quy cách công khai và gửi GET bằng form chuẩn.

### Trường biểu mẫu công khai

| Nhãn | Tên gửi | Yêu cầu |
| --- | --- | --- |
| Họ và tên | `name` | Bắt buộc, tối đa 120 ký tự, gợi ý tự điền tên. |
| Số điện thoại | `phone` | Kiểu `tel`, tối đa 32 ký tự. Bắt buộc có ít nhất điện thoại hoặc email. |
| Email | `email` | Kiểu `email`, tối đa 254 ký tự. Nếu đã nhập, từng kênh phải hợp lệ. |
| Nhu cầu | `message` | Tùy chọn, tối đa 4.000 ký tự. Gợi ý ghi số lượng dự kiến hoặc địa điểm giao nếu có. |
| Sản phẩm và quy cách | `product_id`, `product_variant_id` | Chỉ ở form báo giá. Backend cấp ID sản phẩm. Khách chọn một quy cách đang hiển thị nếu có. |
| Bảo vệ lượt gửi | `submission_token` và `_token` | Trường ẩn do backend cấp. Gửi lại cùng khóa khi lỗi nhập hoặc lỗi ghi tạm thời. |

Đặt gợi ý “Cung cấp số điện thoại hoặc email để Bani Group liên hệ” cạnh nhóm trường liên hệ. Với lỗi nhập, hiển thị tóm tắt có liên kết tới trường lỗi, đánh dấu trường bằng `aria-invalid` và liên kết thông báo qua `aria-describedby`. Với lỗi lưu, hiện “Chưa tiếp nhận được yêu cầu. Vui lòng thử lại”. Khi phiên hoặc khóa hết hạn, cho mở biểu mẫu mới. Khi tạm giới hạn tần suất, hiện thông báo thử lại sau. Sau khi bấm gửi, có thể khóa nút và hiện “Đang gửi…” nếu JavaScript hoạt động. Sau phản hồi lỗi, nút phải sử dụng lại được khi ngữ cảnh còn hiệu lực. Chỉ hiển thị xác nhận sau khi backend lưu thành công.

## 2. Màn hình nội bộ

| Màn hình và tuyến | Dữ liệu Blade và bố cục | Trạng thái và thao tác |
| --- | --- | --- |
| Đăng nhập · `GET/POST /quan-tri/dang-nhap` | Form `email/password`, lỗi xác thực và nút “Đăng nhập”. | Sau đăng nhập, kinh doanh mở Hộp yêu cầu, biên tập mở Sản phẩm, quản trị mở tổng quan hoặc trang được phép truy cập. Lỗi xác thực dùng thông báo chung. |
| Hộp yêu cầu · `GET /quan-tri/yeu-cau` | `inquiries` phân trang. Mỗi dòng có `{detailUrl, code, createdAtLabel, typeLabel, productName?, variantLabel?, statusLabel, assigneeName?}`. Hiện mã, giờ nhận, sản phẩm/quy cách hoặc “Tư vấn chung”, trạng thái và người phụ trách. | Bộ lọc GET `status` và `scope`, mặc định mở trạng thái Mới. Phạm vi theo vai trò gồm “Chưa giao”, “Của tôi” hoặc “Tất cả” theo quyền. Giữ bộ lọc khi phân trang. Phân biệt “Chưa có yêu cầu” với “Không có kết quả” và cho xóa lọc. |
| Chi tiết · `GET /quan-tri/yeu-cau/{inquiry}` | Khối mã, loại và trạng thái, liên hệ và nhu cầu, bản chụp catalogue, phân công, lịch sử và thông báo email. Dữ liệu `inquiry`, `events[]`, `allowedActions` và `eligibleAssignees[] {id, name}` theo quyền. | Chỉ hiển thị hành động được phép và dùng URL do backend cấp. Gắn nhãn văn bản cho trạng thái xử lý và trạng thái email. Khi hồ sơ bị nhận hoặc chuyển giao trong lúc thao tác, báo thay đổi và tải lại chi tiết nếu còn quyền, nếu hết quyền thì trở về danh sách. |
| Quản trị sản phẩm · `GET /quan-tri/san-pham` | `products` phân trang và bộ lọc trạng thái. Hiện tên, nhóm, trạng thái, ngày xuất bản, hành động mở sửa và “Tạo sản phẩm”. | Khi chưa có sản phẩm, hiển thị nút tạo theo quyền. Màn hình chỉ mở cho quản trị và biên tập. |
| Soạn sản phẩm · `GET /quan-tri/san-pham/tao` hoặc `GET /quan-tri/san-pham/{product}/sua` | `product` hoặc `null`, `categories[]`, `variants[]`, `media` và `actionUrls`. Chia thành thông tin cơ bản, quy cách và tệp. | Lưu nháp, xem trước, xuất bản hoặc ẩn theo trạng thái và quyền. Hiện lỗi tại trường hoặc dòng quy cách, giữ dữ liệu đã nhập. Vùng xem trước đánh dấu nội dung nháp/ẩn và mở tệp qua tuyến có quyền. |
| Quản trị nhóm · `GET /quan-tri/nhom-san-pham` | Danh sách tên, slug, thứ tự và trạng thái hiển thị. Form `name/slug/description/sort_order/is_active` dùng URL do backend cung cấp. | Quản trị viên tạo, đổi tên, sắp xếp và ẩn. Trước khi ẩn, giải thích sản phẩm thuộc nhóm sẽ rời catalogue và ngừng tiếp nhận báo giá mới. |

Hộp yêu cầu dùng `status=new/in_progress/completed` và `scope=unassigned/mine/all`. Mặc định nhân viên mở `new` trong phạm vi `unassigned`, quản trị viên mở `new` trong phạm vi `all`. Quyền xem và bộ lọc được kiểm tra ở máy chủ.

Chi tiết yêu cầu dùng `inquiry {code, type, status, statusLabel, createdAtLabel, contact, snapshot?, assignee?, notification}`. `contact` gồm tên, số điện thoại, email và nhu cầu. `snapshot` gồm `{productName, variantLabel?, specs[], unit?}`. Báo giá có tên sản phẩm nhưng thiếu nhãn quy cách hiển thị “Báo giá cấp sản phẩm”. Ẩn dòng đơn vị khi thiếu. `events` gồm thời điểm, người thao tác nếu còn, nhãn sự kiện, nội dung ghi chú hoặc mô tả thay đổi. `notification` gồm trạng thái, nhãn và thời điểm gửi nếu có. Dùng dữ liệu hồ sơ để hiển thị tên sản phẩm, quy cách và đơn vị kể cả khi catalogue đã đổi.

### Hành động trên chi tiết

Mọi hành động gửi POST có CSRF. Dùng các URL backend cấp theo quyền. Các thao tác có thể đổi trạng thái gửi kèm `expected_status` và `expected_assignee_id` để phát hiện hồ sơ vừa thay đổi.

| Nút | Tuyến dự kiến dưới `/quan-tri/yeu-cau/{inquiry}` | Trường và phản hồi |
| --- | --- | --- |
| Tự nhận | `/tu-nhan` | Dùng với yêu cầu Mới chưa có người phụ trách. Thành công hiện người phụ trách mới và lịch sử. |
| Giao yêu cầu / Đổi người phụ trách | `/phan-cong` | Quản trị viên chọn `assignee_id` từ danh sách nhân viên đang hoạt động. |
| Lưu ghi chú | `/ghi-chu` | `note` bắt buộc, tối đa 4.000 ký tự. Giữ nội dung nếu bị lỗi nhập. Thành công thêm dòng lịch sử. |
| Đánh dấu hoàn tất | `/hoan-tat` | Hỏi xác nhận thao tác. Thành công đổi nhãn trạng thái và thêm lịch sử. |
| Mở lại | `/mo-lai` | Quản trị viên xác nhận `assignee_id` đang hoạt động. Thành công hiển thị Đang xử lý. |
| Gửi lại thông báo | `/gui-lai-thong-bao` | Hiện theo quyền và khi trạng thái email đủ điều kiện. Phản hồi hiển thị kết quả thông báo nội bộ. |

Khi soạn sản phẩm, nhóm trường cơ bản dùng `category_id/name/slug/summary/body/unit`. Khối quy cách dùng `variants[]` với `id` khi đã có, `label/code/specs/unit/is_active/sort_order`. Khối tệp dùng `cover/catalogue` và form `multipart/form-data`. Tuyến lưu và các URL xem trước, xuất bản, ẩn do backend cấp. Lỗi tải tệp giữ tệp cũ nếu đang thay thế và hướng dẫn người dùng chọn lại tệp mới.

## 3. Quy ước giao diện và kiểm tra bàn giao

- Dùng tài sản Bani Group đã duyệt. Theo hướng thương hiệu hiện có, dùng xanh đậm và vàng làm điểm nhấn cho nút báo giá, với màu cụ thể theo logo. Dùng chữ “Bani Group” khi thiếu logo. Dùng hình ảnh, thông số và tài liệu đã duyệt hoặc dữ liệu minh họa có nhãn trong bản duyệt.
- Ưu tiên nội dung một cột trên điện thoại. Kiểm tra ở chiều rộng 360 px và 1280 px. Bảng thông số cần giữ tên thông số, giá trị và đơn vị dễ đọc. Hộp yêu cầu có thể dùng thẻ trên màn hình hẹp, mỗi thẻ giữ mã, trạng thái và hành động mở chi tiết.
- Dùng điều hướng bàn phím, chỉ báo focus rõ, nhãn trường liên kết đúng và trạng thái có chữ. Escape dữ liệu nhập của khách, ghi chú và nhãn bằng Blade. Chỉ render HTML nội dung do máy chủ làm sạch. [Blade Templates](https://laravel.com/framework/docs/13.x/blade) · [Validation](https://laravel.com/framework/docs/13.x/validation)
- Kiểm tra đường dẫn từ nhóm bê tông khí chưng áp đến form với hai quy cách, không có quy cách và lựa chọn vừa bị ẩn. Kiểm tra một kênh liên hệ hợp lệ, lỗi cạnh trường, tải lại trang xác nhận và thao tác tự nhận bị xung đột. Kiểm tra trực tiếp bằng bàn phím và khi tắt JavaScript.
