<?php
declare(strict_types=1);

namespace App\Models;

final class BookingModel
{
    public function createAsAdmin(int $vehicleId, int $serviceId, string $bookingTime): bool
    {
        $selection = Database::connection()->prepare(
            'SELECT v.vehicle_id, s.service_id, s.price
             FROM vehicles AS v CROSS JOIN services AS s
             WHERE v.vehicle_id = :vehicle_id AND s.service_id = :service_id'
        );
        $selection->execute(['vehicle_id' => $vehicleId, 'service_id' => $serviceId]);
        $selected = $selection->fetch();
        if (!$selected) {
            return false;
        }

        $insert = Database::connection()->prepare(
            'INSERT INTO bookings (vehicle_id, service_id, booking_time, amount)
             VALUES (:vehicle_id, :service_id, :booking_time, :amount)'
        );
        $insert->execute([
            'vehicle_id' => $vehicleId,
            'service_id' => $serviceId,
            'booking_time' => $bookingTime,
            'amount' => $selected['price'],
        ]);

        return true;
    }

    public function currentStatus(int $bookingId): string|false
    {
        $statement = Database::connection()->prepare('SELECT status FROM bookings WHERE booking_id = :id');
        $statement->execute(['id' => $bookingId]);

        return $statement->fetchColumn();
    }

    public function currentTime(int $bookingId): string|false
    {
        $statement = Database::connection()->prepare('SELECT booking_time FROM bookings WHERE booking_id = :id');
        $statement->execute(['id' => $bookingId]);

        return $statement->fetchColumn();
    }

    public function updateStatus(int $bookingId, string $status): int
    {
        $statement = Database::connection()->prepare(
            'UPDATE bookings SET status = :status WHERE booking_id = :id'
        );
        $statement->execute(['status' => $status, 'id' => $bookingId]);

        return $statement->rowCount();
    }

    public function updateStatusAndTime(int $bookingId, string $status, string $bookingTime): void
    {
        $statement = Database::connection()->prepare(
            'UPDATE bookings SET status = :status, booking_time = :booking_time WHERE booking_id = :id'
        );
        $statement->execute([
            'status' => $status,
            'booking_time' => $bookingTime,
            'id' => $bookingId,
        ]);
    }

    public function delete(int $bookingId): int
    {
        $statement = Database::connection()->prepare('DELETE FROM bookings WHERE booking_id = :id');
        $statement->execute(['id' => $bookingId]);

        return $statement->rowCount();
    }

    public function statusCounts(): array
    {
        return Database::connection()->query(
            'SELECT status, COUNT(*) AS booking_count FROM bookings GROUP BY status'
        )->fetchAll();
    }

    public function forAdmin(string $status, string $search, string $sort): array
    {
        $sortOptions = [
            'schedule_asc' => 'b.booking_time ASC',
            'schedule_desc' => 'b.booking_time DESC',
            'status' => 'b.status ASC, b.booking_time DESC',
        ];
        if (!isset($sortOptions[$sort])) {
            $sort = 'schedule_desc';
        }

        $sql = 'SELECT b.booking_id, b.booking_time, b.status, b.amount,
                       v.plate_no, v.type AS vehicle_type, u.username, s.name AS service_name
                FROM bookings AS b
                INNER JOIN vehicles AS v ON v.vehicle_id = b.vehicle_id
                INNER JOIN users AS u ON u.user_id = v.user_id
                INNER JOIN services AS s ON s.service_id = b.service_id
                WHERE 1 = 1';
        $parameters = [];
        if ($status !== '') {
            $sql .= ' AND b.status = :status';
            $parameters['status'] = $status;
        }
        if ($search !== '') {
            $sql .= ' AND (u.username LIKE :username_search OR v.plate_no LIKE :plate_search OR s.name LIKE :service_search)';
            $like = '%' . $search . '%';
            $parameters['username_search'] = $like;
            $parameters['plate_search'] = $like;
            $parameters['service_search'] = $like;
        }
        $sql .= ' ORDER BY ' . $sortOptions[$sort];
        $statement = Database::connection()->prepare($sql);
        $statement->execute($parameters);

        return $statement->fetchAll();
    }

    public function adminVehicleOptions(): array
    {
        return Database::connection()->query(
            'SELECT v.vehicle_id, v.plate_no, u.username
             FROM vehicles AS v
             INNER JOIN users AS u ON u.user_id = v.user_id
             ORDER BY v.plate_no'
        )->fetchAll();
    }

    public function adminServiceOptions(): array
    {
        return Database::connection()->query(
            'SELECT service_id, name, price FROM services ORDER BY name'
        )->fetchAll();
    }

    public function customerStatusCounts(int $userId): array
    {
        $statement = Database::connection()->prepare(
            'SELECT b.status, COUNT(*) AS booking_count
             FROM bookings AS b
             INNER JOIN vehicles AS v ON v.vehicle_id = b.vehicle_id
             WHERE v.user_id = :user_id
             GROUP BY b.status'
        );
        $statement->execute(['user_id' => $userId]);

        return $statement->fetchAll();
    }

    public function recentForCustomer(int $userId): array
    {
        $statement = Database::connection()->prepare(
            'SELECT b.booking_id, b.booking_time, b.status, b.amount, v.plate_no, s.name AS service_name
             FROM bookings AS b
             INNER JOIN vehicles AS v ON v.vehicle_id = b.vehicle_id
             INNER JOIN services AS s ON s.service_id = b.service_id
             WHERE v.user_id = :user_id
             ORDER BY b.booking_time DESC
             LIMIT 5'
        );
        $statement->execute(['user_id' => $userId]);

        return $statement->fetchAll();
    }

    public function createForCustomer(int $userId, int $vehicleId, int $serviceId, string $bookingTime): bool
    {
        $vehicle = Database::connection()->prepare(
            'SELECT vehicle_id FROM vehicles WHERE vehicle_id = :vehicle_id AND user_id = :user_id'
        );
        $vehicle->execute(['vehicle_id' => $vehicleId, 'user_id' => $userId]);
        $service = Database::connection()->prepare(
            'SELECT service_id, price FROM services WHERE service_id = :service_id'
        );
        $service->execute(['service_id' => $serviceId]);
        $selectedService = $service->fetch();
        if (!$vehicle->fetch() || !$selectedService) {
            return false;
        }

        $insert = Database::connection()->prepare(
            'INSERT INTO bookings (vehicle_id, service_id, booking_time, amount)
             VALUES (:vehicle_id, :service_id, :booking_time, :amount)'
        );
        $insert->execute([
            'vehicle_id' => $vehicleId,
            'service_id' => $serviceId,
            'booking_time' => $bookingTime,
            'amount' => $selectedService['price'],
        ]);

        return true;
    }

    public function customerBooking(int $bookingId, int $userId): array|false
    {
        $statement = Database::connection()->prepare(
            'SELECT b.status, b.booking_time
             FROM bookings AS b
             INNER JOIN vehicles AS v ON v.vehicle_id = b.vehicle_id
             WHERE b.booking_id = :booking_id AND v.user_id = :user_id'
        );
        $statement->execute(['booking_id' => $bookingId, 'user_id' => $userId]);

        return $statement->fetch();
    }

    public function rescheduleForCustomer(int $bookingId, int $userId, string $bookingTime): int
    {
        $statement = Database::connection()->prepare(
            'UPDATE bookings AS b
             INNER JOIN vehicles AS v ON v.vehicle_id = b.vehicle_id
             SET b.booking_time = :booking_time
             WHERE b.booking_id = :booking_id AND v.user_id = :user_id AND b.status = \'pending\''
        );
        $statement->execute([
            'booking_time' => $bookingTime,
            'booking_id' => $bookingId,
            'user_id' => $userId,
        ]);

        return $statement->rowCount();
    }

    public function cancelForCustomer(int $bookingId, int $userId): int
    {
        $statement = Database::connection()->prepare(
            'UPDATE bookings AS b
             INNER JOIN vehicles AS v ON v.vehicle_id = b.vehicle_id
             SET b.status = \'cancelled\'
             WHERE b.booking_id = :booking_id AND v.user_id = :user_id AND b.status = \'pending\''
        );
        $statement->execute(['booking_id' => $bookingId, 'user_id' => $userId]);

        return $statement->rowCount();
    }

    public function forCustomer(int $userId, string $status, string $search, string $sort): array
    {
        $sortOptions = [
            'schedule_desc' => 'b.booking_time DESC',
            'schedule_asc' => 'b.booking_time ASC',
            'amount_asc' => 'b.amount ASC, b.booking_time DESC',
            'amount_desc' => 'b.amount DESC, b.booking_time DESC',
            'status' => 'b.status ASC, b.booking_time DESC',
        ];
        if (!isset($sortOptions[$sort])) {
            $sort = 'schedule_desc';
        }

        $sql = 'SELECT b.booking_id, b.booking_time, b.status, b.amount, v.plate_no, s.name AS service_name
                FROM bookings AS b
                INNER JOIN vehicles AS v ON v.vehicle_id = b.vehicle_id
                INNER JOIN services AS s ON s.service_id = b.service_id
                WHERE v.user_id = :user_id';
        $parameters = ['user_id' => $userId];
        if ($status !== '') {
            $sql .= ' AND b.status = :status';
            $parameters['status'] = $status;
        }
        if ($search !== '') {
            $sql .= ' AND (v.plate_no LIKE :plate_search OR s.name LIKE :service_search)';
            $like = '%' . $search . '%';
            $parameters['plate_search'] = $like;
            $parameters['service_search'] = $like;
        }
        $sql .= ' ORDER BY ' . $sortOptions[$sort];
        $statement = Database::connection()->prepare($sql);
        $statement->execute($parameters);

        return $statement->fetchAll();
    }

    public function customerVehicleOptions(int $userId): array
    {
        $statement = Database::connection()->prepare(
            'SELECT vehicle_id, plate_no, type FROM vehicles WHERE user_id = :user_id ORDER BY plate_no'
        );
        $statement->execute(['user_id' => $userId]);

        return $statement->fetchAll();
    }
}
