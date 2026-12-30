<?php

declare(strict_types=1);

require __DIR__ . '/../support.php';

use BlueFission\Prototypes\Activity;
use BlueFission\Prototypes\Macro;
use BlueFission\Prototypes\Operation;
use BlueFission\Prototypes\Phase;
use BlueFission\Prototypes\Pulse;
use BlueFission\Prototypes\Statement;

/**
 * A deterministic smart-home and home-security composition.
 *
 * Sensor pulses are observations, controller decisions are application
 * policy, and Operations coordinate local simulated actuator work. No device,
 * network, identity provider, or alarm service is contacted.
 */
final class SmartHomeDemo
{
    private Phase $home;
    private float $temperature = 18.0;
    private bool $occupied = false;
    private bool $frontDoorOpen = false;
    private bool $alarmActive = false;
    private bool $lightsOn = false;
    private array $evidence = [];
    private array $exchanges = [];

    public function __construct()
    {
        $this->home = new Phase('home:primary', 'armed-away');
        $this->home->contextData([
            'security_mode' => 'armed-away',
            'climate_target' => 21.0,
            'climate_deadband' => 0.5,
            'occupancy' => false,
        ]);
    }

    public function run(): void
    {
        echo "Smart-home and home-security demonstration\n";
        echo "Environment: deterministic in-memory simulation\n\n";

        $this->sampleSensors([
            'temperature' => 18.0,
            'occupancy' => false,
            'front_door_open' => true,
        ]);

        $this->controlClimate();
        $this->assessSecurity();
        $this->renderState();

        echo "\nEvidence records: " . count($this->evidence) . "\n";
        echo "Exchange records: " . count($this->exchanges) . "\n";
        echo "No real devices or external services were contacted.\n";
    }

    private function sampleSensors(array $sample): void
    {
        $temperature = new Pulse('sensor.temperature');
        $temperature->source('sensor:living-room')->signalPayload([
            'temperature' => (float) $sample['temperature'],
            'unit' => 'celsius',
        ]);
        $this->temperature = (float) $temperature->signalPayload()['temperature'];

        $occupancy = new Pulse('sensor.occupancy');
        $occupancy->source('sensor:occupancy')->signalPayload([
            'occupied' => (bool) $sample['occupancy'],
        ]);
        $this->occupied = (bool) $occupancy->signalPayload()['occupied'];

        $door = new Pulse('sensor.contact');
        $door->source('sensor:front-door')->signalPayload([
            'open' => (bool) $sample['front_door_open'],
        ]);
        $this->frontDoorOpen = (bool) $door->signalPayload()['open'];

        // contextData() replaces the complete collection. Update only the
        // sampled values so the configured security mode and climate policy
        // remain part of the Phase context.
        $this->home->contextValue('occupancy', $this->occupied)
            ->contextValue('front_door_open', $this->frontDoorOpen)
            ->contextValue('last_temperature', $this->temperature);

        $this->evidence[] = new Statement([
            'subject' => 'home:primary',
            'predicate' => 'observed',
            'object' => [
                'temperature' => $this->temperature,
                'occupied' => $this->occupied,
                'front_door_open' => $this->frontDoorOpen,
            ],
            'modality' => 'assertion',
        ]);
    }

    private function controlClimate(): void
    {
        $target = (float) $this->home->contextValue('climate_target');
        $deadband = (float) $this->home->contextValue('climate_deadband');
        $error = $target - $this->temperature;

        if (abs($error) <= $deadband) {
            echo "Climate: hold at " . number_format($this->temperature, 1) . " C\n";
            return;
        }

        $action = $error > 0 ? 'heat' : 'cool';
        $delta = $action === 'heat' ? 0.8 : -0.8;
        $expectation = new Statement([
            'subject' => 'climate:living-room',
            'predicate' => 'has',
            'object' => ['temperature' => $target, 'tolerance' => $deadband],
            'modality' => 'expectation',
        ]);

        $activity = new Activity('climate.' . $action, exchange: [
            'source' => 'controller:home',
            'target' => 'actuator:hvac',
            'channel' => 'local-control',
            'payload' => ['action' => $action, 'delta' => $delta],
            'delivery_status' => 'proposed',
        ]);

        $operation = new Operation(
            Macro::crud('update', 'climate:living-room', [
                'action' => $action,
                'delta' => $delta,
            ]),
            function (Macro $macro, array $arguments): array {
                $this->temperature += (float) $arguments['delta'];
                return ['temperature_after_actuation' => $this->temperature];
            },
            function (mixed $result): Statement {
                return new Statement([
                    'subject' => 'actuator:hvac',
                    'predicate' => 'acknowledged',
                    'object' => $result,
                    'modality' => 'assertion',
                ]);
            }
        );
        $operation->addCondition([
            'name' => 'home-climate-automation-enabled',
            'resolver' => fn (array $scope): bool =>
                $this->home->contextValue('security_mode') !== 'maintenance',
        ]);
        $operation->addExpectation($expectation);

        if ($operation->canExecute()) {
            $operation->execute();
            $activity->result($operation->result())
                ->deliveryStatus('acknowledged')
                ->receipt(['kind' => 'simulated-actuator-ack', 'actuator' => 'hvac']);
            $this->evidence[] = $expectation;
            echo "Climate: {$action}; actuator acknowledged; plant now "
                . number_format($this->temperature, 1) . " C\n";
        } else {
            $activity->deliveryStatus('blocked');
            echo "Climate: actuation blocked by operating mode\n";
        }

        $activity->recordLifecycle('completed', meta: [
            'operation_status' => $operation->status(),
        ]);
        $this->exchanges[] = $activity->exchangeSnapshot();
    }

    private function assessSecurity(): void
    {
        $armedAway = $this->home->contextValue('security_mode') === 'armed-away';
        $intrusion = $armedAway && !$this->occupied && $this->frontDoorOpen;

        if (!$intrusion) {
            echo "Security: no intrusion condition established\n";
            return;
        }

        $expectation = new Statement([
            'subject' => 'security:home',
            'predicate' => 'expects',
            'object' => ['alarm' => 'active', 'reason' => 'door-open-while-armed-away'],
            'modality' => 'expectation',
        ]);

        $activity = new Activity('security.intrusion-response', exchange: [
            'source' => 'controller:home-security',
            'target' => 'actuator:alarm',
            'channel' => 'local-security-control',
            'payload' => ['command' => 'activate', 'reason' => 'door-open-while-armed-away'],
            'delivery_status' => 'proposed',
        ]);

        $operation = new Operation(
            Macro::crud('update', 'security:alarm', ['active' => true]),
            function (Macro $macro, array $arguments): array {
                $this->alarmActive = (bool) $arguments['active'];
                return ['alarm_active' => $this->alarmActive];
            },
            function (mixed $result): Statement {
                return new Statement([
                    'subject' => 'actuator:alarm',
                    'predicate' => 'acknowledged',
                    'object' => $result,
                    'modality' => 'assertion',
                ]);
            }
        );
        $operation->addCondition([
            'name' => 'security-system-armed',
            'resolver' => fn (array $scope): bool =>
                $this->home->contextValue('security_mode') === 'armed-away',
        ]);
        $operation->addCondition([
            'name' => 'unoccupied-home',
            'resolver' => fn (array $scope): bool => !$this->occupied,
        ]);
        $operation->addExpectation($expectation);

        if ($operation->canExecute()) {
            $operation->execute();
            $activity->result($operation->result())
                ->deliveryStatus('acknowledged')
                ->receipt(['kind' => 'simulated-actuator-ack', 'actuator' => 'alarm']);
            $this->evidence[] = $expectation;

            // Lighting is a separate response, not an implicit alarm side effect.
            $lighting = new Operation(
                Macro::crud('update', 'lighting:entry', ['on' => true]),
                function (Macro $macro, array $arguments): array {
                    $this->lightsOn = (bool) $arguments['on'];
                    return ['lights_on' => $this->lightsOn];
                }
            );
            $lighting->addCondition([
                'name' => 'alarm-active',
                'resolver' => fn (array $scope): bool => $this->alarmActive,
            ]);
            if ($lighting->canExecute()) {
                $lighting->execute();
            }

            echo "Security: intrusion condition established; alarm activated\n";
            echo "Lighting: entry lights " . ($this->lightsOn ? 'on' : 'off') . "\n";
        } else {
            $activity->deliveryStatus('blocked');
            echo "Security: response blocked by operating conditions\n";
        }

        $activity->recordLifecycle('completed', meta: [
            'operation_status' => $operation->status(),
        ]);
        $this->exchanges[] = $activity->exchangeSnapshot();
    }

    private function renderState(): void
    {
        echo "\nHome state\n";
        echo "  mode: " . $this->home->contextValue('security_mode') . "\n";
        echo "  occupancy: " . ($this->occupied ? 'occupied' : 'unoccupied') . "\n";
        echo "  front door: " . ($this->frontDoorOpen ? 'open' : 'closed') . "\n";
        echo "  temperature: " . number_format($this->temperature, 1) . " C\n";
        echo "  alarm: " . ($this->alarmActive ? 'active' : 'inactive') . "\n";
        echo "  entry lights: " . ($this->lightsOn ? 'on' : 'off') . "\n";
    }
}

(new SmartHomeDemo())->run();
