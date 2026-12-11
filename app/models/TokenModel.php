<?php

namespace App\models;

use Flight;

class TokenModel
{
    private const LIFETIME = 3600;

    public static function create(int $userId, int $lifetime = self::LIFETIME): string
    {
        $token = bin2hex(random_bytes(32));

        Flight::db()->transaction(function ($db) use ($userId, $token, $lifetime) {
            $db->delete('tokens', 'user_id = ?', [$userId]);
            $db->insert('tokens', [
                'user_id'    => $userId,
                'token_hash' => self::hash($token),
                'expires_at' => gmdate('Y-m-d H:i:s', time() + $lifetime),
            ]);
        });

        return $token;
    }

    public static function findValid(string $token): ?int
    {
        $row = Flight::db()->fetchRow(
            'SELECT user_id FROM tokens WHERE token_hash = ? AND used_at IS NULL AND expires_at > ?',
            [self::hash($token), self::now()]
        );

        return $row === null ? null : (int) $row['user_id'];
    }

    public static function consume(string $token): ?int
    {
        $userId = self::findValid($token);

        if ($userId === null) {
            return null;
        }

        $updated = Flight::db()->update(
            'tokens',
            ['used_at' => self::now()],
            'token_hash = ? AND used_at IS NULL',
            [self::hash($token)]
        );

        return $updated === 1 ? $userId : null;
    }

    public static function recordRequest(string $email): void
    {
        Flight::db()->insert('reset_requests', [
            'email'        => UserModel::normalizeEmail($email),
            'requested_at' => self::now(),
        ]);
    }

    public static function countRequests(string $email, int $period = self::LIFETIME): int
    {
        return (int) Flight::db()->fetchField(
            'SELECT COUNT(*) FROM reset_requests WHERE email = ? AND requested_at > ?',
            [UserModel::normalizeEmail($email), gmdate('Y-m-d H:i:s', time() - $period)]
        );
    }

    private static function hash(string $token): string
    {
        return hash('sha256', $token);
    }

    private static function now(): string
    {
        return gmdate('Y-m-d H:i:s');
    }
}
