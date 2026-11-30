<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';
Auth::require(Auth::ADMIN);

$k = ReporteRepo::kpis();
$rend = ReporteRepo::rendimientoEmpleados();
$top = ReporteRepo::topServicios(8);
page_start('Reportes y estadísticas', 'reportes', [
    'subtitle' => 'Indicadores generales de la operación.',
    'actions' => '<button type="button" class="btn" data-print>Imprimir</button> <a class="btn" href="' . e(url('reportes_csv.php')) . '">' . icon('download') . ' Exportar CSV</a>',
]);
?>
<section class="kpi-grid" aria-label="Indicadores generales">
  <div class="kpi"><span class="kpi-label">Clientes registrados</span><strong class="kpi-value"><?= (int) $k['clientes_total'] ?></strong><span class="kpi-note"><?= (int) $k['clientes_activos'] ?> activos</span></div>
  <div class="kpi"><span class="kpi-label">Total de solicitudes</span><strong class="kpi-value"><?= (int) $k['solicitudes_total'] ?></strong></div>
  <div class="kpi tone-warn"><span class="kpi-label">Pendientes</span><strong class="kpi-value"><?= (int) $k['pendientes'] ?></strong><span class="kpi-note"><?= (int) $k['en_proceso'] ?> en proceso · <?= (int) $k['en_espera'] ?> en espera</span></div>
  <div class="kpi tone-ok"><span class="kpi-label">Finalizadas</span><strong class="kpi-value"><?= (int) $k['finalizadas'] ?></strong><span class="kpi-note"><?= e((string) $k['porcentaje_finalizadas']) ?>% del total</span></div>
  <div class="kpi"><span class="kpi-label">Ingresos (finalizadas)</span><strong class="kpi-value kpi-money"><?= e(dinero($k['ingresos_finalizados'])) ?></strong></div>
</section>

<div class="grid-main">
  <section class="card">
    <h2 class="card-title">Solicitudes por estado</h2>
    <figure class="chart" data-chart="donut" data-endpoint="api/reportes.php" data-key="por_estado" aria-label="Solicitudes por estado"></figure>
  </section>
  <section class="card">
    <h2 class="card-title">Solicitudes por prioridad</h2>
    <figure class="chart" data-chart="column" data-endpoint="api/reportes.php" data-key="por_prioridad" data-palette="prio" aria-label="Solicitudes por prioridad"></figure>
  </section>
  <section class="card">
    <h2 class="card-title">Servicios más solicitados</h2>
    <figure class="chart" data-chart="hbar" data-endpoint="api/reportes.php" data-key="top_servicios" aria-label="Servicios más solicitados"></figure>
  </section>
  <section class="card">
    <h2 class="card-title">Evolución de los últimos 6 meses</h2>
    <figure class="chart" data-chart="column" data-endpoint="api/reportes.php" data-key="por_mes" aria-label="Solicitudes por mes"></figure>
  </section>
</div>

<section class="card">
  <h2 class="card-title">Rendimiento por empleado</h2>
  <div class="table-wrap"><table class="table stack">
    <thead><tr><th>Empleado</th><th>Especialidad</th><th>Asignadas</th><th>Finalizadas</th><th>Activas</th><th>Efectividad</th><th>Tiempo promedio</th></tr></thead>
    <tbody>
    <?php foreach ($rend as $r): ?>
      <tr>
        <td data-label="Empleado"><strong><?= e($r['nombre']) ?></strong></td>
        <td data-label="Especialidad"><?= e($r['especialidad']) ?></td>
        <td data-label="Asignadas"><?= $r['asignadas'] ?></td>
        <td data-label="Finalizadas"><?= $r['finalizadas'] ?></td>
        <td data-label="Activas"><?= $r['activas'] ?></td>
        <td data-label="Efectividad">
          <div class="meter" role="img" aria-label="<?= e((string) $r['efectividad']) ?> por ciento"><span data-w="<?= (int) round($r['efectividad']) ?>"></span></div>
          <small><?= e((string) $r['efectividad']) ?>%</small>
        </td>
        <td data-label="Tiempo promedio"><?= $r['horas_promedio'] !== null ? e((string) $r['horas_promedio']) . ' h' : '—' ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
</section>
<?php page_end(['charts.js']);
