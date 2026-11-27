<?php
declare(strict_types=1);

namespace App\Models;

use Throwable;

final class UserModel
{
    public function findForLogin(string $identifier): array|false
    {
        $statement = Database::connection()->prepare(
            'SELECT user_id, username, password_hash, role
             FROM users
             WHERE username = :username OR email = :email
             LIMIT 1'
        );
        $statement->execute(['username' => $identifier, 'email' => $identifier]);

        return $statement->fetch();
    }

    public function updatePasswordHash(int $userId, string $passwordHash): void
    {
        $statement = Database::connection()->prepare(
            'UPDATE users SET password_hash = :hash WHERE user_id = :id'
        );
        $statement->execute(['hash' => $passwordHash, 'id' => $userId]);
    }

    public function createCustomer(string $username, string $email, string $passwordHash): void
    {
        $statement = Database::connection()->prepare(
            'INSERT INTO users (username, email, password_hash, role)
             VALUES (:username, :email, :password_hash, \'customer\')'
        );
        $statement->execute([
            'username' => $username,
            'email' => $email,
            'password_hash' => $passwordHash,
        ]);
    }

    public function customerAccount(int $userId): array|false
    {
        $statement = Database::connection()->prepare(
            'SELECT username, email, password_hash
             FROM users
             WHERE user_id = :user_id AND role = \'customer\''
        );
        $statement->execute(['user_id' => $userId]);

        return $statement->fetch();
    }

    public function customerExists(int $userId): bool
    {
        $statement = Database::connection()->prepare(
            'SELECT user_id FROM users WHERE user_id = :id AND role = \'customer\''
        );
        $statement->execute(['id' => $userId]);

        return (bool) $statement->fetch();
    }

    public function updateCustomer(
        int $userId,
        string $username,
        string $email,
        ?string $passwordHash
    ): void {
        if ($passwordHash === null) {
            $statement = Database::connection()->prepare(
                'UPDATE users SET username = :username, email = :email
                 WHERE user_id = :id AND role = \'customer\''
            );
            $statement->execute(['username' => $username, 'email' => $email, 'id' => $userId]);
            return;
        }

        $statement = Database::connection()->prepare(
            'UPDATE users SET username = :username, email = :email, password_hash = :password_hash
             WHERE user_id = :id AND role = \'customer\''
        );
        $statement->execute([
            'username' => $username,
            'email' => $email,
            'password_hash' => $passwordHash,
            'id' => $userId,
        ]);
    }

    public function deleteCustomerIfUnlinked(int $userId): string
    {
        $connection = Database::connection();
        $connection->beginTransaction();
        try {
            $lock = $connection->prepare(
                'SELECT user_id FROM users WHERE user_id = :id AND role = \'customer\' FOR UPDATE'
            );
            $lock->execute(['id' => $userId]);
            if (!$lock->fetch()) {
                $connection->rollBack();
                return 'missing';
            }

            $vehicleCheck = $connection->prepare('SELECT COUNT(*) FROM vehicles WHERE user_id = :id');
            $vehicleCheck->execute(['id' => $userId]);
            if ((int) $vehicleCheck->fetchColumn() > 0) {
                $connection->rollBack();
                return 'has_vehicles';
            }

            $delete = $connection->prepare(
                'DELETE FROM users WHERE user_id = :id AND role = \'customer\''
            );
            $delete->execute(['id' => $userId]);
            $connection->commit();
            return 'deleted';
        } catch (Throwable $exception) {
            if ($connection->inTransaction()) {
                $connection->rollBack();
            }
            throw $exception;
        }
    }
}
