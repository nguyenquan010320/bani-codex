<?php

namespace App\Http\Controllers;

use App\Models\Inquiry;
use App\Models\User;
use App\Support\Screen;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class StaffUserController extends Controller
{
    public function index(): View
    {
        return Screen::render('staff.users.index', ['accounts' => User::orderBy('name')->orderBy('id')->paginate(20)]);
    }

    public function create(): View
    {
        return Screen::render('staff.users.form', ['account' => null]);
    }

    public function edit(User $account): View
    {
        return Screen::render('staff.users.form', compact('account'));
    }

    public function store(Request $request): RedirectResponse
    {
        return $this->save($request);
    }

    public function update(Request $request, User $account): RedirectResponse
    {
        return $this->save($request, $account);
    }

    private function save(Request $request, ?User $account = null): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email:rfc', 'max:254', Rule::unique(User::class)->ignore($account?->id)],
            'role' => ['required', Rule::in(User::ROLES)],
            'is_active' => ['required', 'boolean'],
            'password' => [$account ? 'nullable' : 'required', 'string', 'min:12', 'max:72'],
        ]);

        $data['email'] = mb_strtolower($data['email']);
        if (empty($data['password'])) {
            unset($data['password']);
        } elseif (strlen($data['password']) > 72) {
            throw ValidationException::withMessages(['password' => 'Mật khẩu tối đa 72 byte.']);
        }

        try {
            $target = DB::transaction(function () use ($account, $data): User {
                $admins = User::query()->where('role', 'admin')->where('is_active', true)->orderBy('id')->lockForUpdate()->get();
                $target = $account ? User::query()->lockForUpdate()->findOrFail($account->id) : new User;
                if ($target->hasRole('admin') && ($data['role'] !== 'admin' || ! $data['is_active']) && $admins->count() <= 1) {
                    throw ValidationException::withMessages(['role' => 'Cần giữ ít nhất một quản trị viên đang hoạt động.']);
                }
                if ($target->hasRole('sales') && ($data['role'] !== 'sales' || ! $data['is_active'])
                    && Inquiry::where('assignee_id', $target->id)->where('status', 'in_progress')->exists()) {
                    throw ValidationException::withMessages(['is_active' => 'Chuyển giao các yêu cầu đang xử lý trước khi khóa hoặc đổi vai trò.']);
                }
                $target->fill($data)->save();

                return $target;
            }, 3);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['email' => 'Email đã được sử dụng.']);
        }

        return redirect()->route('staff.users.edit', $target, 303)->with('status', 'Đã lưu tài khoản.');
    }
}
