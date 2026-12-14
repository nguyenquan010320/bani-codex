# Bàn giao cho Codex — 14/12/2026

Claude tiếp nhận phần nâng cấp mà Codex đang làm dở: đưa staging và production lên e13cb78. Sau đó Claude sửa thêm các lỗi phát sinh khi dán bài từ Google Docs. Tài liệu này ghi lại trạng thái để Codex làm tiếp.

## 1. Trạng thái hiện tại

| Hạng mục | Trạng thái |
|---|---|
| staging.banigroup.vn | Đang chạy `dac7c38`, 20 migration |
| banigroup.vn | Đang chạy `dac7c38`, 20 migration |
| Nhánh | `claude/upgrade-production-e13cb78-012b3f`, đã đẩy lên origin |
| PR | [#2](https://github.com/nguyenquan010320/bani-codex/pull/2) vào `main`: đang mở, gộp được ngay, chưa merge |
| Cron tạm trên cPanel | Đã gỡ hết |
| Test | 97 PHPUnit đạt, 1 bỏ qua. Chưa chạy Playwright |

Cả hai site đã chạy đúng mã của PR #2. Merge PR chỉ đưa `main` theo kịp production, không triển khai thêm gì.

Thư mục `E:\xampp\htdocs\bani-codex` của Codex đang ở `a169473`. Commit này đã nằm trong nhánh trên. Hãy merge PR #2, rồi cập nhật nhánh của Codex từ `main` trước khi làm tiếp.

## 2. Các commit Claude thêm sau e13cb78

1. **`167bff6` Nhận ảnh có đuôi tên tệp không khớp định dạng.** Ảnh WebP lưu với tên `.jpg` hoặc `.png` từng bị báo "Không đọc được ảnh". Trình soạn giờ nhận dạng ảnh theo nội dung tệp rồi đổi đuôi cho khớp. Thay đổi nằm ở `resources/js/clipboard-images.js` (`readableImage`), `editor-images.js` và `article-editor.js`.
2. **`fe26bd5` Thông báo tiếng Việt khi ảnh vượt giới hạn máy chủ.** Site đặt `APP_LOCALE=vi` nhưng chưa có thư mục `lang/`, nên lỗi hiện mã thô `validation.uploaded`. Đã thêm `lang/vi/validation.php`. Thông báo đọc giới hạn thật của máy chủ qua `UploadedFile::getMaxFilesize()`. `partials/staff-feedback.blade.php` gộp các lỗi trùng nhau thành một dòng.
3. **`65a4c2d` Dịch mọi luật kiểm tra dữ liệu.** Đã dịch các luật mà ứng dụng dùng (`required`, `max.*`, `mimes`…). Có thêm thông báo riêng cho `article_images`, `cover`, `images.*` và `project_cover`, cùng tên trường tiếng Việt.
4. **`dac7c38` Cho lưu 20 ảnh mới mỗi lần.** Trước đây giới hạn là 8. Có hằng số chung `ArticleMedia::MAX_NEW_IMAGES = 20`, phía JS dùng `maxNewImages` trong `clipboard-images.js`, và dòng hướng dẫn trong `article-editor.blade.php` cũng đọc theo hằng số này. Riêng gallery `images` của Dự án vẫn tối đa 8. Ngoài ra, `ArticleMedia::sync` giờ báo rõ khi PHP bỏ bớt tệp vì vượt `max_file_uploads` (20 tệp mỗi lần gửi, tính cả ảnh đại diện).

Test nằm trong `tests/Feature/ArticleMediaTest.php`.

## 3. Thay đổi trên máy chủ (không nằm trong mã)

Đã đổi trong cPanel → Select PHP Version → Options. Đây là thiết lập chung của cả tài khoản, áp dụng cho mọi tên miền:

| Thiết lập | Cũ | Mới | Mức cao nhất cPanel cho chọn |
|---|---|---|---|
| `upload_max_filesize` | 2M | 8M | — |
| `post_max_size` | 8M | 128M (lúc đầu nâng lên 64M, sau đó lên 128M) | 128M |
| `memory_limit` | 128M | 256M | 512M |
| `max_file_uploads` | 20 | 20 | không có trong cPanel |
| `max_input_time` | 60 | 180 | ô nhập tự do |

Muốn khôi phục, bấm "Reset to default" cạnh từng dòng. Với các mức này, một lần lưu nhận tối đa 128 MB, tức 20 ảnh mỗi ảnh tối đa 5 MB. `memory_limit` lớn hơn `post_max_size` như cPanel khuyên. Máy chủ chờ nhận dữ liệu tối đa 180 giây, đủ cho mạng chậm. `max_execution_time` vẫn là 30 giây; thời gian nhận dữ liệu không tính vào giới hạn này.

## 4. Cách đã triển khai

Không có SSH. Mọi thao tác đều chạy qua cPanel API từ trình duyệt đã đăng nhập cPanel. Chủ site tự đăng nhập; không nhập mật khẩu thay họ.

- **Tải tệp lên:** `UAPI Fileman/upload_files` và `get_file_content` để đối chiếu hash. Tạo thư mục bằng `API2 Fileman/mkdir`.
- **Chạy lệnh:** thêm một cron tạm bằng `API2 Cron/add_line` (chạy mỗi phút), chờ tệp báo cáo JSON xuất hiện, rồi gỡ bằng `remove_line`. Sau đó kiểm tra `listcron`: kết quả `[{"count":1}]` nghĩa là không còn cron nào.
- **Mỗi gói cài** là một thư mục `/home/nhbanig5/bani-<tên>-<commit>/` gồm `manifest.json`, `release.php` và `run.sh`:
  - Lệnh `run.sh <staging|production> <inspect|deploy|rollback>` dùng `flock` và chỉ chạy một lần, vì có tệp báo cáo `<env>-<action>.json`.
  - `release.php` kiểm tra đúng site, kiểm tra commit đang chạy khớp `BASE`, sao lưu, cài đặt, chạy `view:clear` và cập nhật tệp đánh dấu phiên bản.
  - Production chỉ được cài sau khi staging báo `deployed`.
- **Đổi tệp bằng bản vá.** Gói gửi các cặp chỉnh sửa (chuỗi cũ → chuỗi mới) thay vì cả tệp. Máy chủ dựng lại tệp mới từ tệp đang chạy và từ chối nếu hash không khớp từng byte. Lý do: payload phải dán qua công cụ trình duyệt nên cần nhỏ.
- **Đường dẫn trên host** (user cPanel `nhbanig5`, PHP `/opt/alt/php84/usr/bin/php`):
  - Production: mã ở `/home/nhbanig5/banigroup-production`, web root ở `/home/nhbanig5/public_html`. Asset build có ở **cả hai** chỗ `public_html/build` và `banigroup-production/public/build`.
  - Staging: `/home/nhbanig5/staging.banigroup.vn`, web root là `public/`.
  - Tệp đánh dấu phiên bản: `storage/app/private/release.json` (production) và `storage/app/private/bani-current-release.json` (staging).
- **Bản sao lưu** của từng lần cài nằm ở `/home/nhbanig5/bani-backups-*/<env>/`:
  - `editor-e13cb78` (Codex)
  - `image-type-167bff6`
  - `upload-message-fe26bd5`
  - `validation-vi-65a4c2d`
  - `images-20-dac7c38`
- **Gói cài trên máy local** nằm ở `C:\Users\qdemons\AppData\Local\BaniGroupLocal\public-navigation\release-*`.

## 5. Lưu ý khi chạy ở local

- Trong worktree của Claude, `vendor` và `node_modules` là junction trỏ tới `C:\Users\qdemons\AppData\Local\BaniGroupLocal\public-navigation\website`. Nếu chạy PHPUnit như bình thường, test sẽ nạp `app/` và `lang/` của thư mục đó chứ không phải của worktree. Claude chạy test như sau:

  ```sh
  APP_BASE_PATH="$(pwd -W)" php vendor/bin/phpunit --bootstrap <tệp bootstrap>
  ```

  Tệp bootstrap đó dùng `spl_autoload_register` (prepend) để nạp `App\`, `Tests\` và `Database\` từ worktree. Trong checkout có `vendor` riêng thì không cần làm vậy.
- `vite build` ghi đường dẫn tuyệt đối của junction vào khóa của `public/build/manifest.json`. Khi đóng gói, Claude không dùng manifest local mà lấy manifest đang chạy trên site rồi đổi tên các asset.
- Máy local không có GD, nên test tạo ảnh bằng `createWithContent` với một JPEG thật trong `public/illustrations/`.

## 6. Việc còn lại

1. **Merge PR #2** vào `main` rồi cập nhật các nhánh làm việc. Phần mô tả PR mới ghi đến `fe26bd5`; nên bổ sung `65a4c2d` và `dac7c38` trước khi merge.
2. **Thử thật trên production:** dán bài Google Docs có hơn 8 ảnh vào Lĩnh vực hoặc Giới thiệu, lưu, rồi xem dưới vai khách. Claude mới thử trên staging với 2 ảnh 3 MB, chưa thử bài thật có nhiều ảnh, vì phiên quản trị đã hết hạn.
3. **Dọn dữ liệu thử trên staging:** Lĩnh vực #8 "Thử e13cb78 · Lĩnh vực" (đường dẫn `kiem-tra-editor-e13cb78-linh-vuc`, đang ẩn) chứa ảnh thử. Có thể xóa.
4. **Chưa kiểm tra:** chạy Playwright cho trình soạn với giới hạn 20 ảnh và với các thông báo tiếng Việt mới.
5. **Có thể xem xét:**
   - Tự thu nhỏ ảnh lớn trong trình duyệt trước khi gửi, để không phụ thuộc giới hạn của máy chủ.
   - Các biểu mẫu ngoài trang quản trị (ví dụ biểu mẫu liên hệ công khai) có thể cũng đang dùng bản dịch `lang/vi` ở những chỗ chưa có thông báo riêng. Nên rà lại cách diễn đạt.
6. **Dọn trên host khi đã ổn định:** các thư mục gói cài `/home/nhbanig5/bani-image-type-167bff6`, `bani-upload-message-fe26bd5`, `bani-validation-vi-65a4c2d` và `bani-images-20-dac7c38`. Giữ các thư mục sao lưu cho đến khi chắc chắn không cần rollback.
