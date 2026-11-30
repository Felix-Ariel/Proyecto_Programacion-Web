<?php
declare(strict_types=1);

/** Escapa texto para HTML (prevención de XSS). Úsese en TODA salida de datos. */
function e(mixed $v): string
{
    return htmlspecialchars((string) $v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** URL relativa a la raíz del proyecto (funciona en subcarpetas como /htdocs/servitech/). */
function base_url(): string
{
    static $base = null;
    if ($base === null) {
        $dir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
        if (basename($dir) === 'api') {
            $dir = dirname($dir);
        }
        $base = rtrim($dir, '/');
    }
    return $base;
}

function url(string $path = ''): string
{
    return base_url() . '/' . ltrim($path, '/');
}

function redirect(string $path): never
{
    header('Location: ' . url($path));
    exit;
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

function flash(string $tipo, string $mensaje): void
{
    $_SESSION['flash'][] = [$tipo, $mensaje];
}

function take_flashes(): array
{
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

/** Valor previo de un campo de formulario (tras un error de validación). */
function old(string $campo, mixed $defecto = ''): string
{
    return e($_POST[$campo] ?? $defecto);
}

function abort(int $code, string $mensaje): never
{
    http_response_code($code);
    if (str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json')) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => false, 'error' => $mensaje], JSON_UNESCAPED_UNICODE);
        exit;
    }
    $titulos = [403 => 'Acceso denegado', 404 => 'No encontrado', 419 => 'Sesión expirada', 500 => 'Error del servidor'];
    if (Auth::user()) {
        page_start($titulos[$code] ?? 'Error');
        echo '<section class="empty-state"><p class="big-code">' . $code . '</p><h1>' . e($titulos[$code] ?? 'Error') . '</h1><p>' . e($mensaje) . '</p><a class="btn" href="' . e(url('dashboard.php')) . '">Volver al inicio</a></section>';
        page_end();
    } else {
        auth_start($titulos[$code] ?? 'Error');
        echo '<h1>' . e($titulos[$code] ?? 'Error') . '</h1><p class="muted">' . e($mensaje) . '</p><a class="btn" href="' . e(url('login.php')) . '">Ir al inicio de sesión</a>';
        auth_end();
    }
    exit;
}

function badge_estado(string $estado): string
{
    $clase = ['Pendiente' => 'b-pend', 'En proceso' => 'b-proc', 'En espera' => 'b-wait', 'Finalizada' => 'b-done',
              'Disponible' => 'b-done', 'Ocupado' => 'b-wait', 'Inactivo' => 'b-off', 'Activo' => 'b-done'][$estado] ?? 'b-off';
    return '<span class="badge ' . $clase . '">' . e($estado) . '</span>';
}

function badge_prioridad(string $p): string
{
    $clase = ['Baja' => 'p-low', 'Media' => 'p-mid', 'Alta' => 'p-high', 'Urgente' => 'p-urg'][$p] ?? 'p-mid';
    return '<span class="prio ' . $clase . '">' . e($p) . '</span>';
}

function fecha_corta(?string $f): string
{
    return $f ? date('d/m/Y', strtotime($f)) : '—';
}

function fecha_hora(?string $f): string
{
    return $f ? date('d/m/Y H:i', strtotime($f)) : '—';
}

function dinero(float|int|string $n): string
{
    return 'RD$ ' . number_format((float) $n, 2, '.', ',');
}

function rol_etiqueta(string $rol): string
{
    return ['administrador' => 'Administrador', 'empleado' => 'Empleado', 'cliente' => 'Cliente'][$rol] ?? $rol;
}

/** Iniciales para el avatar. */
function iniciales(string $nombre): string
{
    $p = preg_split('/\s+/', trim($nombre)) ?: [];
    return mb_strtoupper(mb_substr($p[0] ?? '?', 0, 1) . mb_substr($p[1] ?? '', 0, 1));
}

/** Muestra el error de un campo debajo del input. */
function field_error(array $errors, string $campo): string
{
    return isset($errors[$campo]) ? '<p class="field-error" id="err-' . e($campo) . '" role="alert">' . e($errors[$campo]) . '</p>' : '';
}
