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
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class StaffMemberCompanyController extends Controller
{
    private const PER_PAGE = 20;

    public function index(): View
    {
        $canReorder = Schema::hasColumn('member_companies', 'sort_order');

        return Screen::render('staff.members.index', [
            'members' => MemberCompany::query()->when($canReorder, fn ($query) => $query->orderByRaw('COALESCE(sort_order, id)'))
                ->orderBy('id')->paginate(self::PER_PAGE),
            'canReorder' => $canReorder,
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

    public function reorder(Request $request, MemberCompany $member): RedirectResponse
    {
        $data = $request->validate(['direction' => ['required', Rule::in(['up', 'down'])]]);
        abort_unless(Schema::hasColumn('member_companies', 'sort_order'), 503);
        $step = $data['direction'] === 'up' ? -1 : 1;

        [$position, $moved] = DB::transaction(function () use ($member, $step): array {
            $members = MemberCompany::query()->orderBy('id')->lockForUpdate()->get(['id', 'sort_order'])
                ->sortBy(fn (MemberCompany $entry) => $entry->displayPosition())->values();
            $position = $members->search(fn (MemberCompany $entry) => $entry->is($member));
            abort_if($position === false, 404);
            $destination = $position + $step;
            $neighbor = $members->get($destination);
            if (! $neighbor) {
                return [$position, false];
            }

            $current = $members[$position];
            $original = $current->displayPosition();
            $current->sort_order = $neighbor->displayPosition();
            $neighbor->sort_order = $original;
            $current->save();
            $neighbor->save();

            return [$destination, true];
        }, 3);

        $page = intdiv($position, self::PER_PAGE) + 1;

        return redirect()->route('staff.members.index', $page > 1 ? ['page' => $page] : [], 303)
            ->withFragment('member-'.$member->id)
            ->with('status', $moved ? 'Đã cập nhật thứ tự công ty thành viên.' : 'Thành viên đã ở đầu hoặc cuối danh sách.');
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
