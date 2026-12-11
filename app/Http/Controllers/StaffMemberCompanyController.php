<?php

namespace App\Http\Controllers;

use App\Models\MediaFile;
use App\Models\MemberCompany;
use App\Support\CompanyDirectory;
use App\Support\Screen;
use App\Support\SiteMedia;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class StaffMemberCompanyController extends Controller
{
    private const PER_PAGE = 20;

    public function index(Request $request): View
    {
        $directory = $this->directory($request);

        return Screen::render('staff.members.index', [
            'directory' => $directory,
            'members' => $directory->query()->orderByRaw('COALESCE(sort_order, id)')->orderBy('id')->paginate(self::PER_PAGE),
            'membersPublic' => $directory->hasPublicEntries(),
        ]);
    }

    public function create(Request $request): View
    {
        return $this->form($this->directory($request));
    }

    public function edit(Request $request, int $member): View
    {
        $directory = $this->directory($request);

        return $this->form($directory, $directory->query()->findOrFail($member));
    }

    public function store(Request $request): RedirectResponse
    {
        return $this->save($request, $this->directory($request));
    }

    public function update(Request $request, int $member): RedirectResponse
    {
        $directory = $this->directory($request);

        return $this->save($request, $directory, $directory->query()->findOrFail($member));
    }

    public function visibility(Request $request, int $member): RedirectResponse
    {
        $directory = $this->directory($request);
        $member = $directory->query()->findOrFail($member);
        $data = $request->validate(['is_visible' => ['required', 'boolean']]);
        $member->update($data);

        return redirect()->route($directory->routeName('index'), status: 303)
            ->with('status', ($member->is_visible ? 'Đã bật hiển thị ' : 'Đã ẩn ').$directory->itemName().'.');
    }

    public function reorder(Request $request, int $member): RedirectResponse
    {
        $directory = $this->directory($request);
        $data = $request->validate(['direction' => ['required', Rule::in(['up', 'down'])]]);
        $step = $data['direction'] === 'up' ? -1 : 1;

        [$position, $moved] = DB::transaction(function () use ($directory, $member, $step): array {
            $members = $directory->query()->orderBy('id')->lockForUpdate()->get(['id', 'sort_order'])
                ->sortBy(fn (MemberCompany $entry) => $entry->displayPosition())->values();
            $position = $members->search(fn (MemberCompany $entry) => $entry->id === $member);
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

        return redirect()->route($directory->routeName('index'), $page > 1 ? ['page' => $page] : [], 303)
            ->withFragment('member-'.$member)
            ->with('status', $moved ? 'Đã cập nhật thứ tự '.$directory->itemName().'.'
                : ucfirst($directory->itemName()).' đã ở đầu hoặc cuối danh sách.');
    }

    public function logo(Request $request, int $member, int $file): StreamedResponse
    {
        $member = $this->directory($request)->query()->findOrFail($member);
        abort_unless($member->logo_file_id === $file, 404);

        return SiteMedia::image($member->logoFile);
    }

    private function directory(Request $request): CompanyDirectory
    {
        return $request->routeIs('staff.companies.*') ? CompanyDirectory::Members : CompanyDirectory::Partners;
    }

    private function form(CompanyDirectory $directory, ?MemberCompany $member = null): View
    {
        return Screen::render('staff.members.form', [
            'directory' => $directory,
            'member' => $member,
        ]);
    }

    private function save(Request $request, CompanyDirectory $directory, ?MemberCompany $member = null): RedirectResponse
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
            DB::transaction(function () use ($directory, $member, $data, $logo): void {
                $current = $member ? $directory->query()->lockForUpdate()->findOrFail($member->id) : new MemberCompany;
                $current->directory = $directory->value;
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

        return redirect()->route($directory->routeName('index'), status: 303)
            ->with('status', $member ? 'Đã lưu thay đổi.' : 'Đã thêm '.$directory->itemName().'.');
    }
}
