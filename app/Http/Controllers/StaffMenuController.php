<?php

namespace App\Http\Controllers;

use App\Support\PublicMenu;
use App\Support\Screen;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class StaffMenuController extends Controller
{
    public function index(): View
    {
        $groups = PublicMenu::configured();
        $targets = array_merge(...array_values(PublicMenu::destinations()));

        return Screen::render('staff.menu.index', compact('groups', 'targets'));
    }

    public function create(string $group = PublicMenu::ROOT): View
    {
        return $this->form($group);
    }

    public function edit(string $group, string $item): View
    {
        return $this->form($group, $item);
    }

    public function store(Request $request, string $group): RedirectResponse
    {
        return $this->save($request, $group, (string) Str::uuid(), false);
    }

    public function update(Request $request, string $group, string $item): RedirectResponse
    {
        return $this->save($request, $group, $item, true);
    }

    public function visibility(Request $request, string $group, string $item): RedirectResponse
    {
        $request->validate(['visible' => ['required', 'boolean']]);

        PublicMenu::change(function (array $groups) use ($request, $group, $item): array {
            $index = $this->indexOf($groups[$group] ?? [], $item);
            $groups[$group][$index]['visible'] = $request->boolean('visible');

            return $groups;
        });

        return $this->backToMenu($item, 'Đã cập nhật hiển thị.');
    }

    public function reorder(Request $request, string $group, string $item): RedirectResponse
    {
        $fields = $request->validate(['direction' => ['required', Rule::in(['up', 'down'])]]);

        PublicMenu::change(function (array $groups) use ($fields, $group, $item): array {
            $items = $groups[$group] ?? [];
            $from = $this->indexOf($items, $item);
            $to = $from + ($fields['direction'] === 'up' ? -1 : 1);
            if (isset($items[$to])) {
                [$items[$from], $items[$to]] = [$items[$to], $items[$from]];
                $groups[$group] = $items;
            }

            return $groups;
        });

        return $this->backToMenu($item, 'Đã cập nhật thứ tự.');
    }

    private function form(string $group, ?string $id = null): View
    {
        $groups = PublicMenu::configured();
        $parent = $group === PublicMenu::ROOT ? null : $groups[PublicMenu::ROOT][$this->indexOf($groups[PublicMenu::ROOT], $group)];
        $item = $id === null ? null : $groups[$group][$this->indexOf($groups[$group] ?? [], $id)];
        $destinations = PublicMenu::destinations();
        $targets = array_merge(...array_values($destinations));
        $parentLabel = $parent ? ($parent['label'] ?? $targets[$parent['target']]['label'] ?? 'Mục chính') : null;

        return Screen::render('staff.menu.form', compact('group', 'item', 'parentLabel', 'destinations', 'targets'));
    }

    private function save(Request $request, string $group, string $id, bool $editing): RedirectResponse
    {
        $targets = array_merge(...array_values(PublicMenu::destinations()));
        PublicMenu::change(function (array $groups) use ($request, $group, $id, $editing, $targets): array {
            if ($group !== PublicMenu::ROOT) {
                $this->indexOf($groups[PublicMenu::ROOT], $group);
            }
            $index = $editing ? $this->indexOf($groups[$group] ?? [], $id) : count($groups[$group] ?? []);
            $available = array_keys($targets);
            if ($editing) {
                $available[] = $groups[$group][$index]['target'];
            }
            $data = $request->validate([
                'label' => ['nullable', 'string', 'max:100'],
                'target' => ['required', 'string', Rule::in($available)],
                'visible' => ['required', 'boolean'],
            ], ['target.in' => 'Chọn một đích đến đang công khai.']);
            $groups[$group][$index] = [
                'id' => $id,
                'label' => $data['label'] ?? null,
                'target' => $data['target'],
                'visible' => $request->boolean('visible'),
            ];

            return $groups;
        });

        return $this->backToMenu($id, 'Đã lưu mục menu.');
    }

    private function indexOf(array $items, string $id): int
    {
        $index = array_search($id, array_column($items, 'id'), true);
        abort_if($index === false, 404);

        return $index;
    }

    private function backToMenu(string $id, string $message): RedirectResponse
    {
        return redirect()->route('staff.menu.index', status: 303)->withFragment('muc-'.$id)->with('status', $message);
    }
}
