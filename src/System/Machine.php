<?php
namespace BlueFission\System;

use BlueFission\Val;
use BlueFission\Behavioral\Traceable;
use BlueFission\Str;
use BlueFission\Num;
use BlueFission\Date;
use BlueFission\DevElation as Dev;

/**
 * Class Machine
 *
 * A class that provides information about the system and its components.
 *
 * @package BlueFission\System
 */
class Machine {
    use Traceable;

    /**
     * Private instance of System class
     *
     * @var System $_system
     */
    private $_system;

    /**
     * Machine constructor.
     *
     * Initializes an instance of the System class.
     */
    public function __construct() {
        $this->_system = new System();
        $this->traceChild($this->_system);
    }

    /**
     * Record a machine observation and correlate any delegated system command.
     */
    protected function traceMeasurement(string $measurement, callable $reader): mixed
    {
        $trace = $this->beginTrace('machine.measurement', ['measurement' => $measurement]);
        $this->_system->traceParent($trace);
        try {
            $value = $reader();
            $this->completeTrace($trace, ['measurement' => $measurement, 'value' => $value]);
            return $value;
        } catch (\\Throwable $exception) {
            $this->completeTrace($trace, null, ['measurement' => $measurement], $exception);
            throw $exception;
        }
    }

    /**
     * Returns the operating system of the machine
     *
     * @return string The operating system name
     */
    public function getOS()
    {
        return $this->traceMeasurement('getOS', fn () => $this->readgetOS());
    }

    protected function readgetOS() {
        return PHP_OS_FAMILY;  // More standardized way of getting OS type
    }

    /**
     * Returns the current memory usage of the machine
     *
     * @return int The current memory usage in bytes
     */
    public function getMemoryUsage()
    {
        return $this->traceMeasurement('getMemoryUsage', fn () => $this->readgetMemoryUsage());
    }

    protected function readgetMemoryUsage() {
      return memory_get_usage(true);
    }

    /**
     * Returns the peak memory usage of the machine
     *
     * @return int The peak memory usage in bytes
     */
    public function getMemoryPeakUsage()
    {
        return $this->traceMeasurement('getMemoryPeakUsage', fn () => $this->readgetMemoryPeakUsage());
    }

    protected function readgetMemoryPeakUsage() {
        return memory_get_peak_usage(true);
    }

    /**
     * Returns the uptime of the machine
     *
     * @return float The uptime in seconds
     */
    public function getUptime()
    {
        return $this->traceMeasurement('getUptime', fn () => $this->readgetUptime());
    }

    protected function readgetUptime() {
        if ($this->getOS() == 'Windows') {
            // Windows does not have a built-in, easy way to fetch uptime from CLI
            // Fallback to systeminfo command, parse output for uptime
            $command = 'systeminfo | find "System Boot Time:"';
            $command = Dev::apply(
                'machine.uptime.command',
                $command
            );

            $this->_system->run($command);
            $boottime = (string)$this->_system->response();

            try {
                // Try to extract the boot time portion after the label
                $matches = [];
                if (preg_match('/System Boot Time:\\s*(.+)$/i', $boottime, $matches)) {
                    $bootString = Str::trim($matches[1]);
                } else {
                    // Fallback to the original colon-based parsing but guard array access
                    $boottimeParts = Str::make($boottime)->split(':');
                    if ($boottimeParts->count() < 2) {
                        return 0.0;
                    }
                    $bootString = Str::trim($boottimeParts->slice(1)->join(':')->val());
                }

                $uptime = Date::diff($bootString, Date::now()->val(), 'seconds');

                return (float)$uptime;
            } catch (\Throwable $e) {
                // If parsing fails for any reason, fall back to a neutral uptime
                return 0.0;
            }
        }

        // Linux and other Unix-like systems: /proc/uptime where the first value is seconds
        $contents = @file_get_contents('/proc/uptime');
        if ($contents === false) {
            return 0.0;
        }

        $parts = Str::make($contents)->trim()->split(' ');
        $uptime = $parts->get(0);
        if (!Num::is($uptime)) {
            return 0.0;
        }

        return (float)$uptime;
    }

    /**
     * Returns the CPU usage of the machine
     *
     * @return float The CPU usage as a decimal
     */
    public function getCPUUsage()
    {
        return $this->traceMeasurement('getCPUUsage', fn () => $this->readgetCPUUsage());
    }

    protected function readgetCPUUsage() {
        if (Str::sub(\php_uname(), 0, 7) == "Windows") { 
            // Windows command for getting CPU usage
            $command = "WMIC CPU GET LoadPercentage";
            $command = Dev::apply(
                'machine.cpu_usage.command',
                $command
            );
            $this->_system->run($command);
            $response = (string)$this->_system->response();

            //extract the numerical value from the response
            $cpuUsage = Str::replacePattern($response, "/[^0-9]/", "");

            if ($cpuUsage === null || $cpuUsage === '') {
                return 0.0;
            }

            return (float)$cpuUsage;
        }

        $load = @\sys_getloadavg();
        if ($load === false || !isset($load[0]) || !Num::is($load[0])) {
            return 0.0;
        }

        return (float)$load[0];
    }

    /**
     * Returns the temperature of the machine
     *
     * @return string The temperature information
     */
    public function getTemperature()
    {
        return $this->traceMeasurement('getTemperature', fn () => $this->readgetTemperature());
    }

    protected function readgetTemperature() {
        $temperature = "";
        if (Str::sub(\php_uname(), 0, 7) == "Windows") { 
            // Windows command for getting temperature
            $command = "WMIC /Namespace:\\\\root\\WMI PATH MSAcpi_ThermalZoneTemperature GET CurrentTemperature";
            $command = Dev::apply(
                'machine.temperature.command',
                $command
            );
            $this->_system->run($command);
            $temperature = $this->_system->response();
        } else {
            // Linux command for getting temperature
            $possiblePaths = [
                "/sys/class/thermal/thermal_zone*/temp",
                "/sys/devices/virtual/thermal/thermal_zone*/temp",
                "/sys/devices/platform/coretemp.0/hwmon/hwmon*/temp*_input",
                "/sys/bus/acpi/devices/LNXTHERM:*/thermal_zone/temp",
                "/sys/class/hwmon/hwmon*/temp*_input",
                // Add more possible paths here if needed
            ];

            $possiblePaths = Dev::apply(
                'machine.temperature.paths',
                $possiblePaths
            );

            foreach ($possiblePaths as $path) {
                $matches = glob($path);
                if (!Val::isEmpty($matches)) {
                    $this->_system->run("cat {$matches[0]}");
                    $temperature = $this->_system->response();
                    break;
                }
            }
        }
        return $temperature . "°C";
    }

    /**
     * Returns the fan speed of the machine
     *
     * @return string The fan speed information
     */
    public function getFanSpeed()
    {
        return $this->traceMeasurement('getFanSpeed', fn () => $this->readgetFanSpeed());
    }

    protected function readgetFanSpeed() {
        $fanSpeed = "";
        if (Str::sub(\php_uname(), 0, 7) == "Windows") { 
            // Windows command for getting fan speed
            $command = "WMIC /Node:localhost PATH Win32_Fan GET Descriptions, VariableSpeed";
            $command = Dev::apply(
                'machine.fan_speed.command',
                $command
            );
            $this->_system->run($command);
            $fanSpeed = $this->_system->response();
        } else {
            // Linux command for getting fan speed
            $possiblePaths = [
                "/proc/acpi/fan/FAN*/state",
                "/sys/devices/platform/applesmc.768/fan*_input",
                "/sys/devices/virtual/thermal/cooling_device*/cur_state",
                "/sys/class/hwmon/hwmon*/pwm*_enable",
                "/sys/class/hwmon/hwmon*/fan*_input",
                // Add more possible paths here if needed
            ];

            $possiblePaths = Dev::apply(
                'machine.fan_speed.paths',
                $possiblePaths
            );

            foreach ($possiblePaths as $path) {
                $matches = glob($path);
                if (!Val::isEmpty($matches)) {
                    $this->_system->run("cat {$matches[0]}");
                    $fanSpeed = $this->_system->response();
                    break;
                }
            }
        }
        return $fanSpeed . " RPM";
    }

    /**
     * Get the power consumption of the system.
     * 
     * This method returns the power consumption of the system by executing
     * the relevant command for the operating system. If the system is running
     * on Windows, it uses the WMIC command to get the ProcessorQueueLength.
     * If the system is running on Linux, it uses the "cat" command to get the
     * power_now value from the BAT0 power supply.
     * 
     * @return string The power consumption of the system.
     */
    public function getPowerConsumption()
    {
        return $this->traceMeasurement('getPowerConsumption', fn () => $this->readgetPowerConsumption());
    }

    protected function readgetPowerConsumption() {
        $powerConsumption = "";
        if (Str::sub(\php_uname(), 0, 7) == "Windows") {
            // Windows command for getting power consumption
            $command = "WMIC /Node:localhost PATH Win32_PerfFormattedData_PerfOS_System GET ProcessorQueueLength";
            $command = Dev::apply(
                'machine.power.command',
                $command
            );
            $this->_system->run($command);
            $powerConsumption = $this->_system->response();
        } else {
            // Linux command for getting power consumption
            $potentialPaths = [
                "/sys/class/power_supply/BAT0/power_now",
                "/sys/class/power_supply/BAT0/energy_now",
                "/sys/class/power_supply/BAT1/power_now",
                "/sys/class/power_supply/BAT1/energy_now",
            ];

            $potentialPaths = Dev::apply(
                'machine.power.paths',
                $potentialPaths
            );

            foreach ($potentialPaths as $path) {
                $matches = glob($path);
                if (!Val::isEmpty($matches)) {
                    $this->_system->run("cat {$matches[0]}");
                    $powerConsumption = $this->_system->response();
                    break;
                }
            }
        }
        return $powerConsumption . " W";
    }
}
