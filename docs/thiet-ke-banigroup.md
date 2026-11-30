# Thiết kế website Bani Group

Bản thiết kế để duyệt · 30/11/2026

**Luồng nghiệm thu ưu tiên.** Biên tập viên xuất bản sản phẩm → khách mở sản phẩm, chọn quy cách nếu có và gửi yêu cầu báo giá → nhân viên kinh doanh thấy đúng thông tin khách, tên sản phẩm, quy cách và đơn vị tại thời điểm gửi.

## 1. Khảo sát và phạm vi

### Hiện trạng workspace

Thư mục `E:\xampp\htdocs\banigroup` trống tại thời điểm khảo sát, kể cả tệp ẩn. Chưa có Laravel, Git, mã nguồn WordPress, tài liệu dự án hoặc tệp logo trong workspace. Khách đã cung cấp logo và mô tả lĩnh vực theo brief. Cần đưa tệp logo vào workspace để xác định bảng màu.

### Quan sát từ BIGA

- Trang chủ dẫn đến khu vực giới thiệu, lĩnh vực, sản phẩm, dự án và tin nổi bật. Trang lĩnh vực dẫn đến chi tiết từng mảng hoạt động. [Trang chủ BIGA](https://biga.com.vn/) · [Lĩnh vực kinh doanh BIGA](https://biga.com.vn/linh-vuc-kinh-doanh/)
- Danh mục sản phẩm có danh sách theo nhóm. Trang chi tiết có mô tả, thông tin sản phẩm, sản phẩm cùng loại và lời mời liên hệ tư vấn. [Danh mục sản phẩm BIGA](https://biga.com.vn/danh-muc-sp/sandwich-panel/) · [Chi tiết sản phẩm BIGA](https://biga.com.vn/san-pham/mai-panel-bong-thuy-tinh-panel-glasswool/)
- Trang dự án có bộ lọc hạng mục, khu vực và thời gian, cùng đường dẫn đến từng dự án. Trang liên hệ có biểu mẫu và thông tin doanh nghiệp. [Danh sách dự án BIGA](https://biga.com.vn/du-an/) · [Chi tiết dự án BIGA](https://biga.com.vn/project/nha-may-hanbo-tech-kcn-hoa-phu-bac-giang/) · [Liên hệ BIGA](https://biga.com.vn/lien-he/)

### Đã xác nhận

- Website doanh nghiệp tiếng Việt cho `banigroup.vn` dùng Laravel 13, Blade và MySQL. Theo brief, Nhân Hòa đã xác nhận gói NVMe STARTUP 5 triển khai được Laravel 13. Kiểm tra quyền SSH, cách chạy Artisan và thư mục gốc web trỏ vào `public/` ở giai đoạn triển khai.
- Bê tông khí chưng áp là lĩnh vực chủ đạo. Bất động sản, nội thất và mỹ thuật là ba lĩnh vực đã hoạt động và có kết quả. Dùng “Bê tông khí chưng áp” làm tên chung trong lúc chờ xác nhận tên dòng thứ hai trong cụm “ALC và AA”. Tên nhóm sản phẩm có thể sửa trong quản trị.
- Bani Group có nội dung, hình ảnh và thiết kế thương hiệu riêng. Lấy màu từ logo, dùng xanh đậm cho nền chủ đạo và vàng làm điểm nhấn, đặc biệt ở nút “Nhận báo giá”. Có thể dùng nền sáng để đọc bài và xem bảng thông số.
- Bản đầu tập trung vào catalogue và tiếp nhận báo giá. Giỏ hàng, thanh toán, tài khoản khách và tính giá tự động nằm ngoài phạm vi.

### Giả định thiết kế để duyệt

- Báo giá theo từng sản phẩm. Khách chọn một quy cách khi có lựa chọn công khai. Sản phẩm chưa có quy cách vẫn nhận báo giá. Trang Liên hệ dùng cùng hộp yêu cầu cho tư vấn chung.
- Catalogue dùng danh mục một cấp, mỗi sản phẩm thuộc một nhóm. Mỗi sản phẩm có thể có ảnh đại diện, một catalogue PDF và các quy cách cấu hình được. Dự án có thể thuộc nhiều lĩnh vực, có bộ ảnh và liên kết đến các sản phẩm Bani đã cung cấp. Bộ lọc dự án ưu tiên lĩnh vực.
- Biên tập viên được xuất bản trực tiếp. Nhân viên kinh doanh xem yêu cầu mới chưa có người phụ trách và yêu cầu được giao cho mình. Quản trị viên xem toàn bộ và giao người phụ trách.
- Người gửi nhận xác nhận trên website. Hộp thư nội bộ nhận thông báo sau khi dữ liệu đã lưu. Nhân viên có quyền có thể gửi lại khi thông báo lỗi. Bản đầu dùng SMTP với thời gian chờ ngắn và trạng thái gửi lưu trong MySQL, vận hành được trên shared hosting mà không cần tiến trình hàng đợi chạy thường trực.

### Nội dung khách bổ sung

Tệp logo, tên chính thức của nhóm và sản phẩm, quy cách và đơn vị, catalogue, ảnh được phép công bố, mô tả lĩnh vực, thông tin dự án và hạng mục Bani thực hiện, bài viết, địa chỉ, hotline và email. Chỉ công bố số liệu, thông số, tên dự án và chứng nhận khi có nội dung được khách xác nhận. Nếu cần dữ liệu minh họa, gắn nhãn “Dữ liệu minh họa” và chỉ dùng trong bản duyệt.

## 2. Luồng nghiệp vụ

### A. Khách hỏi giá sản phẩm

| Hạng mục | Thiết kế |
| --- | --- |
| Tác nhân và điểm bắt đầu | Khách truy cập từ Trang chủ hoặc vào thẳng chi tiết một sản phẩm công khai. |
| Thao tác | Trang chủ → danh mục bê tông khí chưng áp → chi tiết sản phẩm → chọn quy cách nếu có → “Nhận báo giá”. Biểu mẫu điền sẵn sản phẩm và quy cách vừa chọn. Khách nhập họ tên và ít nhất một kênh liên hệ hợp lệ (điện thoại hoặc email), có thể thêm mô tả nhu cầu. |
| Kiểm tra khi gửi | Máy chủ kiểm tra lại sản phẩm và nhóm đang công khai, quy cách đang hiển thị và thuộc sản phẩm. Khi sản phẩm còn quy cách công khai, bắt buộc chọn một. Khi sản phẩm chưa có quy cách công khai, cho gửi ở cấp sản phẩm. Biểu mẫu Liên hệ nhận yêu cầu tư vấn chung với cùng quy tắc về tên và kênh liên hệ. |
| Dữ liệu lưu | Loại yêu cầu, thông tin liên hệ, nội dung, thời điểm, tham chiếu sản phẩm và quy cách nếu có, bản chụp tên sản phẩm, nhãn và thông số quy cách, đơn vị áp dụng, khóa chống trùng, trạng thái xử lý và trạng thái email. |
| Thành công | Ghi yêu cầu ở trạng thái Mới. Sau khi giao dịch đã ghi thành công, hệ thống thử gửi email nội bộ và chuyển khách về màn hình xác nhận kèm mã yêu cầu. Xác nhận trên website dựa vào kết quả lưu. |
| Ngoại lệ | Giữ dữ liệu đã nhập và báo lỗi tại trường cần sửa. Nếu quy cách đã ẩn, yêu cầu khách kiểm tra lại các lựa chọn. Nếu sản phẩm đã ngừng hiển thị, cho chuyển chủ động sang Liên hệ tư vấn chung. Nếu lưu lỗi, báo chưa tiếp nhận và cho thử lại với cùng khóa. Nếu email lỗi, yêu cầu vẫn có trong quản trị và hiện trạng thái gửi để nhân viên xử lý. |

**Chống gửi trùng.** Mỗi lần mở biểu mẫu nhận một khóa ngẫu nhiên gắn với phiên. Máy chủ giữ nguyên khóa qua lỗi nhập hoặc lỗi ghi tạm thời. MySQL đặt khóa duy nhất trên `submission_token`. Lần gửi lại cùng khóa và cùng dữ liệu đã chuẩn hóa nhận cùng mã yêu cầu, kể cả khi sản phẩm đã đổi tên sau lần lưu đầu. Hai lượt gửi đồng thời chỉ tạo được một bản ghi và lượt thắng mới kích hoạt gửi mail. Nếu khóa đã dùng với dữ liệu khác, yêu cầu khách xác nhận lại trên biểu mẫu mới. Sau khi lưu, chuyển hướng sang GET để tải lại trang xác nhận không lặp thao tác POST. Kiểm tra CSRF và giới hạn tần suất gửi ở phía máy chủ.

**Thông báo nội bộ.** Tạo yêu cầu với email ở trạng thái Chờ gửi. Sau khi ghi thành công, một lượt gửi chuyển nguyên tử sang Đang gửi, rồi cập nhật Đã gửi nếu SMTP chấp nhận hoặc Gửi lỗi nếu thất bại. Quản trị có thể thử lại trạng thái Chờ gửi, Gửi lỗi hoặc Đang gửi đã quá thời gian chờ an toàn. Hai lượt thử lại đồng thời chỉ một lượt giữ quyền gửi. Nếu kết nối đứt sau khi SMTP có thể đã nhận thư, lần thử lại có thể tạo thêm email cho cùng mã yêu cầu. Email nội bộ chỉ chứa mã và đường dẫn quản trị. Trang chi tiết có phân quyền lưu thông tin khách.

### B. Khách tìm hiểu năng lực

| Hạng mục | Thiết kế |
| --- | --- |
| Tác nhân và điểm bắt đầu | Khách truy cập từ Trang chủ hoặc trang Lĩnh vực. |
| Thao tác | Mở lĩnh vực → xem danh sách dự án theo lĩnh vực → mở chi tiết → xem hạng mục Bani đảm nhận, ảnh và sản phẩm đã cung cấp nếu có → mở Liên hệ. |
| Dữ liệu lưu | Nội dung lĩnh vực, dự án, hạng mục Bani, quan hệ dự án–lĩnh vực, quan hệ dự án–sản phẩm và tệp ảnh do biên tập viên nhập. Nếu gửi liên hệ, lưu yêu cầu tư vấn chung theo luồng A. |
| Thành công | Khách xác định được vai trò của Bani trên dự án và có đường dẫn liên hệ. Một dự án có thể xuất hiện trong nhiều lĩnh vực. |
| Ngoại lệ | Nếu lĩnh vực chưa có dự án công khai, vẫn hiển thị nội dung lĩnh vực và nút “Liên hệ tư vấn”. Ẩn khu vực ảnh hoặc sản phẩm liên quan khi danh sách công khai tương ứng trống. Đường dẫn trực tiếp tới dự án đã ẩn trả về 404. |

### Sơ đồ khách truy cập

```mermaid
flowchart TD
    home["Trang chủ"] --> catalogue["Danh mục bê tông khí chưng áp"]
    catalogue --> product["Chi tiết sản phẩm"]
    product --> variant{"Có quy cách công khai?"}
    variant -->|Có| select["Chọn một quy cách"]
    select --> quote["Nhận báo giá"]
    variant -->|Chưa có| quote
    quote --> prefill["Điền sẵn sản phẩm và quy cách nếu có"]
    home --> area["Chi tiết lĩnh vực"]
    area --> projects{"Có dự án công khai?"}
    projects -->|Có| list["Danh sách dự án theo lĩnh vực"]
    list --> detail["Chi tiết dự án và hạng mục Bani"]
    detail --> contact["Liên hệ tư vấn chung"]
    projects -->|Chưa có| contact
    home --> contact
    contact --> form["Nhập họ tên và điện thoại hoặc email"]
    prefill --> form
    form --> validate{"Kiểm tra dữ liệu khi gửi"}
    validate -->|Cần sửa| form
    validate -->|Sản phẩm đã ẩn| unavailable["Báo sản phẩm đã ngừng hiển thị"]
    unavailable -->|Khách chọn tư vấn chung| contact
    validate -->|Hợp lệ| save["Lưu yêu cầu hoặc lấy lại mã đã lưu"]
    save -->|Lỗi lưu| retry["Báo chưa tiếp nhận và cho thử lại"]
    retry --> form
    save -->|Đã lưu ở lượt trước| confirmation["Xác nhận và hiện mã yêu cầu"]
    save -->|Bản ghi mới đã lưu| mail["Thử gửi thông báo nội bộ"]
    mail -->|Đã gửi hoặc gửi lỗi| confirmation
```

### C. Biên tập nội dung

| Hạng mục | Thiết kế |
| --- | --- |
| Tác nhân và điểm bắt đầu | Biên tập viên hoặc quản trị viên đăng nhập và mở mục Sản phẩm hoặc Dự án. |
| Thao tác | Tạo Nháp → thêm nội dung, ảnh và tài liệu theo loại nội dung → mở bản xem trước có xác thực → xuất bản → cập nhật hoặc ngừng hiển thị. |
| Dữ liệu lưu | Sản phẩm và nhóm, quy cách, tệp ảnh/PDF, hoặc dự án, lĩnh vực, sản phẩm liên quan và ảnh. Lưu trạng thái, đường dẫn và thời điểm xuất bản. |
| Thành công | Sau khi xuất bản hợp lệ, nội dung xuất hiện trong danh sách và có trang chi tiết công khai. Bản nháp và nội dung đã ẩn chỉ truy cập được trong quản trị theo quyền. |
| Ngoại lệ | Thiếu trường xuất bản thì báo rõ và giữ bản nháp. Tệp sai loại hoặc tải lỗi thì báo tại trường và giữ tệp cũ nếu đang thay thế. Nếu chưa có catalogue hoặc ảnh dự án thì ẩn nút tải hoặc thư viện ảnh tương ứng. Bản xem trước đánh dấu trạng thái và kiểm tra quyền cả khi mở tệp. |

| Nội dung | Tối thiểu để lưu nháp | Cần có khi xuất bản |
| --- | --- | --- |
| Sản phẩm | Tên, nhóm sản phẩm. Tự tạo slug duy nhất, có thể sửa trước lần xuất bản đầu. | Tên, slug duy nhất, nhóm đang hiển thị, mô tả ngắn và nội dung giới thiệu đã duyệt. Nếu công khai một quy cách, quy cách đó cần nhãn hợp lệ. Ảnh, catalogue, quy cách và đơn vị có thể bổ sung sau. |
| Dự án | Tên dự án. Tự tạo slug duy nhất. | Tên, slug duy nhất, mô tả ngắn, hạng mục Bani đảm nhận và ít nhất một lĩnh vực đang công khai. Có thể bổ sung sau ảnh, nội dung chi tiết, địa điểm hoặc sản phẩm liên quan. |
| Lĩnh vực, bài viết, trang nội dung | Tên hoặc tiêu đề và slug duy nhất. | Tiêu đề, slug và nội dung đã duyệt. Lĩnh vực và bài viết cần thêm mô tả ngắn để hiển thị trong danh sách. |

Trạng thái nội dung là Nháp → Đã xuất bản → Đã ẩn. Khi ẩn, nội dung rời danh sách và trang chi tiết công khai. Khi xuất bản lại, kiểm tra các điều kiện như khi xuất bản lần đầu. Bản đầu cập nhật nội dung đang công khai ngay khi lưu hợp lệ. Giữ slug ổn định sau lần xuất bản đầu để đổi tên tiêu đề hoặc nhóm mà đường dẫn vẫn dùng được.

### D. Nhân viên xử lý yêu cầu

| Hạng mục | Thiết kế |
| --- | --- |
| Tác nhân và điểm bắt đầu | Nhân viên kinh doanh hoặc quản trị viên đăng nhập và mở danh sách yêu cầu Mới. |
| Thao tác | Mở yêu cầu và xem thông tin khách, bản chụp sản phẩm/quy cách hoặc nhãn “Tư vấn chung”. Nhân viên kinh doanh tự nhận yêu cầu chưa có người phụ trách, hoặc quản trị viên giao cho nhân viên đang hoạt động. Người xử lý thêm ghi chú và đánh dấu Hoàn tất khi xong. |
| Dữ liệu lưu | Người phụ trách, trạng thái, thời gian cập nhật, lịch sử nhận/giao, chuyển trạng thái và ghi chú có người thực hiện. Tham chiếu hiện tại đến sản phẩm chỉ dùng để mở lại hồ sơ nếu còn tồn tại. |
| Thành công | Nhận hoặc giao yêu cầu chuyển Mới thành Đang xử lý trong cùng giao dịch với lịch sử. Khi xử lý xong, cập nhật thành Hoàn tất. Danh sách hiển thị đúng trạng thái và người phụ trách, kể cả đối với yêu cầu tư vấn chung. |
| Ngoại lệ | Nếu hai người nhận cùng lúc, chỉ lượt đầu thành công. Lượt sau nhận thông báo và tải lại danh sách. Quản trị có thể chuyển giao yêu cầu đang xử lý hoặc mở lại yêu cầu hoàn tất với người phụ trách đang hoạt động. Khi sản phẩm đổi tên, ẩn hoặc xóa, yêu cầu cũ tiếp tục hiển thị bản chụp ban đầu. Khi email lỗi, người có quyền gửi lại ngay từ chi tiết yêu cầu. |

### Sơ đồ quản trị

```mermaid
flowchart TD
    login["Đăng nhập quản trị"] --> permission{"Xác thực và kiểm tra quyền"}
    permission -->|Không hợp lệ| denied["Thông báo lỗi hoặc từ chối truy cập"]
    permission -->|Biên tập hoặc quản trị| draft["Tạo nháp sản phẩm hoặc dự án"]
    draft --> edit["Bổ sung nội dung, ảnh và tài liệu"]
    edit --> preview["Xem trước trong quản trị"]
    preview --> check{"Đủ điều kiện xuất bản?"}
    check -->|Chưa đủ| edit
    check -->|Đủ| publish["Xuất bản"]
    publish --> update["Cập nhật hoặc ngừng hiển thị"]
    permission -->|Kinh doanh hoặc quản trị| inbox["Mở danh sách yêu cầu mới"]
    inbox --> view["Xem yêu cầu và thông tin đã lưu"]
    view --> assign["Tự nhận hoặc quản trị giao việc"]
    assign -->|Đã có người nhận| inbox
    assign -->|Thành công| progress["Đang xử lý"]
    progress --> note["Ghi chú quá trình liên hệ"]
    note --> complete["Hoàn tất"]
    complete -->|Quản trị mở lại| progress
    view -->|Được phép và cần gửi lại| resend["Thử gửi lại email nội bộ"]
```

## 3. Sitemap và màn hình

```text
/                                 Trang chủ
├── /gioi-thieu                   Giới thiệu
├── /linh-vuc                     Danh sách lĩnh vực
│   └── /linh-vuc/{slug}          Chi tiết lĩnh vực
├── /san-pham                     Catalogue
│   ├── /san-pham/nhom/{slug}     Danh mục theo nhóm
│   └── /san-pham/{slug}          Chi tiết sản phẩm
├── /du-an                        Danh sách dự án, hỗ trợ ?linh_vuc={slug}
│   └── /du-an/{slug}             Chi tiết dự án
├── /tin-tuc                      Danh sách bài viết
│   └── /tin-tuc/{slug}           Chi tiết bài viết
├── /lien-he                      Liên hệ và tư vấn chung
├── /bao-gia                      Biểu mẫu báo giá theo sản phẩm, tiếp nhận quy cách đã chọn
└── /quan-tri                     Tổng quan theo vai trò
    ├── /quan-tri/dang-nhap       Đăng nhập nội bộ
    ├── /quan-tri/yeu-cau         Danh sách → chi tiết, giao việc, lịch sử, email
    ├── /quan-tri/san-pham        Danh sách → nháp, quy cách, tệp, xem trước
    ├── /quan-tri/nhom-san-pham   Nhóm sản phẩm
    ├── /quan-tri/linh-vuc        Biên tập lĩnh vực
    ├── /quan-tri/du-an           Danh sách → nháp, ảnh, quan hệ, xem trước
    ├── /quan-tri/tin-tuc         Biên tập bài viết
    ├── /quan-tri/trang-noi-dung  Biên tập Giới thiệu
    ├── /quan-tri/cau-hinh        Thương hiệu và thông tin liên hệ công khai
    └── /quan-tri/nguoi-dung      Tài khoản nội bộ
```

| Màn hình | Mục tiêu | Nội dung chính | Hành động chính | Khi thiếu dữ liệu |
| --- | --- | --- | --- | --- |
| Trang chủ | Đưa khách đến catalogue hoặc tìm hiểu năng lực. | Thông điệp bê tông khí chưng áp, nhóm sản phẩm, giới thiệu, lĩnh vực, dự án, tin và liên hệ. | Xem sản phẩm, nhận báo giá hoặc liên hệ tư vấn. | Ẩn khối danh sách trống. Khi chưa có sản phẩm, ưu tiên nút “Liên hệ tư vấn”. Dùng tên thương hiệu dạng chữ khi chưa có tệp logo. |
| Giới thiệu | Giúp khách hiểu Bani Group. | Giới thiệu doanh nghiệp và các lĩnh vực đã xác nhận. | Xem lĩnh vực hoặc liên hệ. | Dùng giới thiệu ngắn đã duyệt trên Trang chủ. Chờ xuất bản nội dung đầy đủ để đưa trang Giới thiệu vào menu. |
| Lĩnh vực | Làm rõ phạm vi hoạt động và dẫn đến dự án. | Danh sách và chi tiết từng lĩnh vực, dự án theo lĩnh vực. Lĩnh vực chủ đạo dẫn đến catalogue. | Xem dự án, xem catalogue hoặc liên hệ tư vấn. | Danh sách chưa có nội dung công khai hiện lời mời tư vấn. Chi tiết lĩnh vực vẫn đọc được khi chưa có dự án. |
| Sản phẩm | Tra cứu danh mục và gửi báo giá. | Nhóm, sản phẩm, mô tả, ảnh, quy cách, bảng thông số và catalogue PDF nếu có. | Chọn quy cách, tải tài liệu hoặc nhận báo giá. | Danh sách trống dẫn sang Liên hệ. Chi tiết ẩn ảnh, bảng hoặc nút tải tương ứng khi thiếu. Báo giá dùng cấp sản phẩm nếu chưa có quy cách. |
| Dự án | Thể hiện kinh nghiệm và phần việc của Bani. | Danh sách, lọc lĩnh vực, mô tả, hạng mục, thư viện ảnh và sản phẩm đã cung cấp. | Mở dự án và liên hệ tư vấn. | Danh sách không có kết quả có thể bỏ lọc hoặc liên hệ. Ẩn thư viện ảnh và khối sản phẩm khi thiếu dữ liệu. |
| Tin tức | Đọc tin và bài tư vấn đã được duyệt. | Danh sách theo ngày xuất bản và nội dung bài viết. | Đọc bài, xem thêm bài. | Danh sách trống có thông báo ngắn. Ẩn khối tin trên Trang chủ khi chưa có bài. |
| Liên hệ/Báo giá | Tiếp nhận nhu cầu và xác nhận đã lưu. | Thông tin liên hệ công khai nếu có, biểu mẫu, mục sản phẩm/quy cách trên trang báo giá và mã xác nhận. | Gửi yêu cầu. | Ẩn địa chỉ, hotline, email chưa được cung cấp. Form Liên hệ vẫn hoạt động. Nếu ngữ cảnh báo giá hết hiệu lực, hướng khách chọn lại hoặc tư vấn chung. |
| Quản trị | Biên tập nội dung, xử lý yêu cầu và cấu hình site. | Danh sách, biểu mẫu, bản xem trước, phân công, ghi chú và trạng thái thông báo. | Tạo nháp, xuất bản, nhận/giao yêu cầu hoặc ghi nhận hoàn tất tùy vai trò. | Danh sách nội dung trống có nút tạo theo quyền. Hộp yêu cầu hiện “Chưa có yêu cầu” hoặc “Không có kết quả” nếu đang lọc. |

### Thứ tự khối Trang chủ

| Vị trí | Desktop | Điện thoại |
| --- | --- | --- |
| 1 | Logo, menu ngang và nút “Nhận báo giá” dẫn đến catalogue. | Logo, nút mở menu, nút báo giá trong vùng mở đầu. |
| 2 | Khối mở đầu giới thiệu bê tông khí chưng áp, kèm nút xem sản phẩm và ảnh thương hiệu đã duyệt nếu có. | Tiêu đề, mô tả ngắn và nút hành động trước ảnh, xếp một cột. |
| 3 | Nhóm và sản phẩm nổi bật dạng lưới. | Nhóm và sản phẩm dạng thẻ một cột, mở catalogue sớm. |
| 4–5 | Giới thiệu ngắn → lĩnh vực hoạt động. | Lĩnh vực hoạt động → giới thiệu ngắn. |
| 6–7 | Dự án tiêu biểu → tin mới. | Dự án tiêu biểu → tin mới, xếp dọc. |
| 8 | Lời mời liên hệ → chân trang. | Nút liên hệ → chân trang rút gọn. |

## 4. Mô hình dữ liệu

**Luồng báo giá đầu tiên.** `users`, `product_categories`, `products`, `product_variants`, `inquiries`, `inquiry_events` và `media_files`. Tệp phục vụ ảnh và PDF của catalogue. Lịch sử yêu cầu phục vụ phân công và theo dõi xử lý.

**Bổ sung toàn website.** `business_areas`, `projects`, `project_business_areas`, `project_products`, `project_images`, `posts`, `pages` và `site_settings`. Các bảng ghép hỗ trợ danh sách dự án theo lĩnh vực, hồ sơ sản phẩm đã cung cấp và thư viện ảnh.

### ERD

```mermaid
erDiagram
    PRODUCT_CATEGORIES ||..o{ PRODUCTS : groups
    PRODUCTS ||..o{ PRODUCT_VARIANTS : offers
    MEDIA_FILES o|..o{ PRODUCTS : product_cover
    MEDIA_FILES o|..o{ PRODUCTS : catalogue
    PRODUCTS o|..o{ INQUIRIES : product_reference
    PRODUCT_VARIANTS o|..o{ INQUIRIES : variant_reference
    USERS o|..o{ INQUIRIES : assignee
    INQUIRIES ||..o{ INQUIRY_EVENTS : records
    USERS o|..o{ INQUIRY_EVENTS : actor
    USERS o|..o{ INQUIRY_EVENTS : previous_assignee
    USERS o|..o{ INQUIRY_EVENTS : new_assignee
    BUSINESS_AREAS ||--o{ PROJECT_BUSINESS_AREAS : classifies
    PROJECTS ||--o{ PROJECT_BUSINESS_AREAS : has_areas
    PRODUCTS ||--o{ PROJECT_PRODUCTS : supplied_product
    PROJECTS ||--o{ PROJECT_PRODUCTS : has_products
    PROJECTS ||--o{ PROJECT_IMAGES : has_gallery
    MEDIA_FILES ||--o{ PROJECT_IMAGES : image_file
    MEDIA_FILES o|..o{ POSTS : post_cover
    MEDIA_FILES o|..o| SITE_SETTINGS : logo
    PAGES {
        bigint id PK
        varchar slug UK
        varchar status
    }
    INQUIRIES {
        bigint id PK
        bigint product_id FK
        bigint product_variant_id FK
        bigint assignee_id FK
        char submission_token UK
        varchar type
        varchar status
        varchar product_name_snapshot
        varchar variant_label_snapshot
        json variant_specs_snapshot
        varchar unit_snapshot
    }
    SITE_SETTINGS {
        tinyint id PK
        bigint logo_file_id FK
    }
```

### Quy ước từ điển

- MySQL InnoDB, mã hóa `utf8mb4`. `ID` là `BIGINT UNSIGNED`. Các cột `id` dùng khóa chính tự tăng, riêng bảng cấu hình và bảng ghép áp dụng khóa mô tả bên dưới. `?` nghĩa là cho phép `NULL`. Các trường còn lại bắt buộc. `FK` là khóa ngoại, `UQ` là ràng buộc duy nhất.
- Bảng có `T` dùng hai cột `created_at` và `updated_at` kiểu `DATETIME`. Mốc thời gian lưu theo UTC, hiển thị theo giờ Việt Nam. Trạng thái dùng `VARCHAR(16)` và giới hạn theo tập giá trị mô tả. Các bảng xuất bản có `status` gồm `draft/published/hidden`, mặc định `draft`. Cột `published_at DATETIME?` ghi lần xuất bản đầu. Giá trị `published` mới đủ điều kiện công khai, còn phụ thuộc nhóm hoặc lĩnh vực liên quan.
- Hệ thống dùng ẩn nội dung hoặc khóa tài khoản trong vận hành thông thường. Cột FK nullable hỗ trợ `SET NULL` như nêu trong bảng khi phải xóa bản ghi liên quan. Nhật ký và bản chụp yêu cầu phục vụ hồ sơ nội bộ.

### Bảng cho luồng báo giá đầu tiên

| Bảng | Trường chính và kiểu dữ liệu | Khóa, chỉ mục và xử lý khi ẩn/xóa |
| --- | --- | --- |
| `users` | `id`, `name VARCHAR(120)`, `email VARCHAR(254)`, `password VARCHAR(255)` (bản băm), `role VARCHAR(16)` gồm `admin/editor/sales`, `is_active BOOLEAN`, `T`. | UQ `email` cho đăng nhập. Khóa tài khoản chặn đăng nhập và truy cập quản trị tiếp theo. Chuyển giao yêu cầu đang xử lý trước khi khóa hoặc đổi vai trò người phụ trách. Yêu cầu đã hoàn tất giữ thông tin phân công khi tài khoản bị khóa. |
| `product_categories` | `id`, `name VARCHAR(150)`, `slug VARCHAR(160)`, `description TEXT?`, `is_active BOOLEAN`, `sort_order INT UNSIGNED`, `T`. | UQ `slug` để mở trang nhóm. Ẩn nhóm thì ẩn nhóm và sản phẩm khỏi catalogue, đường dẫn trực tiếp và biểu mẫu báo giá. Khi hiện lại, sản phẩm đang ở trạng thái xuất bản trở lại catalogue. Cấm xóa nhóm khi còn sản phẩm tham chiếu. |
| `products` | `id`, `category_id ID`, `name VARCHAR(180)`, `slug VARCHAR(190)`, `summary TEXT?`, `body MEDIUMTEXT?`, `unit VARCHAR(40)?`, `cover_file_id ID?`, `catalogue_file_id ID?`, `status`, `published_at?`, `T`. | UQ `slug` cho trang chi tiết. FK nhóm `RESTRICT`. Hai FK đến `media_files` dùng `RESTRICT`, gỡ liên kết trước khi xóa tệp. Chỉ mục `(category_id, status, published_at, id)` cho danh mục theo nhóm và `(status, published_at, id)` cho danh sách sản phẩm công khai theo ngày. Xóa sản phẩm làm mất các quy cách và liên kết dự án tương ứng, yêu cầu cũ giữ bản chụp. |
| `product_variants` | `id`, `product_id ID`, `label VARCHAR(160)`, `code VARCHAR(64)?`, `specs JSON?`, `unit VARCHAR(40)?`, `is_active BOOLEAN`, `sort_order INT UNSIGNED`, `T`. | FK sản phẩm `CASCADE`. UQ `(product_id, label)` để lựa chọn có nhãn phân biệt trong cùng sản phẩm. Chỉ mục `(product_id, is_active, sort_order, id)` cho bảng quy cách. `specs` lưu danh sách có thứ tự các mục tên, giá trị và đơn vị thông số đã duyệt. Quy cách chỉ xuất hiện trong lựa chọn mới khi đang hiển thị và sản phẩm công khai. Xóa quy cách đặt FK trên yêu cầu về `NULL`. |
| `inquiries` | `id`, `type VARCHAR(16)` (`quote/general`), `name VARCHAR(120)`, `phone VARCHAR(32)?`, `email VARCHAR(254)?`, `message TEXT?`, `product_id ID?`, `product_variant_id ID?`, `assignee_id ID?`, `product_name_snapshot VARCHAR(180)?`, `variant_label_snapshot VARCHAR(160)?`, `variant_specs_snapshot JSON?`, `unit_snapshot VARCHAR(40)?`, `status` (`new/in_progress/completed`), `submission_token CHAR(36)`, `submission_hash CHAR(64)`, `notification_status VARCHAR(16)` (`pending/sending/sent/failed`), `notification_attempts INT UNSIGNED`, `notification_started_at DATETIME?`, `notification_sent_at DATETIME?`, `notification_last_error VARCHAR(255)?`, `T`. | Ba FK sản phẩm, quy cách và người phụ trách dùng `SET NULL`. UQ `submission_token` chống gửi trùng. Chỉ mục `(status, created_at, id)` cho hộp yêu cầu theo trạng thái và `(assignee_id, status, created_at, id)` cho yêu cầu của tôi và danh sách chưa được giao. Chuẩn hóa giá trị trống về `NULL`, tối thiểu một kênh liên hệ. Tên sản phẩm trong bản chụp bắt buộc đối với báo giá. Tư vấn chung để trống các trường sản phẩm/quy cách và bản chụp. Lỗi mail lưu mô tả đã loại chi tiết nhạy cảm. |
| `inquiry_events` | `id`, `inquiry_id ID`, `actor_id ID?`, `kind VARCHAR(16)` (`note/assignment/status`), `note TEXT?`, `from_assignee_id ID?`, `to_assignee_id ID?`, `from_status VARCHAR(16)?`, `to_status VARCHAR(16)?`, `created_at DATETIME`. | FK yêu cầu `CASCADE` khi xóa hồ sơ. Các FK người dùng `SET NULL` khi xóa tài khoản. Chỉ mục `(inquiry_id, created_at, id)` cho lịch sử từng yêu cầu. Ghi lịch sử và cập nhật trạng thái/phân công trong cùng giao dịch. |
| `media_files` | `id`, `storage_path VARCHAR(255)`, `original_name VARCHAR(255)`, `mime_type VARCHAR(100)`, `size_bytes BIGINT UNSIGNED`, `alt_text VARCHAR(255)?`, `T`. | UQ `storage_path`. Tệp ảnh/PDF nằm trên ổ lưu trữ ứng dụng, MySQL giữ đường dẫn và mô tả. Kiểm tra loại và dung lượng khi tải lên. Phục vụ theo đường dẫn ứng dụng có kiểm tra nội dung đang công khai hoặc quyền xem trước. Gỡ liên kết và kiểm tra tệp đã hết tham chiếu trước khi xóa. |

**Nguồn dữ liệu hiển thị trong yêu cầu.** Trong giao dịch tiếp nhận, máy chủ đọc dữ liệu catalogue hợp lệ và sao chép sang các cột `*_snapshot`. Nếu có quy cách, sao chép nhãn và thông số, lấy đơn vị của quy cách hoặc đơn vị sản phẩm khi quy cách để trống. Với báo giá cấp sản phẩm, hai cột bản chụp quy cách để trống. Khi chưa có đơn vị đã duyệt, để trống đơn vị. Màn hình xử lý luôn dùng bản chụp. Mã yêu cầu trên màn hình xác nhận có thể tạo từ `id` và không dùng làm đường dẫn công khai có thể mở lại hồ sơ.

### Bảng bổ sung cho toàn website

| Bảng | Trường chính và kiểu dữ liệu | Khóa, chỉ mục và xử lý khi ẩn/xóa |
| --- | --- | --- |
| `business_areas` | `id`, `name VARCHAR(150)`, `slug VARCHAR(160)`, `summary TEXT?`, `body MEDIUMTEXT?`, `sort_order INT UNSIGNED`, `status`, `published_at?`, `T`. | UQ `slug` cho trang lĩnh vực và bộ lọc dự án. Ẩn lĩnh vực thì bỏ khỏi menu và bộ lọc, giữ liên kết quản trị. Xóa lĩnh vực gỡ các liên kết dự án. |
| `projects` | `id`, `title VARCHAR(180)`, `slug VARCHAR(190)`, `summary TEXT?`, `bani_scope TEXT?`, `body MEDIUMTEXT?`, `location VARCHAR(160)?`, `status`, `published_at?`, `T`. | UQ `slug`. Chỉ mục `(status, published_at, id)` cho danh sách dự án. Công khai khi trạng thái đã xuất bản và còn ít nhất một lĩnh vực công khai. Ẩn dự án thì bỏ khỏi mọi danh sách công khai. Xóa dự án xóa các liên kết lĩnh vực, sản phẩm và ảnh. |
| `project_business_areas` | `project_id ID`, `business_area_id ID`. | PK ghép `(project_id, business_area_id)`. Cả hai FK `CASCADE`. Chỉ mục ngược `(business_area_id, project_id)` để lọc dự án theo lĩnh vực. Ẩn lĩnh vực hoặc dự án giữ quan hệ trong quản trị. |
| `project_products` | `project_id ID`, `product_id ID`. | PK ghép `(project_id, product_id)`. Cả hai FK `CASCADE`. Sản phẩm ẩn hoặc thuộc nhóm ẩn không hiện trong phần sản phẩm liên quan. Khóa ghép hỗ trợ truy vấn sản phẩm của từng dự án. |
| `project_images` | `project_id ID`, `media_file_id ID`, `sort_order INT UNSIGNED`, `caption VARCHAR(255)?`. | PK ghép `(project_id, media_file_id)`. FK dự án `CASCADE`, FK tệp `RESTRICT`. Ảnh đầu theo thứ tự hiển thị có thể dùng làm ảnh đại diện. Ẩn dự án thì đường dẫn ảnh qua trang dự án ngừng phục vụ công khai. |
| `posts` | `id`, `title VARCHAR(180)`, `slug VARCHAR(190)`, `summary TEXT?`, `body MEDIUMTEXT?`, `cover_file_id ID?`, `status`, `published_at?`, `T`. | UQ `slug`. Chỉ mục `(status, published_at, id)` cho trang Tin tức và tin mới. FK tệp ảnh `RESTRICT`. Ẩn bài thì rời danh sách, tệp có thể tiếp tục được dùng bởi nội dung khác nếu còn liên kết. |
| `pages` | `id`, `slug VARCHAR(160)`, `title VARCHAR(180)`, `body MEDIUMTEXT?`, `status`, `published_at?`, `T`. | UQ `slug`. Dùng cho trang nội dung Giới thiệu, định tuyến tới bản công khai. Ẩn hoặc xóa thì gỡ khỏi menu và trang chi tiết trả 404. |
| `site_settings` | `id TINYINT UNSIGNED` cố định `1`, `brand_name VARCHAR(150)`, `logo_file_id ID?`, `public_phone VARCHAR(32)?`, `public_email VARCHAR(254)?`, `address TEXT?`, `T`. | PK `id` và ràng buộc chỉ có `id = 1`. FK logo `RESTRICT`. Thay hoặc gỡ logo bằng cách cập nhật FK. Khi thiếu logo hiển thị tên thương hiệu, khi thiếu giá trị liên hệ ẩn mục tương ứng. SMTP và hộp thư nhận thông báo nằm trong cấu hình môi trường. |

Các chỉ mục cho khóa ngoại dùng chỉ mục có sẵn khi cột đầu phù hợp. Các chỉ mục liệt kê thêm phục vụ tra cứu theo URL, danh sách công khai, lọc/phân trang yêu cầu hoặc đọc lịch sử. Nháp và nội dung ẩn phải được lọc thống nhất ở danh sách, trang chi tiết, tệp, bộ lọc, liên kết liên quan và dữ liệu điền sẵn cho form.

## 5. Ma trận phân quyền

| Tác vụ | Quản trị viên | Biên tập viên | Nhân viên kinh doanh |
| --- | --- | --- | --- |
| Đăng nhập và mở trang quản trị | Có | Có | Có |
| Tạo, sửa, xem trước, xuất bản và ẩn sản phẩm, quy cách, dự án, lĩnh vực, bài viết và trang nội dung | Có | Có | — |
| Tạo, đổi tên, sắp xếp và ẩn nhóm sản phẩm | Có | Chọn nhóm khi biên tập sản phẩm | — |
| Giao diện cấu hình thương hiệu và thông tin liên hệ | Sửa | — | — |
| Tạo, khóa tài khoản và gán vai trò | Có | — | — |
| Xem yêu cầu và thông tin khách | Tất cả | — | Yêu cầu Mới chưa có người phụ trách và yêu cầu của mình |
| Tự nhận yêu cầu | — | — | Nhận yêu cầu Mới chưa có người phụ trách |
| Giao hoặc đổi người phụ trách | Có | — | — |
| Ghi chú và chuyển Đang xử lý → Hoàn tất | Có | — | Yêu cầu của mình |
| Mở lại yêu cầu Hoàn tất | Có | — | — |
| Gửi lại email nội bộ cần xử lý | Mọi yêu cầu | — | Yêu cầu của mình |

Áp dụng xác thực phiên, kiểm tra tài khoản hoạt động và quyền ở máy chủ, kể cả khi truy cập trực tiếp URL chi tiết, bản xem trước, tệp hoặc thao tác gửi lại thông báo. Lọc phạm vi xem ở cả danh sách lẫn từng yêu cầu. [Laravel 13 · Authorization](https://laravel.com/framework/docs/13.x/authorization)

## 6. Giai đoạn triển khai và nghiệm thu

| Giai đoạn | Kết quả mở lên kiểm tra | Tiêu chí đạt |
| --- | --- | --- |
| 1. Khởi tạo Laravel, cấu hình môi trường, xác thực và quyền | Trang chạy trên môi trường phát triển, màn hình đăng nhập và tổng quan quản trị cho ba vai trò. | Kết nối MySQL và đăng nhập/đăng xuất được. Tài khoản khóa bị chặn. Kiểm tra quyền qua cả menu và URL trực tiếp, bao gồm việc biên tập viên bị từ chối khi mở danh sách yêu cầu. |
| 2. Hoàn thành sản phẩm → báo giá → quản trị xử lý | Catalogue, trang chi tiết, Liên hệ/Báo giá, quản trị sản phẩm và hộp yêu cầu có chức năng phân công, ghi chú, chuyển trạng thái và gửi lại email. | Vượt qua kịch bản nghiệm thu ưu tiên và các ca ngoại lệ bên dưới. Quản trị viên sửa tên nhóm được. Bản nháp, nội dung đã ẩn và tài liệu của chúng chỉ mở được theo quyền xem trước. |
| 3. Bổ sung nội dung toàn website | Các trang Lĩnh vực, Dự án, Tin tức, Giới thiệu và cấu hình thương hiệu. | Một dự án xuất hiện trong hai lĩnh vực, thể hiện hạng mục Bani và liên kết đúng sản phẩm được cung cấp. Khi chưa có dự án, trang lĩnh vực vẫn đọc được và có nút tư vấn. Dự án thiếu ảnh ẩn thư viện. Bài viết và Giới thiệu chỉ công khai sau khi xuất bản. Gỡ thông tin liên hệ hoặc logo phản ánh đúng trên giao diện. |
| 4. Hoàn thiện responsive, kiểm thử và triển khai thử | Phiên bản responsive và URL thử trên hosting sau khi có quyền truy cập. | Kiểm tra trên desktop và điện thoại, gồm menu, bảng thông số, form, lỗi nhập liệu và khu vực quản trị. Chạy nghiệm thu với dữ liệu minh họa có nhãn. Xác minh quyền SSH hoặc phương thức thao tác được cấp, cách chạy Artisan, thư mục gốc web trỏ `public/`, kết nối MySQL, HTTPS, tải ảnh/PDF và email đến hộp thư thử. Chạy lại luồng ưu tiên từ URL thử. |

### Kịch bản nghiệm thu ưu tiên ở giai đoạn 2

1. Quản trị viên tạo một nhóm. Biên tập viên lưu nháp sản phẩm, thêm hai quy cách với nhãn phân biệt, xem trước và xuất bản. Khách chưa mở được bản nháp và mở được chi tiết sau khi xuất bản.
2. Khách mở sản phẩm từ danh mục, chọn một quy cách, bấm “Nhận báo giá” và kiểm tra form đã điền đúng sản phẩm, quy cách. Gửi bằng họ tên và chỉ một kênh liên hệ. Nhận xác nhận có mã yêu cầu.
3. Nhân viên kinh doanh mở danh sách Mới, đối chiếu tên và kênh liên hệ của khách, tên sản phẩm, quy cách và đơn vị. Tự nhận, ghi chú rồi chuyển Hoàn tất. Kiểm tra lịch sử. Một nhân viên khác truy cập trực tiếp yêu cầu đã giao phải bị từ chối.
4. Sửa tên sản phẩm, nhãn quy cách, đơn vị, sau đó ẩn sản phẩm. Kiểm tra yêu cầu cũ giữ nguyên bản chụp và URL sản phẩm không còn công khai.
5. Gửi lần lượt với sản phẩm chưa có quy cách, quy cách thuộc sản phẩm khác, tư vấn chung, thiếu cả hai kênh liên hệ và hai lần gửi đồng thời cùng khóa. Kết quả lần lượt là lưu báo giá cấp sản phẩm, báo lỗi quy cách, lưu tư vấn chung, báo thiếu kênh liên hệ và chỉ có một bản ghi cho lượt gửi trùng.
6. Mô phỏng lỗi SMTP. Khách vẫn nhận mã xác nhận, nhân viên vẫn thấy yêu cầu với trạng thái email lỗi, và gửi lại được sau khi khôi phục SMTP. Mô phỏng lỗi ghi MySQL để kiểm tra form báo chưa tiếp nhận và cho gửi lại. Thử hai người tự nhận cùng một yêu cầu để xác nhận chỉ một người được phân công.

## 7. Câu hỏi còn mở

| Cần xác nhận | Thời điểm | Phương án đang dùng trong thiết kế |
| --- | --- | --- |
| Biên tập viên có quyền xuất bản trực tiếp không? Nhân viên kinh doanh có được xem và tự nhận yêu cầu chưa giao không, hay chỉ nhận yêu cầu do quản trị giao? | Ảnh hưởng phát triển · trước khi chốt phân quyền giai đoạn 1–2. | Biên tập viên xuất bản trực tiếp, kinh doanh tự nhận yêu cầu chưa giao hoặc nhận việc từ quản trị viên. |
| Mỗi yêu cầu báo giá dùng một sản phẩm và một quy cách nếu có có phù hợp quy trình bán hàng không? | Ảnh hưởng phát triển · trước khi chốt form và mô hình ở giai đoạn 2. | Một yêu cầu gắn một sản phẩm. Tư vấn chung tiếp nhận nhu cầu còn lại qua trường nội dung. |
| Hộp thư nào nhận thông báo, ai quản lý cấu hình SMTP và cần giữ hồ sơ liên hệ trong bao lâu? | Ảnh hưởng vận hành · dùng hộp thử giai đoạn 2, xác nhận người nhận và chính sách lưu trước khi mở site thật. | Lưu yêu cầu trong MySQL, thông báo nội bộ có thể gửi lại, thời hạn lưu chờ khách xác nhận. |
| Tài khoản hosting thực tế cấp quyền SSH và chạy Artisan theo cách nào, cấu hình thư mục `public/` ở đâu? | Ảnh hưởng triển khai · kiểm tra trên tài khoản thật giai đoạn 4. | Triển khai thử sau khi xác minh quyền và cấu hình, theo gói hosting đã chốt. |
| Tên chính thức của dòng “AA”, danh mục, quy cách, đơn vị và tài liệu nào được phép công khai? | Nhập nội dung · xác nhận trước khi xuất bản dữ liệu tương ứng. | Dùng tên chung “Bê tông khí chưng áp”. Các nhóm được quản trị viên đổi tên. |
| Có thể cung cấp tệp logo gốc, mô tả giới thiệu và lĩnh vực, địa chỉ, hotline, email công khai, bài viết, ảnh và hồ sơ dự án kèm hạng mục Bani đảm nhận không? | Logo cần trước khi chốt màu giao diện. Các nội dung còn lại có thể bổ sung khi nhập liệu. | Hoàn tất thiết kế luồng với trạng thái thiếu nội dung. Khi xuất bản, chỉ hiện thông tin được khách duyệt. |
