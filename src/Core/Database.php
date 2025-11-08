<?php
// src/Core/Database.php
declare(strict_types=1);

namespace Core;
use PDO; use PDOException;

class Database {
    private static ?PDO $pdo = null;

    public static function pdo(): PDO {
        if (self::$pdo) return self::$pdo;
        $host = $_ENV['DB_HOST'] ?? 'localhost';
        $db   = $_ENV['DB_NAME'] ?? 'agile_readiness';
        $user = $_ENV['DB_USER'] ?? 'root';
        $pass = $_ENV['DB_PASS'] ?? '';
        $dsn = "mysql:host=$host;dbname=$db;charset=utf8mb4";
        $opt = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ];
        try { self::$pdo = new PDO($dsn, $user, $pass, $opt); }
        catch (PDOException $e) { http_response_code(500); echo "DB connection failed: ".$e->getMessage(); exit; }
        return self::$pdo;
    }

    public static function hasColumn(string $table, string $column): bool {
        try{
            $pdo = self::pdo();
            $db = getenv('DB_NAME') ?: '';
            $st = $pdo->prepare("SELECT COUNT(*) c FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=? AND TABLE_NAME=? AND COLUMN_NAME=?");
            $st->execute([$db, $table, $column]);
            $row = $st->fetch();
            return intval($row['c'] ?? 0) > 0;
        } catch (\Throwable $e){
            return false;
        }
    }

    public static function firstExistingColumn(string $table, array $candidates): string {
        foreach($candidates as $c){
            if(self::hasColumn($table, $c)) return $c;
        }
        return 'id';
    }
    public static function orderByExisting(string $table, array $candidates): string {
        $col = self::firstExistingColumn($table, $candidates);
        return "ORDER BY $col, id";
    }
}
