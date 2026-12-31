<?php

namespace App\Services;

use App\Providers\DbSecretServiceProvider;
use Illuminate\Support\Facades\Cache;

/**
 * Read-only view of how DbSecretServiceProvider configured the DB, for the status page.
 */
class SecretsManager
{
    /** Where the DB config came from: 'aws', 'cache' or 'env' (DB_SECRET_ID not set). */
    public string $source;

    public function __construct()
    {
        $this->source = config('secrets_manager.source', 'env');
    }

    public function forget(): void
    {
        $secretId = config('secrets_manager.db_secret_id');

        if ($secretId) {
            Cache::store('file')->forget(DbSecretServiceProvider::cacheKey($secretId));
        }
    }
}
