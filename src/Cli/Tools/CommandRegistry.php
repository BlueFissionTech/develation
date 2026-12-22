<?php

namespace BlueFission\Cli\Tools;

/**
 * Stores commands made available by a consuming application.
 *
 * The registry intentionally starts empty. Frameworks and applications own
 * their command vocabulary and may attach arbitrary metadata to each entry.
 */
class CommandRegistry
{
    /**
     * @var array<string, array<string, mixed>>
     */
    protected array $commands = [];

    /**
     * Register or replace a command definition.
     *
     * @param array<string, mixed> $metadata
     */
    public function register(string $command, array $metadata = []): static
    {
        $command = $this->normalize($command);

        if ($command === '') {
            throw new \InvalidArgumentException('A command name cannot be empty.');
        }

        $this->commands[$command] = $metadata;

        return $this;
    }

    public function has(string $command): bool
    {
        return array_key_exists($this->normalize($command), $this->commands);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function get(string $command): ?array
    {
        return $this->commands[$this->normalize($command)] ?? null;
    }

    public function unregister(string $command): bool
    {
        $command = $this->normalize($command);

        if (!array_key_exists($command, $this->commands)) {
            return false;
        }

        unset($this->commands[$command]);

        return true;
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public function all(): array
    {
        return $this->commands;
    }

    public function clear(): static
    {
        $this->commands = [];

        return $this;
    }

    protected function normalize(string $command): string
    {
        return trim(preg_replace('/\s+/', ' ', $command) ?? '');
    }
}
