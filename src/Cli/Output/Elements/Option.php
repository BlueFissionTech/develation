<?php

namespace BlueFission\Cli\Output\Elements;

use BlueFission\DataTypes;
use BlueFission\Flag;
use BlueFission\Num;
use BlueFission\Obj;
use BlueFission\Str;
use BlueFission\Behavioral\Configurable;
use BlueFission\Behavioral\IConfigurable;
use BlueFission\Cli\Output\Support\Ansi;
use BlueFission\Cli\Output\Support\BlockChars;
use BlueFission\DevElation as Dev;

/**
 * A numbered, render-first menu option.
 *
 * Option renders one choice. It does not own a menu collection, selection
 * policy, or terminal input loop.
 */
class Option extends Obj implements IConfigurable
{
    use Configurable;

    protected $_defaults = [
        'unicode' => null,
        'color' => null,
        'selected_color' => null,
        'spacing' => ' ',
    ];

    public function __construct(
        int $number,
        string $label,
        mixed $value = null,
        bool $selected = false,
        array $config = []
    ) {
        $this->initializeConfigurable($config);
        parent::__construct(
            data: [
                'number' => 1,
                'label' => '',
                'value' => null,
                'selected' => false,
            ],
            types: [
                'number' => DataTypes::INTEGER,
                'label' => DataTypes::STRING,
                'selected' => DataTypes::BOOLEAN,
            ]
        );

        $this->setNumber($number);
        $this->setLabel($label);
        $this->setValue($value);
        $this->setSelected($selected);
    }

    public function number(): int
    {
        return (int)$this->field('number');
    }

    public function setNumber(int $number): static
    {
        if ($number < 0) {
            throw new \InvalidArgumentException('Menu option number cannot be negative.');
        }

        $this->field('number', (int)Num::max(0, $number));

        return $this;
    }

    public function label(?string $label = null): string|self
    {
        if (func_num_args() > 0) {
            return $this->setLabel($label ?? '');
        }

        return (string)$this->field('label');
    }

    public function setLabel(string $label): static
    {
        $this->field('label', (string)Dev::apply('_in', $label));

        return $this;
    }

    public function value(mixed $value = null): mixed
    {
        if (func_num_args() > 0) {
            return $this->setValue($value);
        }

        return $this->field('value');
    }

    public function setValue(mixed $value): static
    {
        $this->field('value', $value);

        return $this;
    }

    public function selected(?bool $selected = null): bool|self
    {
        if (func_num_args() > 0) {
            return $this->setSelected($selected ?? false);
        }

        return $this->isSelected();
    }

    public function isSelected(): bool
    {
        return Flag::make($this->field('selected'))->toBool();
    }

    public function setSelected(bool $selected): static
    {
        $this->field('selected', Flag::make(Dev::apply('_in', $selected))->toBool());

        return $this;
    }

    public function toggle(): static
    {
        return $this->setSelected(!$this->isSelected());
    }

    public function render(): string
    {
        $unicode = $this->config('unicode');
        if ($unicode !== null) {
            $unicode = Flag::make($unicode)->toBool();
        }

        $indicator = BlockChars::menuIndicator($this->isSelected(), $unicode);
        $number = (string)$this->number() . '.';
        $label = (string)$this->field('label');
        $spacing = $label === '' ? '' : (string)$this->config('spacing');
        $output = Str::make($indicator)
            ->append($number)
            ->append($spacing)
            ->append($label)
            ->val();

        $color = $this->isSelected()
            ? ($this->config('selected_color') ?? $this->config('color'))
            : $this->config('color');

        if ($color !== null) {
            $output = Ansi::colorize($output, (string)$color);
        }

        return (string)Dev::apply('_out', $output);
    }
}
