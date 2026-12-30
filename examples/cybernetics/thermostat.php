<?php

declare(strict_types=1);

require __DIR__ . '/../support.php';

use BlueFission\Behavioral\Traceable;
use BlueFission\Prototypes\Activity;
use BlueFission\Prototypes\Macro;
use BlueFission\Prototypes\Operation;
use BlueFission\Prototypes\Phase;
use BlueFission\Prototypes\Pulse;
use BlueFission\Prototypes\Statement;

/**
 * A deterministic in-memory thermostat composition.
 *
 * The controller is explicit application policy. Develation provides the
 * composable context, signal, exchange, expectation, and operation records;
 * it does not supply an autonomous control loop or hardware driver.
 */
final class ThermostatPlant
{
    public function __construct(private float $temperature = 18.0) {}

    public function temperature(): float
    {
        return $this->temperature;
    }

    public function adjust(float $delta): float
    {
        $this->temperature += $delta;
        return $this->temperature;
    }
}

final class ThermostatDemo
{
    use Traceable;
    private ThermostatPlant $plant;
    private Phase $phase;
    private float $target = 21.0;

    public function __construct()
    {
        $this->plant = new ThermostatPlant();
        $this->phase = new Phase('climate-control', 'monitoring');
        $this->phase->contextData([
            'target_temperature' => $this->target,
            'deadband' => 0.4,
            'mode' => 'automatic',
        ]);
    }

    public function run(int $cycles = 6): void
    {
        echo "Thermostat feedback demonstration\n";
        for ($cycle = 1; $cycle <= $cycles; $cycle++) {
            // A Pulse carries one sensor reading; it does not schedule polling.
            $measurement = new Pulse('temperature.measurement');
            $measurement->source('sensor:living-room')->signalPayload([
                'temperature' => $this->plant->temperature(),
                'unit' => 'celsius',
                'cycle' => $cycle,
            ]);
            $observed = (float) $measurement->signalPayload()['temperature'];

            $error = $this->target - $observed;
            $action = abs($error) <= 0.4 ? 'hold' : ($error > 0 ? 'heat' : 'cool');
            $expectation = new Statement([
                'subject' => 'climate:living-room',
                'predicate' => 'has',
                'object' => ['temperature' => $this->target, 'tolerance' => 0.4],
                'modality' => 'expectation',
            ]);
            $observation = new Statement([
                'subject' => 'sensor:living-room',
                'predicate' => 'observed',
                'object' => ['temperature' => $observed, 'unit' => 'celsius'],
                'modality' => 'assertion',
            ]);

            $activity = new Activity('climate.' . $action, exchange: [
                'source' => 'controller:thermostat',
                'target' => 'actuator:hvac',
                'channel' => 'local-control',
                'payload' => ['action' => $action, 'error' => $error],
                'delivery_status' => 'proposed',
            ]);

            if ($action !== 'hold') {
                $operation = new Operation(
                    Macro::crud('update', 'climate:living-room', [
                        'action' => $action,
                        'delta' => $action === 'heat' ? 0.8 : -0.8,
                    ]),
                    function (Macro $macro, array $arguments): array {
                        return [
                            'temperature_after_actuation' =>
                                $this->plant->adjust((float) $arguments['delta']),
                        ];
                    },
                    function (mixed $result, array $arguments, array $context): Statement {
                        return new Statement([
                            'subject' => 'actuator:hvac',
                            'predicate' => 'acknowledged',
                            'object' => $result,
                            'modality' => 'assertion',
                        ]);
                    }
                );
                $operation->addCondition([
                    'name' => 'automatic-mode-enabled',
                    'resolver' => fn (array $scope): bool =>
                        $this->phase->contextValue('mode') === 'automatic',
                ]);
                $operation->addExpectation($expectation);

                if ($operation->canExecute()) {
                    $operation->execute();
                    $activity->result($operation->result())->deliveryStatus('accepted');
                } else {
                    $activity->deliveryStatus('blocked');
                }
            } else {
                $activity->result(['action' => 'hold', 'reason' => 'within-deadband'])
                    ->deliveryStatus('not-required');
            }

            // The next cycle's sensor reading is the feedback about the
            // physical plant, not the actuator's execution acknowledgement.
            $after = $this->plant->temperature();
            $activity->recordLifecycle('cycle-completed', meta: [
                'cycle' => $cycle,
                'sensor_observation' => $observation->snapshot(),
                'expectation' => $expectation->snapshot(),
            ]);

            $this->recordTrace('climate-cycle-' . $cycle, [
                $observation,
                $expectation,
                new Statement([
                    'subject' => 'controller:thermostat',
                    'predicate' => 'selected',
                    'object' => $action,
                    'modality' => 'assertion',
                    'context' => ['error' => $error],
                ]),
                new Statement([
                    'subject' => 'plant:living-room',
                    'predicate' => 'has',
                    'object' => ['temperature' => $after, 'unit' => 'celsius'],
                    'modality' => 'assertion',
                ]),
            ], [
                'cycle' => $cycle,
                'delivery_status' => $activity->deliveryStatus(),
            ]);

            printf(
                "Cycle %d: measured %.1f C; target %.1f C; action=%s; plant=%.1f C\n",
                $cycle,
                $observed,
                $this->target,
                $action,
                $after
            );
        }

        echo "Controller policy: heat/cool outside the deadband; hold inside it.\n";
        echo "The next sensor sample closes the feedback loop; actuation acknowledgement alone is not proof of temperature change.\n";
        echo "Trace records: " . $this->traceCount() . "\n";
    }
}

(new ThermostatDemo())->run();
