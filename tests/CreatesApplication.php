<?php

namespace Tests;

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Application;

trait CreatesApplication
{
    /**
     * Creates the application.
     *
     * @return Application
     */
    public function createApplication()
    {
        $app = require __DIR__.'/../bootstrap/app.php';

        $app->make(Kernel::class)->bootstrap();

        if (getenv('AMP_ORB') === '1') {
            config([
                'database.default' => 'mysql',
                'database.connections.mysql.url' => null,
                'database.connections.mysql.unix_socket' => '/run/mysqld/mysqld.sock',
                'database.connections.mysql.database' => 'sksusearch_test',
                'database.connections.mysql.username' => 'user',
            ]);
        }

        return $app;
    }
}
