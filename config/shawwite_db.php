<?php
/**
 * Konfigurasi Koneksi Database MySQL — ShawWite Fruits Production
 * Mendukung Localhost XAMPP (`shawwite`) maupun Cloud MySQL (Railway / TiDB / Aiven)
 */

declare(strict_types=1);

if (!function_exists('resolveDbConfig')) {
    function resolveDbConfig(): array {
        $host = getenv('DB_HOST') ?: (getenv('MYSQLHOST') ?: '127.0.0.1');
        $port = getenv('DB_PORT') ?: (getenv('MYSQLPORT') ?: '3306');
        $name = getenv('DB_DATABASE') ?: (getenv('MYSQLDATABASE') ?: (getenv('MYSQL_DATABASE') ?: 'shawwite'));
        $user = getenv('DB_USERNAME') ?: (getenv('MYSQLUSER') ?: 'root');
        $pass = getenv('DB_PASSWORD');
        if ($pass === false || $pass === '') {
            $mysqlPass = getenv('MYSQLPASSWORD');
            $rootPass  = getenv('MYSQL_ROOT_PASSWORD');
            $pass = ($mysqlPass !== false && $mysqlPass !== '')
                ? $mysqlPass
                : (($rootPass !== false && $rootPass !== '') ? $rootPass : '');
        }

        // Dukungan URL lengkap (MYSQL_URL / DB_URL / DATABASE_URL) dari Railway atau provider cloud
        $url = getenv('MYSQL_URL') ?: (getenv('DB_URL') ?: (getenv('DATABASE_URL') ?: ''));
        if ($url !== '' && str_starts_with($url, 'mysql')) {
            $parsed = parse_url($url);
            if (is_array($parsed)) {
                if (!empty($parsed['host'])) $host = $parsed['host'];
                if (!empty($parsed['port'])) $port = (string) $parsed['port'];
                if (!empty($parsed['user'])) $user = urldecode($parsed['user']);
                if (isset($parsed['pass']))  $pass = urldecode($parsed['pass']);
                if (!empty($parsed['path'])) $name = ltrim($parsed['path'], '/');
            }
        }

        return [
            'host'     => $host,
            'port'     => $port,
            'database' => $name,
            'username' => $user,
            'password' => $pass,
        ];
    }
}

$__swCfg = resolveDbConfig();
if (!defined('DB_HOST')) define('DB_HOST', $__swCfg['host']);
if (!defined('DB_PORT')) define('DB_PORT', $__swCfg['port']);
if (!defined('DB_NAME')) define('DB_NAME', $__swCfg['database']);
if (!defined('DB_USER')) define('DB_USER', $__swCfg['username']);
if (!defined('DB_PASS')) define('DB_PASS', $__swCfg['password']);

if (!function_exists('ensureShawwiteSchema')) {
    function ensureShawwiteSchema(PDO $pdo): void {
        $stmt = $pdo->query("SHOW TABLES LIKE 'users'");
        if ($stmt && $stmt->fetch()) {
            return;
        }

        $sqlFile = __DIR__ . '/../database/shawwite.sql';
        if (!file_exists($sqlFile)) {
            return;
        }

        $sql = file_get_contents($sqlFile);
        if (!$sql) {
            return;
        }

        // Hapus CREATE DATABASE dan USE agar skema otomatis memakai database aktif di cloud (Railway/dll.)
        $sql = preg_replace('/^\s*CREATE\s+DATABASE\b.*?;\s*$/mi', '', $sql);
        $sql = preg_replace('/^\s*USE\s+`?[^`;]+`?\s*;\s*$/mi', '', $sql);

        $pdo->exec($sql);
    }
}

if (!function_exists('getDbConnection')) {
    function getDbConnection(): PDO {
        static $pdo = null;
        if ($pdo !== null) {
            return $pdo;
        }

        $cfg  = resolveDbConfig();
        $host = $cfg['host'];
        $port = $cfg['port'];
        $name = $cfg['database'];
        $user = $cfg['username'];
        $pass = $cfg['password'];

        $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', $host, $port, $name);
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];

        try {
            $pdo = new PDO($dsn, $user, $pass, $options);
        } catch (PDOException $e) {
            // Jika database belum dibuat (mis. di localhost baru), buat dulu lalu koneksikan
            try {
                $rootDsn = sprintf('mysql:host=%s;port=%s;charset=utf8mb4', $host, $port);
                $rootPdo = new PDO($rootDsn, $user, $pass, $options);
                $safeName = preg_replace('/[^a-zA-Z0-9_]/', '', $name) ?: 'shawwite';
                $rootPdo->exec("CREATE DATABASE IF NOT EXISTS `{$safeName}` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
                $pdo = new PDO($dsn, $user, $pass, $options);
            } catch (Throwable $e2) {
                throw $e;
            }
        }

        // Otomatis inisialisasi tabel & data awal bila database cloud masih kosong
        ensureShawwiteSchema($pdo);

        return $pdo;
    }
}

return $__swCfg;
