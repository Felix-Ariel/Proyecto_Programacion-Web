<?php
declare(strict_types=1);

/** Reglas de autorización sobre solicitudes (control de acceso según el rol). */
final class Policy
{
    public static function verSolicitud(array $u, array $s): bool
    {
        return match ($u['rol']) {
            Auth::ADMIN => true,
            Auth::EMPLEADO => $u['empleado_id'] !== null && (int) $s['empleado_id'] === (int) $u['empleado_id'],
            Auth::CLIENTE => $u['cliente_id'] !== null && (int) $s['cliente_id'] === (int) $u['cliente_id'],
            default => false,
        };
    }

    public static function cambiarEstado(array $u, array $s): bool
    {
        if ($u['rol'] === Auth::ADMIN) {
            return true;
        }
        // El empleado solo actualiza sus solicitudes asignadas y no reabre las finalizadas.
        return $u['rol'] === Auth::EMPLEADO && self::verSolicitud($u, $s) && $s['estado'] !== 'Finalizada';
    }

    public static function asignar(array $u): bool
    {
        return $u['rol'] === Auth::ADMIN;
    }

    /** Filtro de alcance para listados: cada rol ve solo lo que le corresponde. */
    public static function alcance(array $u): array
    {
        return match ($u['rol']) {
            Auth::EMPLEADO => ['empleado_id' => (int) ($u['empleado_id'] ?? 0)],
            Auth::CLIENTE => ['cliente_id' => (int) ($u['cliente_id'] ?? 0)],
            default => [],
        };
    }
}
