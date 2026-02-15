<?php

declare(strict_types=1);

namespace App\GraphQL;

use App\ProductRepository;
use GraphQL\Type\Definition\ObjectType;
use GraphQL\Type\Definition\Type;
use GraphQL\Type\Schema as GraphQLSchema;

class Schema
{
    public static function build(): GraphQLSchema
    {
        $productType = new ObjectType([
            'name' => 'Product',
            'fields' => [
                'id' => Type::nonNull(Type::int()),
                'name' => Type::nonNull(Type::string()),
                'price' => Type::nonNull(Type::float()),
                'created_at' => Type::nonNull(Type::string()),
            ],
        ]);

        $queryType = new ObjectType([
            'name' => 'Query',
            'fields' => [
                'products' => [
                    'type' => Type::nonNull(Type::listOf(Type::nonNull($productType))),
                    'resolve' => function (): array {
                        $repository = new ProductRepository();

                        return $repository->getAll();
                    },
                ],
            ],
        ]);

        $mutationType = new ObjectType([
            'name' => 'Mutation',
            'fields' => [
                'createProduct' => [
                    'type' => Type::nonNull($productType),
                    'args' => [
                        'name' => Type::nonNull(Type::string()),
                        'price' => Type::nonNull(Type::float()),
                    ],
                    /**
                     * @param mixed $root
                     * @param array{name: string, price: float} $args
                     * @return array{id: int, name: string, price: string, created_at: string}
                     */
                    'resolve' => function (mixed $root, array $args): array {
                        $repository = new ProductRepository();

                        return $repository->create($args['name'], $args['price']);
                    },
                ],
                'updateProduct' => [
                    'type' => $productType,
                    'args' => [
                        'id' => Type::nonNull(Type::int()),
                        'name' => Type::nonNull(Type::string()),
                        'price' => Type::nonNull(Type::float()),
                    ],
                    /**
                     * @param mixed $root
                     * @param array{id: int, name: string, price: float} $args
                     * @return array{id: int, name: string, price: string, created_at: string}|null
                     */
                    'resolve' => function (mixed $root, array $args): ?array {
                        $repository = new ProductRepository();

                        return $repository->update($args['id'], $args['name'], $args['price']);
                    },
                ],
                'deleteProduct' => [
                    'type' => Type::nonNull(Type::boolean()),
                    'args' => [
                        'id' => Type::nonNull(Type::int()),
                    ],
                    /**
                     * @param mixed $root
                     * @param array{id: int} $args
                     */
                    'resolve' => function (mixed $root, array $args): bool {
                        $repository = new ProductRepository();

                        return $repository->delete($args['id']);
                    },
                ],
            ],
        ]);

        return new GraphQLSchema([
            'query' => $queryType,
            'mutation' => $mutationType,
        ]);
    }
}
