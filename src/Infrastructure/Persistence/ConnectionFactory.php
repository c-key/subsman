<?php
declare(strict_types=1);
namespace SubsMan\Infrastructure\Persistence;

use PDO;

final class ConnectionFactory
{
    public static function accounts(string $file): PDO
    {
        return self::open($file, 'accounts');
    }

    public static function contracts(string $file): PDO
    {
        return self::open($file, 'user');
    }

    private static function open(string $file, string $schema): PDO
    {
        $db = new PDO('sqlite:' . $file, options: [
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        ]);
        $db->exec('PRAGMA foreign_keys=ON; PRAGMA busy_timeout=5000');
        (new SqliteMigrator(dirname(__DIR__, 3) . '/sql/migrations/' . $schema))->migrate($db);
        return $db;
    }
}
