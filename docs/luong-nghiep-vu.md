# Luồng nghiệp vụ báo giá Bani Group

Bản để duyệt · banigroup.vn · Laravel 13, Blade và MySQL

Phạm vi ưu tiên là catalogue bê tông khí chưng áp, tiếp nhận nhu cầu và theo dõi việc nhân viên liên hệ khách. Bản này chi tiết hóa luồng báo giá trong [thiết kế tổng quan](thiet-ke-banigroup.md). Xem cách lưu hồ sơ và giao diện tương ứng trong [thiết kế dữ liệu](thiet-ke-du-lieu.md) và [đặc tả màn hình](dac-ta-man-hinh-antigravity.md).

## 1. Khách xem sản phẩm và gửi yêu cầu

| Bước | Khách thực hiện | Hệ thống xử lý |
| --- | --- | --- |
| 1. Tìm sản phẩm | Vào catalogue, mở nhóm bê tông khí chưng áp hoặc truy cập trực tiếp trang chi tiết. | Chỉ hiển thị sản phẩm đã xuất bản thuộc nhóm đang hiển thị. Sản phẩm đã ẩn trả về 404 khi mở trực tiếp. |
| 2. Chọn quy cách | Chọn một quy cách nếu có lựa chọn công khai, rồi bấm “Nhận báo giá”. | Chuyển sang biểu mẫu với sản phẩm và quy cách đã chọn. Nếu sản phẩm chưa có quy cách công khai, tiếp nhận ở cấp sản phẩm. |
| 3. Nhập nhu cầu | Nhập họ tên và ít nhất một kênh liên hệ hợp lệ. Có thể thêm số lượng dự kiến, địa điểm giao hoặc câu hỏi trong ô “Nhu cầu”. | Kiểm tra dữ liệu ở máy chủ. Kiểm tra lại sản phẩm, nhóm và quy cách tại thời điểm gửi. Nếu có quy cách đang hiển thị, yêu cầu chọn đúng một quy cách của sản phẩm. |
| 4. Gửi yêu cầu | Bấm “Gửi yêu cầu”. | Lưu yêu cầu ở trạng thái **Mới**, chưa có người phụ trách. Sao chép tên sản phẩm, quy cách, thông số và đơn vị áp dụng từ catalogue vào hồ sơ. Sau khi ghi thành công, thử gửi email nội bộ. |
| 5. Nhận xác nhận | Xem mã yêu cầu trên màn hình xác nhận. | Hiển thị xác nhận dựa trên kết quả lưu. Nhân viên sẽ dùng kênh liên hệ khách cung cấp để trao đổi và báo giá. |

Biểu mẫu Liên hệ dùng cùng hộp yêu cầu với loại **Tư vấn chung**. Khách chủ động chọn luồng này khi cần hỏi nhiều sản phẩm, chưa xác định được sản phẩm hoặc sản phẩm dự định hỏi đã ngừng hiển thị. Tư vấn chung dùng cùng quy tắc về họ tên và kênh liên hệ.

| Tình huống | Kết quả mong đợi |
| --- | --- |
| Thiếu họ tên hoặc cả hai kênh liên hệ, hoặc một kênh đã nhập sai định dạng | Giữ dữ liệu đã nhập, hiển thị lỗi tại trường tương ứng và cho sửa. |
| Quy cách không thuộc sản phẩm, đã ẩn hoặc sản phẩm vừa có quy cách và khách chưa chọn | Giữ thông tin liên hệ và nhu cầu. Tải lựa chọn hiện tại và yêu cầu khách xác nhận lại trước khi gửi. Nếu mọi quy cách đã ẩn, khách có thể gửi lại ở cấp sản phẩm sau khi đọc thông báo. |
| Sản phẩm hoặc nhóm đã ẩn trong lúc khách điền | Báo ngữ cảnh báo giá đã hết hiệu lực và đưa đường dẫn Liên hệ. Chờ khách chủ động chọn tư vấn chung. |
| Gửi hai lần cùng khóa với cùng nội dung | Trả về cùng mã yêu cầu. Mỗi biểu mẫu có một khóa gắn với phiên. Nếu khóa đã được dùng với nội dung khác, mở biểu mẫu mới để khách kiểm tra và gửi lại. |
| Lỗi lưu yêu cầu | Báo chưa tiếp nhận. Giữ thông tin và khóa gửi để khách thử lại. |
| Gửi thông báo nội bộ thất bại | Khách vẫn thấy mã xác nhận. Yêu cầu đã lưu xuất hiện trong hộp yêu cầu kèm trạng thái email để người có quyền xử lý. |

## 2. Nhân viên tiếp nhận và xử lý

1. Nhân viên kinh doanh đăng nhập, mở danh sách **Mới** và xem mã, thời điểm, thông tin liên hệ cùng bản chụp sản phẩm, quy cách và đơn vị. Hồ sơ **Tư vấn chung** hiển thị nội dung khách gửi.
2. Nhân viên bấm **Tự nhận**, hoặc quản trị viên chọn một nhân viên kinh doanh đang hoạt động và bấm **Giao yêu cầu**. Việc phân công, chuyển trạng thái và ghi lịch sử diễn ra cùng lúc. Nếu hai người cùng nhận, lượt ghi thành công đầu tiên giữ quyền xử lý.
3. Người phụ trách liên hệ khách, trao đổi về nhu cầu và gửi báo giá qua kênh nghiệp vụ của Bani Group. Màn hình chi tiết cho phép ghi chú nội bộ, ví dụ đã gọi khách hoặc đã gửi báo giá.
4. Khi đã xử lý xong, nhân viên bấm **Đánh dấu hoàn tất**. Quản trị viên có thể chuyển giao hồ sơ đang xử lý hoặc mở lại hồ sơ đã hoàn tất để tiếp tục xử lý.

| Trạng thái hiện tại | Hành động | Trạng thái sau | Người thực hiện |
| --- | --- | --- | --- |
| Mới (`new`) | Tự nhận hoặc giao cho nhân viên đang hoạt động | Đang xử lý (`in_progress`) | Nhân viên kinh doanh tự nhận, quản trị viên giao |
| Đang xử lý (`in_progress`) | Đổi người phụ trách | Đang xử lý (`in_progress`) | Quản trị viên |
| Đang xử lý (`in_progress`) | Thêm ghi chú | Đang xử lý (`in_progress`) | Người phụ trách, quản trị viên |
| Đang xử lý (`in_progress`) | Đánh dấu hoàn tất | Hoàn tất (`completed`) | Người phụ trách, quản trị viên |
| Hoàn tất (`completed`) | Mở lại, xác nhận người phụ trách đang hoạt động | Đang xử lý (`in_progress`) | Quản trị viên |

Nhân viên kinh doanh xem yêu cầu Mới chưa được giao và hồ sơ do mình phụ trách. Quản trị viên xem toàn bộ. Biên tập viên có quyền biên tập và xuất bản catalogue theo phương án hiện tại. Máy chủ kiểm tra quyền trên danh sách, trang chi tiết và từng thao tác. Nhật ký ghi người thao tác, thời điểm và nội dung thay đổi.

Thông báo email có trạng thái riêng. Quản trị viên có quyền thử gửi lại trên mọi hồ sơ. Nhân viên kinh doanh có quyền này trên hồ sơ do mình phụ trách. Email nội bộ chỉ có mã và đường dẫn quản trị. Trạng thái xử lý của hồ sơ giữ nguyên khi gửi lại email.

## 3. Chuẩn bị catalogue

Quản trị viên tạo nhóm sản phẩm. Biên tập viên thêm sản phẩm ở trạng thái Nháp, chọn nhóm, nhập mô tả và thêm ảnh, PDF hoặc quy cách đã duyệt khi có. Sau khi xem trước, biên tập viên xuất bản sản phẩm có tên, slug duy nhất, nhóm đang hiển thị, mô tả ngắn và nội dung đã duyệt. Việc ẩn nhóm, sản phẩm hoặc quy cách có hiệu lực với các lượt gửi mới. Hồ sơ đã lưu tiếp tục hiển thị bản chụp tại thời điểm tiếp nhận.

## 4. Kịch bản duyệt

| Kịch bản | Điều kiện đạt |
| --- | --- |
| Sản phẩm có hai quy cách | Chọn quy cách thứ hai, gửi bằng họ tên và một kênh liên hệ. Nhân viên thấy đúng sản phẩm, quy cách, thông số và đơn vị trên hồ sơ. |
| Sản phẩm chưa có quy cách | Có thể gửi từ trang chi tiết. Hồ sơ hiển thị sản phẩm và đơn vị nếu có, cùng nhãn “Báo giá cấp sản phẩm”. |
| Lựa chọn thay đổi trong lúc điền | Ẩn quy cách đang chọn hoặc ẩn sản phẩm. Form báo đúng tình huống và cho khách quyết định bước tiếp theo. |
| Đổi catalogue sau khi có yêu cầu | Đổi tên sản phẩm hoặc đơn vị, sau đó ẩn sản phẩm. Yêu cầu cũ vẫn hiển thị dữ liệu lúc gửi. |
| Gửi trùng hoặc email lỗi | Hai lượt gửi cùng khóa tạo một hồ sơ. Khi SMTP lỗi, khách vẫn có mã, nhân viên thấy hồ sơ và người có quyền có thể gửi lại thông báo. |
| Hai nhân viên tự nhận | Chỉ một người nhận thành công. Người còn lại được báo yêu cầu đã có người phụ trách. Truy cập hồ sơ đã giao bằng URL trực tiếp cũng bị kiểm tra quyền. |
| Xử lý đến khi hoàn tất | Người phụ trách ghi chú và hoàn tất. Quản trị viên mở lại, chọn người đang hoạt động và kiểm tra lịch sử tương ứng. |

## 5. Quyết định cần duyệt

- Mỗi yêu cầu báo giá gồm một sản phẩm và tối đa một quy cách. Nhu cầu nhiều sản phẩm đi qua Tư vấn chung.
- Nhân viên kinh doanh được tự nhận yêu cầu chưa giao, quản trị viên được phân công lại, biên tập viên được xuất bản sản phẩm trực tiếp.
- Bản đầu xác nhận trên website và gửi email nội bộ. Bani Group cần chốt hộp thư nhận thông báo, thời hạn lưu hồ sơ liên hệ và nội dung catalogue được công bố.
