<?php
$currentSort = $sort ?? 'name';
$currentDir  = $dir ?? 'asc';

$sortUrl = function (string $col) use ($search, $category, $lowOnly, $currentSort, $currentDir): string {
    $nextDir = ($currentSort === $col && $currentDir === 'asc') ? 'desc' : 'asc';
    $query = [
        'page' => 'products',
        'sort' => $col,
        'dir'  => $nextDir,
    ];
    if (($search ?? '') !== '') {
        $query['q'] = $search;
    }
    if (($category ?? '') !== '') {
        $query['category'] = $category;
    }
    if (!empty($lowOnly)) {
        $query['low_only'] = '1';
    }
    return 'index.php?' . http_build_query($query);
};

$sortArrow = function (string $col) use ($currentSort, $currentDir): string {
    if ($currentSort !== $col) {
        return '';
    }
    return $currentDir === 'asc' ? ' ↑' : ' ↓';
};

$csvQuery = ['action' => 'csv'];
if (($search ?? '') !== '') {
    $csvQuery['q'] = $search;
}
if (($category ?? '') !== '') {
    $csvQuery['category'] = $category;
}
if (!empty($lowOnly)) {
    $csvQuery['low_only'] = '1';
}
if (($currentSort ?? '') !== '') {
    $csvQuery['sort'] = $currentSort;
}
if (($currentDir ?? '') !== '') {
    $csvQuery['dir'] = $currentDir;
}
$csvUrl = 'index.php?' . http_build_query($csvQuery);
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <div>
    <h1 class="h3 mb-1">Productos</h1>
    <p class="text-muted small mb-0">Alta, edición y control de niveles mínimos de stock.</p>
  </div>
  <div class="d-flex flex-wrap gap-2">
    <a class="btn btn-outline-success btn-sm" href="<?= e($csvUrl) ?>">Exportar CSV</a>
    <?php if ($edit): ?>
      <a class="btn btn-outline-secondary btn-sm" href="?page=products">Cancelar edición</a>
    <?php endif; ?>
  </div>
</div>

<div class="card p-3 mb-4">
  <h2 class="h6 mb-3"><?= $edit ? 'Editar producto' : 'Nuevo producto' ?></h2>
  <form method="post" action="?action=product">
    <input type="hidden" name="csrf" value="<?= csrf() ?>">
    <input type="hidden" name="id" value="<?= e($edit['id'] ?? '') ?>">
    <div class="row g-3">
      <div class="col-md-2">
        <label class="form-label" for="sku">SKU</label>
        <input id="sku" class="form-control" name="sku" value="<?= e($edit['sku'] ?? '') ?>" required>
      </div>
      <div class="col-md-3">
        <label class="form-label" for="name">Nombre</label>
        <input id="name" class="form-control" name="name" value="<?= e($edit['name'] ?? '') ?>" required>
      </div>
      <div class="col-md-2">
        <label class="form-label" for="category">Categoría</label>
        <input id="category" class="form-control" name="category" value="<?= e($edit['category'] ?? '') ?>" required>
      </div>
      <div class="col-md-2">
        <label class="form-label" for="price">Precio</label>
        <input id="price" class="form-control num" type="number" step="0.01" min="0" name="price" value="<?= e($edit['price'] ?? '') ?>" required>
      </div>
      <div class="col-md-1">
        <label class="form-label" for="stock">Stock</label>
        <input id="stock" class="form-control num" type="number" min="0" name="stock" value="<?= e($edit['stock'] ?? '') ?>" required>
      </div>
      <div class="col-md-1">
        <label class="form-label" for="minimum">Mín.</label>
        <input id="minimum" class="form-control num" type="number" min="0" name="minimum" value="<?= e($edit['minimum'] ?? '') ?>" required>
      </div>
      <div class="col-md-1 d-flex align-items-end">
        <button class="btn btn-primary w-100" type="submit">Guardar</button>
      </div>
    </div>
  </form>
</div>

<div class="card p-3 mb-3">
  <form method="get" action="index.php" class="row g-2 align-items-center">
    <input type="hidden" name="page" value="products">
    <input type="hidden" name="sort" value="<?= e($currentSort) ?>">
    <input type="hidden" name="dir" value="<?= e($currentDir) ?>">
    <div class="col-md-4">
      <input
        type="search"
        class="form-control"
        name="q"
        value="<?= e($search ?? '') ?>"
        placeholder="Buscar por SKU o nombre..."
        aria-label="Buscar por SKU o nombre"
      >
    </div>
    <div class="col-md-3">
      <select class="form-select" name="category" aria-label="Filtrar por categoría">
        <option value="">Todas las categorías</option>
        <?php foreach (($categories ?? []) as $cat): ?>
          <option value="<?= e($cat) ?>" <?= ($category ?? '') === $cat ? 'selected' : '' ?>>
            <?= e($cat) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-3">
      <div class="form-check">
        <input
          id="low_only"
          class="form-check-input"
          type="checkbox"
          name="low_only"
          value="1"
          <?= !empty($lowOnly) ? 'checked' : '' ?>
        >
        <label class="form-check-label" for="low_only">Solo stock a reponer</label>
      </div>
    </div>
    <div class="col-md-2 d-flex gap-2">
      <button class="btn btn-outline-primary w-100" type="submit">Filtrar</button>
      <a class="btn btn-outline-secondary" href="?page=products" title="Limpiar filtros">Limpiar</a>
    </div>
  </form>
</div>

<div class="card p-3">
  <div class="table-responsive">
    <table class="table align-middle mb-0">
      <thead>
        <tr>
          <th><a class="text-decoration-none text-dark" href="<?= e($sortUrl('sku')) ?>">SKU<?= e($sortArrow('sku')) ?></a></th>
          <th><a class="text-decoration-none text-dark" href="<?= e($sortUrl('name')) ?>">Producto<?= e($sortArrow('name')) ?></a></th>
          <th><a class="text-decoration-none text-dark" href="<?= e($sortUrl('category')) ?>">Categoría<?= e($sortArrow('category')) ?></a></th>
          <th class="text-end"><a class="text-decoration-none text-dark" href="<?= e($sortUrl('price')) ?>">Precio<?= e($sortArrow('price')) ?></a></th>
          <th class="text-end"><a class="text-decoration-none text-dark" href="<?= e($sortUrl('stock')) ?>">Stock<?= e($sortArrow('stock')) ?></a></th>
          <th class="text-end"><a class="text-decoration-none text-dark" href="<?= e($sortUrl('minimum')) ?>">Mínimo<?= e($sortArrow('minimum')) ?></a></th>
          <th>Estado</th>
          <th class="text-end">Acciones</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($rows)): ?>
          <tr>
            <td colspan="8" class="text-center text-muted py-4">No se encontraron productos con esos criterios.</td>
          </tr>
        <?php else: ?>
          <?php foreach ($rows as $r): ?>
            <?php
              $isLow = (int)$r['stock'] <= (int)$r['minimum'];
              $moveUrl = 'index.php?' . http_build_query(['page' => 'movements', 'q' => $r['name']]);
            ?>
            <tr class="<?= $isLow ? 'row-low-stock' : '' ?>">
              <td class="num text-muted small"><?= e($r['sku']) ?></td>
              <td class="fw-medium"><?= e($r['name']) ?></td>
              <td><?= e($r['category']) ?></td>
              <td class="text-end num">$ <?= number_format((float)$r['price'], 2, ',', '.') ?></td>
              <td class="text-end num fw-semibold"><?= e($r['stock']) ?></td>
              <td class="text-end num text-muted"><?= e($r['minimum']) ?></td>
              <td>
                <?php if ($isLow): ?>
                  <span class="badge bg-danger">Reponer</span>
                <?php else: ?>
                  <span class="badge bg-success">Correcto</span>
                <?php endif; ?>
              </td>
              <td class="text-end text-nowrap">
                <a class="btn btn-sm btn-outline-primary" href="<?= e($moveUrl) ?>">Movimientos</a>
                <a class="btn btn-sm btn-outline-secondary" href="?page=products&edit=<?= (int)$r['id'] ?>">Editar</a>
                <form method="post" action="?action=delete" class="d-inline" onsubmit="return confirm('¿Eliminar este producto?');">
                  <input type="hidden" name="csrf" value="<?= csrf() ?>">
                  <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                  <button class="btn btn-sm btn-outline-danger" type="submit">Eliminar</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>