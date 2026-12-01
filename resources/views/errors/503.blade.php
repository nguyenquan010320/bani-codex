@extends('errors.public', [
    'status' => 503,
    'heading' => 'Dịch vụ tạm thời gián đoạn',
    'description' => 'Vui lòng chờ một lát rồi tải lại trang. Nếu đang điền biểu mẫu, hãy lưu phần nội dung đã nhập trước khi thử lại.',
    'nextUrl' => url()->current(),
    'nextLabel' => 'Thử lại',
])
