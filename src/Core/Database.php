<?php
declare(strict_types=1);

/** Seluruh akses basis data lewat PDO prepared statement (NFR-21). */
final class Database
{
    private static ?PDO $pdo = null;

    public static function pdo(): PDO
    {
        return self::$pdo ??= new PDO(
            sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
                Konfigurasi::ambil('db_host'), Konfigurasi::ambil('db_port'), Konfigurasi::ambil('db_nama')),
            Konfigurasi::ambil('db_pengguna'),
            Konfigurasi::ambil('db_sandi'),
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]
        );
    }

    public static function jalankan(string $sql, array $param = []): PDOStatement
    {
        $stmt = self::pdo()->prepare($sql);
        foreach ($param as $k => $v) {
            $tipe = match (true) {
                is_int($v) => PDO::PARAM_INT,
                is_bool($v) => PDO::PARAM_INT,
                $v === null => PDO::PARAM_NULL,
                default => PDO::PARAM_STR,
            };
            $stmt->bindValue(is_int($k) ? $k + 1 : $k, is_bool($v) ? (int) $v : $v, $tipe);
        }
        $stmt->execute();
        return $stmt;
    }

    public static function satu(string $sql, array $param = []): ?array
    {
        return self::jalankan($sql, $param)->fetch() ?: null;
    }

    public static function semua(string $sql, array $param = []): array
    {
        return self::jalankan($sql, $param)->fetchAll();
    }

    public static function nilai(string $sql, array $param = []): mixed
    {
        return self::jalankan($sql, $param)->fetchColumn();
    }

    public static function idTerakhir(): int
    {
        return (int) self::pdo()->lastInsertId();
    }

    public static function transaksi(callable $kerja): mixed
    {
        $pdo = self::pdo();
        if ($pdo->inTransaction()) {
            return $kerja();
        }
        $pdo->beginTransaction();
        try {
            $hasil = $kerja();
            $pdo->commit();
            return $hasil;
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }
}
