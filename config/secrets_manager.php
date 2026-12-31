<?php

return [

    'region' => env('AWS_DEFAULT_REGION', 'ap-southeast-1'),

    // Secret name or ARN holding the MySQL credentials. Empty = use the DB_* values from .env.
    'db_secret_id' => env('DB_SECRET_ID'),

];
