<div class="fade-in">
    <!-- Encabezado del Perfil -->
    <div class="profile-header">
        <div class="profile-avatar">
            <?= strtoupper(substr($user['full_name'] ?? $user['username'], 0, 1)) ?>
        </div>
        <div class="profile-info">
            <h1><?= htmlspecialchars($user['full_name']) ?></h1>
            <p>@<?= htmlspecialchars($user['username']) ?> · <?= htmlspecialchars($user['email']) ?></p>
            <span class="profile-badge badge-<?= $user['role'] ?>">
                <?= $user['role'] === 'admin' ? ' Administrador' : ' Usuario' ?>
            </span>
        </div>
    </div>

    <div class="row">
        <!-- Información del Perfil -->
        <div class="col-6">
            <div class="card">
                <div class="card-header">
                    <h3> Información Personal</h3>
                </div>
                <div class="card-body">
                    <form action="/profile/update" method="POST">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                        
                        <div class="form-group">
                            <label for="full_name" class="form-label">Nombre Completo</label>
                            <input 
                                type="text" 
                                id="full_name" 
                                name="full_name" 
                                class="form-control" 
                                value="<?= htmlspecialchars($user['full_name']) ?>"
                                required
                            >
                        </div>

                        <div class="form-group">
                            <label for="email" class="form-label">Correo Electrónico</label>
                            <input 
                                type="email" 
                                id="email" 
                                name="email" 
                                class="form-control" 
                                value="<?= htmlspecialchars($user['email']) ?>"
                                required
                            >
                        </div>

                        <div class="form-group">
                            <label class="form-label">Nombre de Usuario</label>
                            <input 
                                type="text" 
                                class="form-control" 
                                value="<?= htmlspecialchars($user['username']) ?>"
                                disabled
                            >
                            <small class="form-text">El nombre de usuario no se puede cambiar</small>
                        </div>

                        <button type="submit" class="btn btn-primary">
                            Guardar Cambios
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Cambiar Contraseña -->
        <div class="col-6">
            <div class="card">
                <div class="card-header">
                    <h3> Cambiar Contraseña</h3>
                </div>
                <div class="card-body">
                    <form action="/profile/password" method="POST">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                        
                        <div class="form-group">
                            <label for="current_password" class="form-label">Contraseña Actual</label>
                            <input 
                                type="password" 
                                id="current_password" 
                                name="current_password" 
                                class="form-control" 
                                placeholder="••••••••"
                                required
                            >
                        </div>

                        <div class="form-group">
                            <label for="new_password" class="form-label">Nueva Contraseña</label>
                            <input 
                                type="password" 
                                id="new_password" 
                                name="new_password" 
                                class="form-control" 
                                placeholder="••••••••"
                                required
                                minlength="8"
                            >
                            <small class="form-text">
                                Mínimo 8 caracteres, una mayúscula, una minúscula y un número
                            </small>
                        </div>

                        <div class="form-group">
                            <label for="new_password_confirmation" class="form-label">Confirmar Nueva Contraseña</label>
                            <input 
                                type="password" 
                                id="new_password_confirmation" 
                                name="new_password_confirmation" 
                                class="form-control" 
                                placeholder="••••••••"
                                required
                            >
                        </div>

                        <button type="submit" class="btn btn-danger">
                            Cambiar Contraseña
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Información de la Cuenta -->
    <div class="row mt-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header d-flex justify-between align-center">
                    <h3>📱 Sesiones Activas</h3>
                    <a href="/sessions" class="btn btn-outline-primary btn-sm">
                        Ver todas las sesiones (<?= $sessionCount ?>)
                    </a>
                </div>
                <div class="card-body">
                    <p class="text-muted">
                        Tienes <strong><?= $sessionCount ?></strong> sesión(es) activa(s) en diferentes dispositivos.
                    </p>
                    <p>
                        <a href="/sessions">Administrar sesiones →</a>
                    </p>
                </div>
            </div>
        </div>
    </div>

    <!-- Información Adicional -->
    <div class="row mt-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h3> Información de la Cuenta</h3>
                </div>
                <div class="card-body">
                    <table class="sessions-table">
                        <tr>
                            <td><strong>ID de Usuario</strong></td>
                            <td><?= $user['id'] ?></td>
                        </tr>
                        <tr>
                            <td><strong>Fecha de Registro</strong></td>
                            <td><?= date('d/m/Y H:i', strtotime($user['created_at'])) ?></td>
                        </tr>
                        <tr>
                            <td><strong>Última Actualización</strong></td>
                            <td><?= date('d/m/Y H:i', strtotime($user['updated_at'])) ?></td>
                        </tr>
                        <tr>
                            <td><strong>Estado de la Cuenta</strong></td>
                            <td>
                                <span class="status-dot status-<?= $user['is_active'] ? 'active' : 'inactive' ?>"></span>
                                <?= $user['is_active'] ? 'Activa' : 'Inactiva' ?>
                            </td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
