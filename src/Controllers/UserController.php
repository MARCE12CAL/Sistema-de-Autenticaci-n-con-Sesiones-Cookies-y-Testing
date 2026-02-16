<?php
/**
 * Controlador de Usuario
 * Maneja el perfil y configuraciones del usuario
 */

declare(strict_types=1);

namespace App\Controllers;

use App\Models\User;
use App\Models\Session;
use App\Utils\Validator;

class UserController extends Controller
{
    private User $userModel;
    private Session $sessionModel;

    public function __construct()
    {
        parent::__construct();
        $this->userModel = new User();
        $this->sessionModel = new Session();
    }

    /**
     * Muestra el perfil del usuario
     */
    public function profile(): void
    {
        $this->requireAuth();

        $user = $this->auth->user();
        $activeSessions = $this->sessionModel->getUserSessions($user['id']);

        $this->view('user.profile', [
            'title' => 'Mi Perfil',
            'user' => $user,
            'activeSessions' => $activeSessions,
            'sessionCount' => count($activeSessions)
        ]);
    }

    /**
     * Actualiza el perfil del usuario
     */
    public function updateProfile(): void
    {
        $this->requireAuth();

        if (!$this->isPost()) {
            $this->redirect('/profile');
        }

        // Validar CSRF
        if (!$this->validateCsrf()) {
            $this->flash('error', 'Sesión expirada. Por favor, intenta de nuevo.', 'danger');
            $this->redirect('/profile');
        }

        $userId = $this->auth->id();

        // Validar datos
        $validator = Validator::make($this->all(), [
            'full_name' => 'required|min:2|max:100',
            'email' => 'required|email|max:100'
        ]);

        if ($validator->fails()) {
            $this->flash('error', $validator->first(), 'danger');
            $this->redirect('/profile');
        }

        // Verificar si el email ya está en uso por otro usuario
        $existingUser = $this->userModel->findByEmail($this->input('email'));
        if ($existingUser && $existingUser['id'] !== $userId) {
            $this->flash('error', 'El correo electrónico ya está en uso', 'danger');
            $this->redirect('/profile');
        }

        // Actualizar perfil
        $updated = $this->userModel->update($userId, [
            'full_name' => $this->input('full_name'),
            'email' => $this->input('email')
        ]);

        if ($updated) {
            $this->flash('success', 'Perfil actualizado correctamente', 'success');
        } else {
            $this->flash('error', 'No se pudo actualizar el perfil', 'danger');
        }

        $this->redirect('/profile');
    }

    /**
     * Cambia la contraseña del usuario
     */
    public function changePassword(): void
    {
        $this->requireAuth();

        if (!$this->isPost()) {
            $this->redirect('/profile');
        }

        // Validar CSRF
        if (!$this->validateCsrf()) {
            $this->flash('error', 'Sesión expirada. Por favor, intenta de nuevo.', 'danger');
            $this->redirect('/profile');
        }

        // Validar datos
        $validator = Validator::make($this->all(), [
            'current_password' => 'required',
            'new_password' => 'required|password|min:8',
            'new_password_confirmation' => 'required|match:new_password'
        ], [
            'current_password.required' => 'La contraseña actual es obligatoria',
            'new_password.required' => 'La nueva contraseña es obligatoria',
            'new_password.password' => 'La nueva contraseña debe tener al menos 8 caracteres, una mayúscula, una minúscula y un número',
            'new_password_confirmation.required' => 'Debes confirmar la nueva contraseña',
            'new_password_confirmation.match' => 'Las contraseñas no coinciden'
        ]);

        if ($validator->fails()) {
            $this->flash('error', $validator->first(), 'danger');
            $this->redirect('/profile');
        }

        // Cambiar contraseña
        $result = $this->auth->changePassword(
            $this->auth->id(),
            $this->input('current_password'),
            $this->input('new_password')
        );

        if (!$result['success']) {
            $this->flash('error', $result['message'], 'danger');
        } else {
            $this->flash('success', $result['message'], 'success');
        }

        $this->redirect('/profile');
    }
}
