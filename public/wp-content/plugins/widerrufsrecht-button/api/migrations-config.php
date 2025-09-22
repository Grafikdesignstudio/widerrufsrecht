<?php

declare(strict_types=1);

use Doctrine\Migrations\Configuration\Configuration;

$config = new Configuration();

$config->addMigrationsDirectory( 'Database\\Migrations', __DIR__ . '/database/migrations' );
$config->setAllOrNothing( false );
$config->setCheckDatabasePlatform( false );

return $config;
