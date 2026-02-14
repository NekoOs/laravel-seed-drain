<?php

namespace NekoOs\LaravelSeedDrain\Laravel;

use Illuminate\Database\DatabaseManager;
use Illuminate\Database\Schema\Blueprint;
use NekoOs\LaravelSeedDrain\Core\Contracts\QueueStoreInterface;

class DatabaseQueueStore implements QueueStoreInterface
{
    public function __construct(
        private readonly DatabaseManager $database,
        private readonly ?string $connection,
        private readonly string $table,
        private readonly string $queueKey,
    ) {}

    public function getAll(): array
    {
        $this->ensureTableExists();

        $payload = $this->table()
            ->where('queue_key', $this->queueKey)
            ->value('payload');

        if (! is_string($payload) || $payload === '') {
            return [];
        }

        $decoded = json_decode($payload, true);

        return is_array($decoded) ? $decoded : [];
    }

    public function putAll(array $queues): void
    {
        $this->ensureTableExists();

        $payload = json_encode($queues, JSON_UNESCAPED_SLASHES);

        $this->table()->updateOrInsert(
            ['queue_key' => $this->queueKey],
            [
                'payload' => $payload ?: '{}',
                'updated_at' => now(),
                'created_at' => now(),
            ],
        );
    }

    private function table()
    {
        return $this->database
            ->connection($this->connection)
            ->table($this->table);
    }

    private function ensureTableExists(): void
    {
        $schema = $this->database
            ->connection($this->connection)
            ->getSchemaBuilder();

        if ($schema->hasTable($this->table)) {
            return;
        }

        $schema->create($this->table, function (Blueprint $table): void {
            $table->id();
            $table->string('queue_key', 191)->unique();
            $table->longText('payload');
            $table->timestamps();
        });
    }
}
