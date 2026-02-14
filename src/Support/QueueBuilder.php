<?php

namespace NekoOs\LaravelSeedDrain\Support;

use NekoOs\LaravelSeedDrain\Core\QueueManager;

readonly class QueueBuilder
{
    public function __construct(
        private QueueManager $manager,
        private string $queue,
    ) {}

    public function add(string ...$seeders): self
    {
        $this->manager->add($this->queue, ...$seeders);

        return $this;
    }

    /**
     * @return array<int, string>
     */
    public function all(): array
    {
        return $this->manager->all($this->queue);
    }

    public function clear(): self
    {
        $this->manager->clear($this->queue);

        return $this;
    }
}
