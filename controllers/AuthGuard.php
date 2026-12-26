<?php
/**
 * controllers/AuthGuard.php
 * Contrôle d'accès (session, rôle, CSRF).
 * Mêmes signatures que dans AuthController du workshop : si tu as déjà
 * AuthController dans le projet final, tu peux remplacer AuthGuard:: par AuthController::
 */
class AuthGuard
{
    // Page de connexion du projet (module Authentification)
    private const LOGIN_URL = 'index.php?action=login';

    public static function isAuthenticated(): bool
    {
        return !empty($_SESSION['user_id']);
    }

    public static function hasRole(string $role): bool
    {
        return self::isAuthenticated() && ($_SESSION['role'] ?? null) === $role;
    }

    /** Pour les pages HTML : redirige vers la connexion */
    public static function requireAuth(): void
    {
        if (!self::isAuthenticated()) {
            header('Location: ' . self::LOGIN_URL);
            exit;
        }
    }

    /** Pour les pages HTML : 403 si le rôle ne correspond pas */
    public static function requireRole(string $role): void
    {
        self::requireAuth();
        if (($_SESSION['role'] ?? null) !== $role) {
            http_response_code(403);
            die('Access denied: you do not have the required permissions.');
        }
    }

    public static function requirePost(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            http_response_code(405);
            die('Method not allowed.');
        }
    }

    // ---------------- CSRF ----------------
    public static function getCsrfToken(): string
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    public static function verifyCsrfToken(?string $token): bool
    {
        if (!$token || empty($_SESSION['csrf_token'])) {
            return false;
        }
        return hash_equals($_SESSION['csrf_token'], $token);
    }
}
