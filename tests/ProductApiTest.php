<?php

declare(strict_types=1);

namespace Tests;

use App\Database;
use App\GraphQL\Schema;
use App\ProductController;
use App\ProductRepository;
use GraphQL\GraphQL;
use PDO;
use PHPUnit\Framework\TestCase;
use Slim\Factory\AppFactory;
use Slim\Psr7\Factory\ServerRequestFactory;

class ProductApiTest extends TestCase
{
    private ProductRepository $repository;

    protected function setUp(): void
    {
        $pdo = new PDO('sqlite::memory:');
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        $pdo->exec('
            CREATE TABLE products (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                name TEXT NOT NULL,
                price DECIMAL(10,2) NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            )
        ');

        Database::setConnection($pdo);
        $this->repository = new ProductRepository();
    }

    public function testGetAllReturnsEmptyArray(): void
    {
        $products = $this->repository->getAll();

        $this->assertSame([], $products);
    }

    public function testCreateReturnsProduct(): void
    {
        $product = $this->repository->create('Test Widget', 19.99);

        $this->assertSame(1, $product['id']);
        $this->assertSame('Test Widget', $product['name']);
        $this->assertArrayHasKey('price', $product);
        $this->assertArrayHasKey('created_at', $product);
    }

    public function testGetAllReturnsCreatedProducts(): void
    {
        $this->repository->create('Widget A', 10.00);
        $this->repository->create('Widget B', 20.00);

        $products = $this->repository->getAll();

        $this->assertCount(2, $products);
        $this->assertSame('Widget A', $products[0]['name']);
        $this->assertSame('Widget B', $products[1]['name']);
    }

    public function testCreateValidationRejectsEmptyName(): void
    {
        $app = $this->createApp();

        $request = (new ServerRequestFactory())->createServerRequest('POST', '/products');
        $request = $request->withHeader('Content-Type', 'application/json')
            ->withParsedBody(['name' => '', 'price' => 10.00]);

        $response = $app->handle($request);

        $this->assertSame(400, $response->getStatusCode());
        $body = json_decode((string) $response->getBody(), true);
        $this->assertArrayHasKey('errors', $body);
    }

    public function testCreateValidationRejectsNegativePrice(): void
    {
        $app = $this->createApp();

        $request = (new ServerRequestFactory())->createServerRequest('POST', '/products');
        $request = $request->withHeader('Content-Type', 'application/json')
            ->withParsedBody(['name' => 'Widget', 'price' => -5.00]);

        $response = $app->handle($request);

        $this->assertSame(400, $response->getStatusCode());
        $body = json_decode((string) $response->getBody(), true);
        $this->assertArrayHasKey('errors', $body);
    }

    public function testCreateValidationRejectsNonNumericPrice(): void
    {
        $app = $this->createApp();

        $request = (new ServerRequestFactory())->createServerRequest('POST', '/products');
        $request = $request->withHeader('Content-Type', 'application/json')
            ->withParsedBody(['name' => 'Widget', 'price' => 'abc']);

        $response = $app->handle($request);

        $this->assertSame(400, $response->getStatusCode());
        $body = json_decode((string) $response->getBody(), true);
        $this->assertArrayHasKey('errors', $body);
    }

    public function testCreateValidationRejectsMissingFields(): void
    {
        $app = $this->createApp();

        $request = (new ServerRequestFactory())->createServerRequest('POST', '/products');
        $request = $request->withHeader('Content-Type', 'application/json')
            ->withParsedBody([]);

        $response = $app->handle($request);

        $this->assertSame(400, $response->getStatusCode());
        $body = json_decode((string) $response->getBody(), true);
        $this->assertArrayHasKey('errors', $body);
        $this->assertCount(2, $body['errors']);
    }

    public function testCreateValidDataReturns201(): void
    {
        $app = $this->createApp();

        $request = (new ServerRequestFactory())->createServerRequest('POST', '/products');
        $request = $request->withHeader('Content-Type', 'application/json')
            ->withParsedBody(['name' => 'New Widget', 'price' => 25.50]);

        $response = $app->handle($request);

        $this->assertSame(201, $response->getStatusCode());
        $body = json_decode((string) $response->getBody(), true);
        $this->assertArrayHasKey('data', $body);
        $this->assertSame('New Widget', $body['data']['name']);
    }

    public function testGraphQLReturnsProducts(): void
    {
        $this->repository->create('GraphQL Widget', 15.00);

        $schema = Schema::build();
        $result = GraphQL::executeQuery($schema, '{ products { id name price created_at } }');
        $data = $result->toArray();

        $this->assertArrayHasKey('data', $data);
        $this->assertCount(1, $data['data']['products']);
        $this->assertSame('GraphQL Widget', $data['data']['products'][0]['name']);
    }

    public function testGetByIdReturnsNullForMissing(): void
    {
        $result = $this->repository->getById(999);

        $this->assertNull($result);
    }

    public function testGetByIdReturnsExistingProduct(): void
    {
        $created = $this->repository->create('Findable Widget', 12.00);
        $result = $this->repository->getById($created['id']);

        $this->assertNotNull($result);
        $this->assertSame('Findable Widget', $result['name']);
    }

    public function testUpdateReturnsUpdatedProduct(): void
    {
        $created = $this->repository->create('Old Name', 10.00);
        $updated = $this->repository->update($created['id'], 'New Name', 20.00);

        $this->assertNotNull($updated);
        $this->assertSame('New Name', $updated['name']);
    }

    public function testUpdateReturnsNullForMissingProduct(): void
    {
        $result = $this->repository->update(999, 'Ghost', 10.00);

        $this->assertNull($result);
    }

    public function testDeleteReturnsTrueForExistingProduct(): void
    {
        $created = $this->repository->create('Deletable Widget', 5.00);
        $result = $this->repository->delete($created['id']);

        $this->assertTrue($result);
        $this->assertNull($this->repository->getById($created['id']));
    }

    public function testDeleteReturnsFalseForMissingProduct(): void
    {
        $result = $this->repository->delete(999);

        $this->assertFalse($result);
    }

    public function testUpdateValidDataReturns200(): void
    {
        $this->repository->create('Original Widget', 10.00);
        $app = $this->createApp();

        $request = (new ServerRequestFactory())->createServerRequest('PUT', '/products/1');
        $request = $request->withHeader('Content-Type', 'application/json')
            ->withParsedBody(['name' => 'Updated Widget', 'price' => 15.00]);

        $response = $app->handle($request);

        $this->assertSame(200, $response->getStatusCode());
        $body = json_decode((string) $response->getBody(), true);
        $this->assertSame('Updated Widget', $body['data']['name']);
    }

    public function testUpdateNonExistentReturns404(): void
    {
        $app = $this->createApp();

        $request = (new ServerRequestFactory())->createServerRequest('PUT', '/products/999');
        $request = $request->withHeader('Content-Type', 'application/json')
            ->withParsedBody(['name' => 'Ghost Widget', 'price' => 10.00]);

        $response = $app->handle($request);

        $this->assertSame(404, $response->getStatusCode());
    }

    public function testUpdateValidationRejectsEmptyName(): void
    {
        $this->repository->create('Widget', 10.00);
        $app = $this->createApp();

        $request = (new ServerRequestFactory())->createServerRequest('PUT', '/products/1');
        $request = $request->withHeader('Content-Type', 'application/json')
            ->withParsedBody(['name' => '', 'price' => 10.00]);

        $response = $app->handle($request);

        $this->assertSame(400, $response->getStatusCode());
        $body = json_decode((string) $response->getBody(), true);
        $this->assertArrayHasKey('errors', $body);
    }

    public function testDeleteExistingReturns200(): void
    {
        $this->repository->create('Doomed Widget', 10.00);
        $app = $this->createApp();

        $request = (new ServerRequestFactory())->createServerRequest('DELETE', '/products/1');

        $response = $app->handle($request);

        $this->assertSame(200, $response->getStatusCode());
        $body = json_decode((string) $response->getBody(), true);
        $this->assertSame('Product deleted', $body['message']);
    }

    public function testDeleteNonExistentReturns404(): void
    {
        $app = $this->createApp();

        $request = (new ServerRequestFactory())->createServerRequest('DELETE', '/products/999');

        $response = $app->handle($request);

        $this->assertSame(404, $response->getStatusCode());
    }

    private function createApp(): \Slim\App
    {
        $app = AppFactory::create();
        $app->addRoutingMiddleware();
        $app->addErrorMiddleware(false, false, false);

        $controller = new ProductController();
        $app->get('/products', [$controller, 'list']);
        $app->post('/products', [$controller, 'create']);
        $app->put('/products/{id}', [$controller, 'update']);
        $app->delete('/products/{id}', [$controller, 'delete']);

        return $app;
    }
}
