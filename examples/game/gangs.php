<?php

declare(strict_types=1);

require __DIR__ . '/../support.php';

use BlueFission\Arr;
use BlueFission\Connections\Stdio;
use BlueFission\Str;
use BlueFission\Prototypes\Activity;
use BlueFission\Prototypes\Macro;
use BlueFission\Prototypes\Operation;
use BlueFission\Prototypes\Phase;
use BlueFission\Prototypes\Pulse;
use BlueFission\Prototypes\Statement;

/**
 * A small environmental simulation composed from Develation prototypes.
 * The game owns its rules and turn controller; the base library supplies
 * reusable descriptions, conditions, and execution coordination.
 */
final class GangFaction
{
    private int $territory;
    private int $influence = 0;
    private int $resources = 3;
    private Phase $phase;

    public function __construct(private readonly string $name, int $territory = 3)
    {
        $this->territory = $territory;
        $this->phase = new Phase('faction:' . $name, 'contested');
        $this->syncContext();
    }

    public function name(): string { return $this->name; }
    public function territory(): int { return $this->territory; }
    public function resources(): int { return $this->resources; }
    public function phase(): Phase { return $this->phase; }

    public function change(string $kind, int $amount = 1): void
    {
        if ($kind === 'territory+') $this->territory += $amount;
        if ($kind === 'territory-') $this->territory = max(0, $this->territory - $amount);
        if ($kind === 'influence+') $this->influence += $amount;
        if ($kind === 'resource+') $this->resources += $amount;
        if ($kind === 'resource-') $this->resources = max(0, $this->resources - $amount);
        $this->syncContext();
    }

    private function syncContext(): void
    {
        $this->phase->contextData([
            'faction' => $this->name,
            'territory' => $this->territory,
            'influence' => $this->influence,
            'resources' => $this->resources,
        ]);
    }

    public function snapshot(): array
    {
        return [
            'name' => $this->name,
            'territory' => $this->territory,
            'influence' => $this->influence,
            'resources' => $this->resources,
            'phase' => $this->phase->phaseSnapshot(),
        ];
    }
}

final class GangEnvironment
{
    private int $turn = 0;
    private array $statements = [];
    private array $exchanges = [];

    public function __construct(
        private readonly GangFaction $player,
        private readonly GangFaction $rival
    ) {}

    public function act(string $action): string
    {
        $this->turn++;
        $before = $this->snapshot();
        $activity = new Activity('district.' . $action, exchange: [
            'source' => $this->player->name(),
            'target' => 'district:center',
            'channel' => 'turn-action',
            'payload' => ['action' => $action, 'turn' => $this->turn],
            'delivery_status' => 'proposed',
        ]);

        $outcome = 'The district remains unchanged.';
        if ($action === 'attack') {
            $success = random_int(1, 100) <= 60;
            $operation = new Operation(
                Macro::crud('update', 'district:territory', [
                    'action' => 'attack',
                    'success' => $success,
                ]),
                function (Macro $macro, array $arguments): array {
                    $this->player->change('resource-');
                    if ($arguments['success']) {
                        $this->player->change('territory+');
                        $this->rival->change('territory-');
                        return ['result' => 'success', 'territory_shift' => 1];
                    }
                    $this->player->change('influence+');
                    return ['result' => 'repelled', 'influence_gained' => 1];
                },
                function (mixed $result): Statement {
                    return new Statement([
                        'subject' => 'district:territory',
                        'predicate' => 'observed',
                        'object' => [
                            'player' => $this->player->snapshot(),
                            'rival' => $this->rival->snapshot(),
                            'operation_result' => $result,
                        ],
                        'modality' => 'assertion',
                    ]);
                }
            );
            $operation->addCondition([
                'name' => 'resources-available',
                'resolver' => fn (array $scope): bool => $this->player->resources() > 0,
            ]);
            $operation->addExpectation(new Statement([
                'subject' => 'district:territory',
                'predicate' => 'shifts',
                'object' => ['actor' => 'player', 'target' => 'rival'],
                'modality' => 'expectation',
            ]));
            if ($operation->canExecute()) {
                $result = $operation->execute();
                $outcome = $result['result'] === 'success'
                    ? 'The move succeeds; the rival loses ground.'
                    : 'The rival repels the move; the player gains influence.';
                $activity->result($result)->deliveryStatus('accepted');
            } else {
                $outcome = 'The player lacks resources to attack.';
                $activity->deliveryStatus('rejected');
            }
        } elseif ($action === 'fortify') {
            $this->player->change('resource+');
            $this->player->change('influence+');
            $outcome = 'The player fortifies and builds influence.';
            $activity->result(['fortified' => true])->deliveryStatus('accepted');
        } elseif ($action === 'wait') {
            $outcome = 'The player observes the district and conserves resources.';
            $activity->result(['observed' => true])->deliveryStatus('accepted');
        }

        // A Pulse carries the rival's immediate pressure signal. It does not
        // schedule or dispatch anything; this example's turn controller reacts.
        $pulse = new Pulse('rival.pressure');
        $pulse->source($this->rival->name())->signalPayload([
            'pressure' => random_int(1, 3),
            'turn' => $this->turn,
        ]);
        $pressure = (int) ($pulse->signalPayload()['pressure'] ?? 1);
        if ($pressure === 3 && $this->rival->resources() > 0) {
            $this->rival->change('resource-');
            $this->rival->change('influence+');
            $this->player->change('territory-');
            $this->rival->change('territory+');
        } elseif ($pressure === 2) {
            $this->rival->change('resource+');
        }

        $after = $this->snapshot();
        $this->statements[] = new Statement([
            'subject' => 'district:center',
            'predicate' => 'changed',
            'object' => ['before' => $before, 'after' => $after],
            'modality' => 'assertion',
            'context' => ['turn' => $this->turn, 'action' => $action],
        ]);
        $activity->recordLifecycle('completed', meta: [
            'turn' => $this->turn,
            'outcome' => $outcome,
        ]);
        $this->exchanges[] = $activity->exchangeSnapshot();

        return $outcome;
    }

    public function snapshot(): array
    {
        return [
            'turn' => $this->turn,
            'player' => $this->player->snapshot(),
            'rival' => $this->rival->snapshot(),
        ];
    }

    public function statementCount(): int { return count($this->statements); }
    public function exchangeCount(): int { return count($this->exchanges); }
}

final class GangGame
{
    private GangFaction $player;
    private GangFaction $rival;
    private GangEnvironment $environment;
    private Arr $log;

    public function __construct()
    {
        $this->player = new GangFaction('Player');
        $this->rival = new GangFaction('Rival');
        $this->environment = new GangEnvironment($this->player, $this->rival);
        $this->log = new Arr([]);
    }

    public function run(): void
    {
        $this->line('DevElation Gangs — district simulation');
        $this->line('Commands: attack, fortify, wait, status, quit');
        while (true) {
            $this->renderState();
            $this->prompt('> ');
            $action = $this->readCommand();
            if ($action === 'quit') break;
            if ($action === 'status') continue;
            if (!in_array($action, ['attack', 'fortify', 'wait'], true)) {
                $this->line('Unknown command.');
                continue;
            }
            $this->takeTurn($action);
            if ($this->finished()) break;
        }
        $this->recap();
    }

    public function runScripted(?array $actions = null): void
    {
        $this->line('Scripted DevElation Gangs simulation.');
        foreach ($actions ?? ['attack', 'fortify', 'wait', 'attack', 'attack'] as $action) {
            $this->renderState();
            $this->line('> ' . $action);
            if (in_array($action, ['attack', 'fortify', 'wait'], true)) {
                $this->takeTurn($action);
            }
            if ($this->finished()) break;
        }
        $this->recap();
    }

    private function takeTurn(string $action): void
    {
        $outcome = $this->environment->act($action);
        $this->log->push($outcome);
        $this->line($outcome);
    }

    private function finished(): bool
    {
        if ($this->player->territory() <= 0 || $this->rival->territory() <= 0) {
            $this->line($this->player->territory() > 0 ? 'Player controls the district.' : 'Rival controls the district.');
            return true;
        }
        return false;
    }

    private function renderState(): void
    {
        $state = $this->environment->snapshot();
        $this->line('');
        $this->line('Turn ' . $state['turn']);
        foreach (['player' => 'Player', 'rival' => 'Rival'] as $key => $label) {
            $faction = $state[$key];
            $this->line(sprintf(
                '  %-6s territory=%d influence=%d resources=%d',
                $label,
                $faction['territory'],
                $faction['influence'],
                $faction['resources']
            ));
        }
    }

    private function recap(): void
    {
        $logger = bf_example_logger('gangs');
        $entries = Arr::make($this->log->val())->values()->val();
        $this->line('');
        $this->line('Recap:');
        foreach ($entries as $entry) {
            $this->line('- ' . $entry);
            $logger->push('gangs.turn: ' . $entry);
        }
        $this->line('Statements recorded: ' . $this->environment->statementCount());
        $this->line('Exchange records: ' . $this->environment->exchangeCount());
    }

    private function line(string $message): void { fwrite(STDOUT, $message . PHP_EOL); }
    private function prompt(string $message): void { fwrite(STDOUT, $message); }
    private function readCommand(): string
    {
        $input = Stdio::readLine(STDIN);
        return Str::isEmpty($input) ? 'quit' : Str::trim($input);
    }
}

$game = new GangGame();
global $argv;
if (Str::match((string) ($argv[1] ?? ''), 'script', Str::IGNORE_CASE)) {
    $game->runScripted();
} else {
    $game->run();
}
