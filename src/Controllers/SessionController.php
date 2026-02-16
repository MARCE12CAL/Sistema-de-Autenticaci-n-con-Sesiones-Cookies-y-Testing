<?php
/**
 * Controlador de Sesiones
 * Maneja la administración de sesiones activas
 */

declare(strict_types=1);

namespace App\Controllers;

use App\Models\Session;
use App\Models\User;

class SessionController extends Controller
{
    private Session $sessionModel;
    private User $userModel;

    public function __construct()
    {
        parent::__construct();
        $this->sessionModel = new Session();
        $this->userModel = new User();
    }

    /**
     * Muestra el panel de administración de sesiones
     */
    public function index(): void
    {
        $this->requireAuth();

        $userId = $this->auth->id();
        $sessions = $this->sessionModel->getUserSessions($userId);
        $currentToken = $this->session->get('session_token');

        // Marcar la sesión actual
        foreach ($sessions as &$session) {
            $session['is_current'] = hash_equals(
                $session['session_token'],
                hash('sha256', $currentToken)
            );
        }

        $this->view('user.sessions', [
            'title' => 'Sesiones Activas',
            'sessions' => $sessions,
            'sessionCount' => count($sessions)
        ]);
    }

    /**
     * Cierra una sesión específica
     */
    public function destroy(): void
    {
        $this->requireAuth();

        if (!$this->isPost()) {
            $this->redirect('/sessions');
        }

        // Validar CSRF
        if (!$this->validateCsrf()) {
            $this->flash('error', 'Sesión expirada. Por favor, intenta de nuevo.', 'danger');
            $this->redirect('/sessions');
        }

        $sessionId = (int) $this->input('session_id');

        if (!$sessionId) {
            $this->flash('error', 'Sesión no válida', 'danger');
            $this->redirect('/sessions');
        }

        // Verificar que la sesión pertenece al usuario actual
        $sessionData = $this->sessionModel->find($sessionId);
        
        if (!$sessionData || $sessionData['user_id'] !== $this->auth->id()) {
            $this->flash('error', 'No tienes permiso para cerrar esta sesión', 'danger');
            $this->redirect('/sessions');
        }

        // Invalidar la sesión
        $this->sessionModel->invalidateSession($sessionId);

        $this->flash('success', 'Sesión cerrada correctamente', 'success');
        $this->redirect('/sessions');
    }

    /**
     * Cierra todas las otras sesiones
     */
    public function destroyOthers(): void
    {
        $this->requireAuth();

        if (!$this->isPost()) {
            $this->redirect('/sessions');
        }

        // Validar CSRF
        if (!$this->validateCsrf()) {
            $this->flash('error', 'Sesión expirada. Por favor, intenta de nuevo.', 'danger');
            $this->redirect('/sessions');
        }

        $count = $this->auth->logoutOtherSessions();

        if ($count > 0) {
            $this->flash('success', "Se cerraron {$count} sesiones correctamente", 'success');
        } else {
            $this->flash('info', 'No hay otras sesiones activas', 'info');
        }

        $this->redirect('/sessions');
    }

    /**
     * Panel de administración (solo admin)
     */
    public function adminPanel(): void
    {
        $this->requireAdmin();

        // Limpiar sesiones expiradas
        $this->sessionModel->cleanExpiredSessions();

        // Obtener estadísticas
        $userStats = $this->userModel->getStats();
        
        // Obtener todas las sesiones activas
        $sql = "SELECT s.*, u.username, u.email 
                FROM sessions s 
                JOIN users u ON s.user_id = u.id 
                WHERE s.is_active = 1 AND s.expires_at > NOW()
                ORDER BY s.last_activity DESC
                LIMIT 100";
        
        $allSessions = $this->sessionModel->raw($sql)->fetchAll();

        $this->view('admin.sessions', [
            'title' => 'Panel de Administración',
            'sessions' => $allSessions,
            'userStats' => $userStats
        ]);
    }

    /**
     * Fuerza el cierre de sesión de un usuario (admin)
     */
    public function forceLogout(): void
    {
        $this->requireAdmin();

        if (!$this->isPost()) {
            $this->redirect('/admin/sessions');
        }

        // Validar CSRF
        if (!$this->validateCsrf()) {
            $this->flash('error', 'Sesión expirada. Por favor, intenta de nuevo.', 'danger');
            $this->redirect('/admin/sessions');
        }

        $userId = (int) $this->input('user_id');

        if (!$userId) {
            $this->flash('error', 'Usuario no válido', 'danger');
            $this->redirect('/admin/sessions');
        }

        // No permitir cerrar sesión propia desde aquí
        if ($userId === $this->auth->id()) {
            $this->flash('error', 'No puedes cerrar tu propia sesión desde el panel de admin', 'danger');
            $this->redirect('/admin/sessions');
        }

        $count = $this->sessionModel->invalidateAllUserSessions($userId);

        $this->flash('success', "Se cerraron {$count} sesiones del usuario", 'success');
        $this->redirect('/admin/sessions');
    }
}
