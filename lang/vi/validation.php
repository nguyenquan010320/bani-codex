<?php

use Illuminate\Http\UploadedFile;

// PHP drops a file larger than upload_max_filesize before Laravel sees it, so
// name the server's actual limit instead of the app's own 5 MB image limit.
$limit = UploadedFile::getMaxFilesize();
$limit = $limit >= 1024 * 1024 ? round($limit / 1024 / 1024, 1).' MB' : max(1, round($limit / 1024)).' KB';

return [
    'uploaded' => 'Không tải được tệp lên: máy chủ chỉ nhận tệp tối đa '.str_replace('.0 ', ' ', $limit).'. Hãy giảm dung lượng tệp rồi chọn lại.',

    'array' => ':Attribute không hợp lệ.',
    'boolean' => ':Attribute chỉ nhận có hoặc không.',
    'date' => ':Attribute không phải ngày hợp lệ.',
    'distinct' => ':Attribute bị trùng.',
    'email' => ':Attribute phải là địa chỉ email hợp lệ.',
    'exists' => ':Attribute đã chọn không tồn tại.',
    'file' => ':Attribute phải là một tệp.',
    'image' => ':Attribute phải là ảnh.',
    'in' => ':Attribute đã chọn không hợp lệ.',
    'integer' => ':Attribute phải là số nguyên.',
    'mimes' => ':Attribute phải có định dạng: :values.',
    'mimetypes' => ':Attribute phải có định dạng: :values.',
    'numeric' => ':Attribute phải là số.',
    'present' => 'Thiếu :attribute.',
    'prohibited' => 'Không được gửi :attribute.',
    'regex' => ':Attribute có định dạng không hợp lệ.',
    'required' => 'Vui lòng nhập :attribute.',
    'required_with' => 'Vui lòng nhập :attribute khi có :values.',
    'required_without' => 'Vui lòng nhập :attribute khi không có :values.',
    'string' => ':Attribute phải là văn bản.',
    'unique' => ':Attribute đã được dùng.',
    'url' => ':Attribute phải là đường dẫn hợp lệ.',
    'uuid' => ':Attribute không hợp lệ.',

    'max' => [
        'array' => ':Attribute có tối đa :max mục.',
        'file' => ':Attribute có dung lượng tối đa :max KB.',
        'numeric' => ':Attribute không được lớn hơn :max.',
        'string' => ':Attribute có tối đa :max ký tự.',
    ],
    'min' => [
        'array' => ':Attribute cần ít nhất :min mục.',
        'file' => ':Attribute cần dung lượng ít nhất :min KB.',
        'numeric' => ':Attribute phải từ :min trở lên.',
        'string' => ':Attribute cần ít nhất :min ký tự.',
    ],
    'between' => [
        'array' => ':Attribute cần từ :min đến :max mục.',
        'file' => ':Attribute cần dung lượng từ :min đến :max KB.',
        'numeric' => ':Attribute phải nằm trong khoảng :min đến :max.',
        'string' => ':Attribute cần từ :min đến :max ký tự.',
    ],
    'size' => [
        'array' => ':Attribute phải có đúng :size mục.',
        'file' => ':Attribute phải có dung lượng :size KB.',
        'numeric' => ':Attribute phải bằng :size.',
        'string' => ':Attribute phải có đúng :size ký tự.',
    ],

    'custom' => [
        'article_images' => [
            'max' => 'Mỗi lần lưu chỉ nhận tối đa :max ảnh mới trong bài. Hãy lưu bớt ảnh rồi dán tiếp phần còn lại.',
        ],
        'article_images.*' => [
            'max' => 'Mỗi ảnh trong bài có dung lượng tối đa 5 MB. Hãy giảm dung lượng ảnh rồi chọn lại.',
            'mimes' => 'Ảnh trong bài phải là JPG, PNG hoặc WebP.',
        ],
        'cover' => [
            'max' => 'Ảnh đại diện có dung lượng tối đa 5 MB.',
            'mimes' => 'Ảnh đại diện phải là JPG, PNG hoặc WebP.',
        ],
        'images.*' => [
            'max' => 'Mỗi ảnh có dung lượng tối đa 5 MB.',
            'mimes' => 'Ảnh phải là JPG, PNG hoặc WebP.',
        ],
        'project_cover' => [
            'max' => 'Ảnh dự án có dung lượng tối đa 5 MB.',
            'mimes' => 'Ảnh dự án phải là JPG, PNG hoặc WebP.',
        ],
    ],

    'attributes' => [
        'article_images' => 'ảnh trong bài',
        'article_images.*' => 'ảnh trong bài',
        'body' => 'nội dung',
        'cover' => 'ảnh đại diện',
        'images' => 'ảnh',
        'images.*' => 'ảnh',
        'name' => 'tên',
        'project_cover' => 'ảnh dự án',
        'slug' => 'đường dẫn',
        'sort_order' => 'thứ tự',
        'summary' => 'mô tả ngắn',
        'title' => 'tiêu đề',
    ],
];
