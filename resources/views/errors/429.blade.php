@extends('errors.public', [
    'status' => 429,
    'heading' => 'Bạn đã gửi quá nhiều yêu cầu',
    'description' => 'Vui lòng chờ một lát, sau đó quay lại biểu mẫu để thử gửi lại.',
    'nextUrl' => $retryUrl ?? route('inquiries.contact'),
    'nextLabel' => 'Mở lại biểu mẫu',
])
