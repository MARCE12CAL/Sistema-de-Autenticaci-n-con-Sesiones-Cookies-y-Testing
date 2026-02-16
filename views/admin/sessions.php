<div class="fade-in">
    <div class="mb-4">
        <h1> Panel de Administración</h1>
        <p class="text-muted">Gestión de usuarios y sesiones del sistema</p>
    </div>

    <!-- Estadísticas -->
    <div class="stats-grid">
        <div class="stat-card">
            <h3>Total Usuarios</h3>
            <div class="stat-value"><?= $userStats['total'] ?? 0 ?></div>
        </div>
        <div class="stat-card">
            <h3>Usuarios Activos</h3>
            <div class="stat-value text-success"><?= $userStats['active'] ?? 0 ?></div>
        </div>
        <div class="stat-card">
            <h3>Administradores</h3>
            <div class="stat-value text-primary"><?= $userStats['admins'] ?? 0 ?></div>
        </div>
        <div class="stat-card">
            <h3>Sesiones Activas</h3>
            <div class="stat-value"><?= count($sessions) ?></div>
        </div>
    </div>

    <!-- Sesiones Activas -->
    <div class="card">
        <div class="card-header">
            <h3> Sesiones Activas del Sistema</h3>
        </div>
        <div class="card-body" style="padding: 0;">
            <?php if (empty($sessions)): ?>
                <div style="padding: 2rem; text-align: center;">
                    <p class="text-muted">No hay sesiones activas en el sistema</p>
                </div>
            <?php else: ?>
                <table class="sessions-table">
                    <thead>
                        <tr>
                            <th>Usuario</th>
                            <th>Dispositivo</th>
                            <th>IP</th>
                            <th>Última Actividad</th>
                            <th>Expira</th>
                            <th>Acción</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($sessions as $session): ?>
                            <tr>
                                <td>
                                    <strong><?= htmlspecialchars($session['username']) ?></strong>
                                    <br>
                                    <small class="text-muted">
                                        <?= htmlspecialchars($session['email']) ?>
                                    </small>
                                </td>
                                <td>
                                    <?= htmlspecialchars($session['device_info']) ?>
                                </td>
                                <td>
                                    <code><?= htmlspecialchars($session['ip_address']) ?></code>
                                </td>
                                <td>
                                    <?= date('d/m/Y H:i', strtotime($session['last_activity'])) ?>
                                </td>
                                <td>
                                    <?= date('d/m/Y H:i', strtotime($session['expires_at'])) ?>
                                </td>
                                <td>
                                    <?php if ($session['user_id'] !== $currentUser['id']): ?>
                                        <form action="/admin/sessions/force-logout" method="POST" style="display: inline;" onsubmit="return confirm('¿Cerrar todas las sesiones de este usuario?')">
                                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                                            <input type="hidden" name="user_id" value="<?= $session['user_id'] ?>">
                                            <button type="submit" class="btn btn-danger btn-sm">
                                                Forzar Cierre
                                            </button>
                                        </form>
                                    <?php else: ?>
                                        <span class="profile-badge badge-user">Tu sesión</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>

    <!-- Información del Sistema -->
    <div class="card mt-4">
        <div class="card-header">
            <h3> Información del Sistema</h3>
        </div>
        <div class="card-body">
            <table class="sessions-table">
                <tr>
                    <td><strong>Versión PHP</strong></td>
                    <td><?= phpversion() ?></td>
                </tr>
                <tr>
                    <td><strong>Versión del Sistema</strong></td>
                    <td><?= APP_VERSION ?></td>
                </tr>
                <tr>
                    <td><strong>Entorno</strong></td>
                    <td>
                        <span class="profile-badge <?= APP_ENV === 'production' ? 'badge-admin' : 'badge-user' ?>">
                            <?= strtoupper(APP_ENV) ?>
                        </span>
                    </td>
                </tr>
                <tr>
                    <td><strong>Tiempo de sesión</strong></td>
                    <td><?= SESSION_LIFETIME / 60 ?> minutos</td>
                </tr>
                <tr>
                    <td><strong>Cookie "Recordarme"</strong></td>
                    <td><?= COOKIE_REMEMBER_LIFETIME / 86400 ?> días</td>
                </tr>
                <tr>
                    <td><strong>Máx. intentos de login</strong></td>
                    <td><?= MAX_LOGIN_ATTEMPTS ?> intentos</td>
                </tr>
                <tr>
                    <td><strong>Tiempo de bloqueo</strong></td>
                    <td><?= LOGIN_LOCKOUT_TIME / 60 ?> minutos</td>
                </tr>
            </table>
        </div>
    </div>
</div>
