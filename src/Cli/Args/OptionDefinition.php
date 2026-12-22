<?php

namespace BlueFission\Cli\Args;

use BlueFission\{Arr, Flag, Obj, Str, DataTypes};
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

        $data = Arr::make($this->data());

        $this->assign([
            'name' => Str::make($data['name'])->trim()->val(),
            'short' => $short ?? [],
            'default' => $data->hasKey('default') ? $data['default'] : null,
            'description' => $data->hasKey('description') ? (string)$data['description'] : '',
            'aliases' => $aliases ?? [],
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
        return Arr::is($value) ? $value : [];
    }

    public function type(): string
    {
        return (string)$this->field('type');
    }

    public function defaultValue()
    {
        return $this->field('default');
    }

    public function required(): bool
    {
        return (bool)$this->field('required');
    }

    public function repeatable(): bool
    {
        return (bool)$this->field('repeatable');
    }

    public function env(): string
    {
        return (string)$this->field('env');
    }

    public function description(): string
    {
        return (string)$this->field('description');
    }

    public function aliases(): array
    {
        $value = $this->field('aliases');
        return Arr::is($value) ? $value : [];
    }
}
