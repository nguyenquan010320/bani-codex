<?php

declare(strict_types=1);

use Illuminate\Database\Connection;
use Illuminate\Database\MySqlConnection;

require dirname(__DIR__, 2).'/vendor/autoload.php';

$expected = getenv('BANI_PHPUNIT_MYSQL_DATABASE');
$port = (int) getenv('DB_PORT');
if (! is_string($expected) || ! preg_match('/^banigroup_[a-z0-9_]*phpunit_test$/D', $expected) || $port < 1) {
    throw new RuntimeException('Set BANI_PHPUNIT_MYSQL_DATABASE to a dedicated MySQL test schema.');
}

Connection::resolverFor('sqlite', static function (): never {
    throw new RuntimeException('This PHPUnit command requires isolated MySQL.');
});
Connection::resolverFor('mysql', static function ($pdo, $database, $prefix, $config) use ($expected, $port): MySqlConnection {
    if ($database !== $expected || ($config['host'] ?? null) !== '127.0.0.1' || (int) ($config['port'] ?? 0) !== $port) {
        throw new RuntimeException('PHPUnit MySQL connection does not match the requested test schema.');
    }

    $connection = new MySqlConnection($pdo, $database, $prefix, $config);
    $server = $connection->getPdo()->query('SELECT DATABASE(), @@port')->fetch(PDO::FETCH_NUM);
    if ($server[0] !== $expected || (int) $server[1] !== $port) {
        throw new RuntimeException('PHPUnit reached an unexpected MySQL database.');
    }

    return $connection;
});
