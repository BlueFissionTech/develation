<?php

declare(strict_types=1);

require __DIR__ . '/../support.php';

use BlueFission\Behavioral\StateMachine;
use BlueFission\Behavioral\Traceable;
use BlueFission\Obj;
use BlueFission\Behavioral\Behaviors\State;
use BlueFission\Prototypes\Macro;
use BlueFission\Prototypes\Operation;
use BlueFission\Prototypes\Statement;
use BlueFission\Semantics\Predicate;
use BlueFission\Semantics\Modality;

/**
 * Demonstrates the boundary between host state policy and operation
 * qualification. StateMachine controls whether the host permits a named
 * behavior; Operation applies an explicit condition before invoking its
 * executor. Neither supplies autonomous adaptation or authorization policy.
 */
final class FeedbackController extends Obj
{
    use StateMachine;
    use Traceable;

    public function __construct()
    {
        parent::__construct();
        $this->initializeProgrammable();
        $this->enableTrace();
        $this->behavior(new State(State::NORMAL));
        $this->behavior(new State(State::MAINTENANCE));
        $this->behavior('adjust-climate');
        $this->allows(State::NORMAL, 'adjust-climate');
        $this->denies(State::MAINTENANCE, 'adjust-climate');
    }
}

$controller = new FeedbackController();
$temperature = 18.0;
$target = 21.0;

$operation = new Operation(
    Macro::crud('update', 'climate:living-room', ['target' => $target]),
    static function (Macro $macro, array $arguments) use (&$temperature): array {
        $temperature = min($temperature + 0.8, (float) $arguments['target']);
        return ['temperature' => $temperature];
    }
);
$operation->addCondition([
    'name' => 'host-state-permits-adjustment',
    'resolver' => fn (array $scope): bool => $controller->can('adjust-climate'),
]);
$operation->addExpectation(new Statement([
    'type' => Statement::DECLARATION,
    'primary' => 'climate:living-room',
    'predicate' => Predicate::HAS,
    'focus' => 'temperature',
    'referent' => $target,
    'modality' => Modality::EXPECTATION,
]));

echo "StateMachine and Operation feedback composition\n";

$controller->perform(State::NORMAL);
$operation->execute();
$controller->recordTrace('climate-adjustment', [
    new Statement([
        'type' => Statement::DECLARATION,
        'primary' => 'climate:living-room',
        'predicate' => Predicate::OBSERVED,
        'focus' => 'temperature',
        'referent' => $temperature,
        'modality' => Modality::ASSERTION,
    ]),
], ['host_state' => State::NORMAL, 'operation_status' => $operation->status()]);

printf("Normal state: operation=%s; temperature=%.1f C\n", $operation->status(), $temperature);

$controller->perform(State::MAINTENANCE);
$operation->execute();
$controller->recordTrace('maintenance-block', [
    new Statement([
        'type' => Statement::DECLARATION,
        'primary' => 'climate:living-room',
        'predicate' => Predicate::EXPECTS,
        'focus' => 'adjustment',
        'referent' => 'blocked during maintenance',
        'modality' => 'assertion',
    ]),
], ['host_state' => State::MAINTENANCE, 'operation_status' => $operation->status()]);

printf("Maintenance state: operation=%s; unmet=%s\n", $operation->status(), $operation->unmet()[0]['name'] ?? 'none');
echo "Trace records: " . $controller->traceCount() . "\n";
echo "StateMachine supplies host behavior availability; Operation supplies per-run qualification and execution coordination.\n";
