<?php

namespace App\models;

use Flight;

class TokenModel
{
    private const LIFETIME = 3600;

    public static function create(int $userId, int $lifetime = self::LIFETIME, string $type = 'reset'): string
    {
        $token = bin2hex(random_bytes(32));

        Flight::db()->transaction(function ($db) use ($userId, $token, $lifetime, $type) {
            $db->delete('tokens', 'user_id = ? AND type = ?', [$userId, $type]);
            $db->insert('tokens', [
                'user_id'    => $userId,
                'token_hash' => self::hash($token),
                'type'       => $type,
                'expires_at' => gmdate('Y-m-d H:i:s', time() + $lifetime),
            ]);
        });

        return $token;
    }

    public static function findValid(string $token, string $type = 'reset'): ?int
    {
        $row = Flight::db()->fetchRow(
            'SELECT user_id FROM tokens
             WHERE token_hash = ? AND type = ? AND used_at IS NULL AND expires_at > ?',
            [self::hash($token), $type, self::now()]
        );

        return $row === null ? null : (int) $row['user_id'];
    }

    public static function consume(string $token, string $type = 'reset'): ?int
    {
        $userId = self::findValid($token, $type);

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

    public static function recordVerificationRequest(string $email): void
    {
        Flight::db()->insert('verification_requests', [
            'email'        => UserModel::normalizeEmail($email),
            'requested_at' => self::now(),
        ]);
    }

    public static function countVerificationRequests(string $email, int $period = self::LIFETIME): int
    {
        return (int) Flight::db()->fetchField(
            'SELECT COUNT(*) FROM verification_requests WHERE email = ? AND requested_at > ?',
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
