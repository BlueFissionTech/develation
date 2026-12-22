<?php
namespace BlueFission\Cli\Output;

use BlueFission\Arr;
use BlueFission\Obj;
use BlueFission\Str;
use BlueFission\Val;
use BlueFission\DataTypes;
use BlueFission\Behavioral\Behaviors\Action;
use BlueFission\Behavioral\Behaviors\Event;
use BlueFission\Behavioral\Behaviors\Meta;
use BlueFission\Behavioral\Behaviors\State;
use BlueFission\DevElation as Dev;

class Prompt extends Obj
{
    public function __construct()
    {
        parent::__construct(
            data: [
                'lastPrompt' => '',
                'lastResponse' => '',
            ],
            types: [
                'lastPrompt' => DataTypes::STRING,
                'lastResponse' => DataTypes::STRING,
            ],
        );

        $this->behavior(new Action(Action::INPUT), function ($behavior, $args) {
            $meta = ($args instanceof Meta) ? $args : null;
            if ($meta && Arr::is($meta->data ?? null)) {
                $data = Arr::make($meta->data);
                if ($data->hasKey('prompt')) {
                    $this->setValue('lastPrompt', (string)$data['prompt']);
                }
                if ($data->hasKey('response')) {
                    $this->setValue('lastResponse', (string)$data['response']);
                }
            }
            $this->trigger(Event::RECEIVED, $meta);
        });

        $this->behavior(new Action(Action::PROCESS), function ($behavior, $args) {
            $meta = ($args instanceof Meta) ? $args : null;
            if ($meta && Val::isNotNull($meta->data)) {
                $this->trigger(Event::PROCESSED, $meta);
            }
        });

        $this->behavior(new Event(Event::RECEIVED), function ($behavior) {
            $this->halt(State::WAITING_FOR_INPUT);
        });
    }

    public function askPrompt(string $message, $default = null, ?string $input = null, bool $trim = true): string
    {
        $message = Dev::apply('_in', $message);
        $default = Dev::apply('_in', $default);
        $input = Dev::apply('_in', $input);
        Dev::do('_before', [$message, $default, $input, $this]);
        $this->perform(State::WAITING_FOR_INPUT);
        $response = self::ask($message, $default, $input, $trim);
        $this->perform(new Action(Action::INPUT), new Meta(data: ['prompt' => $message, 'response' => $response]));
        $this->perform(new Action(Action::PROCESS), new Meta(data: $response));
        $response = Dev::apply('_out', $response);
        Dev::do('_after', [$response, $this]);
        return $response;
    }

    public function confirmPrompt(string $message, bool $default = false, ?string $input = null): bool
    {
        $message = Dev::apply('_in', $message);
        $default = Dev::apply('_in', $default);
        $input = Dev::apply('_in', $input);
        Dev::do('_before', [$message, $default, $input, $this]);
        $this->perform(State::WAITING_FOR_INPUT);
        $response = self::confirm($message, $default, $input);
        $this->perform(new Action(Action::INPUT), new Meta(data: ['prompt' => $message, 'response' => $response ? 'true' : 'false']));
        $this->perform(new Action(Action::PROCESS), new Meta(data: $response));
        $response = (bool)Dev::apply('_out', $response);
        Dev::do('_after', [$response, $this]);
        return $response;
    }

    public function choicePrompt(string $message, array $choices, $default = null, ?string $input = null): string
    {
        $message = Dev::apply('_in', $message);
        $choices = Dev::apply('_in', $choices);
        $default = Dev::apply('_in', $default);
        $input = Dev::apply('_in', $input);
        Dev::do('_before', [$message, $choices, $default, $input, $this]);
        $this->perform(State::WAITING_FOR_INPUT);
        $response = self::choice($message, $choices, $default, $input);
        $this->perform(new Action(Action::INPUT), new Meta(data: ['prompt' => $message, 'response' => $response]));
        $this->perform(new Action(Action::PROCESS), new Meta(data: $response));
        $response = Dev::apply('_out', $response);
        Dev::do('_after', [$response, $this]);
        return $response;
    }

    protected function setValue(string $field, $value): void
    {
        $current = $this->_data[$field] ?? null;
        if ($current instanceof \BlueFission\IVal) {
            $current->val($value);
            return;
        }
        $this->_data[$field] = $value;
    }

    /**
     * Read a sensitive response through an explicit caller-owned reader.
     * This path does not dispatch actions, events, hooks, filters or output,
     * and does not persist the response in Prompt or Console state. The reader
     * receives only the prompt text; its own echo/logging policy is external.
     *
     * A null or false reader result means EOF/cancellation and never falls
     * back to ordinary input or the default. Empty input uses a non-null
     * default. Trimming is opt-in so secret whitespace is preserved by default.
     * Reader exceptions propagate without embedding the response in diagnostics.
     */
    public static function askSensitive(
        string $message,
        callable $reader,
        ?string $default = null,
        bool $trim = false
    ): ?string {
        $response = $reader($message);
        if ($response === null || $response === false) {
            return null;
        }
        if (!is_string($response)) {
            throw new \UnexpectedValueException('Sensitive reader must return a string, false, or null.');
        }
        if ($trim) {
            $response = trim($response);
        }
        return $response === '' && $default !== null ? $default : $response;
    }

    public static function ask(string $message, $default = null, ?string $input = null, bool $trim = true): string
    {
        $message = Dev::apply('_in', $message);
        $default = Dev::apply('_in', $default);
        $input = Dev::apply('_in', $input);
        $response = $input;
        if (Val::isNull($response)) {
            $response = self::readFromStdin($message);
        }

        $response = Str::make((string)$response);
        if ($trim) {
            $response->trim();
        }

        if ($response->isEmpty() && Val::isNotNull($default)) {
            return (string)$default;
        }

        return (string)Dev::apply('_out', $response->val());
    }

    public static function confirm(string $message, bool $default = false, ?string $input = null): bool
    {
        $message = Dev::apply('_in', $message);
        $default = Dev::apply('_in', $default);
        $input = Dev::apply('_in', $input);
        $defaultValue = $default ? 'y' : 'n';
        $response = self::ask($message, $defaultValue, $input, true);
        $normalized = self::normalizedResponse($response);

        if (Arr::has(['y', 'yes', 'true', '1'], $normalized->val(), true)) {
            return true;
        }

        if (Arr::has(['n', 'no', 'false', '0'], $normalized->val(), true)) {
            return false;
        }

        return (bool)Dev::apply('_out', $default);
    }

    public static function choice(string $message, array $choices, $default = null, ?string $input = null): string
    {
        $message = Dev::apply('_in', $message);
        $choices = Dev::apply('_in', $choices);
        $default = Dev::apply('_in', $default);
        $input = Dev::apply('_in', $input);
        $response = self::ask($message, $default, $input, true);
        $normalized = self::normalizedResponse($response);
        $choices = Arr::make($choices);

        if ($normalized->isEmpty() && Val::isNotNull($default)) {
            $response = (string)$default;
            $normalized = self::normalizedResponse($response);
        }

        if ($choices->hasKey($response)) {
            return (string)$choices[$response];
        }

        $matched = null;
        $choices->each(function ($value) use (&$matched, $normalized) {
            if (Val::isNotNull($matched)) {
                return;
            }
            if (self::normalizedResponse($value)->match($normalized->val())) {
                $matched = (string)$value;
            }
        });

        if (Val::isNotNull($matched)) {
            return $matched;
        }

        return (string)Dev::apply('_out', $response);
    }

    protected static function normalizedResponse($response): Str
    {
        return Str::make((string)$response)->trim()->lower();
    }

    protected static function readFromStdin(string $message): string
    {
        if ($message !== '') {
            fwrite(STDOUT, $message);
        }

        $line = fgets(STDIN);
        if ($line === false) {
            return '';
        }

        return $line;
    }
}
