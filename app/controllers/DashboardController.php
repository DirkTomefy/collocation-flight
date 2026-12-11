<?php

namespace App\controllers;

use App\models\DashboardModel;
use App\models\OrderModel;
use DateTimeImmutable;

class DashboardController
{
    private const DEFAULT_DAYS = 30;

    public function index(): void
    {
        [$from, $to] = $this->period();
        $today = gmdate('Y-m-d');
        $daily = DashboardModel::dailyRevenue($from, $to);

        view('dashboard/index', [
            'from'       => $from,
            'to'         => $to,
            'today'      => $today,
            'orders'     => DashboardModel::ordersCount($today, $today),
            'revenue'    => array_sum($daily),
            'pending'    => DashboardModel::pendingCount($from, $to),
            'daily'      => $daily,
            'scale'      => $this->scale(max($daily)),
            'breadcrumb' => [
                ['label' => 'Accueil', 'url' => '/'],
                ['label' => 'Tableau de bord', 'url' => null],
            ],
        ]);
    }

    private function scale(int $max): int
    {
        $step = 10 ** max(0, strlen((string) $max) - 1);

        foreach ([1, 2, 4, 5, 10] as $factor) {
            if ($factor * $step >= $max) {
                return $factor * $step;
            }
        }

        return $max;
    }

    private function period(): array
    {
        $to = OrderModel::date(query('to')) ?? gmdate('Y-m-d');
        $from = OrderModel::date(query('from')) ?? $this->daysBefore($to, self::DEFAULT_DAYS - 1);

        if ($from > $to) {
            [$from, $to] = [$to, $from];
        }

        return [max($from, $this->daysBefore($to, DashboardModel::MAX_DAYS - 1)), $to];
    }

    private function daysBefore(string $date, int $days): string
    {
        return (new DateTimeImmutable($date))->modify("-$days days")->format('Y-m-d');
    }
}
