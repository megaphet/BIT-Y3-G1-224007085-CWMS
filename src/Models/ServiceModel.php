<?php
declare(strict_types=1);

namespace App\Models;

final class ServiceModel
{
    public function allForPublicPage(): array
    {
        return $this->searchPublic('');
    }

    public function searchPublic(string $search, string $sort = 'price_asc'): array
    {
        $sql = 'SELECT service_id, name, price, duration_minutes FROM services';
        $parameters = [];
        $sortOptions = [
            'price_asc' => 'price ASC, name ASC',
            'price_desc' => 'price DESC, name ASC',
            'duration_asc' => 'duration_minutes ASC, name ASC',
            'duration_desc' => 'duration_minutes DESC, name ASC',
            'maturity_asc' => 'service_id ASC',
            'maturity_desc' => 'service_id DESC',
        ];
        if (!isset($sortOptions[$sort])) {
            $sort = 'price_asc';
        }
        if ($search !== '') {
            $sql .= ' WHERE name LIKE :search';
            $parameters['search'] = '%' . $search . '%';
        }
        $sql .= ' ORDER BY ' . $sortOptions[$sort];

        $statement = Database::connection()->prepare($sql);
        $statement->execute($parameters);

        return $statement->fetchAll();
    }

    public function create(string $name, string $price, int $duration): void
    {
        $statement = Database::connection()->prepare(
            'INSERT INTO services (name, price, duration_minutes) VALUES (:name, :price, :duration)'
        );
        $statement->execute(['name' => $name, 'price' => $price, 'duration' => $duration]);
    }

    public function update(int $serviceId, string $name, string $price, int $duration): int
    {
        $statement = Database::connection()->prepare(
            'UPDATE services SET name = :name, price = :price, duration_minutes = :duration WHERE service_id = :id'
        );
        $statement->execute([
            'name' => $name,
            'price' => $price,
            'duration' => $duration,
            'id' => $serviceId,
        ]);

        return $statement->rowCount();
    }

    public function exists(int $serviceId): bool
    {
        $statement = Database::connection()->prepare('SELECT service_id FROM services WHERE service_id = :id');
        $statement->execute(['id' => $serviceId]);

        return (bool) $statement->fetchColumn();
    }

    public function hasBookings(int $serviceId): bool
    {
        $statement = Database::connection()->prepare('SELECT COUNT(*) FROM bookings WHERE service_id = :id');
        $statement->execute(['id' => $serviceId]);

        return (int) $statement->fetchColumn() > 0;
    }

    public function delete(int $serviceId): int
    {
        $statement = Database::connection()->prepare('DELETE FROM services WHERE service_id = :id');
        $statement->execute(['id' => $serviceId]);

        return $statement->rowCount();
    }

    public function forAdmin(string $search, string $sort): array
    {
        $sortOptions = [
            'maturity_desc' => 's.service_id DESC',
            'maturity_asc' => 's.service_id ASC',
            'price_desc' => 's.price DESC, s.name ASC',
            'price_asc' => 's.price ASC, s.name ASC',
            'requests_desc' => 'request_count DESC, s.service_id DESC',
            'requests_asc' => 'request_count ASC, s.service_id DESC',
        ];
        if (!isset($sortOptions[$sort])) {
            $sort = 'maturity_desc';
        }

        $sql = 'SELECT s.service_id, s.name, s.price, s.duration_minutes,
                       COUNT(b.booking_id) AS request_count
                FROM services AS s
                LEFT JOIN bookings AS b ON b.service_id = s.service_id
                WHERE 1 = 1';
        $parameters = [];
        if ($search !== '') {
            $sql .= ' AND s.name LIKE :search';
            $parameters['search'] = '%' . $search . '%';
        }
        $sql .= ' GROUP BY s.service_id, s.name, s.price, s.duration_minutes';
        $sql .= ' ORDER BY ' . $sortOptions[$sort];

        $statement = Database::connection()->prepare($sql);
        $statement->execute($parameters);

        return $statement->fetchAll();
    }
}
