<div class="fade-in">
    <div class="d-flex justify-between align-center mb-4">
        <div>
            <h1> Sesiones Activas</h1>
            <p class="text-muted">Administra los dispositivos donde has iniciado sesión</p>
        </div>
        
        <?php if (count($sessions) > 1): ?>
            <form action="/sessions/destroy-others" method="POST" onsubmit="return confirm('¿Estás seguro de cerrar todas las otras sesiones?')">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                <button type="submit" class="btn btn-outline-danger">
                     Cerrar otras sesiones
                </button>
            </form>
        <?php endif; ?>
    </div>

    <div class="card">
        <div class="card-header">
            <h3>Dispositivos Conectados (<?= $sessionCount ?>)</h3>
        </div>
        <div class="card-body" style="padding: 0;">
            <?php if (empty($sessions)): ?>
                <div style="padding: 2rem; text-align: center;">
                    <p class="text-muted">No hay sesiones activas</p>
                </div>
            <?php else: ?>
                <table class="sessions-table">
                    <thead>
                        <tr>
                            <th>Dispositivo</th>
                            <th>Dirección IP</th>
                            <th>Última Actividad</th>
                            <th>Estado</th>
                            <th>Acción</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($sessions as $session): ?>
                            <tr class="<?= $session['is_current'] ? 'session-current' : '' ?>">
                                <td>
                                    <strong><?= htmlspecialchars($session['device_info']) ?></strong>
                                    <?php if ($session['is_current']): ?>
                                        <span class="profile-badge badge-user" style="margin-left: 0.5rem;">
                                            Este dispositivo
                                        </span>
                                    <?php endif; ?>
                                    <br>
                                    <small class="text-muted">
                                        <?= htmlspecialchars(substr($session['user_agent'], 0, 60)) ?>...
                                    </small>
                                </td>
                                <td>
                                    <code><?= htmlspecialchars($session['ip_address']) ?></code>
                                </td>
                                <td>
                                    <?= date('d/m/Y H:i', strtotime($session['last_activity'])) ?>
                                    <br>
                                    <small class="text-muted">
                                        Expira: <?= date('d/m/Y H:i', strtotime($session['expires_at'])) ?>
                                    </small>
                                </td>
                                <td>
                                    <span class="status-dot status-active"></span>
                                    Activa
                                </td>
                                <td>
                                    <?php if (!$session['is_current']): ?>
                                        <form action="/sessions/destroy" method="POST" style="display: inline;" onsubmit="return confirm('¿Cerrar esta sesión?')">
                                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                                            <input type="hidden" name="session_id" value="<?= $session['id'] ?>">
                                            <button type="submit" class="btn btn-danger btn-sm">
                                                Cerrar
                                            </button>
                                        </form>
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>

    <!-- Información de Seguridad -->
    <div class="card mt-4">
        <div class="card-header">
            <h3> Consejos de Seguridad</h3>
        </div>
        <div class="card-body">
            <ul style="margin: 0; padding-left: 1.5rem;">
                <li>Cierra las sesiones de dispositivos que no reconozcas</li>
                <li>No uses la opción "Recordarme" en computadores públicos</li>
                <li>Cambia tu contraseña regularmente</li>
                <li>Usa una contraseña única y segura</li>
            </ul>
        </div>
    </div>

    <div class="mt-4">
        <a href="/profile" class="btn btn-secondary">
            ← Volver al perfil
        </a>
    </div>
</div>
