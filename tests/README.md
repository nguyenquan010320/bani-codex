# Kiểm thử Bani Group trên Windows

Cài các phụ thuộc từ checkout Laravel. PHP cần `pdo_sqlite` và `pdo_mysql`. Dùng PowerShell tại thư mục gốc của repo.

```powershell
$phpBani = 'E:\xampp\php\php.exe'
composer install --no-interaction
npm ci
npm run build
npx playwright install chrome
```

Nếu dùng `composer.phar`, chạy tệp đó bằng `$phpBani` thay cho lệnh `composer`.

## PHPUnit

`phpunit.xml` chọn SQLite trong bộ nhớ theo mặc định. Dùng storage tạm riêng cho lượt chạy.

```powershell
$env:LARAVEL_STORAGE_PATH = Join-Path $env:TEMP ('bani-phpunit-sqlite-' + [guid]::NewGuid())
New-Item -ItemType Directory -Path (Join-Path $env:LARAVEL_STORAGE_PATH 'framework/views') -Force | Out-Null
$env:DB_CONNECTION = 'sqlite'
$env:DB_DATABASE = ':memory:'
$env:DB_URL = ''
& $phpBani vendor/bin/phpunit
```

Để chạy trên MySQL, chuẩn bị schema riêng có tên theo mẫu `banigroup_*phpunit_test` và cấp quyền cho tài khoản thử trên schema đó. `RefreshDatabase` tạo lại bảng trong schema PHPUnit. Bootstrap dưới đây đối chiếu driver, schema và cổng thực tế trước khi dùng cơ sở dữ liệu.

```powershell
$env:LARAVEL_STORAGE_PATH = Join-Path $env:TEMP ('bani-phpunit-mysql-' + [guid]::NewGuid())
New-Item -ItemType Directory -Path (Join-Path $env:LARAVEL_STORAGE_PATH 'framework/views') -Force | Out-Null
$env:DB_CONNECTION = 'mysql'
$env:DB_HOST = '127.0.0.1'
$env:DB_PORT = '13311' # Cổng của MySQL thử
$env:DB_DATABASE = 'banigroup_local_phpunit_test'
$env:BANI_PHPUNIT_MYSQL_DATABASE = $env:DB_DATABASE
$env:DB_USERNAME = '<tài khoản MySQL thử>'
$env:DB_PASSWORD = '<mật khẩu MySQL thử>'
$env:DB_URL = ''
& $phpBani vendor/bin/phpunit --bootstrap tests/Support/mysql-bootstrap.php
```

Các ca PHPUnit kiểm tra thư trong bộ nhớ thông qua mailer `array`.

## Playwright trong repo Laravel

Playwright tự khởi động Laravel thử tại `http://127.0.0.1:8091` và mở SMTP loopback riêng. Nếu cổng đang phục vụ bản duyệt, đặt `BASE_URL` thành một cổng loopback còn trống. Fixture tự cấp tài khoản admin, editor và sales cùng hai sản phẩm thử.

```powershell
$env:PHP_BIN = $phpBani
npx playwright test
npx playwright show-report storage/framework/testing/browser-report
```

Để kiểm tra riêng điều hướng quản trị, dùng `npx playwright test admin-navigation.spec.js`. Dùng schema thử mới khi chạy nhóm này trên MySQL vì các ca tạo bài Giới thiệu và công ty thành viên.

Để kiểm tra riêng hai form chỉnh Trang chủ, dùng `npx playwright test homepage-settings.spec.js`. Hai ca dùng ảnh có sẵn trong repo để thử tải ảnh, mở trang chủ bằng phiên khách và mô phỏng nội dung trong iframe YouTube. Chạy trên schema thử mới để kiểm tra được cả trạng thái mặc định.

Để kiểm tra thứ tự Sản phẩm, Dự án và Tin tức nổi bật, dùng `npx playwright test homepage-featured.spec.js`. Fixture tạo bản nháp thử, bài kiểm thử xuất bản các bản ghi đó rồi thử ẩn và bỏ chọn. Dùng schema thử mới khi chạy lại trên MySQL.

Dùng `npx playwright test website-copy.spec.js` để kiểm tra chỉnh chữ trên trang chủ và chân trang, các đích liên kết, chữ dài và khôi phục mặc định.

Mặc định fixture dùng SQLite tạm. Để dùng MySQL, chuẩn bị một schema riêng có tên theo mẫu `banigroup_*browser_test` và tài khoản chỉ có quyền trên schema đó. Fixture chạy migration thông thường rồi nạp dữ liệu kiểm thử.

```powershell
$env:BANI_BROWSER_MYSQL_DATABASE = 'banigroup_local_browser_test'
$env:BANI_BROWSER_MYSQL_PORT = '13311'
$env:BANI_BROWSER_MYSQL_USER = '<tài khoản MySQL thử>'
$env:BANI_BROWSER_MYSQL_PASSWORD = '<mật khẩu MySQL thử>'
npx playwright test
```

Báo cáo HTML và JSON nằm trong `storage/framework/testing`. SMTP thử chỉ chấp nhận `browser-inbox@example.test` và ghi mã yêu cầu vào `browser-smtp.jsonl`. Có thể đổi đường dẫn log qua `BANI_TEST_SMTP_REPORT`.

## Bộ Playwright giao diện

Từ checkout `banigroup-ui-tests`, chạy `npm ci` rồi chạy `npm run test:ui`. Đặt `BANI_APP_DIR` trỏ tới checkout Laravel và `BANI_UI_TEST_SMTP=1` để dùng SMTP loopback cho các ca ghi. Bộ này đọc bản duyệt ở `BASE_URL` và ghi vào các fixture SQLite cùng kho tệp tạm.
