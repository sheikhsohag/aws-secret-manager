<?php

return [

    // Turn the AWS lookup on/off. When off, plain .env DB_* values are used.
    'enabled' => env('AWS_SECRETS_ENABLED', false),

    // Secret name or ARN in AWS Secrets Manager.
    'secret_id' => env('AWS_SECRET_ID'),

    'region' => env('AWS_SECRETS_REGION', env('AWS_DEFAULT_REGION', 'ap-southeast-2')),

    // Seconds to keep the secret in the file cache (0 = fetch on every request).
    'cache_ttl' => (int) env('AWS_SECRETS_CACHE_TTL', 300),

    // Secret JSON key => Laravel config key. Defaults follow the RDS secret format.
    'map' => [
        'host' => 'database.connections.mysql.host',
        'port' => 'database.connections.mysql.port',
        'dbname' => 'database.connections.mysql.database',
        'username' => 'database.connections.mysql.username',
        'password' => 'database.connections.mysql.password',
    ],

];
