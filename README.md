# Product Catalog API

A REST and GraphQL API for managing products, built with PHP (Slim 4), MySQL, and Docker.

## Screenshots

### Desktop

![Homepage](docs/screenshots/web.png)

### Mobile

![Homepage](docs/screenshots/mobile.png)

## Prerequisites

- Docker and Docker Compose

## Quick Start

```bash
docker-compose up -d --build
docker-compose exec php composer install
```

Open `http://localhost:8080` for the web UI, or use the API endpoints below.

## API Endpoints

### Health Check

```bash
curl http://localhost:8080/health
```

### List Products (REST)

```bash
curl http://localhost:8080/products
```

### Create Product (REST)

```bash
curl -X POST http://localhost:8080/products \
  -H "Content-Type: application/json" \
  -d '{"name":"Widget","price":19.99}'
```

### Update Product (REST)

```bash
curl -X PUT http://localhost:8080/products/1 \
  -H "Content-Type: application/json" \
  -d '{"name":"Updated Widget","price":24.99}'
```

### Delete Product (REST)

```bash
curl -X DELETE http://localhost:8080/products/1
```

### Validation Error Example

```bash
curl -X POST http://localhost:8080/products \
  -H "Content-Type: application/json" \
  -d '{"name":"","price":-1}'
```

### Query Products (GraphQL)

```bash
curl -X POST http://localhost:8080/graphql \
  -H "Content-Type: application/json" \
  -d '{"query":"{ products { id name price created_at } }"}'
```

### Create Product (GraphQL)

```bash
curl -X POST http://localhost:8080/graphql \
  -H "Content-Type: application/json" \
  -d '{"query":"mutation { createProduct(name: \"Widget\", price: 19.99) { id name price } }"}'
```

### Update Product (GraphQL)

```bash
curl -X POST http://localhost:8080/graphql \
  -H "Content-Type: application/json" \
  -d '{"query":"mutation { updateProduct(id: 1, name: \"New Name\", price: 29.99) { id name price } }"}'
```

### Delete Product (GraphQL)

```bash
curl -X POST http://localhost:8080/graphql \
  -H "Content-Type: application/json" \
  -d '{"query":"mutation { deleteProduct(id: 1) }"}'
```

## Products UI

The web interface at `http://localhost:8080` provides a single-page dashboard for managing products. You can add, edit, and delete products directly from the browser. The UI communicates with the REST API and displays validation errors inline.

## Development

### Run Tests

```bash
docker-compose exec php composer test
```

### Lint (PSR-12)

```bash
docker-compose exec php composer lint        # Check only
docker-compose exec php composer lint:fix    # Auto-fix
```

### Static Analysis (PHPStan)

```bash
docker-compose exec php composer analyse
```

### Run All Checks

```bash
docker-compose exec php composer check
```

## Project Structure

```
├── docker/                  # Docker configuration
│   ├── nginx/default.conf   # Nginx virtual host
│   └── php/Dockerfile       # PHP 8.4-FPM image
├── database/
│   └── init.sql             # Schema + seed data
├── public/
│   ├── index.html           # Products web UI (SPA)
│   └── index.php            # Application entry point
├── src/
│   ├── Database.php         # PDO connection manager
│   ├── ProductRepository.php# Data access layer
│   ├── ProductController.php# REST request handlers
│   └── GraphQL/
│       └── Schema.php       # GraphQL type definitions
├── tests/
│   └── ProductApiTest.php   # Unit tests
├── composer.json
├── docker-compose.yml
├── phpunit.xml
├── phpstan.neon
└── .php-cs-fixer.dist.php
```

## Tech Stack

- **PHP 8.4** with Slim 4 framework
- **MySQL 8.0** with PDO prepared statements
- **Nginx** reverse proxy
- **webonyx/graphql-php** for GraphQL
- **PHPUnit 11** for testing
- **PHP-CS-Fixer** (PSR-12) for code style
- **PHPStan** (level 6) for static analysis
