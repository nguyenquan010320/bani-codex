<?php

namespace App\Http\Controllers;

use App\Models\MediaFile;
use App\Support\ResponsiveCover;
use App\Support\Screen;
use App\Support\SiteMedia;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class StaffImageLibraryController extends Controller
{
    private const EXTENSIONS = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    public function index(): View
    {
        return Screen::render('staff.image-library');
    }

    public function items(Request $request): JsonResponse
    {
        $fields = $request->validate(['q' => ['nullable', 'string', 'max:120'], 'page' => ['nullable', 'integer', 'min:1']]);
        $search = trim($fields['q'] ?? '');
        $items = MediaFile::inArticleLibrary()
            ->select('media_files.*')
            ->selectSub(DB::table('article_images')->selectRaw('count(*)')->whereColumn('media_file_id', 'media_files.id'), 'article_uses')
            ->when($search !== '', fn ($query) => $query->where('original_name', 'like', '%'.$search.'%'))
            ->latest('id')->paginate(24);

        return response()->json([
            'items' => $items->getCollection()->map($this->describe(...))->values(),
            'page' => $items->currentPage(),
            'lastPage' => $items->lastPage(),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function upload(Request $request): JsonResponse
    {
        // One file per request allows independent results and retries.
        $request->validate(['image' => ['required', 'file', 'max:'.SiteMedia::MAX_IMAGE_KB]], [
            'image.required' => 'Chọn tệp ảnh để tải lên.',
            'image.file' => 'Không đọc được tệp ảnh. Hãy chọn lại.',
            'image.max' => 'Ảnh vượt quá 5 MB. Hãy giảm dung lượng hoặc chọn tệp khác.',
            'image.uploaded' => 'Máy chủ không nhận được ảnh. Kiểm tra giới hạn dung lượng rồi chọn lại.',
        ]);
        $image = $request->file('image');
        $type = $image->getMimeType();
        $extension = self::EXTENSIONS[$type] ?? null;

        if (! $extension || (@getimagesize($image->getPathname())['mime'] ?? null) !== $type) {
            throw ValidationException::withMessages(['image' => 'Tệp không phải ảnh JPEG, PNG hoặc WebP hợp lệ. Hãy chọn ảnh khác.']);
        }

        $metadata = SiteMedia::store($image);
        try {
            $basename = pathinfo($image->getClientOriginalName(), PATHINFO_FILENAME);
            $file = MediaFile::create(array_replace($metadata, [
                'original_name' => Str::limit($basename ?: 'anh', 250, '').'.'.$extension,
                'in_article_library' => true,
            ]));
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($metadata['storage_path']);
            throw $exception;
        }

        return response()->json($this->describe($file), 201);
    }

    public function image(int $file): StreamedResponse
    {
        return SiteMedia::image(MediaFile::inArticleLibrary()->findOrFail($file));
    }

    public function thumbnail(Request $request, int $file): BinaryFileResponse|StreamedResponse
    {
        $image = MediaFile::inArticleLibrary()->findOrFail($file);

        return ResponsiveCover::response($request, $image, 240) ?? SiteMedia::image($image);
    }

    public function destroy(int $file): JsonResponse
    {
        $image = MediaFile::inArticleLibrary()->findOrFail($file);

        try {
            // Restrictive foreign keys also protect a reference added after the list loaded.
            abort_unless($image->delete(), 404);
        } catch (QueryException $exception) {
            if (($exception->errorInfo[0] ?? null) !== '23000') {
                throw $exception;
            }

            return response()->json([
                'message' => 'Ảnh đang được sử dụng. Hãy gỡ ảnh khỏi các bài đang dùng và lưu bài trước khi xóa.',
            ], 409);
        }

        $removed = SiteMedia::removeFiles($image);

        return response()->json([
            'message' => $removed
                ? 'Đã xóa ảnh '.$image->original_name.' khỏi thư viện.'
                : 'Đã gỡ ảnh '.$image->original_name.' khỏi thư viện. Tệp còn trong kho, cần người quản trị kiểm tra.',
        ]);
    }

    private function describe(MediaFile $file): array
    {
        return [
            'id' => $file->id,
            'name' => $file->original_name,
            'url' => route('staff.image-library.image', $file),
            'thumbnailUrl' => route('staff.image-library.thumbnail', $file),
            'deleteUrl' => route('staff.image-library.destroy', $file),
            'uses' => (int) $file->article_uses,
        ];
    }
}
