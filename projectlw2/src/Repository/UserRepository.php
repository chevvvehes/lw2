<?php

namespace App\Repository;

use App\Entity\User;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Schema\Schema;

final class UserRepository
{
    public function __construct(private readonly Connection $connection)
    {
    }

    public function ensureTableExists(): void
    {
        $schemaManager = $this->connection->createSchemaManager();

        if ($schemaManager->tablesExist(['users'])) {
            return;
        }

        $schema = new Schema();
        $table = $schema->createTable('users');
        $table->addColumn('id', 'integer', ['autoincrement' => true]);
        $table->addColumn('last_name', 'string', ['length' => 255]);
        $table->addColumn('first_name', 'string', ['length' => 255]);
        $table->addColumn('age', 'integer');
        $table->addColumn('email', 'string', ['length' => 255]);
        $table->addColumn('status', 'string', ['length' => 32]);
        $table->setPrimaryKey(['id']);

        foreach ($schema->toSql($this->connection->getDatabasePlatform()) as $sql) {
            $this->connection->executeStatement($sql);
        }
    }

    public function save(User $user): void
    {
        $existingId = $this->connection->fetchOne(
            'SELECT id FROM users WHERE email = :email LIMIT 1',
            ['email' => $user->getEmail()]
        );

        if ($existingId !== false) {
            $this->connection->update('users', [
                'last_name' => $user->getLastName(),
                'first_name' => $user->getFirstName(),
                'age' => $user->getAge(),
                'status' => $user->getStatus(),
            ], [
                'id' => $existingId,
            ]);

            return;
        }

        $this->connection->insert('users', [
            'last_name' => $user->getLastName(),
            'first_name' => $user->getFirstName(),
            'age' => $user->getAge(),
            'email' => $user->getEmail(),
            'status' => $user->getStatus(),
        ]);
    }

    public function search(?string $emailFilter, ?bool $isActive): array
    {
        $queryBuilder = $this->connection->createQueryBuilder();
        $queryBuilder
            ->select('id', 'last_name', 'first_name', 'age', 'email', 'status')
            ->from('users')
            ->orderBy('id', 'ASC');

        if ($emailFilter !== null && $emailFilter !== '') {
            $queryBuilder
                ->andWhere('email LIKE :email')
                ->setParameter('email', '%' . $emailFilter . '%');
        }

        if ($isActive !== null) {
            $queryBuilder
                ->andWhere('status = :status')
                ->setParameter('status', $isActive ? User::STATUS_ACTIVE : User::STATUS_INACTIVE);
        }

        return $queryBuilder->executeQuery()->fetchAllAssociative();
    }
}
