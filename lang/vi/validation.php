<?php

use Illuminate\Http\UploadedFile;

// PHP drops a file larger than upload_max_filesize before Laravel sees it, so
// name the server's actual limit instead of the app's own 5 MB image limit.
$limit = UploadedFile::getMaxFilesize();
$limit = $limit >= 1024 * 1024 ? round($limit / 1024 / 1024, 1).' MB' : max(1, round($limit / 1024)).' KB';

return [
    'uploaded' => 'Không tải được tệp lên: máy chủ chỉ nhận tệp tối đa '.str_replace('.0 ', ' ', $limit).'. Hãy giảm dung lượng tệp rồi chọn lại.',
];
