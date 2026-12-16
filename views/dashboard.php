<?php
$cards = [
    ['label' => 'Productos activos', 'value' => $s['n'], 'hint' => 'Ítems registrados', 'alert' => false],
    ['label' => 'Unidades en stock', 'value' => $s['units'], 'hint' => 'Existencia total', 'alert' => false],
    ['label' => 'Valorización', 'value' => '$ ' . number_format((float)$s['value'], 2, ',', '.'), 'hint' => 'Valor estimado en stock', 'alert' => false],
    ['label' => 'Reposición pendiente', 'value' => $s['low'], 'hint' => 'Stock menor o igual al mínimo', 'alert' => (int)$s['low'] > 0],
];

$catLabels = array_map(fn($row) => (string)$row['category'], $byCategory ?? []);
$catValues = array_map(fn($row) => round((float)$row['value'], 2), $byCategory ?? []);
$catUnits  = array_map(fn($row) => (int)$row['units'], $byCategory ?? []);
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
  <div>
    <h1 class="h3 mb-1">Panel de gestión</h1>
    <p class="text-muted small mb-0">Resumen general del inventario actual.</p>
  </div>
  <div class="d-flex flex-wrap gap-2">
    <a class="btn btn-primary" href="?page=products">Productos</a>
    <a class="btn btn-outline-secondary" href="?page=movements">Movimientos</a>
    <a class="btn btn-outline-success" href="?action=csv">Exportar CSV</a>
  </div>
</div>

<div class="row g-3 mb-4">
  <?php foreach ($cards as $c): ?>
    <div class="col-sm-6 col-xl-3">
      <div class="card p-3 h-100 <?= $c['alert'] ? 'border-danger-subtle' : '' ?>">
        <div class="text-muted small fw-medium"><?= e($c['label']) ?></div>
        <div class="stat-value my-1 <?= $c['alert'] ? 'text-danger' : '' ?>"><?= e($c['value']) ?></div>
        <div class="text-muted small"><?= e($c['hint']) ?></div>
      </div>
    </div>
  <?php endforeach; ?>
</div>

<div class="row g-3">
  <div class="col-lg-6">
    <div class="card p-3 h-100">
      <h2 class="h6 mb-3">Valorización por categoría ($)</h2>
      <?php if (empty($catLabels)): ?>
        <p class="text-muted small mb-0">Cargá productos para visualizar el gráfico.</p>
      <?php else: ?>
        <canvas id="chartCategoryValue" height="220"></canvas>
      <?php endif; ?>
    </div>
  </div>

  <div class="col-lg-6">
    <div class="card p-3 h-100">
      <h2 class="h6 mb-3">Unidades en stock por categoría</h2>
      <?php if (empty($catLabels)): ?>
        <p class="text-muted small mb-0">Cargá productos para visualizar el gráfico.</p>
      <?php else: ?>
        <canvas id="chartCategoryUnits" height="220"></canvas>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php if (!empty($lowProducts)): ?>
  <div class="card p-3 mt-3">
    <div class="d-flex justify-content-between align-items-center mb-2">
      <h2 class="h6 mb-0">Productos para reponer</h2>
      <a class="small text-decoration-none" href="?page=products&low_only=1">Ver todos</a>
    </div>
    <div class="table-responsive">
      <table class="table table-sm align-middle mb-0">
        <thead>
          <tr>
            <th>Producto</th>
            <th class="text-end">Stock actual</th>
            <th class="text-end">Mínimo</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($lowProducts as $lp): ?>
            <tr class="row-low-stock">
              <td class="fw-medium"><?= e($lp['name']) ?></td>
              <td class="text-end num text-danger fw-semibold"><?= e($lp['stock']) ?></td>
              <td class="text-end num text-muted"><?= e($lp['minimum']) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
<?php endif; ?>

<?php if (!empty($catLabels)): ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.6/dist/chart.umd.min.js"></script>
<script>
(() => {
  const labels = <?= json_encode($catLabels, JSON_UNESCAPED_UNICODE) ?>;
  const values = <?= json_encode($catValues) ?>;
  const units  = <?= json_encode($catUnits) ?>;

  const valueCtx = document.getElementById('chartCategoryValue');
  if (valueCtx) {
    new Chart(valueCtx, {
      type: 'bar',
      data: {
        labels,
        datasets: [{
          label: 'Valorización ($)',
          data: values,
          backgroundColor: '#1e3a5f',
          borderRadius: 6
        }]
      },
      options: {
        responsive: true,
        plugins: { legend: { display: false } },
        scales: { y: { beginAtZero: true } }
      }
    });
  }

  const unitsCtx = document.getElementById('chartCategoryUnits');
  if (unitsCtx) {
    new Chart(unitsCtx, {
      type: 'bar',
      data: {
        labels,
        datasets: [{
          label: 'Unidades',
          data: units,
          backgroundColor: '#3b82f6',
          borderRadius: 6
        }]
      },
      options: {
        responsive: true,
        plugins: { legend: { display: false } },
        scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }
      }
    });
  }
})();
</script>
<?php endif; ?>