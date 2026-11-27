<?php
declare(strict_types=1);

namespace App\Models;

final class AdminDashboardModel
{
    public function navigationStats(): array
    {
        return Database::connection()->query(
            'SELECT
                (SELECT COUNT(*) FROM users WHERE role = \'customer\') AS customers,
                (SELECT COUNT(*) FROM services) AS services,
                (SELECT COUNT(*) FROM vehicles) AS vehicles,
                (SELECT COUNT(*) FROM bookings) AS bookings,
                (SELECT COUNT(*) FROM bookings WHERE status = \'pending\') AS pending_bookings'
        )->fetch();
    }

    public function recentBookings(): array
    {
        return Database::connection()->query(
            'SELECT b.booking_id, b.booking_time, b.status, b.amount,
                    v.plate_no, v.type AS vehicle_type, u.username, s.name AS service_name
             FROM bookings AS b
             INNER JOIN vehicles AS v ON v.vehicle_id = b.vehicle_id
             INNER JOIN users AS u ON u.user_id = v.user_id
             INNER JOIN services AS s ON s.service_id = b.service_id
             ORDER BY b.booking_time DESC
             LIMIT 10'
        )->fetchAll();
    }

    public function recentCustomers(): array
    {
        return Database::connection()->query(
            'SELECT user_id, username, email, created_at
             FROM users
             WHERE role = \'customer\'
             ORDER BY created_at DESC, user_id DESC
             LIMIT 5'
        )->fetchAll();
    }

    public function recentVehicles(): array
    {
        return Database::connection()->query(
            'SELECT v.vehicle_id, v.plate_no, v.owner_name, v.type, u.username
             FROM vehicles AS v
             INNER JOIN users AS u ON u.user_id = v.user_id
             ORDER BY v.vehicle_id DESC
             LIMIT 5'
        )->fetchAll();
    }
}
