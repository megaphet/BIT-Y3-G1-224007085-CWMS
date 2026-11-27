<?php
declare(strict_types=1);

namespace App\Models;

final class CustomerDashboardModel
{
    public function navigationCounts(int $userId): array
    {
        $statement = Database::connection()->prepare(
            'SELECT
                (SELECT COUNT(*) FROM vehicles WHERE user_id = :vehicle_user_id) AS vehicles,
                (SELECT COUNT(*) FROM bookings AS b
                 INNER JOIN vehicles AS v ON v.vehicle_id = b.vehicle_id
                 WHERE v.user_id = :booking_user_id) AS bookings'
        );
        $statement->execute([
            'vehicle_user_id' => $userId,
            'booking_user_id' => $userId,
        ]);

        return $statement->fetch() ?: ['vehicles' => 0, 'bookings' => 0];
    }
}
