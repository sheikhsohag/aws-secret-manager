<?php

namespace App\Services;

use Aws\SecretsManager\SecretsManagerClient;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

class SecretsManager
{
    /** Where the DB config came from: 'aws', 'cache', 'env' (disabled) or 'error'. */
    public string $source = 'env';

    public ?string $error = null;

    public ?string $fetchedAt = null;

    /** @var array<string, mixed> */
    public array $values = [];

    public function __construct(private array $config) {}

    public function cacheKey(): string
    {
        return 'aws_secret:'.md5((string) $this->config['secret_id']);
    }

    /**
     * Load the secret and write the mapped values into Laravel config.
     * On failure the .env values stay in place.
     */
    public function apply(): void
    {
        if (! $this->config['enabled'] || empty($this->config['secret_id'])) {
            return;
        }

        try {
            // File store on purpose: the default cache store may be the DB we are configuring.
            $cache = Cache::store('file');
            $cached = $this->config['cache_ttl'] > 0 ? $cache->get($this->cacheKey()) : null;

            if ($cached) {
                $this->source = 'cache';
            } else {
                $cached = ['values' => $this->fetch(), 'fetched_at' => now()->toDateTimeString()];
                $this->source = 'aws';

                if ($this->config['cache_ttl'] > 0) {
                    $cache->put($this->cacheKey(), $cached, $this->config['cache_ttl']);
                }
            }

            $this->values = $cached['values'];
            $this->fetchedAt = $cached['fetched_at'];

            foreach ($this->config['map'] as $secretKey => $configKey) {
                if (array_key_exists($secretKey, $this->values)) {
                    config([$configKey => $this->values[$secretKey]]);
                }
            }
        } catch (Throwable $e) {
            $this->source = 'error';
            $this->error = $e->getMessage();
            Log::error('AWS Secrets Manager lookup failed', ['secret_id' => $this->config['secret_id'], 'error' => $e->getMessage()]);
        }
    }

    /** @return array<string, mixed> */
    private function fetch(): array
    {
        $client = new SecretsManagerClient([
            'version' => 'latest',
            'region' => $this->config['region'],
        ]);

        $result = $client->getSecretValue(['SecretId' => $this->config['secret_id']]);
        $decoded = json_decode((string) $result['SecretString'], true);

        if (! is_array($decoded)) {
            throw new \RuntimeException('Secret is not a JSON key/value object.');
        }

        return $decoded;
    }

    public function forget(): void
    {
        Cache::store('file')->forget($this->cacheKey());
    }
}
