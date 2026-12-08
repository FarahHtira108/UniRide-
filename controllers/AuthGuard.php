<?php
declare(strict_types=1);

/**
 * controllers/AuthGuard.php
 * Gestion CSRF et helpers d'accès (sans blocage de connexion pour tests directs).
 */
class AuthGuard
{
    public static function isAuthenticated(): bool
    {
        return true;
    }

    public static function hasRole(string $role): bool
    {
        return true;
    }

    public static function requireAuth(): void
    {
    }

    public static function requireRole(string $role): void
    {
    }

    public static function requirePost(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            http_response_code(405);
            exit('Method not allowed.');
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
