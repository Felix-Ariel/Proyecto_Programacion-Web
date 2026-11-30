<?php
declare(strict_types=1);

final class ServicioRepo
{
    public static function todos(bool $soloActivos = false): array
    {
        return Database::all(
            'SELECT s.*, (SELECT COUNT(*) FROM solicitudes x WHERE x.servicio_id = s.id) AS solicitudes
             FROM servicios s' . ($soloActivos ? ' WHERE s.activo = 1' : '') . ' ORDER BY s.nombre'
        );
    }

    public static function find(int $id): ?array
    {
        return Database::one('SELECT * FROM servicios WHERE id = :id', [':id' => $id]);
    }

    public static function nombreExiste(string $nombre, int $excluirId = 0): bool
    {
        return Database::value('SELECT COUNT(*) FROM servicios WHERE LOWER(nombre) = :n AND id <> :id', [':n' => mb_strtolower($nombre), ':id' => $excluirId]) > 0;
    }

    public static function crear(array $d): void
    {
        Database::run('INSERT INTO servicios (nombre, descripcion, precio, activo) VALUES (:n, :d, :p, 1)',
            [':n' => $d['nombre'], ':d' => $d['descripcion'] ?: null, ':p' => $d['precio']]);
    }

    public static function actualizar(int $id, array $d): void
    {
        Database::run('UPDATE servicios SET nombre = :n, descripcion = :d, precio = :p WHERE id = :id',
            [':n' => $d['nombre'], ':d' => $d['descripcion'] ?: null, ':p' => $d['precio'], ':id' => $id]);
    }

    public static function setActivo(int $id, bool $activo): void
    {
        Database::run('UPDATE servicios SET activo = :a WHERE id = :id', [':a' => $activo ? 1 : 0, ':id' => $id]);
    }

    public static function eliminar(int $id): bool
    {
        if ((int) Database::value('SELECT COUNT(*) FROM solicitudes WHERE servicio_id = :id', [':id' => $id]) > 0) {
            return false;
        }
        Database::run('DELETE FROM servicios WHERE id = :id', [':id' => $id]);
        return true;
    }
}
