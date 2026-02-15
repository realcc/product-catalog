<?php

declare(strict_types=1);

namespace App;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class ProductController
{
    private ProductRepository $repository;

    public function __construct()
    {
        $this->repository = new ProductRepository();
    }

    public function list(Request $request, Response $response): Response
    {
        $products = $this->repository->getAll();

        $response->getBody()->write(json_encode(['data' => $products]));

        return $response->withHeader('Content-Type', 'application/json');
    }

    public function create(Request $request, Response $response): Response
    {
        $body = $request->getParsedBody();
        $errors = $this->validate($body);

        if ($errors !== []) {
            $response->getBody()->write(json_encode(['errors' => $errors]));

            return $response
                ->withHeader('Content-Type', 'application/json')
                ->withStatus(400);
        }

        $product = $this->repository->create(
            (string) $body['name'],
            (float) $body['price']
        );

        $response->getBody()->write(json_encode(['data' => $product]));

        return $response
            ->withHeader('Content-Type', 'application/json')
            ->withStatus(201);
    }

    /**
     * @param array<string, string> $args
     */
    public function update(Request $request, Response $response, array $args): Response
    {
        $id = (int) $args['id'];
        $body = $request->getParsedBody();
        $errors = $this->validate($body);

        if ($errors !== []) {
            $response->getBody()->write(json_encode(['errors' => $errors]));

            return $response
                ->withHeader('Content-Type', 'application/json')
                ->withStatus(400);
        }

        $product = $this->repository->update(
            $id,
            (string) $body['name'],
            (float) $body['price']
        );

        if ($product === null) {
            $response->getBody()->write(json_encode(['error' => 'Product not found']));

            return $response
                ->withHeader('Content-Type', 'application/json')
                ->withStatus(404);
        }

        $response->getBody()->write(json_encode(['data' => $product]));

        return $response->withHeader('Content-Type', 'application/json');
    }

    /**
     * @param array<string, string> $args
     */
    public function delete(Request $request, Response $response, array $args): Response
    {
        $id = (int) $args['id'];
        $deleted = $this->repository->delete($id);

        if (!$deleted) {
            $response->getBody()->write(json_encode(['error' => 'Product not found']));

            return $response
                ->withHeader('Content-Type', 'application/json')
                ->withStatus(404);
        }

        $response->getBody()->write(json_encode(['message' => 'Product deleted']));

        return $response->withHeader('Content-Type', 'application/json');
    }

    /**
     * @param mixed $body
     * @return list<string>
     */
    private function validate(mixed $body): array
    {
        $errors = [];

        if (!is_array($body)) {
            return ['Request body must be a JSON object'];
        }

        if (!isset($body['name']) || !is_string($body['name']) || trim($body['name']) === '') {
            $errors[] = 'Name is required and must be a non-empty string';
        }

        if (!isset($body['price'])) {
            $errors[] = 'Price is required and must be a positive number';
        } elseif (!is_numeric($body['price'])) {
            $errors[] = 'Price must be a numeric value';
        } elseif ((float) $body['price'] <= 0) {
            $errors[] = 'Price must be greater than zero';
        }

        return $errors;
    }
}
