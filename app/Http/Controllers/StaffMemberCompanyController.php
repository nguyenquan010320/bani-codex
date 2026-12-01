<?php

namespace App\Http\Controllers;

use App\Models\MediaFile;
use App\Models\MemberCompany;
use App\Support\Screen;
use App\Support\SiteMedia;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class StaffMemberCompanyController extends Controller
{
    public function index(): View
    {
        return Screen::render('staff.members.index', [
            'members' => MemberCompany::query()->orderBy('id')->paginate(20),
            'activeAdminNav' => 'members',
        ]);
    }

    public function create(): View
    {
        return $this->form();
    }

    public function edit(MemberCompany $member): View
    {
        return $this->form($member);
    }

    public function store(Request $request): RedirectResponse
    {
        return $this->save($request);
    }

    public function update(Request $request, MemberCompany $member): RedirectResponse
    {
        return $this->save($request, $member);
    }

    public function visibility(Request $request, MemberCompany $member): RedirectResponse
    {
        $data = $request->validate(['is_visible' => ['required', 'boolean']]);
        $member->update($data);

        return redirect()->route('staff.members.index', status: 303)
            ->with('status', $member->is_visible ? 'Đã bật hiển thị thành viên.' : 'Đã ẩn thành viên.');
    }

    public function logo(MemberCompany $member, int $file): StreamedResponse
    {
        abort_unless($member->logo_file_id === $file, 404);

        return SiteMedia::image($member->logoFile);
    }

    private function form(?MemberCompany $member = null): View
    {
        return Screen::render('staff.members.form', [
            'member' => $member,
            'activeAdminNav' => 'members',
        ]);
    }

    private function save(Request $request, ?MemberCompany $member = null): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'website_url' => ['nullable', 'string', 'max:2048', 'url:http,https'],
            'is_visible' => ['required', 'boolean'],
            'logo' => SiteMedia::imageRules(),
            'remove_logo' => ['sometimes', 'boolean'],
        ], [
            'website_url.url' => 'Vui lòng nhập liên kết website bắt đầu bằng http:// hoặc https://.',
            'logo.mimes' => 'Logo phải là ảnh JPG, PNG hoặc WebP.',
            'logo.max' => 'Logo có dung lượng tối đa 5 MB.',
        ]);

        $upload = $request->file('logo');
        $logo = $upload ? SiteMedia::store($upload) : null;
        try {
            DB::transaction(function () use ($member, $data, $logo): void {
                $current = $member ? MemberCompany::query()->lockForUpdate()->findOrFail($member->id) : new MemberCompany;
                if ($logo) {
                    $current->logo_file_id = MediaFile::create($logo)->id;
                } elseif ($data['remove_logo'] ?? false) {
                    $current->logo_file_id = null;
                }

                $current->fill(Arr::only($data, ['name', 'website_url', 'is_visible']))->save();
            });
        } catch (Throwable $exception) {
            if ($logo) {
                Storage::disk('local')->delete($logo['storage_path']);
            }

            throw $exception;
        }

        return redirect()->route('staff.members.index', status: 303)
            ->with('status', $member ? 'Đã lưu thay đổi.' : 'Đã thêm công ty thành viên.');
    }
}
