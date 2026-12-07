<?php

declare(strict_types=1);

use App\Models\ProductCategory;
use App\Models\User;
use Database\Seeders\PublicNavigationSeeder;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Contracts\Http\Kernel as HttpKernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

$repo = dirname(__DIR__, 3);
$run = getenv('BANI_BROWSER_FIXTURE_DIR');
$token = getenv('BANI_BROWSER_TOKEN');
$cli = PHP_SAPI === 'cli';
if (! is_string($run) || ! is_dir($run) || ! str_starts_with(basename($run), 'bani-browser-')
    || ! is_string($token) || ! preg_match('/^[a-f0-9]{48}$/D', $token)) {
    throw new RuntimeException('Start this fixture through Playwright.');
}

$path = $cli ? '' : rawurldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? '');
if (! $cli) {
    $public = realpath($repo.'/public');
    $asset = realpath($public.$path);
    if ($asset && str_starts_with($asset, $public.DIRECTORY_SEPARATOR) && is_file($asset) && pathinfo($asset, PATHINFO_EXTENSION) !== 'php') {
        return false;
    }
}

require $repo.'/vendor/autoload.php';
$app = require $repo.'/bootstrap/app.php';
$app->useEnvironmentPath($run);
$app->useStoragePath($run.'/storage');
if (preg_match('~^[A-Za-z]:/~', $run, $drive)) {
    $app->addAbsoluteCachePathPrefix($drive[0]);
}
if ($cli) {
    $app->make(Kernel::class)->bootstrap();
} else {
    $request = Request::capture();
    $app->instance('request', $request);
    $app->make(HttpKernel::class)->bootstrap();
}

if (! $app->isLocal() || str_replace('\\', '/', storage_path()) !== $run.'/storage'
    || config('mail.default') !== 'smtp' || config('mail.mailers.smtp.host') !== '127.0.0.1'
    || (int) config('mail.mailers.smtp.port') !== (int) getenv('BANI_BROWSER_SMTP_PORT')
    || config('mail.mailers.smtp.url') !== null || config('bani.inquiry_mail_to') !== 'browser-inbox@example.test') {
    throw new RuntimeException('The browser fixture needs isolated storage and loopback SMTP.');
}

$db = DB::connection();
$schema = getenv('BANI_BROWSER_MYSQL_DATABASE');
if ($schema !== false) {
    $port = (int) getenv('BANI_BROWSER_MYSQL_PORT') ?: 3306;
    if (! preg_match('/^banigroup_[a-z0-9_]*browser_test$/D', $schema) || $db->getDriverName() !== 'mysql'
        || $db->getDatabaseName() !== $schema || $db->getConfig('host') !== '127.0.0.1' || (int) $db->getConfig('port') !== $port) {
        throw new RuntimeException('Use a dedicated MySQL browser test schema.');
    }
    $server = $db->selectOne('SELECT DATABASE() AS schema_name, @@port AS port');
    if ($server->schema_name !== $schema || (int) $server->port !== $port) {
        throw new RuntimeException('MySQL points outside the requested test schema.');
    }
} else {
    $database = $run.'/fixture.sqlite';
    if (! is_file($database) || is_link($database) || $db->getDriverName() !== 'sqlite' || $db->getDatabaseName() !== $database
        || realpath($db->selectOne('PRAGMA database_list')->file) !== realpath($database)) {
        throw new RuntimeException('SQLite points outside the browser fixture.');
    }
}

if ($cli && ($argv[1] ?? '') === 'init') {
    $kernel = $app->make(Kernel::class);
    if ($kernel->call('migrate', ['--force' => true]) !== 0) {
        throw new RuntimeException($kernel->output());
    }
    DB::transaction(function () use ($token): void {
        $category = ProductCategory::firstOrCreate(['slug' => 'be-tong-khi-chung-ap'], ['name' => 'Bê tông khí chưng áp', 'is_active' => true]);
        $brick = $category->products()->firstOrCreate(['slug' => 'minh-hoa-gach-aac'], [
            'name' => 'Gạch bê tông khí chưng áp AAC', 'status' => 'published', 'published_at' => now(),
            'summary' => 'Mô tả sản phẩm dành cho kiểm thử.',
            'body' => 'Nội dung sản phẩm dành cho kiểm thử.',
        ]);
        $brick->variants()->firstOrCreate(['label' => 'Quy cách minh họa A'], ['unit' => 'viên', 'is_active' => true]);
        $brick->variants()->firstOrCreate(['label' => 'Quy cách minh họa B'], ['unit' => 'viên', 'is_active' => true]);
        $category->products()->firstOrCreate(['slug' => 'minh-hoa-tam-be-tong-khi'], [
            'name' => 'Tấm bê tông khí chưng áp', 'status' => 'published', 'published_at' => now(),
        ]);
        (require __DIR__.'/featured-fixtures.php')();
        (new PublicNavigationSeeder)->run();
        foreach (['sales' => 'Nhân viên kiểm thử', 'admin' => 'Quản trị viên kiểm thử', 'editor' => 'Biên tập viên kiểm thử'] as $role => $name) {
            User::updateOrCreate(['email' => $role.'@bani.test'], [
                'name' => $name, 'role' => $role, 'is_active' => true, 'password' => $token,
            ]);
        }
    });
    exit;
}

if ($path === '/__bani_browser_ready/'.hash('sha256', $token)) {
    http_response_code(204);
    exit;
}

$app->handleRequest($request);
