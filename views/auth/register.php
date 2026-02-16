<div class="auth-container">
    <div class="card auth-card fade-in">
        <div class="auth-header">
            <h1> Crear Cuenta</h1>
            <p>Regístrate para acceder al sistema</p>
        </div>
        
        <div class="card-body">
            <form action="/register" method="POST" id="registerForm">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                
                <div class="form-group">
                    <label for="full_name" class="form-label">Nombre Completo</label>
                    <input 
                        type="text" 
                        id="full_name" 
                        name="full_name" 
                        class="form-control" 
                        placeholder="Juan Pérez"
                        required
                        autocomplete="name"
                        minlength="2"
                        maxlength="100"
                    >
                </div>

                <div class="form-group">
                    <label for="username" class="form-label">Nombre de Usuario</label>
                    <input 
                        type="text" 
                        id="username" 
                        name="username" 
                        class="form-control" 
                        placeholder="juan_perez"
                        required
                        autocomplete="username"
                        pattern="[a-zA-Z0-9_]+"
                        minlength="3"
                        maxlength="50"
                    >
                    <small class="form-text">
                        Solo letras, números y guiones bajos
                    </small>
                </div>

                <div class="form-group">
                    <label for="email" class="form-label">Correo Electrónico</label>
                    <input 
                        type="email" 
                        id="email" 
                        name="email" 
                        class="form-control" 
                        placeholder="correo@ejemplo.com"
                        required
                        autocomplete="email"
                        maxlength="100"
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
                        autocomplete="new-password"
                        minlength="8"
                    >
                    <small class="form-text">
                        Mínimo 8 caracteres, una mayúscula, una minúscula y un número
                    </small>
                </div>

                <div class="form-group">
                    <label for="password_confirmation" class="form-label">Confirmar Contraseña</label>
                    <input 
                        type="password" 
                        id="password_confirmation" 
                        name="password_confirmation" 
                        class="form-control" 
                        placeholder="••••••••"
                        required
                        autocomplete="new-password"
                    >
                </div>

                <div class="form-group">
                    <button type="submit" class="btn btn-primary btn-block btn-lg">
                        Crear Cuenta
                    </button>
                </div>
            </form>
        </div>

        <div class="auth-footer">
            <p>¿Ya tienes una cuenta? <a href="/login">Iniciar sesión</a></p>
        </div>
    </div>
</div>
