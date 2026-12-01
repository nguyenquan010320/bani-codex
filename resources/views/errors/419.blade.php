@extends('errors.public', [
    'status' => 419,
    'heading' => 'Phiên biểu mẫu đã hết hạn',
    'description' => 'Vui lòng mở lại biểu mẫu, kiểm tra thông tin và gửi lại yêu cầu.',
    'nextUrl' => request()->routeIs('inquiries.quote.store') ? route('catalogue.index') : route('inquiries.contact'),
    'nextLabel' => request()->routeIs('inquiries.quote.store') ? 'Chọn lại sản phẩm' : 'Mở lại trang liên hệ',
])
