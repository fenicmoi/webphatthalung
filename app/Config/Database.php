<?php

namespace Config;

use CodeIgniter\Database\Config;

/**
 * Database Configuration
 */
class Database extends Config
{
    /**
     * The directory that holds the Migrations
     * and Seeds directories.
     */
    public string $filesPath = APPPATH . 'Database' . DIRECTORY_SEPARATOR;

    /**
     * Lets you choose which connection group to
     * use if no other is specified.
     */
    public string $defaultGroup = 'default';

    /**
     * The default database connection.
     */
    public array $default = [
        'DSN'      => '',
        'hostname' => 'localhost',
        'username' => '',
        'password' => '',
        'database' => '',
        'DBDriver' => 'MySQLi',
        'DBPrefix' => '',
        'pConnect' => false,
        'DBDebug'  => true,
        'charset'  => 'utf8',
        'DBCollat' => 'utf8_general_ci',
        'swapPre'  => '',
        'encrypt'  => false,
        'compress' => false,
        'strictOn' => false,
        'failover' => [],
        'port'     => 3306,
    ];

    /**
     * This database connection is used when
     * running PHPUnit database tests.
     */
    public array $tests = [
        'DSN'         => '',
        'hostname'    => '127.0.0.1',
        'username'    => '',
        'password'    => '',
        'database'    => ':memory:',
        'DBDriver'    => 'SQLite3',
        'DBPrefix'    => 'db_',  // Needed to ensure we're working correctly with prefixes live. DO NOT REMOVE FOR CI DEVS
        'pConnect'    => false,
        'DBDebug'     => true,
        'charset'     => 'utf8',
        'DBCollat'    => 'utf8_general_ci',
        'swapPre'     => '',
        'encrypt'     => false,
        'compress'    => false,
        'strictOn'    => false,
        'failover'    => [],
        'port'        => 3306,
        'foreignKeys' => true,
        'busyTimeout' => 1000,
    ];

    public function __construct()
    {
        parent::__construct();

        // Ensure that we always set the database group to 'tests' if automated test suite
        if (defined('ENVIRONMENT') && ENVIRONMENT === 'testing') {
            $this->defaultGroup = 'tests';
            return;
        }

        // ตรวจสอบว่ากำลังทำงานอยู่บน Localhost หรือ Server จริง (Production)
        $host = $_SERVER['HTTP_HOST'] ?? $_SERVER['SERVER_NAME'] ?? '';
        $isLocal = false;

        if (
            in_array($host, ['localhost', 'localhost:8080', '127.0.0.1', '::1'], true) ||
            (is_string($host) && (substr($host, -6) === '.local' || substr($host, -5) === '.test')) ||
            (is_cli() && (DIRECTORY_SEPARATOR === '\\' || strpos(__DIR__, 'wamp64') !== false))
        ) {
            $isLocal = true;
        }

        // หากระบุใน environment ชัดเจนว่าเป็น development
        if (defined('ENVIRONMENT') && ENVIRONMENT === 'development' && $host === 'localhost') {
            $isLocal = true;
        }

        // กรณีรันบน Hosting จริง (ไม่ใช่ Localhost) ให้สลับไปใช้ฐานข้อมูล Production อัตโนมัติ
        if (!$isLocal) {
            $envHost = env('database.default.hostname');
            $envUser = env('database.default.username');
            $envPass = env('database.default.password');
            $envDb   = env('database.default.database');

            // โหลดค่าฐานข้อมูล Production จาก .env หรือไฟล์ local override (app/Config/Database.local.php ที่ไม่อยู่ใน Git)
            $localProdFile = __DIR__ . DIRECTORY_SEPARATOR . 'Database.local.php';
            $localProd = is_file($localProdFile) ? (require $localProdFile) : [];

            $this->default['hostname'] = !empty($envHost) ? $envHost : ($localProd['hostname'] ?? 'localhost');
            $this->default['username'] = (!empty($envUser) && $envUser !== 'root') ? $envUser : ($localProd['username'] ?? '');
            $this->default['password'] = !empty($envPass) ? $envPass : ($localProd['password'] ?? '');
            $this->default['database'] = (!empty($envDb) && $envDb !== 'phatthalun_2026db') ? $envDb : ($localProd['database'] ?? 'phatthalun_newdb2026');
            $this->default['DBDebug']  = false;
        }
    }
}
