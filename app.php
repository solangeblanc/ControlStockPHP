<?php

function db()
{
    static $p = null;
    if ($p) {
        return $p;
    }
    $c = require __DIR__ . '/config.php';
    $p = new PDO(
        "mysql:host={$c['host']};dbname={$c['name']};charset=utf8mb4",
        $c['user'],
        $c['pass'],
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
    return $p;
}

function e($v)
{
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}

function csrf()
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function checkcsrf()
{
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        http_response_code(419);
        exit('Token de seguridad inválido.');
    }
}

function go($p = 'dashboard')
{
    header('Location: index.php?page=' . $p);
    exit;
}

function auth()
{
    if (empty($_SESSION['user'])) {
        go('login');
    }
}

function msg($s)
{
    $_SESSION['msg'] = $s;
}

function head($title)
{
    $currentPage = $_GET['page'] ?? 'dashboard';
    ?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title><?= e($title) ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="assets/css/custom.css" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark app-navbar mb-4">
  <div class="container">
    <a class="navbar-brand fw-semibold" href="index.php">ControlStock</a>
    <?php if (!empty($_SESSION['user'])): ?>
      <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav" aria-controls="mainNav" aria-expanded="false" aria-label="Menú">
        <span class="navbar-toggler-icon"></span>
      </button>
      <div class="collapse navbar-collapse" id="mainNav">
        <ul class="navbar-nav me-auto gap-1 mt-2 mt-lg-0">
          <li class="nav-item">
            <a class="nav-link <?= $currentPage === 'dashboard' ? 'active' : '' ?>" href="index.php?page=dashboard">Panel</a>
          </li>
          <li class="nav-item">
            <a class="nav-link <?= $currentPage === 'products' ? 'active' : '' ?>" href="index.php?page=products">Productos</a>
          </li>
          <li class="nav-item">
            <a class="nav-link <?= $currentPage === 'movements' ? 'active' : '' ?>" href="index.php?page=movements">Movimientos</a>
          </li>
          <li class="nav-item">
            <a class="nav-link <?= $currentPage === 'reports' ? 'active' : '' ?>" href="index.php?page=reports">Valorización</a>
          </li>
        </ul>
        <div class="d-flex align-items-center gap-3 mt-2 mt-lg-0">
          <span class="text-white-50 small"><?= e($_SESSION['user']['email'] ?? '') ?></span>
          <a class="btn btn-sm btn-outline-light" href="index.php?action=logout">Salir</a>
        </div>
      </div>
    <?php endif; ?>
  </div>
</nav>
<main class="container pb-4">
<?php if (!empty($_SESSION['msg'])): ?>
  <div class="alert alert-info alert-dismissible fade show" role="alert">
    <?= e($_SESSION['msg']); unset($_SESSION['msg']); ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
  </div>
<?php endif; ?>
<?php
}

function foot()
{
    ?>
</main>
<footer class="app-footer text-muted small py-3 border-top mt-auto">
  <div class="container d-flex flex-column flex-md-row justify-content-between align-items-center gap-2 text-center">
    <div>ControlStock · PHP Nativo &amp; Bootstrap</div>
    <div class="fw-medium text-secondary">Desarrollado por Solange Blanc · Todos los derechos reservados</div>
    <div>v1.0</div>
  </div>
</footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
<?php
}