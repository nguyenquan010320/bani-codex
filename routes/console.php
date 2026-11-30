<?php

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

Artisan::command('bani:create-user {role} {email} {name}', function (): int {
    $password = $this->secret('Mật khẩu (ít nhất 12 ký tự)');
    $credentials = [
        'role' => $this->argument('role'),
        'email' => mb_strtolower($this->argument('email')),
        'name' => trim($this->argument('name')),
        'password' => $password,
    ];

    $validator = Validator::make($credentials, [
        'role' => ['required', Rule::in(User::ROLES)],
        'email' => ['required', 'email', 'max:254', Rule::unique(User::class)],
        'name' => ['required', 'string', 'max:120'],
        'password' => ['required', 'string', 'min:12', 'max:72'],
    ]);

    if ($validator->fails() || strlen((string) $password) > 72) {
        $this->error($validator->errors()->first() ?: 'Mật khẩu vượt quá 72 byte.');

        return Command::FAILURE;
    }

    User::create($validator->validated() + ['is_active' => true]);
    $this->info('Đã tạo tài khoản nội bộ.');

    return Command::SUCCESS;
})->purpose('Tạo tài khoản quản trị, biên tập hoặc kinh doanh');
