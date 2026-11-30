<?php
declare(strict_types=1);

namespace App\Models;

final class CustomerModel
{
    public function forAdmin(string $search, string $sort): array
    {
        $sortOptions = [
            'created_desc' => 'u.created_at DESC, u.user_id DESC',
            'created_asc' => 'u.created_at ASC, u.user_id ASC',
            'bookings_desc' => 'booking_count DESC, u.created_at DESC',
            'bookings_asc' => 'booking_count ASC, u.created_at DESC',
            'revenue_desc' => 'completed_revenue DESC, u.created_at DESC',
            'revenue_asc' => 'completed_revenue ASC, u.created_at DESC',
        ];
        if (!isset($sortOptions[$sort])) {
            $sort = 'created_desc';
        }

        $sql = 'SELECT u.user_id, u.username, u.email, u.created_at,
                       COUNT(DISTINCT b.booking_id) AS booking_count,
                       COUNT(DISTINCT v.vehicle_id) AS vehicle_count,
                       COALESCE(SUM(CASE WHEN b.status = \'completed\' THEN b.amount ELSE 0 END), 0) AS completed_revenue
                FROM users AS u
                LEFT JOIN vehicles AS v ON v.user_id = u.user_id
                LEFT JOIN bookings AS b ON b.vehicle_id = v.vehicle_id
                WHERE u.role = \'customer\'';
        $parameters = [];
        if ($search !== '') {
            $sql .= ' AND (u.username LIKE :username_search OR u.email LIKE :email_search)';
            $like = '%' . $search . '%';
            $parameters['username_search'] = $like;
            $parameters['email_search'] = $like;
        }
        $sql .= ' GROUP BY u.user_id, u.username, u.email, u.created_at ORDER BY ' . $sortOptions[$sort];

        $statement = Database::connection()->prepare($sql);
        $statement->execute($parameters);

        return $statement->fetchAll();
    }
}
