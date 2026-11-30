<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';
$u = Auth::require();

function kpi(string $label, string|int|float $valor, string $nota = '', string $tono = ''): void
{
    echo '<div class="kpi ' . e($tono) . '"><span class="kpi-label">' . e($label) . '</span><strong class="kpi-value">' . e((string) $valor) . '</strong>';
    echo $nota !== '' ? '<span class="kpi-note">' . e($nota) . '</span>' : '';
    echo '</div>';
}

function tabla_reciente(array $filas, bool $mostrarCliente, bool $mostrarEmpleado): void
{
    if (!$filas) {
        echo '<p class="muted pad">Todavía no hay solicitudes para mostrar.</p>';
        return;
    }
    echo '<div class="table-wrap"><table class="table stack"><thead><tr><th>N.º</th>';
    echo $mostrarCliente ? '<th>Cliente</th>' : '';
    echo '<th>Servicio</th><th>Prioridad</th><th>Estado</th>';
    echo $mostrarEmpleado ? '<th>Responsable</th>' : '';
    echo '<th>Fecha</th><th><span class="sr-only">Acciones</span></th></tr></thead><tbody>';
    foreach ($filas as $s) {
        echo '<tr><td data-label="N.º">#' . (int) $s['id'] . '</td>';
        echo $mostrarCliente ? '<td data-label="Cliente">' . e($s['cliente']) . '</td>' : '';
        echo '<td data-label="Servicio">' . e($s['servicio']) . '</td>';
        echo '<td data-label="Prioridad">' . badge_prioridad($s['prioridad']) . '</td>';
        echo '<td data-label="Estado">' . badge_estado($s['estado']) . '</td>';
        echo $mostrarEmpleado ? '<td data-label="Responsable">' . e($s['empleado'] ?? 'Sin asignar') . '</td>' : '';
        echo '<td data-label="Fecha">' . e(fecha_corta($s['fecha'])) . '</td>';
        echo '<td class="actions"><a class="btn btn-sm" href="' . e(url('solicitud_ver.php?id=' . (int) $s['id'])) . '">Ver</a></td></tr>';
    }
    echo '</tbody></table></div>';
}

$scripts = [];

if ($u['rol'] === Auth::ADMIN) {
    $k = ReporteRepo::kpis();
    $recientes = SolicitudRepo::listar([], [], 6);
    $sinAsignar = SolicitudRepo::listar(['empleado_id' => 'sin'], [], 100);
    $sinAsignar = array_filter($sinAsignar, fn($s) => $s['estado'] !== 'Finalizada');
    page_start('Panel principal', 'dashboard', ['subtitle' => 'Resumen general de la operación.', 'actions' => '<a class="btn btn-primary" href="' . e(url('solicitud_form.php')) . '">' . icon('plus') . ' Nueva solicitud</a>']);
    echo '<section class="kpi-grid" aria-label="Indicadores">';
    kpi('Clientes activos', $k['clientes_activos'], $k['clientes_total'] . ' registrados');
    kpi('Total de solicitudes', $k['solicitudes_total']);
    kpi('Pendientes', $k['pendientes'], $k['sin_asignar'] . ' sin asignar', 'tone-warn');
    kpi('En proceso', $k['en_proceso'], $k['en_espera'] . ' en espera', 'tone-info');
    kpi('Finalizadas', $k['finalizadas'], $k['porcentaje_finalizadas'] . '% del total', 'tone-ok');
    kpi('Empleados disponibles', $k['empleados_disponibles'], 'de ' . $k['empleados_total'] . ' empleados');
    echo '</section>';
    ?>
    <div class="grid-main">
      <section class="card">
        <h2 class="card-title">Solicitudes por estado</h2>
        <figure class="chart" data-chart="donut" data-endpoint="api/reportes.php" data-key="por_estado" aria-label="Gráfico de solicitudes por estado"></figure>
      </section>
      <section class="card">
        <h2 class="card-title">Solicitudes por mes</h2>
        <figure class="chart" data-chart="column" data-endpoint="api/reportes.php" data-key="por_mes" aria-label="Gráfico de solicitudes por mes"></figure>
      </section>
    </div>
    <?php if ($sinAsignar): ?>
    <div class="alert alert-warning" role="status"><?= count($sinAsignar) ?> solicitud(es) activa(s) esperan un responsable. <a class="link" href="<?= e(url('solicitudes.php?empleado=sin')) ?>">Asignarlas ahora</a></div>
    <?php endif; ?>
    <section class="card">
      <div class="card-head"><h2 class="card-title">Solicitudes recientes</h2><a class="link" href="<?= e(url('solicitudes.php')) ?>">Ver todas</a></div>
      <?php tabla_reciente($recientes, true, true); ?>
    </section>
    <?php
    $scripts = ['charts.js'];
} elseif ($u['rol'] === Auth::EMPLEADO) {
    $alc = Policy::alcance($u);
    $c = SolicitudRepo::conteoPorEstado($alc);
    $emp = EmpleadoRepo::find((int) $u['empleado_id']);
    $activas = array_values(array_filter(SolicitudRepo::listar([], $alc, 100), fn($s) => $s['estado'] !== 'Finalizada'));
    page_start('Mi panel', 'dashboard', ['subtitle' => 'Hola, ' . $u['nombre'] . '. Estas son sus solicitudes asignadas.']);
    echo '<section class="kpi-grid" aria-label="Indicadores">';
    kpi('Asignadas', array_sum($c));
    kpi('Pendientes', $c['Pendiente'], '', 'tone-warn');
    kpi('En proceso', $c['En proceso'], $c['En espera'] . ' en espera', 'tone-info');
    kpi('Finalizadas', $c['Finalizada'], '', 'tone-ok');
    kpi('Mi disponibilidad', $emp['estado'] ?? '—', $emp['especialidad'] ?? '');
    echo '</section>';
    echo '<section class="card"><div class="card-head"><h2 class="card-title">Solicitudes activas</h2><a class="link" href="' . e(url('solicitudes.php')) . '">Ver todas</a></div>';
    tabla_reciente($activas, true, false);
    echo '</section>';
} else {
    $alc = Policy::alcance($u);
    $c = SolicitudRepo::conteoPorEstado($alc);
    $recientes = SolicitudRepo::listar([], $alc, 8);
    page_start('Inicio', 'dashboard', ['subtitle' => 'Bienvenido, ' . $u['nombre'] . '.', 'actions' => '<a class="btn btn-primary" href="' . e(url('solicitud_form.php')) . '">' . icon('plus') . ' Nueva solicitud</a>']);
    echo '<section class="kpi-grid" aria-label="Indicadores">';
    kpi('Mis solicitudes', array_sum($c));
    kpi('Pendientes', $c['Pendiente'], '', 'tone-warn');
    kpi('En proceso', $c['En proceso'], $c['En espera'] . ' en espera', 'tone-info');
    kpi('Finalizadas', $c['Finalizada'], '', 'tone-ok');
    echo '</section>';
    echo '<section class="card"><div class="card-head"><h2 class="card-title">Historial reciente</h2><a class="link" href="' . e(url('solicitudes.php')) . '">Ver todas</a></div>';
    tabla_reciente($recientes, false, true);
    echo '</section>';
}
page_end($scripts);
