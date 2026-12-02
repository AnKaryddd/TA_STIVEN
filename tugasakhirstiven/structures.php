<?php
declare(strict_types=1);

class UndoStack
{
    private array $items = [];
    private int $maxCapacity;

    public function __construct(array $initial = [], int $maxCapacity = 20)
    {
        $this->maxCapacity = max(1, $maxCapacity);
        foreach ($initial as $item) {
            if (is_array($item)) {
                $this->push($item);
            }
        }
    }

    public function isEmpty(): bool
    {
        return count($this->items) === 0;
    }

    public function isFull(): bool
    {
        return count($this->items) >= $this->maxCapacity;
    }

    public function size(): int
    {
        return count($this->items);
    }

    public function push(array $item): bool
    {
        if ($this->isFull()) {
            array_shift($this->items);
        }
        $this->items[] = $item;
        return true;
    }

    public function pop(): ?array
    {
        if ($this->isEmpty()) {
            return null;
        }
        $popped = array_pop($this->items);
        return is_array($popped) ? $popped : null;
    }

    public function getAll(): array
    {
        return $this->items;
    }
}

class ReviewQueue
{
    private array $queue = [];

    public function __construct(array $logs = [])
    {
        foreach ($logs as $row) {
            $target = trim((string)($row['target_review'] ?? ''));
            if ($target !== '') {
                $this->enqueue([
                    'id'            => (string)($row['id'] ?? ''),
                    'tanggal'       => (string)($row['tanggal'] ?? ''),
                    'mata_kuliah'   => (string)($row['mata_kuliah'] ?? ''),
                    'target_review' => $target,
                ]);
            }
        }
    }

    public function isEmpty(): bool
    {
        return count($this->queue) === 0;
    }

    public function enqueue(array $item): void
    {
        $this->queue[] = $item;
    }

    public function dequeue(): ?array
    {
        if ($this->isEmpty()) {
            return null;
        }
        $item = array_shift($this->queue);
        return is_array($item) ? $item : null;
    }

    public function getAll(): array
    {
        return $this->queue;
    }
}