<div class="row justify-content-center py-4">
  <div class="col-md-5 col-lg-4">
    <div class="card p-4">
      <div class="mb-3">
        <span class="badge text-bg-light border mb-2">Gestión de inventario</span>
        <h1 class="h4 mb-1">Iniciar sesión</h1>
        <p class="text-muted small mb-0">Ingresá con tu cuenta para administrar el stock.</p>
      </div>
      <form method="post" action="?action=login">
        <input type="hidden" name="csrf" value="<?= csrf() ?>">
        <div class="mb-3">
          <label class="form-label" for="email">Correo electrónico</label>
          <input id="email" class="form-control" type="email" name="email" autocomplete="username" required>
        </div>
        <div class="mb-3">
          <label class="form-label" for="password">Contraseña</label>
          <input id="password" class="form-control" type="password" name="password" autocomplete="current-password" required>
        </div>
        <button class="btn btn-primary w-100" type="submit">Entrar</button>
      </form>
    </div>
  </div>
</div>