<?php

namespace BlueFission\\Prototypes;

/**
 * Macro is a declarative composition of semantic terms, parameters, and
 * operations. It describes an interaction without interpreting or executing it.
 */
final class Macro implements \\JsonSerializable
{
    private array $terms = [];

    public function __construct(
        private string $name,
        private array $parameters = [],
        private array $slots = [],
        private array $operations = [],
        private array $requirements = [],
        private mixed $expression = null,
        private array $provenance = [],
        private array $expansion = [],
        array $terms = []
    ) {
        if (trim($name) === '') {
            throw new \\InvalidArgumentException('A macro requires a non-empty name.');
        }

        foreach (['subject', 'predicate', 'relator', 'object', 'indirect_object', 'modality'] as $term) {
            if (array_key_exists($term, $terms)) {
                $this->terms[$term] = $terms[$term];
            }
        }
    }

    /**
     * Create a declarative CRUD macro. The resource is the subject and the
     * action is the predicate; payload values remain separately addressable.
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

        $macro = new static(
            'crud.' . $action,
            $parameters,
            [],
            [['action' => $action, 'resource' => $resource]]
        );

        $macro->subject($resource)->predicate($action);
        if (array_key_exists('contents', $parameters)) {
            $macro->object($parameters['contents']);
        } elseif (array_key_exists('data', $parameters)) {
            $macro->object($parameters['data']);
        }

        return $macro;
    }

    public function name(?string $name = null): string|static
    {
        if ($name === null) return $this->name;
        if (trim($name) === '') throw new \\InvalidArgumentException('A macro requires a non-empty name.');
        $this->name = trim($name);
        return $this;
    }

    /** Declared/default values; run-specific overrides are supplied to Operation::execute(). */
    public function parameters(?array $parameters = null): array|static
    {
        if ($parameters === null) return $this->parameters;
        $this->parameters = $parameters;
        return $this;
    }

    /** Semantic argument vocabulary alias for the macro's declared parameters. */
    public function arguments(?array $arguments = null): array|static
    {
        return $arguments === null ? $this->parameters : $this->parameters($arguments);
    }

    public function subject(mixed ...$value): mixed { return $this->term('subject', ...$value); }
    public function predicate(mixed ...$value): mixed { return $this->term('predicate', ...$value); }
    public function relator(mixed ...$value): mixed { return $this->term('relator', ...$value); }
    public function object(mixed ...$value): mixed { return $this->term('object', ...$value); }
    public function indirectObject(mixed ...$value): mixed { return $this->term('indirect_object', ...$value); }
    public function modality(mixed ...$value): mixed { return $this->term('modality', ...$value); }

    public function term(string $name, mixed ...$value): mixed
    {
        if (!in_array($name, ['subject', 'predicate', 'relator', 'object', 'indirect_object', 'modality'], true)) {
            throw new \\InvalidArgumentException("Unsupported macro semantic term: {$name}");
        }
        if ($value === []) return $this->terms[$name] ?? null;
        $this->terms[$name] = $value[0];
        return $this;
    }

    public function terms(?array $terms = null): array|static
    {
        if ($terms === null) return $this->terms;
        foreach ($terms as $name => $value) {
            $this->term((string) $name, $value);
        }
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
            'terms' => $this->terms,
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
