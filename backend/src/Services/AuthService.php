<?php

declare(strict_types=1);

namespace App\Services;

use App\Database;
use PDO;

final class AuthService
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::connection();
    }

    /** @return array<string, mixed>|null */
    public function login(string $email, string $password): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT u.id, u.full_name, u.email, u.role, u.employment_type, u.team_id,
                    t.name AS team_name, u.password_hash
             FROM users u
             LEFT JOIN teams t ON t.id = u.team_id
             WHERE u.email = :email AND u.is_active = 1
             LIMIT 1'
        );
        $stmt->execute(['email' => $email]);
        $user = $stmt->fetch();
        if (!$user || !password_verify($password, $user['password_hash'])) {
            return null;
        }

        unset($user['password_hash']);
        return $user;
    }

    public function createToken(int $userId): string
    {
        $token = bin2hex(random_bytes(32));
        $stmt = $this->db->prepare(
            'INSERT INTO api_tokens (user_id, token, expires_at)
             VALUES (:user_id, :token, DATE_ADD(NOW(), INTERVAL 7 DAY))'
        );
        $stmt->execute([
            'user_id' => $userId,
            'token' => $token,
        ]);
        return $token;
    }

    public function revokeToken(string $token): void
    {
        $stmt = $this->db->prepare('DELETE FROM api_tokens WHERE token = :token');
        $stmt->execute(['token' => $token]);
    }

    private function authorizationHeader(): string
    {
        $direct = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
        if (is_string($direct) && $direct !== '') {
            return $direct;
        }
        $redirect = $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';
        if (is_string($redirect) && $redirect !== '') {
            return $redirect;
        }
        if (function_exists('getallheaders')) {
            $headers = getallheaders();
            if (!is_array($headers)) {
                $headers = [];
            }
            foreach ($headers as $name => $value) {
                if (strcasecmp((string)$name, 'Authorization') === 0 && is_string($value) && $value !== '') {
                    return $value;
                }
            }
        }
        return '';
    }

    /** @return array<string, mixed>|null */
    public function userFromBearerToken(): ?array
    {
        $token = $this->extractBearerToken();
        if ($token === null) {
            return null;
        }

        $stmt = $this->db->prepare(
            'SELECT u.id, u.full_name, u.email, u.role, u.employment_type, u.team_id,
                    t.name AS team_name
             FROM api_tokens tkn
             JOIN users u ON u.id = tkn.user_id
             LEFT JOIN teams t ON t.id = u.team_id
             WHERE tkn.token = :token
               AND tkn.expires_at > NOW()
               AND u.is_active = 1
             LIMIT 1'
        );
        $stmt->execute(['token' => $token]);
        $user = $stmt->fetch();
        return $user ?: null;
    }

    public function extractBearerToken(): ?string
    {
        $header = $this->authorizationHeader();
        if (!preg_match('/Bearer\s+(.+)/i', $header, $matches)) {
            return null;
        }
        $token = trim($matches[1]);
        return $token !== '' ? $token : null;
    }
}
