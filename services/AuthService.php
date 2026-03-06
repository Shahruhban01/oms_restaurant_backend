<?php
require_once __DIR__ . '/../lib/JWT.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../exceptions/AppException.php';

class AuthService {
    private PDO $db;

    public function __construct() {
        $this->db = get_db();
    }

    public function login(string $email, string $password): array {
        $stmt = $this->db->prepare(
            "SELECT u.*, r.plan, r.is_active as restaurant_active, r.name as restaurant_name
             FROM users u
             LEFT JOIN restaurants r ON r.id = u.restaurant_id AND r.deleted_at IS NULL
             WHERE u.email = ? AND u.deleted_at IS NULL
             LIMIT 1"
        );
        $stmt->execute([strtolower(trim($email))]);
        $user = $stmt->fetch();

        if (!$user) {
            throw new AppException('Invalid credentials', 401);
        }

        if (!password_verify($password, $user['password_hash'])) {
            throw new AppException('Invalid credentials', 401);
        }

        if (!(int) $user['is_active']) {
            throw new AppException('Your account has been deactivated. Contact your administrator.', 403);
        }

        // Tenant check (skip for superadmin)
        if ($user['role'] !== 'superadmin') {
            if (empty($user['restaurant_id'])) {
                throw new AppException('Account not linked to any restaurant', 403);
            }
            if (!(int) ($user['restaurant_active'] ?? 1)) {
                throw new AppException('Your restaurant account has been suspended.', 403);
            }
        }

        $token = JWT::generate([
            'user_id'       => $user['id'],
            'restaurant_id' => $user['restaurant_id'],
            'role'          => $user['role'],
            'email'         => $user['email'],
        ]);

        return [
            'token' => $token,
            'user'  => [
                'id'              => $user['id'],
                'name'            => $user['name'],
                'email'           => $user['email'],
                'role'            => $user['role'],
                'restaurant_id'   => $user['restaurant_id'],
                'restaurant_name' => $user['restaurant_name'] ?? null,
            ],
        ];
    }

    public function registerRestaurant(string $restaurantName, string $name, string $email, string $password): array {
        $email = strtolower(trim($email));

        // Check email uniqueness
        $stmt = $this->db->prepare("SELECT id FROM users WHERE email = ? AND deleted_at IS NULL LIMIT 1");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            throw new AppException('Email already registered', 409);
        }

        $this->db->beginTransaction();
        try {
            // Create restaurant
            $stmt = $this->db->prepare(
                "INSERT INTO restaurants (name, plan, is_active, created_at, updated_at)
                 VALUES (?, 'free', 1, NOW(), NOW())"
            );
            $stmt->execute([$restaurantName]);
            $restaurantId = (int) $this->db->lastInsertId();

            // Create admin user
            $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
            $stmt = $this->db->prepare(
                "INSERT INTO users (restaurant_id, name, email, password_hash, role, is_active, created_at, updated_at)
                 VALUES (?, ?, ?, ?, 'admin', 1, NOW(), NOW())"
            );
            $stmt->execute([$restaurantId, $name, $email, $hash]);
            $userId = (int) $this->db->lastInsertId();

            $this->db->commit();

            $token = JWT::generate([
                'user_id'       => $userId,
                'restaurant_id' => $restaurantId,
                'role'          => 'admin',
                'email'         => $email,
            ]);

            return [
                'token' => $token,
                'user'  => [
                    'id'              => $userId,
                    'name'            => $name,
                    'email'           => $email,
                    'role'            => 'admin',
                    'restaurant_id'   => $restaurantId,
                    'restaurant_name' => $restaurantName,
                ],
            ];
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function registerSuperAdmin(string $name, string $email, string $password, string $setupKey): array {
        if ($setupKey !== env('SUPERADMIN_SETUP_KEY')) {
            throw new AppException('Invalid setup key', 403);
        }

        $stmt = $this->db->prepare("SELECT COUNT(*) FROM users WHERE role = 'superadmin' AND deleted_at IS NULL");
        $stmt->execute();
        if ((int) $stmt->fetchColumn() > 0) {
            throw new AppException('SuperAdmin already exists', 403);
        }

        $email = strtolower(trim($email));
        $stmt  = $this->db->prepare("SELECT id FROM users WHERE email = ? AND deleted_at IS NULL LIMIT 1");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            throw new AppException('Email already registered', 409);
        }

        $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
        $stmt = $this->db->prepare(
            "INSERT INTO users (restaurant_id, name, email, password_hash, role, is_active, created_at, updated_at)
             VALUES (NULL, ?, ?, ?, 'superadmin', 1, NOW(), NOW())"
        );
        $stmt->execute([$name, $email, $hash]);
        $userId = (int) $this->db->lastInsertId();

        $token = JWT::generate([
            'user_id'       => $userId,
            'restaurant_id' => null,
            'role'          => 'superadmin',
            'email'         => $email,
        ]);

        return [
            'token' => $token,
            'user'  => [
                'id'    => $userId,
                'name'  => $name,
                'email' => $email,
                'role'  => 'superadmin',
            ],
        ];
    }
}
