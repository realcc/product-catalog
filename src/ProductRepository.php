<?php

declare(strict_types=1);

namespace App;

class ProductRepository
{
    /**
     * @return array<int, array{id: int, name: string, price: string, created_at: string}>
     */
    public function getAll(): array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->query('SELECT id, name, price, created_at FROM products ORDER BY id');

        return $stmt->fetchAll();
    }

    /**
     * @return array{id: int, name: string, price: string, created_at: string}
     */
    public function create(string $name, float $price): array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('INSERT INTO products (name, price) VALUES (:name, :price)');
        $stmt->execute(['name' => $name, 'price' => $price]);

        $id = (int) $pdo->lastInsertId();

        $stmt = $pdo->prepare('SELECT id, name, price, created_at FROM products WHERE id = :id');
        $stmt->execute(['id' => $id]);

        return $stmt->fetch();
    }

    /**
     * @return array{id: int, name: string, price: string, created_at: string}|null
     */
    public function getById(int $id): ?array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('SELECT id, name, price, created_at FROM products WHERE id = :id');
        $stmt->execute(['id' => $id]);

        $result = $stmt->fetch();

        return $result !== false ? $result : null;
    }

    /**
     * @return array{id: int, name: string, price: string, created_at: string}|null
     */
    public function update(int $id, string $name, float $price): ?array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('UPDATE products SET name = :name, price = :price WHERE id = :id');
        $stmt->execute(['name' => $name, 'price' => $price, 'id' => $id]);

        return $this->getById($id);
    }

    public function delete(int $id): bool
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('DELETE FROM products WHERE id = :id');
        $stmt->execute(['id' => $id]);

        return $stmt->rowCount() > 0;
    }
}
