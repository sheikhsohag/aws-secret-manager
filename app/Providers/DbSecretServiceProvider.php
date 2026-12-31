<?php

namespace App\Providers;

use Aws\SecretsManager\SecretsManagerClient;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\ServiceProvider;
use RuntimeException;

class DbSecretServiceProvider extends ServiceProvider
{
    private const CACHE_TTL = 300;

    public static function cacheKey(string $secretId): string
    {
        return 'db_secret:'.sha1($secretId);
    }

    /**
     * Override the mysql connection with the credentials stored in AWS Secrets Manager.
     */
    public function boot(): void
    {
        $secretId = config('secrets_manager.db_secret_id');

        if (empty($secretId)) {
            return;
        }

        // File store on purpose: the database store would need the connection we are configuring.
        $cache = Cache::store('file');
        $encrypted = $cache->get(static::cacheKey($secretId));

        if ($encrypted !== null) {
            $secretString = Crypt::decryptString($encrypted);
            config(['secrets_manager.source' => 'cache']);
        } else {
            // No credentials passed: the SDK's default chain picks up the EC2 instance role.
            $client = new SecretsManagerClient([
                'version' => 'latest',
                'region' => config('secrets_manager.region'),
            ]);

            $secretString = (string) $client->getSecretValue(['SecretId' => $secretId])['SecretString'];
            $cache->put(static::cacheKey($secretId), Crypt::encryptString($secretString), self::CACHE_TTL);
            config(['secrets_manager.source' => 'aws']);
        }

        $secret = json_decode($secretString, true);

        if (! is_array($secret)) {
            throw new RuntimeException('The DB secret is not a JSON object.');
        }

        config([
            'database.connections.mysql.host' => $secret['host'] ?? null,
            'database.connections.mysql.port' => $secret['port'] ?? 3306,
            'database.connections.mysql.database' => $secret['dbname'] ?? config('database.connections.mysql.database'),
            'database.connections.mysql.username' => $secret['username'] ?? null,
            'database.connections.mysql.password' => $secret['password'] ?? null,
        ]);
    }
}
