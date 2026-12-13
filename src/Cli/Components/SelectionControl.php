<?php

namespace BlueFission\\Cli\\Components;

use BlueFission\\DataTypes;
use BlueFission\\Flag;
use BlueFission\\Obj;
use BlueFission\\Str;
use BlueFission\\Behavioral\\Configurable;
use BlueFission\\Behavioral\\IConfigurable;
use BlueFission\\Cli\\Util\\Support\\Ansi;
use BlueFission\\Cli\\Util\\Support\\BlockChars;
use BlueFission\\DevElation as Dev;

/**
 * Shared state and rendering behavior for individual selection controls.
 *
 * A SelectionControl represents one option. It does not coordinate groups,
 * read terminal input, or manage keyboard interaction.
 */
abstract class SelectionControl extends Obj implements IConfigurable
{
    use Configurable {
        Configurable::__construct as private __configConstruct;
    }

    protected $_config = [
        'unicode' => null,
        'color' => null,
        'selected_color' => null,
        'spacing' => ' ',
    ];

    protected $_data = [
        'label' => '',
        'selected' => false,
    ];

    protected $_types = [
        'label' => DataTypes::STRING,
        'selected' => DataTypes::BOOLEAN,
    ];

    public function __construct(string $label = '', bool $selected = false, array $options = [])
    {
        $this->__configConstruct($options);
        parent::__construct();

        $this->setLabel($label);
        $this->setSelected($selected);
    }

    abstract protected function selectionType(): string;

    public function label(?string $label = null): string|self
    {
        if (func_num_args() > 0) {
            return $this->setLabel($label ?? '');
        }

        return $this->getLabel();
    }

    public function getLabel(): string
    {
        return (string)$this->field('label');
    }

    public function setLabel(string $label): static
    {
        $this->field('label', (string)Dev::apply('_in', $label));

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

        $glyph = BlockChars::selection(
            $this->selectionType(),
            $this->isSelected(),
            $unicode
        );

        $label = $this->getLabel();
        $spacing = $label === '' ? '' : (string)$this->config('spacing');
        $output = Str::make($glyph)->append($spacing)->append($label)->val();

        $color = $this->isSelected()
            ? ($this->config('selected_color') ?? $this->config('color'))
            : $this->config('color');

        if ($color !== null) {
            $output = Ansi::colorize($output, (string)$color);
        }

        return (string)Dev::apply('_out', $output);
    }
}
