<?php
$currentSort = $sort ?? 'date';
$currentDir  = $dir ?? 'desc';

$moveSortUrl = function (string $col) use ($search, $type, $currentSort, $currentDir): string {
    $nextDir = ($currentSort === $col && $currentDir === 'asc') ? 'desc' : 'asc';
    $query = [
        'page' => 'movements',
        'sort' => $col,
        'dir'  => $nextDir,
    ];
    if (($search ?? '') !== '') {
        $query['q'] = $search;
    }
    if (($type ?? '') !== '') {
        $query['type'] = $type;
    }
    return 'index.php?' . http_build_query($query);
};

$moveSortArrow = function (string $col) use ($currentSort, $currentDir): string {
    if ($currentSort !== $col) {
        return '';
    }
    return $currentDir === 'asc' ? ' ↑' : ' ↓';
};
?>
<div class="mb-3">
  <h1 class="h3 mb-1">Entradas y salidas</h1>
  <p class="text-muted small mb-0">Registrá movimientos de stock y revisá el historial reciente.</p>
</div>

<div class="card p-3 mb-4">
  <form method="post" action="?action=movement">
    <input type="hidden" name="csrf" value="<?= csrf() ?>">
    <div class="row g-3 align-items-end">
      <div class="col-md-4">
        <label class="form-label" for="product_id">Producto</label>
        <select id="product_id" class="form-select" name="product_id" required>
          <?php foreach ($products as $p): ?>
            <option value="<?= (int)$p['id'] ?>">
              <?= e($p['name'] . ' (' . $p['stock'] . ' disponibles)') ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-2">
        <label class="form-label" for="type">Tipo</label>
        <select id="type" class="form-select" name="type">
          <option value="entrada">entrada</option>
          <option value="salida">salida</option>
        </select>
      </div>
      <div class="col-md-2">
        <label class="form-label" for="quantity">Cantidad</label>
        <input id="quantity" class="form-control num" type="number" min="1" name="quantity" placeholder="0" required>
      </div>
      <div class="col-md-3">
        <label class="form-label" for="note">Observación</label>
        <input id="note" class="form-control" name="note" placeholder="Ej. Remito 104 o venta mostrador">
      </div>
      <div class="col-md-1">
        <button class="btn btn-primary w-100" type="submit">OK</button>
      </div>
    </div>
  </form>
</div>

<div class="card p-3 mb-3">
  <form method="get" action="index.php" class="row g-2 align-items-center">
    <input type="hidden" name="page" value="movements">
    <input type="hidden" name="sort" value="<?= e($currentSort) ?>">
    <input type="hidden" name="dir" value="<?= e($currentDir) ?>">
    <div class="col-md-5">
      <input
        type="search"
        class="form-control"
        name="q"
        value="<?= e($search ?? '') ?>"
        placeholder="Buscar por producto u observación..."
        aria-label="Buscar por producto u observación"
      >
    </div>
    <div class="col-md-3">
      <select class="form-select" name="type" aria-label="Filtrar por tipo de movimiento">
        <option value="">Todos los tipos</option>
        <option value="entrada" <?= ($type ?? '') === 'entrada' ? 'selected' : '' ?>>Entrada</option>
        <option value="salida" <?= ($type ?? '') === 'salida' ? 'selected' : '' ?>>Salida</option>
      </select>
    </div>
    <div class="col-md-4 d-flex gap-2">
      <button class="btn btn-outline-primary" type="submit">Filtrar</button>
      <a class="btn btn-outline-secondary" href="?page=movements">Limpiar</a>
    </div>
  </form>
</div>

<div class="card p-3">
  <div class="table-responsive">
    <table class="table align-middle mb-0">
      <thead>
        <tr>
          <th><a class="text-decoration-none text-dark" href="<?= e($moveSortUrl('date')) ?>">Fecha<?= e($moveSortArrow('date')) ?></a></th>
          <th><a class="text-decoration-none text-dark" href="<?= e($moveSortUrl('product')) ?>">Producto<?= e($moveSortArrow('product')) ?></a></th>
          <th><a class="text-decoration-none text-dark" href="<?= e($moveSortUrl('type')) ?>">Tipo<?= e($moveSortArrow('type')) ?></a></th>
          <th class="text-end"><a class="text-decoration-none text-dark" href="<?= e($moveSortUrl('quantity')) ?>">Cantidad<?= e($moveSortArrow('quantity')) ?></a></th>
          <th><a class="text-decoration-none text-dark" href="<?= e($moveSortUrl('note')) ?>">Observación<?= e($moveSortArrow('note')) ?></a></th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($moves)): ?>
          <tr>
            <td colspan="5" class="text-center text-muted py-4">No hay movimientos que coincidan con el filtro.</td>
          </tr>
        <?php else: ?>
          <?php foreach ($moves as $m): ?>
            <tr>
              <td class="num text-muted small"><?= e($m['created_at']) ?></td>
              <td class="fw-medium"><?= e($m['product']) ?></td>
              <td>
                <?php if ($m['type'] === 'entrada'): ?>
                  <span class="badge text-bg-success">Entrada</span>
                <?php else: ?>
                  <span class="badge text-bg-danger">Salida</span>
                <?php endif; ?>
              </td>
              <td class="text-end num fw-semibold"><?= e($m['quantity']) ?></td>
              <td><?= e($m['note']) ?></td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>