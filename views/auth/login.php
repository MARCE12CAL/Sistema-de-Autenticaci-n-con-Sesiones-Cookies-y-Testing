<div class="auth-container">
    <div class="card auth-card fade-in">
        <div class="auth-header">
            <h1> Bienvenido</h1>
            <p>Ingresa tus credenciales para continuar</p>
        </div>
        
        <div class="card-body">
            <form action="/login" method="POST" id="loginForm">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                
                <div class="form-group">
                    <label for="identifier" class="form-label">Correo o Usuario</label>
                    <input 
                        type="text" 
                        id="identifier" 
                        name="identifier" 
                        class="form-control" 
                        placeholder="correo@ejemplo.com o tu_usuario"
                        required
                        autocomplete="username"
                    >
                </div>

                <div class="form-group">
                    <label for="password" class="form-label">Contraseña</label>
                    <input 
                        type="password" 
                        id="password" 
                        name="password" 
                        class="form-control" 
                        placeholder="••••••••"
                        required
                        autocomplete="current-password"
                    >
                </div>

                <div class="form-group">
                    <div class="form-check">
                        <input 
                            type="checkbox" 
                            id="remember" 
                            name="remember" 
                            class="form-check-input"
                        >
                        <label for="remember" class="form-check-label">
                            Recordarme en este dispositivo
                        </label>
                    </div>
                    <small class="form-text">
                        Se mantendrá tu sesión activa por 30 días
                    </small>
                </div>

                <div class="form-group">
                    <button type="submit" class="btn btn-primary btn-block btn-lg">
                        Iniciar Sesión
                    </button>
                </div>
            </form>
        </div>

        <div class="auth-footer">
            <p>¿No tienes una cuenta? <a href="/register">Crear cuenta</a></p>
        </div>
    </div>
</div>
