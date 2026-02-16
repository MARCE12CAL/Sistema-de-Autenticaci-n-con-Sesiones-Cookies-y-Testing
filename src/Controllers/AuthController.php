<?php
/**
 * Controlador de Autenticación
 * Maneja login, registro y logout
 */

declare(strict_types=1);

namespace App\Controllers;

use App\Utils\Validator;

class AuthController extends Controller
{
    /**
     * Muestra el formulario de login
     */
    public function showLogin(): void
    {
        $this->redirectIfAuthenticated();
        $this->view('auth.login', [
            'title' => 'Iniciar Sesión'
        ]);
    }

    /**
     * Procesa el login
     */
    public function login(): void
    {
        $this->redirectIfAuthenticated();

        if (!$this->isPost()) {
            $this->redirect('/login');
        }

        // Validar CSRF
        if (!$this->validateCsrf()) {
            $this->flash('error', 'Sesión expirada. Por favor, intenta de nuevo.', 'danger');
            $this->redirect('/login');
        }

        // Validar datos
        $validator = Validator::make($this->all(), [
            'identifier' => 'required',
            'password' => 'required'
        ], [
            'identifier.required' => 'El correo o nombre de usuario es obligatorio',
            'password.required' => 'La contraseña es obligatoria'
        ]);

        if ($validator->fails()) {
            $this->flash('error', $validator->first(), 'danger');
            $this->redirect('/login');
        }

        // Intentar login
        $remember = $this->input('remember') === 'on';
        
        $result = $this->auth->login(
            $this->input('identifier'),
            $this->input('password'),
            $remember
        );

        if (!$result['success']) {
            $this->flash('error', $result['message'], 'danger');
            $this->redirect('/login');
        }

        $this->flash('success', '¡Bienvenido de nuevo!', 'success');
        $this->redirect('/profile');
    }

    /**
     * Muestra el formulario de registro
     */
    public function showRegister(): void
    {
        $this->redirectIfAuthenticated();
        $this->view('auth.register', [
            'title' => 'Crear Cuenta'
        ]);
    }

    /**
     * Procesa el registro
     */
    public function register(): void
    {
        $this->redirectIfAuthenticated();

        if (!$this->isPost()) {
            $this->redirect('/register');
        }

        // Validar CSRF
        if (!$this->validateCsrf()) {
            $this->flash('error', 'Sesión expirada. Por favor, intenta de nuevo.', 'danger');
            $this->redirect('/register');
        }

        // Validar datos
        $validator = Validator::make($this->all(), [
            'username' => 'required|username|min:3|max:50',
            'email' => 'required|email|max:100',
            'full_name' => 'required|min:2|max:100',
            'password' => 'required|password|min:8',
            'password_confirmation' => 'required|match:password'
        ], [
            'username.required' => 'El nombre de usuario es obligatorio',
            'username.username' => 'El nombre de usuario solo puede contener letras, números y guiones bajos',
            'username.min' => 'El nombre de usuario debe tener al menos 3 caracteres',
            'email.required' => 'El correo electrónico es obligatorio',
            'email.email' => 'El correo electrónico no es válido',
            'full_name.required' => 'El nombre completo es obligatorio',
            'password.required' => 'La contraseña es obligatoria',
            'password.password' => 'La contraseña debe tener al menos 8 caracteres, una mayúscula, una minúscula y un número',
            'password_confirmation.required' => 'Debes confirmar la contraseña',
            'password_confirmation.match' => 'Las contraseñas no coinciden'
        ]);

        if ($validator->fails()) {
            $this->flash('error', $validator->first(), 'danger');
            $this->redirect('/register');
        }

        // Registrar usuario
        $result = $this->auth->register([
            'username' => $this->input('username'),
            'email' => $this->input('email'),
            'full_name' => $this->input('full_name'),
            'password' => $this->input('password')
        ]);

        if (!$result['success']) {
            $this->flash('error', $result['message'], 'danger');
            $this->redirect('/register');
        }

        $this->flash('success', '¡Cuenta creada exitosamente! Ya puedes iniciar sesión.', 'success');
        $this->redirect('/login');
    }

    /**
     * Cierra la sesión
     */
    public function logout(): void
    {
        $this->auth->logout();
        $this->flash('success', 'Has cerrado sesión correctamente', 'success');
        $this->redirect('/login');
    }
}
