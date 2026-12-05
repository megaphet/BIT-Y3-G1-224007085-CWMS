<?php
declare(strict_types=1);

namespace App\Models;

final class VehicleModel
{
    public function typeCountsForCustomer(int $userId): array
    {
        $statement = Database::connection()->prepare(
            'SELECT type, COUNT(*) AS vehicle_count
             FROM vehicles
             WHERE user_id = :user_id
             GROUP BY type
             ORDER BY type'
        );
        $statement->execute(['user_id' => $userId]);

        return $statement->fetchAll();
    }

    public function recentForCustomer(int $userId): array
    {
        $statement = Database::connection()->prepare(
            'SELECT vehicle_id, plate_no, owner_name, phone, type
             FROM vehicles
             WHERE user_id = :user_id
             ORDER BY vehicle_id DESC
             LIMIT 5'
        );
        $statement->execute(['user_id' => $userId]);

        return $statement->fetchAll();
    }

    public function lastPhone(int $userId): string|false
    {
        $statement = Database::connection()->prepare(
            'SELECT phone FROM vehicles WHERE user_id = :user_id ORDER BY vehicle_id DESC LIMIT 1'
        );
        $statement->execute(['user_id' => $userId]);

        return $statement->fetchColumn();
    }

    public function create(int $userId, string $plate, string $owner, string $phone, string $type): void
    {
        $statement = Database::connection()->prepare(
            'INSERT INTO vehicles (user_id, plate_no, owner_name, phone, type)
             VALUES (:user_id, :plate, :owner, :phone, :type)'
        );
        $statement->execute([
            'user_id' => $userId,
            'plate' => $plate,
            'owner' => $owner,
            'phone' => $phone,
            'type' => $type,
        ]);
    }

    public function customerVehicle(int $vehicleId, int $userId): array|false
    {
        $statement = Database::connection()->prepare(
            'SELECT vehicle_id, plate_no, owner_name, phone, type
             FROM vehicles
             WHERE vehicle_id = :vehicle_id AND user_id = :user_id'
        );
        $statement->execute([
            'vehicle_id' => $vehicleId,
            'user_id' => $userId,
        ]);

        return $statement->fetch();
    }

    public function updateForCustomer(
        int $vehicleId,
        int $userId,
        string $plate,
        string $owner,
        string $phone,
        string $type
    ): int {
        $statement = Database::connection()->prepare(
            'UPDATE vehicles
             SET plate_no = :plate, owner_name = :owner, phone = :phone, type = :type
             WHERE vehicle_id = :vehicle_id AND user_id = :user_id'
        );
        $statement->execute([
            'plate' => $plate,
            'owner' => $owner,
            'phone' => $phone,
            'type' => $type,
            'vehicle_id' => $vehicleId,
            'user_id' => $userId,
        ]);

        return $statement->rowCount();
    }

    public function hasBookings(int $vehicleId): bool
    {
        $statement = Database::connection()->prepare(
            'SELECT COUNT(*) FROM bookings WHERE vehicle_id = :vehicle_id'
        );
        $statement->execute(['vehicle_id' => $vehicleId]);

        return (int) $statement->fetchColumn() > 0;
    }

    public function deleteForCustomer(int $vehicleId, int $userId): int
    {
        $statement = Database::connection()->prepare(
            'DELETE FROM vehicles
             WHERE vehicle_id = :vehicle_id AND user_id = :user_id'
        );
        $statement->execute([
            'vehicle_id' => $vehicleId,
            'user_id' => $userId,
        ]);

        return $statement->rowCount();
    }

    public function deleteForAdmin(int $vehicleId): int
    {
        $statement = Database::connection()->prepare(
            'DELETE FROM vehicles
             WHERE vehicle_id = :vehicle_id
               AND NOT EXISTS (
                   SELECT 1
                   FROM bookings
                   WHERE bookings.vehicle_id = vehicles.vehicle_id
                     AND bookings.status NOT IN (\'completed\', \'cancelled\')
               )'
        );
        $statement->execute(['vehicle_id' => $vehicleId]);

        return $statement->rowCount();
    }

    public function existsForAdmin(int $vehicleId): bool
    {
        $statement = Database::connection()->prepare(
            'SELECT 1 FROM vehicles WHERE vehicle_id = :vehicle_id'
        );
        $statement->execute(['vehicle_id' => $vehicleId]);

        return $statement->fetchColumn() !== false;
    }

    public function activeBookingCount(int $vehicleId): int
    {
        $statement = Database::connection()->prepare(
            'SELECT COUNT(*)
             FROM bookings
             WHERE vehicle_id = :vehicle_id
               AND status NOT IN (\'completed\', \'cancelled\')'
        );
        $statement->execute(['vehicle_id' => $vehicleId]);

        return (int) $statement->fetchColumn();
    }

    public function forCustomer(
        int $userId,
        string $type,
        string $search,
        string $sort
    ): array {
        $sortOptions = [
            'newest' => 'v.vehicle_id DESC',
            'earliest' => 'v.vehicle_id ASC',
            'most_serviced' => 'service_count DESC, v.vehicle_id DESC',
            'least_serviced' => 'service_count ASC, v.vehicle_id DESC',
        ];
        if (!isset($sortOptions[$sort])) {
            $sort = 'newest';
        }

        $sql = 'SELECT v.vehicle_id, v.plate_no, v.owner_name, v.phone, v.type,
                       COALESCE(service_counts.service_count, 0) AS service_count
                FROM vehicles AS v
                LEFT JOIN (
                    SELECT vehicle_id, COUNT(*) AS service_count
                    FROM bookings
                    WHERE status = \'completed\'
                    GROUP BY vehicle_id
                ) AS service_counts ON service_counts.vehicle_id = v.vehicle_id
                WHERE v.user_id = :user_id';
        $parameters = ['user_id' => $userId];
        if ($type !== '') {
            $sql .= ' AND v.type = :vehicle_type';
            $parameters['vehicle_type'] = $type;
        }
        if ($search !== '') {
            $sql .= ' AND (v.plate_no LIKE :plate_search OR v.owner_name LIKE :owner_search OR v.type LIKE :type_search)';
            $like = '%' . $search . '%';
            $parameters['plate_search'] = $like;
            $parameters['owner_search'] = $like;
            $parameters['type_search'] = $like;
        }
        $sql .= ' ORDER BY ' . $sortOptions[$sort];
        $statement = Database::connection()->prepare($sql);
        $statement->execute($parameters);

        return $statement->fetchAll();
    }

    public function forAdmin(string $search, string $sort): array
    {
        $sortOptions = [
            'newest' => 'v.vehicle_id DESC',
            'earliest' => 'v.vehicle_id ASC',
        ];
        if (!isset($sortOptions[$sort])) {
            $sort = 'newest';
        }

        $sql = 'SELECT v.vehicle_id, v.plate_no, v.owner_name, v.phone, v.type, u.username, u.email
                FROM vehicles AS v
                INNER JOIN users AS u ON u.user_id = v.user_id
                WHERE 1 = 1';
        $parameters = [];
        if ($search !== '') {
            $sql .= ' AND (
                v.plate_no LIKE :plate_search
                OR v.owner_name LIKE :owner_search
                OR v.type LIKE :type_search
                OR u.username LIKE :username_search
                OR u.email LIKE :email_search
            )';
            $like = '%' . $search . '%';
            $parameters = [
                'plate_search' => $like,
                'owner_search' => $like,
                'type_search' => $like,
                'username_search' => $like,
                'email_search' => $like,
            ];
        }
        $sql .= ' ORDER BY ' . $sortOptions[$sort];
        $statement = Database::connection()->prepare($sql);
        $statement->execute($parameters);

        return $statement->fetchAll();
    }
}
