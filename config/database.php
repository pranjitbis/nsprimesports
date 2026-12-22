<?php
/**
 * NS Prime Sports - Database Configuration
 * Compatible with PHP 8.1+, MySQL 5.7+/8.0+, Cloud MySQL (SSL), and Vercel Serverless SQLite Demo Fallback.
 */

define('DB_HOST', getenv('DB_HOST') ?: '127.0.0.1');
define('DB_PORT', getenv('DB_PORT') ?: '3306');
define('DB_NAME', getenv('DB_NAME') ?: 'ns_prime_sports');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') !== false ? getenv('DB_PASS') : 'maharMilan@33221');
define('DB_CHARSET', 'utf8mb4');
define('DB_SSL', in_array(strtolower((string)(getenv('DB_SSL') ?: '')), ['1', 'true', 'yes', 'on'], true));

if (!class_exists('NsSqliteCompatPDO')) {
    /**
     * Lightweight SQLite PDO adapter translating common MySQL queries for zero-config Vercel preview.
     */
    class NsSqliteCompatPDO extends PDO {
        public static function translateSql(string $sql): string {
            $trim = ltrim($sql);

            // 1. SHOW COLUMNS FROM `table` / table
            if (preg_match('/^SHOW\s+COLUMNS\s+FROM\s+`?([a-zA-Z0-9_]+)`?/i', $trim, $m)) {
                return "SELECT name FROM pragma_table_info('{$m[1]}')";
            }

            // 2. DESCRIBE `table`
            if (preg_match('/^DESCRIBE\s+`?([a-zA-Z0-9_]+)`?/i', $trim, $m)) {
                return "SELECT name FROM pragma_table_info('{$m[1]}')";
            }

            // 3. SHOW TABLES
            if (preg_match('/^SHOW\s+TABLES\b/i', $trim)) {
                return "SELECT name FROM sqlite_master WHERE type='table' ORDER BY name";
            }

            // 4. DATE_SUB(NOW(), INTERVAL N UNIT) / DATE_ADD(NOW(), INTERVAL N UNIT)
            $sql = preg_replace_callback(
                '/DATE_(SUB|ADD)\(\s*NOW\(\)\s*,\s*INTERVAL\s+(\d+)\s+([A-Z]+)\s*\)/i',
                function ($m) {
                    $sign = strtoupper($m[1]) === 'SUB' ? '-' : '+';
                    $unit = strtolower($m[3]);
                    if (!str_ends_with($unit, 's')) {
                        $unit .= 's';
                    }
                    return "datetime('now', 'localtime', '{$sign}{$m[2]} {$unit}')";
                },
                $sql
            );

            // 5. RAND() -> RANDOM()
            $sql = preg_replace('/\bRAND\(\)/i', 'RANDOM()', $sql);

            // 5b. MySQL GROUP_CONCAT(expr [ORDER BY ...] SEPARATOR 'x') -> SQLite GROUP_CONCAT(expr, 'x')
            $sql = preg_replace('/GROUP_CONCAT\(\s*(.+?)(?:\s+ORDER\s+BY\s+[^)]+?)?\s+SEPARATOR\s+(\'(?:[^\']|\'\')*\')\s*\)/is', 'GROUP_CONCAT($1, $2)', $sql);

            // 6. INSERT ... ON DUPLICATE KEY UPDATE ... -> ON CONFLICT(...) DO UPDATE SET ...
            if (preg_match('/\bON\s+DUPLICATE\s+KEY\s+UPDATE\b/i', $sql)) {
                $conflictMap = [
                    'website_settings'         => 'setting_key',
                    'email_unsubscribes'       => 'email',
                    'notification_preferences' => 'user_id',
                    'invoices'                 => 'order_id',
                    'users'                    => 'email',
                    'admins'                   => 'username',
                    'coupons'                  => 'code',
                    'categories'               => 'slug',
                    'products'                 => 'sku',
                    'orders'                   => 'order_number',
                ];
                $conflictCol = 'id';
                if (preg_match('/INSERT\s+(?:IGNORE\s+)?INTO\s+`?([a-zA-Z0-9_]+)`?/i', $sql, $tm)) {
                    $tbl = strtolower($tm[1]);
                    $conflictCol = $conflictMap[$tbl] ?? 'id';
                }
                $sql = preg_replace(
                    '/\bON\s+DUPLICATE\s+KEY\s+UPDATE\b/i',
                    "ON CONFLICT({$conflictCol}) DO UPDATE SET",
                    $sql
                );
            }

            // 7. ALTER TABLE ... ADD COLUMN ... AFTER ... / ENUM(...)
            if (preg_match('/^\s*ALTER\s+TABLE\b/i', $sql)) {
                $sql = preg_replace('/ENUM\s*\([^)]+\)/i', 'TEXT', $sql);
                $sql = preg_replace('/\s+AFTER\s+`?[a-zA-Z0-9_]+`?/i', '', $sql);
            }

            // 8. CREATE TABLE IF NOT EXISTS MySQLisms
            if (preg_match('/^\s*CREATE\s+TABLE\b/i', $sql)) {
                $sql = preg_replace('/\b(?:BIG|TINY|SMALL|MEDIUM)?INT(?:\(\d+\))?\s+(?:UNSIGNED\s+)?(?:NOT\s+NULL\s+)?AUTO_INCREMENT\s+PRIMARY\s+KEY/i', 'INTEGER PRIMARY KEY AUTOINCREMENT', $sql);
                $sql = preg_replace('/ENUM\s*\([^)]+\)/i', 'TEXT', $sql);
                $sql = preg_replace('/ON\s+UPDATE\s+CURRENT_TIMESTAMP/i', '', $sql);
                $sql = preg_replace('/\)\s*ENGINE=[^;]+/i', ')', $sql);
            }

            return $sql;
        }

        public function prepare(string $query, array $options = []): PDOStatement|false {
            return parent::prepare(self::translateSql($query), $options);
        }

        public function query(string $query, ?int $fetchMode = null, mixed ...$fetchModeArgs): PDOStatement|false {
            $translated = self::translateSql($query);
            if ($fetchMode === null) {
                return parent::query($translated);
            }
            return parent::query($translated, $fetchMode, ...$fetchModeArgs);
        }

        public function exec(string $statement): int|false {
            return parent::exec(self::translateSql($statement));
        }
    }
}

/**
 * Format MySQL DATE_FORMAT string to PHP date() output
 */
function nsSqliteDateFormat(?string $dt, string $mysqlFmt): string {
    if (!$dt) return '';
    $ts = strtotime($dt);
    if ($ts === false) return '';
    $phpFmt = strtr($mysqlFmt, [
        '%Y' => 'Y',
        '%y' => 'y',
        '%m' => 'm',
        '%c' => 'n',
        '%d' => 'd',
        '%e' => 'j',
        '%b' => 'M',
        '%M' => 'F',
        '%H' => 'H',
        '%h' => 'h',
        '%i' => 'i',
        '%s' => 's',
        '%p' => 'A',
    ]);
    return date($phpFmt, $ts);
}

/**
 * Verify that a SQLite file exists, is non-empty and passes SQLite's quick_check.
 */
function nsIsSqliteFileUsable(string $path): bool {
    if (!is_file($path) || (@filesize($path) === 0)) {
        return false;
    }

    try {
        $probe = new PDO('sqlite:' . $path, null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        ]);
        $result = $probe->query('PRAGMA quick_check')->fetchColumn();
        $probe = null;
        return strtolower(trim((string)$result)) === 'ok';
    } catch (Throwable $e) {
        return false;
    }
}

/**
 * Atomically seed the temp SQLite work file from the bundled demo database.
 */
function nsSeedSqliteWorkFile(string $seedPath, string $workPath): bool {
    if (!is_file($seedPath)) {
        return false;
    }

    $tmpPath = $workPath . '.tmp.' . getmypid() . '.' . bin2hex(random_bytes(4));
    if (!@copy($seedPath, $tmpPath)) {
        @unlink($tmpPath);
        return false;
    }

    if (!nsIsSqliteFileUsable($tmpPath)) {
        @unlink($tmpPath);
        return false;
    }

    if (!@rename($tmpPath, $workPath)) {
        @unlink($tmpPath);
        return nsIsSqliteFileUsable($workPath);
    }

    return true;
}

/**
 * Remove a corrupted work database and its SQLite journal sidecar files.
 */
function nsResetSqliteWorkFile(string $workPath): void {
    foreach ([$workPath, $workPath . '-journal', $workPath . '-wal', $workPath . '-shm'] as $file) {
        if (is_file($file)) {
            @unlink($file);
        }
    }
}

/**
 * Open writable SQLite demo database (copied into temp dir for read-only serverless hosts like Vercel).
 */
function nsOpenSqliteDemoPDO(): PDO {
    $seedPath = __DIR__ . '/demo.sqlite';
    $workPath = rtrim(sys_get_temp_dir(), '/\\') . '/ns_prime_demo_v1.sqlite';

    // Recover automatically from a partially copied/corrupted temp database
    if (!nsIsSqliteFileUsable($workPath)) {
        nsResetSqliteWorkFile($workPath);
        if (!nsSeedSqliteWorkFile($seedPath, $workPath)) {
            $workPath = $seedPath;
        }
    }

    $pdo = new NsSqliteCompatPDO('sqlite:' . $workPath, null, null, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $pdo->exec('PRAGMA busy_timeout = 3000;');
    $pdo->sqliteCreateFunction('NOW', static fn() => date('Y-m-d H:i:s'), 0);
    $pdo->sqliteCreateFunction('CURDATE', static fn() => date('Y-m-d'), 0);
    $pdo->sqliteCreateFunction('DATE_FORMAT', static fn(?string $dt, string $fmt) => nsSqliteDateFormat($dt, $fmt), 2);
    $pdo->sqliteCreateFunction('IF', static fn($cond, $t, $f) => $cond ? $t : $f, 3);

    return $pdo;
}

/**
 * Get PDO Database Connection
 * Uses singleton pattern to reuse connection across request
 */
function getDB(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $hasExplicitHost = (getenv('DB_HOST') !== false && trim((string)getenv('DB_HOST')) !== '');
        $isVercel = (bool)getenv('VERCEL') || (bool)getenv('NOW_REGION');
        $hasDemoSqlite = is_file(__DIR__ . '/demo.sqlite') && class_exists('PDO') && in_array('sqlite', PDO::getAvailableDrivers(), true);

        // On Vercel without an external DB_HOST configured, boot immediately with bundled demo SQLite DB
        if ($isVercel && !$hasExplicitHost && $hasDemoSqlite) {
            $pdo = nsOpenSqliteDemoPDO();
            return $pdo;
        }

        $dsn = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci"
        ];
        if (DB_SSL && defined('PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT')) {
            $options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = false;
        }

        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            // If default local 127.0.0.1 MySQL is unavailable and demo SQLite exists, fall back cleanly
            if (!$hasExplicitHost && $hasDemoSqlite) {
                error_log("MySQL unavailable (" . $e->getMessage() . "), falling back to SQLite demo DB.");
                $pdo = nsOpenSqliteDemoPDO();
                return $pdo;
            }

            error_log("Database Connection Error: " . $e->getMessage());
            die("<div style='font-family:sans-serif;padding:30px;background:#121212;color:#fff;border-left:5px solid #E50914;max-width:650px;margin:50px auto;border-radius:8px;'>
                <h2 style='color:#E50914;margin-top:0;'>NS Prime Sports - Database Connection Error</h2>
                <p>Could not connect to the database. Please verify your credentials in <code>config/database.php</code> or Vercel Environment Variables (<code>DB_HOST</code>, <code>DB_USER</code>, <code>DB_PASS</code>, <code>DB_NAME</code>).</p>
                <p style='color:#aaa;font-size:13px;'>Error: " . htmlspecialchars($e->getMessage()) . "</p>
            </div>");
        }
    }
    return $pdo;
}
