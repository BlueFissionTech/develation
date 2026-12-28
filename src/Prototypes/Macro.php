<?php

namespace BlueFission\Prototypes;

/**
 * Macro is a named, programmatic composition of statements or operations.
 *
 * It records parameters/slots, contextual requirements, the originating
 * expression, and optional provenance. It does not parse, expand, interpret,
 * schedule, or execute the composition. Parser-specific MacroElement remains
 * a separate concern.
 */
final class Macro implements \JsonSerializable
{
    public function __construct(
        private string $name,
        private array $parameters = [],
        private array $slots = [],
        private array $operations = [],
        private array $requirements = [],
        private mixed $expression = null,
        private array $provenance = [],
        private array $expansion = []
    ) {
        if (trim($name) === '') {
            throw new \InvalidArgumentException('A macro requires a non-empty name.');
        }
    }

    /**
     * Create a declarative CRUD macro for one resource operation.
     *
     * The macro describes intent only. It does not perform storage access,
     * infer postconditions, or verify the result.
     */
    public static function crud(string $action, string $resource, array $parameters = []): static
    {
        $action = strtolower(trim($action));
        if (!in_array($action, ['create', 'read', 'update', 'delete'], true)) {
            throw new \\InvalidArgumentException('CRUD action must be create, read, update, or delete.');
        }
        if (trim($resource) === '') {
            throw new \\InvalidArgumentException('A CRUD macro requires a resource identifier.');
        }

        return new static(
            'crud.' . $action,
            $parameters,
            [],
            [[
                'action' => $action,
                'resource' => $resource,
            ]]
        );
    }

    public function name(?string $name = null): string|static
    {
        if ($name === null) return $this->name;
        if (trim($name) === '') throw new \InvalidArgumentException('A macro requires a non-empty name.');
        $this->name = trim($name);
        return $this;
    }

    public function parameters(?array $parameters = null): array|static
    {
        if ($parameters === null) return $this->parameters;
        $this->parameters = $parameters;
        return $this;
    }

    public function slots(?array $slots = null): array|static
    {
        if ($slots === null) return $this->slots;
        $this->slots = $slots;
        return $this;
    }

    public function operations(?array $operations = null): array|static
    {
        if ($operations === null) return $this->operations;
        $this->operations = $operations;
        return $this;
    }

    public function addOperation(mixed $operation): static
    {
        $this->operations[] = $operation;
        return $this;
    }

    public function requirements(?array $requirements = null): array|static
    {
        if ($requirements === null) return $this->requirements;
        $this->requirements = $requirements;
        return $this;
    }

    public function addRequirement(mixed $requirement): static
    {
        $this->requirements[] = $requirement;
        return $this;
    }

    public function expression(mixed $expression = null): mixed
    {
        if (func_num_args() === 0) return $this->expression;
        $this->expression = $expression;
        return $this;
    }

    public function provenance(?array $provenance = null): array|static
    {
        if ($provenance === null) return $this->provenance;
        $this->provenance = $provenance;
        return $this;
    }

    public function expansion(?array $expansion = null): array|static
    {
        if ($expansion === null) return $this->expansion;
        $this->expansion = $expansion;
        return $this;
    }

    public function toArray(): array
    {
        return [
            'name' => $this->name,
            'parameters' => $this->parameters,
            'slots' => $this->slots,
            'operations' => $this->operations,
            'requirements' => $this->requirements,
            'expression' => $this->expression,
            'provenance' => $this->provenance,
            'expansion' => $this->expansion,
        ];
    }

    public function jsonSerialize(): array { return $this->toArray(); }
    public function snapshot(): array { return $this->toArray(); }
}
