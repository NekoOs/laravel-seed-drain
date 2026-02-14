<?php

namespace NekoOs\LaravelSeedDrain\Laravel;

use Illuminate\Contracts\Cache\Factory as CacheFactory;
use Illuminate\Contracts\Cache\Repository;
use NekoOs\LaravelSeedDrain\Core\Contracts\QueueStoreInterface;
use Psr\SimpleCache\InvalidArgumentException;

class CacheQueueStore implements QueueStoreInterface
{
    public function __construct(
        private readonly CacheFactory $cacheFactory,
        private readonly ?string $store,
        private readonly string $cacheKey,
    ) {}

    /**
     * @throws InvalidArgumentException
     */
    public function getAll(): array
    {
        $value = $this->cache()->get($this->cacheKey, []);

        return is_array($value) ? $value : [];
    }

    public function putAll(array $queues): void
    {
        $this->cache()->forever($this->cacheKey, $queues);
    }

    private function cache(): Repository
    {
        if ($this->store === null || $this->store === '') {
            return $this->cacheFactory->store();
        }

        return $this->cacheFactory->store($this->store);
    }
}
