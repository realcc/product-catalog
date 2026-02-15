<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use App\GraphQL\Schema;
use App\ProductController;
use GraphQL\GraphQL;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Factory\AppFactory;

$app = AppFactory::create();

$app->addBodyParsingMiddleware();
$app->addRoutingMiddleware();
$app->addErrorMiddleware(true, true, true);

$controller = new ProductController();

$app->get('/products', [$controller, 'list']);
$app->post('/products', [$controller, 'create']);
$app->put('/products/{id}', [$controller, 'update']);
$app->delete('/products/{id}', [$controller, 'delete']);

$app->get('/health', function (Request $request, Response $response) {
    $response->getBody()->write(json_encode(['status' => 'ok']));

    return $response->withHeader('Content-Type', 'application/json');
});

$app->post('/graphql', function (Request $request, Response $response) {
    $body = $request->getParsedBody();
    $query = $body['query'] ?? '';

    $schema = Schema::build();
    $result = GraphQL::executeQuery($schema, $query);

    $response->getBody()->write(json_encode($result->toArray()));

    return $response->withHeader('Content-Type', 'application/json');
});

$app->run();
