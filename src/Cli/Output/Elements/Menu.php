<?php

namespace BlueFission\Cli\Output\Elements;

use BlueFission\Arr;
use BlueFission\DataTypes;
use BlueFission\Obj;
use BlueFission\Str;
use BlueFission\Behavioral\Configurable;
use BlueFission\Behavioral\IConfigurable;
use BlueFission\Cli\Output\Support\Ansi;
use BlueFission\Cli\Output\Support\UsesAnsiColors;
use BlueFission\DevElation as Dev;

/**
 * A render-first container for menu options and nested menus.
 *
 * Menu owns its item collection and basic selection state. It deliberately
 * leaves input handling, navigation policy, permissions, and presentation
 * backends to consuming applications.
 */
class Menu extends Obj implements IConfigurable
{
    use UsesAnsiColors, Configurable;

    use Configurable {
        Configurable::__construct as private __configConstruct;
    }

    protected $_config = [
        'orientation' => 'vertical',
        'separator' => '  ',
        'colors' => [
            'text' => null,
            'option' => null,
            'selected' => null,
            'menu' => null,
            'separator' => null,
            'items' => [],
        ],
    ];

    protected $_data = [
        'items' => [],
    ];

    protected $_types = [
        'items' => DataTypes::ARRAY,
    ];

    public function __construct(array $items = [], array $config = [])
    {
        $this->__configConstruct();
        $this->initializeAnsiColors();
        parent::__construct();
        if ($config) {
            $this->config($config);
        }

        foreach ($items as $item) {
            $this->addItem($item);
        }

        $this->orientation((string)$this->config('orientation'));
    }

    public function addItem(Option|Menu $item, int|string|null $key = null): static
    {
        $items = $this->items();
        if ($key === null) {
            $items[] = $item;
        } else {
            $items[$key] = $item;
        }
        $this->field('items', $items);

        return $this;
    }

    public function addOption(Option $option, int|string|null $key = null): static
    {
        return $this->addItem($option, $key);
    }

    public function addMenu(Menu $menu, int|string|null $key = null): static
    {
        return $this->addItem($menu, $key);
    }

    public function items(): array
    {
        return Arr::make($this->field('items'))->toArray();
    }

    public function options(): array
    {
        return Arr::make($this->items())
            ->filter(fn ($item) => $item instanceof Option)
            ->toArray();
    }

    public function item(int|string $key): Option|Menu|null
    {
        $items = $this->items();

        return $items[$key] ?? null;
    }

    public function removeItem(int|string $key): static
    {
        $items = $this->items();
        unset($items[$key]);
        $this->field('items', $items);

        return $this;
    }

    public function clear(): static
    {
        $this->field('items', []);

        return $this;
    }

    public function orientation(?string $orientation = null): string|static
    {
        if ($orientation === null) {
            return (string)$this->config('orientation');
        }

        $orientation = Str::make($orientation)->lower()->val();
        if (!Arr::make(['vertical', 'horizontal'])->has($orientation)) {
            throw new \InvalidArgumentException('Menu orientation must be vertical or horizontal.');
        }

        $this->config('orientation', $orientation);

        return $this;
    }

    public function select(Option|int|string $selection): static
    {
        $selected = $selection instanceof Option
            ? $selection
            : $this->findOption($selection);

        if (!$selected) {
            throw new \InvalidArgumentException('The selected option does not belong to this menu.');
        }

        $found = false;
        foreach ($this->items() as $item) {
            if ($item instanceof Option) {
                $isSelected = $item === $selected;
                $item->setSelected($isSelected);
                $found = $found || $isSelected;
            }
        }

        if (!$found) {
            throw new \InvalidArgumentException('The selected option does not belong to this menu.');
        }

        $this->dispatch('OnSelect', [
            'menu' => $this,
            'option' => $selected,
            'value' => $selected->value(),
        ]);

        return $this;
    }

    public function selectedOption(): ?Option
    {
        foreach ($this->items() as $item) {
            if ($item instanceof Option && $item->isSelected()) {
                return $item;
            }
        }

        return null;
    }

    public function selectedValue(): mixed
    {
        return $this->selectedOption()?->value();
    }

    public function render(): string
    {
        $colors = $this->colorConfiguration();
        $itemColors = Arr::is($colors['items'] ?? null) ? $colors['items'] : [];
        $rendered = [];

        foreach ($this->items() as $key => $item) {
            $line = $item->render();

            if ($item instanceof Option) {
                $setting = $itemColors[$key]
                    ?? $itemColors[(string)$item->number()]
                    ?? $itemColors[$item->label()]
                    ?? (
                        $item->isSelected()
                            ? ($colors['selected'] ?? $colors['option'] ?? $colors['text'])
                            : ($colors['option'] ?? $colors['text'])
                    );
            } else {
                $setting = $colors['menu'] ?? $colors['text'];
            }

            if ($setting !== null) {
                $line = $this->colorizeComponent(Ansi::strip($line), $setting);
            }

            $rendered[] = $line;
        }

        $separator = $this->orientation() === 'horizontal'
            ? (string)$this->config('separator')
            : PHP_EOL;
        if ($this->orientation() === 'horizontal' && ($colors['separator'] ?? null) !== null) {
            $separator = $this->colorizeComponent($separator, $colors['separator']);
        }

        return (string)Dev::apply('_out', Arr::make($rendered)->join($separator)->val());
    }

    protected function findOption(int|string $selection): ?Option
    {
        foreach ($this->items() as $key => $item) {
            if (!$item instanceof Option) {
                continue;
            }

            if ((is_string($selection) && (string)$key === $selection)
                || (is_int($selection) && $item->number() === $selection)
                || (is_string($selection) && (string)$item->value() === $selection)) {
                return $item;
            }
        }

        return null;
    }
}
