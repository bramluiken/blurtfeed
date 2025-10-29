<?php

namespace BlurtFeed\Core;

use PDO;
use PDOException;

class Database {
    private static ?PDO $pdo = null;

    public static function connect(array $config): void {
        $dsn = sprintf(
            'pgsql:host=%s;port=%d;dbname=%s',
            $config['host'],
            $config['port'] ?? 5432,
            $config['database']
        );

        try {
            self::$pdo = new PDO(
                $dsn,
                $config['username'],
                $config['password'],
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false
                ]
            );
        } catch (PDOException $e) {
            throw new \RuntimeException('Database connection failed: ' . $e->getMessage());
        }
    }

    public static function get(): PDO {
        if (self::$pdo === null) {
            throw new \RuntimeException('Database not connected. Call connect() first.');
        }
        return self::$pdo;
    }

    public static function query(string $sql, array $params = []): \PDOStatement {
        $stmt = self::get()->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }

    public static function fetchOne(string $sql, array $params = []): ?array {
        $stmt = self::query($sql, $params);
        $result = $stmt->fetch();
        return $result ?: null;
    }

    public static function fetchAll(string $sql, array $params = []): array {
        $stmt = self::query($sql, $params);
        return $stmt->fetchAll();
    }

    public static function insert(string $table, array $data): int {
        // Validate table name against whitelist
        if (!Security::validateTableName($table)) {
            throw new \InvalidArgumentException("Invalid table name: $table");
        }

        $columns = array_keys($data);
        $placeholders = array_map(fn($col) => ":$col", $columns);

        $sql = sprintf(
            'INSERT INTO %s (%s) VALUES (%s) RETURNING id',
            $table,
            implode(', ', $columns),
            implode(', ', $placeholders)
        );

        $stmt = self::query($sql, $data);
        return (int) $stmt->fetchColumn();
    }

    public static function update(string $table, array $data, string $where, array $whereParams = []): int {
        // Validate table name against whitelist
        if (!Security::validateTableName($table)) {
            throw new \InvalidArgumentException("Invalid table name: $table");
        }

        $sets = array_map(fn($col) => "$col = :$col", array_keys($data));

        $sql = sprintf(
            'UPDATE %s SET %s WHERE %s',
            $table,
            implode(', ', $sets),
            $where
        );

        $stmt = self::query($sql, array_merge($data, $whereParams));
        return $stmt->rowCount();
    }

    public static function delete(string $table, string $where, array $whereParams = []): int {
        // Validate table name against whitelist
        if (!Security::validateTableName($table)) {
            throw new \InvalidArgumentException("Invalid table name: $table");
        }

        $sql = sprintf('DELETE FROM %s WHERE %s', $table, $where);
        $stmt = self::query($sql, $whereParams);
        return $stmt->rowCount();
    }

    public static function beginTransaction(): void {
        self::get()->beginTransaction();
    }

    public static function commit(): void {
        self::get()->commit();
    }

    public static function rollback(): void {
        self::get()->rollBack();
    }

    public static function testConnection(array $config): bool {
        try {
            $dsn = sprintf(
                'pgsql:host=%s;port=%d;dbname=%s',
                $config['host'],
                $config['port'] ?? 5432,
                $config['database']
            );

            $pdo = new PDO(
                $dsn,
                $config['username'],
                $config['password'],
                [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
            );

            $pdo = null; // Close connection
            return true;
        } catch (PDOException $e) {
            return false;
        }
    }
}
