@extends('errors.public', [
    'status' => 404,
    'heading' => 'Không tìm thấy trang',
    'description' => 'Trang này chưa được công bố hoặc đường dẫn đã thay đổi.',
    'nextUrl' => route('catalogue.index'),
    'nextLabel' => 'Quay lại sản phẩm',
])
