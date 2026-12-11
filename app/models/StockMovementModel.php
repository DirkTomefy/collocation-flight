<?php

namespace App\models;

use Flight;

class StockMovementModel
{
    public static function record(
        int $productId,
        int $delta,
        int $before,
        int $after,
        ?int $userId,
        string $reason
    ): void {
        $reason = trim($reason);

        Flight::db()->insert('stock_movements', [
            'product_id'   => $productId,
            'user_id'      => $userId,
            'delta'        => $delta,
            'stock_before' => $before,
            'stock_after'  => $after,
            'reason'       => $reason !== '' ? $reason : 'Ajustement',
        ]);
    }
}