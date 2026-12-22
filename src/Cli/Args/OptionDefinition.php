<?php

namespace BlueFission\Cli\Args;

use BlueFission\{Arr, Obj, Str, DataTypes};
use BlueFission\Behavioral\{IConfigurable, Configurable};
use BlueFission\DevElation as Dev;

class OptionDefinition extends Obj implements IConfigurable
{
    use Configurable;

    protected $_defaults = [
        'type' => 'string',
        'required' => false,
        'repeatable' => false,
        'env' => '',
    ];

    public function __construct(string $name, array $config = [])
    {
        parent::__construct(
            data: [
                'name' => '',
                'short' => [],
                'default' => null,
                'description' => '',
                'aliases' => [],
            ],
            types: [
                'name' => DataTypes::STRING,
                'short' => DataTypes::ARRAY,
                'description' => DataTypes::STRING,
                'aliases' => DataTypes::ARRAY,
            ]
        );

        $name = Dev::apply('_in', $name);
        $config = Dev::apply('_in', $config);
        $this->initializeConfigurable($config);

        $short = $config['short'] ?? [];
        $short = is_string($short) ? ($short === '' ? [] : [$short]) : (array)$short;
        $aliases = $config['aliases'] ?? [];
        $aliases = is_string($aliases) ? ($aliases === '' ? [] : [$aliases]) : (array)$aliases;

        $this->assign([
            'name' => Str::make($name)->trim()->val(),
            'short' => array_values($short),
            'default' => $config['default'] ?? null,
            'description' => (string)($config['description'] ?? ''),
            'aliases' => array_values($aliases),
        ]);

        Dev::do('_after', [$this]);
    }

    public function name(): string
    {
        return (string)$this->field('name');
    }

    public function short(): array
    {
        $value = $this->field('short');
        return is_array($value) ? $value : [];
    }

    public function type(): string
    {
        return (string)$this->config('type');
    }

    public function defaultValue()
    {
        return $this->field('default');
    }

    public function required(): bool
    {
        return (bool)$this->config('required');
    }

    public function repeatable(): bool
    {
        return (bool)$this->config('repeatable');
    }

    public function env(): string
    {
        return (string)$this->config('env');
    }

    public function description(): string
    {
        return (string)$this->field('description');
    }

    public function aliases(): array
    {
        $value = $this->field('aliases');
        return is_array($value) ? $value : [];
    }
}
