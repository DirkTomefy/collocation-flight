<?php

namespace App\models;

use Flight;
use PDOException;

class UserModel
{
    private const DUMMY_HASH = '$2y$10$JoE3GwIeWkHlIWlDISdoie/kbHpXZYQMQ3jqIxOmNIgW1BCyH/LA6';
    private const MAX_ATTEMPTS = 5;  
    private const LOCK_MINUTES = 15;  
    
    public static function findRole(int $id): ?string
    {
        $role = Flight::db()->fetchField('SELECT role FROM users WHERE id = ?', [$id]);

        return $role === false ? null : (string) $role;
    }

    public static function isVerified(int $id): bool
    {
        return Flight::db()->fetchRow('SELECT id FROM users WHERE id = ? AND email_verified_at IS NOT NULL', [$id]) !== null;
    }

    public static function markVerified(int $id): void
    {
        $data = ['email_verified_at' => gmdate('Y-m-d H:i:s')];

        Flight::db()->update('users', $data, 'id = ? AND email_verified_at IS NULL', [$id]);
    }

    public static function findSessionUser(int $id): ?array
    {
        $user = Flight::db()->fetchRow('SELECT name, role, email_verified_at FROM users WHERE id = ?', [$id]);

        return ($user === null || count($user) === 0) ? null : [
            'name'     => $user['name'],
            'role'     => $user['role'],
            'verified' => $user['email_verified_at'] !== null,
        ];
    }

    public static function findEmailById(int $id): ?string
    {
        $email = Flight::db()->fetchField('SELECT email FROM users WHERE id = ?', [$id]);

        return $email === false ? null : (string) $email;
    }

    public static function findByEmail(string $email)
    {
        $user = Flight::db()->fetchRow(
            'SELECT * FROM users WHERE email = ?',
            [self::normalizeEmail($email)]
        );

     
        return ($user === null || count($user) === 0) ? null : $user;
    }

   
    public static function create(string $name, string $email, string $passwordHash): int
    {
        return (int) Flight::db()->insert('users', [
            'name'          => trim($name),
            'email'         => self::normalizeEmail($email),
            'password_hash' => $passwordHash,
            'role'          => 'user',
        ]);
    }

  
    public static function register(string $name, string $email, string $password, string $confirm): array
    {
        $errors = self::validateRegistration($name, $email, $password, $confirm);
        if ($errors) {
            return ['errors' => $errors, 'id' => null];
        }

        try {
            $id = self::create($name, $email, password_hash($password, PASSWORD_DEFAULT));
        } catch (PDOException $e) {
            //! 23000 = violation d'unicité (deux inscriptions simultanées avec le même e-mail)
            if ($e->getCode() !== '23000') {
                throw $e;
            }
            return ['errors' => ['email' => 'Cette adresse e-mail est déjà utilisée.'], 'id' => null];
        }

        return ['errors' => [], 'id' => $id];
    }

    public static function validateRegistration(string $name, string $email, string $password, string $confirm): array
    {
        $name  = trim($name);
        $email = self::normalizeEmail($email);
        $errors = [];

        if ($name === '' || mb_strlen($name) > 80) {
            $errors['name'] = 'Le nom est obligatoire (80 caractères maximum).';
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 150) {
            $errors['email'] = 'Adresse e-mail invalide.';
        } elseif (self::findByEmail($email) !== null) {
            $errors['email'] = 'Cette adresse e-mail est déjà utilisée.';
        }

        return $errors + self::passwordErrors($password, $confirm);
    }

    public static function passwordErrors(string $password, string $confirm): array
    {
        if (strlen($password) < 8) {
            return ['password' => 'Le mot de passe doit contenir au moins 8 caractères.'];
        }
        if (strlen($password) > 72) {
            return ['password' => 'Le mot de passe ne doit pas dépasser 72 caractères.'];
        }

        return $password === $confirm ? [] : ['password_confirm' => 'Les deux mots de passe ne correspondent pas.'];
    }

    public static function updatePassword(int $userId, string $password): void
    {
        $data = ['password_hash' => password_hash($password, PASSWORD_DEFAULT)];
        Flight::db()->update('users', $data, 'id = ?', [$userId]);
        self::clearFailures($userId);
    }

   public static function authenticate(string $email, string $password)
    {
        $user = self::findByEmail($email);
 
        if ($user === null) {
            password_verify($password, self::DUMMY_HASH);
            return null;
        }
 
        $id = (int) $user['id'];
 
        if (!self::reserveAttempt($id)) {
            password_verify($password, self::DUMMY_HASH);
            return null;
        }
 
        if (password_verify($password, (string) $user['password_hash'])) {
            self::clearFailures($id);
            return $user;
        }
 
        return null;
    }

  
    private static function now(): string
    {
        return gmdate('Y-m-d H:i:s');
    }

    static function normalizeEmail(string $email): string
    {
        return mb_strtolower(trim($email));
    }

    private static function reserveAttempt(int $userId): bool
    {
        $lockUntil = gmdate('Y-m-d H:i:s', time() + self::LOCK_MINUTES * 60);

        $statement = Flight::db()->runQuery(
            'UPDATE users SET
                failed_attempts = CASE WHEN locked_until IS NULL THEN failed_attempts + 1 ELSE 1 END,
                locked_until    = CASE WHEN locked_until IS NULL AND failed_attempts + 1 >= CAST(? AS INTEGER) THEN ? ELSE NULL END
             WHERE id = ? AND (locked_until IS NULL OR locked_until <= ?)',
            [self::MAX_ATTEMPTS, $lockUntil, $userId, self::now()]
        );

        return $statement->rowCount() === 1;
    }
 
    private static function clearFailures(int $userId): void
    {
        Flight::db()->update('users', ['failed_attempts' => 0, 'locked_until' => null], 'id = ?', [$userId]);
    }

   
    public static function lockMinutesLeft(string $email): int
    {
        $user = self::findByEmail($email);
 
        if ($user === null || empty($user['locked_until']) || $user['locked_until'] <= self::now()) {
            return 0;
        }
 
        $seconds = strtotime($user['locked_until'] . ' UTC') - time();
 
        return max(1, (int) ceil($seconds / 60));
    }

    public static function findAll(int $page = 1, int $perPage = 10): array
    {
        $perPage = min(max(1, $perPage), 100);
        $offset  = (max(1, $page) - 1) * $perPage;

        $total = (int) Flight::db()->fetchField('SELECT COUNT(*) FROM users', []);

        $rows = Flight::db()->fetchAll(
            'SELECT id, name, email, role, failed_attempts, locked_until, created_at
             FROM users
             ORDER BY name COLLATE NOCASE, id
             LIMIT CAST(? AS INTEGER) OFFSET CAST(? AS INTEGER)',
            [$perPage, $offset]
        );

        return ['rows' => $rows, 'total' => $total];
    }

        public static function findProfile(int $id): ?array
    {
        $user = Flight::db()->fetchRow('SELECT name, email FROM users WHERE id = ?', [$id]);

        return ($user === null || count($user) === 0)
            ? null
            : ['name' => $user['name'], 'email' => $user['email']];
    }

    public static function updateProfile(int $userId, string $name, string $email): array
    {
        $name   = trim($name);
        $email  = self::normalizeEmail($email);
        $errors = [];

        if ($name === '' || mb_strlen($name) > 80) {
            $errors['name'] = 'Le nom est obligatoire (80 caractères maximum).';
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 150) {
            $errors['email'] = 'Adresse e-mail invalide.';
        } else {
            $other = self::findByEmail($email);
            if ($other !== null && (int) $other['id'] !== $userId) {
                $errors['email'] = 'Cette adresse e-mail est déjà utilisée.';
            }
        }

        if ($errors) {
            return $errors;
        }

        try {
            Flight::db()->update('users', ['name' => $name, 'email' => $email], 'id = ?', [$userId]);
        } catch (PDOException $e) {
            if ($e->getCode() !== '23000') {
                throw $e;
            }
            return ['email' => 'Cette adresse e-mail est déjà utilisée.'];
        }

        return [];
    }
        public static function changePassword(int $userId, string $current, string $password, string $confirm): array
    {
        $profile = self::findProfile($userId);

        
        if (self::authenticate($profile['email'], $current) === null) {
            return ['current_password' => 'Mot de passe actuel incorrect. Après 5 échecs, le compte est bloqué 15 minutes.'];
        }

        $errors = self::passwordErrors($password, $confirm);
        if ($errors) {
            return $errors;
        }

        self::updatePassword($userId, $password);
        
        Flight::db()->delete('tokens', 'user_id = ?', [$userId]);

        return [];
    }
}