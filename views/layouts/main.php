<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Sistema de Autenticación Seguro con PHP 8">
    <title><?= htmlspecialchars($title ?? 'Sistema de Autenticación') ?> - <?= APP_NAME ?></title>
    <link rel="stylesheet" href="/css/styles.css">
</head>
<body>
    <div class="app-container">
        <!-- Navegación -->
        <nav class="navbar">
            <div class="navbar-container">
                <a href="/" class="navbar-brand"> <?= APP_NAME ?></a>
                
                <ul class="navbar-nav">
                    <?php if ($isAuthenticated): ?>
                        <li>
                            <a href="/profile" class="nav-link <?= ($_SERVER['REQUEST_URI'] === '/profile') ? 'active' : '' ?>">
                                 Mi Perfil
                            </a>
                        </li>
                        <li>
                            <a href="/sessions" class="nav-link <?= ($_SERVER['REQUEST_URI'] === '/sessions') ? 'active' : '' ?>">
                                 Sesiones
                            </a>
                        </li>
                        <?php if ($currentUser && $currentUser['role'] === 'admin'): ?>
                            <li>
                                <a href="/admin/sessions" class="nav-link <?= (strpos($_SERVER['REQUEST_URI'], '/admin') === 0) ? 'active' : '' ?>">
                                     Admin
                                </a>
                            </li>
                        <?php endif; ?>
                        <li>
                            <form action="/logout" method="POST" style="display: inline;">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                                <button type="submit" class="btn btn-outline-danger btn-sm">
                                     Cerrar Sesión
                                </button>
                            </form>
                        </li>
                    <?php else: ?>
                        <li>
                            <a href="/login" class="nav-link <?= ($_SERVER['REQUEST_URI'] === '/login') ? 'active' : '' ?>">
                                Iniciar Sesión
                            </a>
                        </li>
                        <li>
                            <a href="/register" class="btn btn-primary btn-sm">
                                Crear Cuenta
                            </a>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
        </nav>

        <!-- Contenido Principal -->
        <main class="main-content">
            <div class="container">
                <!-- Mensajes Flash -->
                <?php if (!empty($flashes)): ?>
                    <?php foreach ($flashes as $key => $flash): ?>
                        <div class="alert alert-<?= htmlspecialchars($flash['type']) ?> fade-in">
                            <?= htmlspecialchars($flash['message']) ?>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>

                <!-- Contenido de la Vista -->
                <?= $content ?>
            </div>
        </main>

        <!-- Footer -->
        <footer class="footer">
            <p>&copy; <?= date('Y') ?> <?= APP_NAME ?>. Desarrollado con PHP 8 y 💜</p>
        </footer>
    </div>

    <script src="/js/app.js"></script>
</body>
</html>
