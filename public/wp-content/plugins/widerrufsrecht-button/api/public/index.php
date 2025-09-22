<?php

declare(strict_types=1);

use DI\Container;
use Slim\Factory\AppFactory;
use Widerrufsrecht\Api\Support\Env;

require_once __DIR__ . '/../vendor/autoload.php';

// Load environment variables
Env::load( __DIR__ . '/../' );

// Create DI container
$container = new Container();

// Set container to create App with on AppFactory
AppFactory::setContainer( $container );
$app = AppFactory::create();

// Load dependencies
$dependencies = require __DIR__ . '/../config/dependencies.php';
$dependencies( $container );

// Load middleware
$middleware = require __DIR__ . '/../config/middleware.php';
$middleware( $app );

// Load routes
$routes = require __DIR__ . '/../routes/api.php';
$routes( $app );

// Add error handling middleware
$errorMiddleware = $app->addErrorMiddleware(
	Env::getBool( 'APP_DEBUG', false ),
	true,
	true
);

$errorHandler = $errorMiddleware->getDefaultErrorHandler();
$errorHandler->forceContentType( 'application/json' );

$app->run();
