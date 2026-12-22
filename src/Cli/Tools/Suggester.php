<?php

namespace BlueFission\Cli\Tools;

use Closure;

class Suggester implements IPromptHinter
{
    protected ?Closure $provider = null;

    public function __construct(?callable $provider = null)
    {
        $this->setProvider($provider);
    }

    public function setProvider(?callable $provider): static
    {
        $this->provider = $provider !== null
            ? Closure::fromCallable($provider)
            : null;

        return $this;
    }

    public function hint(string $input): string
    {
        if ($this->provider === null) {
            return '';
        }

        return ($this->provider)($input);
    }
}