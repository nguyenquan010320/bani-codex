<?php

namespace App\Http\Controllers;

use App\Support\Screen;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class StaffSessionController extends Controller
{
    public function show(): View
    {
        $action = route('staff.login.store');
        $email = old('email');

        return Screen::render('staff.login', [
            'action' => $action,
            'loginAction' => $action,
            'authError' => session('errors')?->first(),
            'old' => ['email' => is_string($email) ? $email : ''],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email', 'max:254'],
            'password' => ['required', 'string', 'max:72'],
        ], [
            'email.*' => 'Thông tin đăng nhập không hợp lệ.',
            'password.*' => 'Thông tin đăng nhập không hợp lệ.',
        ]);

        if (strlen($credentials['password']) > 72 || ! Auth::attempt($credentials + ['is_active' => true])) {
            throw ValidationException::withMessages(['email' => 'Thông tin đăng nhập không hợp lệ.']);
        }
        $request->session()->regenerate();

        return redirect()->intended(route('staff.home'));
    }

    public function home(Request $request): RedirectResponse
    {
        return redirect()->route($request->user()->hasRole('editor') ? 'staff.products.index' : 'staff.inquiries.index');
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('staff.login');
    }
}
