<?php
$totalGeneral = 0;
foreach ($rows as $r) {
    $totalGeneral += (float)$r['total'];
}
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <div>
    <h1 class="h3 mb-1">Informe de valorización</h1>
    <p class="text-muted small mb-0">Valor calculado por producto según existencia actual y precio unitario.</p>
  </div>
  <div class="d-flex flex-wrap gap-2 no-print">
    <button type="button" class="btn btn-outline-secondary" onclick="window.print()">Imprimir / PDF</button>
    <a class="btn btn-outline-success" href="?action=csv">Descargar CSV</a>
  </div>
</div>

<div class="card p-3">
  <div class="table-responsive">
    <table class="table align-middle mb-0">
      <thead>
        <tr>
          <th>Producto</th>
          <th class="text-end">Stock</th>
          <th class="text-end">Precio unitario</th>
          <th class="text-end">Valor total</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($rows)): ?>
          <tr>
            <td colspan="4" class="text-center text-muted py-4">No hay datos para mostrar.</td>
          </tr>
        <?php else: ?>
          <?php foreach ($rows as $r): ?>
            <tr>
              <td class="fw-medium"><?= e($r['name']) ?></td>
              <td class="text-end num"><?= e($r['stock']) ?></td>
              <td class="text-end num">$ <?= number_format((float)$r['price'], 2, ',', '.') ?></td>
              <td class="text-end num fw-semibold">$ <?= number_format((float)$r['total'], 2, ',', '.') ?></td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
      <tfoot>
        <tr class="table-light">
          <th colspan="3" class="text-end">Total general</th>
          <th class="text-end num">$ <?= number_format($totalGeneral, 2, ',', '.') ?></th>
        </tr>
      </tfoot>
    </table>
  </div>
</div>