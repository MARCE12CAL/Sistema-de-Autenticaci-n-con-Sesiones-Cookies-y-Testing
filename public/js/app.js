/**
 * JavaScript del Sistema de Autenticación
 */

document.addEventListener('DOMContentLoaded', function() {
    // Auto-ocultar alertas después de 5 segundos
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(function(alert) {
        setTimeout(function() {
            alert.style.transition = 'opacity 0.5s ease';
            alert.style.opacity = '0';
            setTimeout(function() {
                alert.remove();
            }, 500);
        }, 5000);
    });

    // Validación de formulario de registro
    const registerForm = document.getElementById('registerForm');
    if (registerForm) {
        registerForm.addEventListener('submit', function(e) {
            const password = document.getElementById('password').value;
            const confirmation = document.getElementById('password_confirmation').value;

            if (password !== confirmation) {
                e.preventDefault();
                showAlert('Las contraseñas no coinciden', 'danger');
                return false;
            }

            // Validar fortaleza de contraseña
            if (!validatePassword(password)) {
                e.preventDefault();
                showAlert('La contraseña debe tener al menos 8 caracteres, una mayúscula, una minúscula y un número', 'danger');
                return false;
            }
        });
    }

    // Validación de cambio de contraseña
    const passwordForm = document.querySelector('form[action="/profile/password"]');
    if (passwordForm) {
        passwordForm.addEventListener('submit', function(e) {
            const newPassword = document.getElementById('new_password').value;
            const confirmation = document.getElementById('new_password_confirmation').value;

            if (newPassword !== confirmation) {
                e.preventDefault();
                showAlert('Las contraseñas no coinciden', 'danger');
                return false;
            }

            if (!validatePassword(newPassword)) {
                e.preventDefault();
                showAlert('La contraseña debe tener al menos 8 caracteres, una mayúscula, una minúscula y un número', 'danger');
                return false;
            }
        });
    }

    // Mostrar/ocultar contraseña
    const passwordToggles = document.querySelectorAll('.password-toggle');
    passwordToggles.forEach(function(toggle) {
        toggle.addEventListener('click', function() {
            const input = this.previousElementSibling;
            if (input.type === 'password') {
                input.type = 'text';
                this.textContent = '🙈';
            } else {
                input.type = 'password';
                this.textContent = '👁️';
            }
        });
    });

    // Indicador de fortaleza de contraseña
    const passwordInputs = document.querySelectorAll('input[type="password"][name="password"], input[type="password"][name="new_password"]');
    passwordInputs.forEach(function(input) {
        const strengthIndicator = document.createElement('div');
        strengthIndicator.className = 'password-strength';
        strengthIndicator.style.cssText = 'height: 4px; margin-top: 4px; border-radius: 2px; transition: all 0.3s ease;';
        input.parentNode.appendChild(strengthIndicator);

        input.addEventListener('input', function() {
            const strength = calculatePasswordStrength(this.value);
            updateStrengthIndicator(strengthIndicator, strength);
        });
    });
});

/**
 * Valida la fortaleza de la contraseña
 */
function validatePassword(password) {
    const regex = /^(?=.*[a-z])(?=.*[A-Z])(?=.*\d).{8,}$/;
    return regex.test(password);
}

/**
 * Calcula la fortaleza de la contraseña
 */
function calculatePasswordStrength(password) {
    let strength = 0;

    if (password.length >= 8) strength++;
    if (password.length >= 12) strength++;
    if (/[a-z]/.test(password)) strength++;
    if (/[A-Z]/.test(password)) strength++;
    if (/\d/.test(password)) strength++;
    if (/[^a-zA-Z0-9]/.test(password)) strength++;

    return Math.min(strength, 4);
}

/**
 * Actualiza el indicador visual de fortaleza
 */
function updateStrengthIndicator(element, strength) {
    const colors = ['#ef4444', '#f59e0b', '#eab308', '#10b981'];
    const widths = ['25%', '50%', '75%', '100%'];

    if (strength === 0) {
        element.style.width = '0%';
        element.style.backgroundColor = 'transparent';
    } else {
        element.style.width = widths[strength - 1];
        element.style.backgroundColor = colors[strength - 1];
    }
}

/**
 * Muestra una alerta temporal
 */
function showAlert(message, type) {
    const container = document.querySelector('.main-content .container');
    const existingAlerts = container.querySelectorAll('.alert');
    
    // Remover alertas existentes
    existingAlerts.forEach(alert => alert.remove());

    const alert = document.createElement('div');
    alert.className = `alert alert-${type} fade-in`;
    alert.textContent = message;

    container.insertBefore(alert, container.firstChild.nextSibling);

    setTimeout(function() {
        alert.style.transition = 'opacity 0.5s ease';
        alert.style.opacity = '0';
        setTimeout(function() {
            alert.remove();
        }, 500);
    }, 5000);
}

/**
 * Confirma antes de realizar acciones destructivas
 */
function confirmAction(message) {
    return confirm(message || '¿Estás seguro de realizar esta acción?');
}
