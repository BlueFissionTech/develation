<?php

namespace BlueFission;

use BlueFission\Val;
use BlueFission\Num;
use BlueFission\Arr;
use BlueFission\Behavioral\Behaviors\Event;
use DateTime;
use DateTimeZone;
use DateTimeImmutable;
use DateTimeInterface;
use DateInterval;

class Date extends Val implements IVal
{
    protected $_type = DataTypes::DATETIME;

    /**
     * @var string $_format The format of the date
     */
    protected $_format = "c"; //"Y-m-d H:i:s";

    /**
     * @var string $_timezone The timezone of the date
     */
    protected $_timezone = "UTC";

    /** The caller's explicit timezone, retained across value reads and updates. */
    private ?DateTimeZone $_explicitTimezone = null;

    /**
     * @var DateTime $_datetime the DateTime object containing the date and managing most date operations
     */
    protected $_datetime;

    /**
     * @var mixed $_value The value of the date
     */
    protected $_value = null;

    /** Whether _value is bound to an external variable through ref(). */
    private bool $_valueIsReference = false;

    /**
     * Date constructor.
     *
     * @param mixed|null $value The value to set, if any
     */
    public function __construct($value = null, $timezone = null)
    {
        $value = self::independentInput($value);
        parent::__construct($value);

        $this->_value = $this->_data;

        $this->setValue($value, $timezone);
        // Register date Array changes as changes to Date object
        $this->_data->behavior(new Event(Event::CHANGE), function ($behavior) {
            $this->_datetime = new DateTimeImmutable($this->timestamp());
            $this->_timezone = $this->_datetime->getTimezone()->getName();
            $this->_value = $this->val();
        });
        $this->echo($this->_data, [Event::CHANGE]);
    }

    private function setValue($value = null, $timezone = null): void
    {
        if ($timezone instanceof DateTimeZone) {
            $this->_explicitTimezone = $timezone;
        } elseif (is_string($timezone) && $timezone !== '') {
            $this->_explicitTimezone = new DateTimeZone($timezone);
        }

        $value = self::independentInput($value);
        
        if ($value instanceof DateTime) {
            $this->_datetime = $value;
        } elseif (is_int($value)) {
            // An epoch is an instant, not a wall time in the process timezone.
            $this->_datetime = new DateTime(date('Y-m-d H:i:s', (int)$this->timestamp($value)));
        } elseif (isset($value) && $this->_explicitTimezone) {
             $this->_datetime = new DateTimeImmutable($value, $this->_explicitTimezone);
        } else {
            if (isset($value) && $this->isValidTimestamp($value)) {
                $value = date('Y-m-d H:i:s', (int)$value);
            }
            $this->_datetime = new DateTimeImmutable($value ?? 'now', $this->_explicitTimezone);
        }
        
        $this->_timezone = $timezone ?? $this->_datetime->getTimezone()->getName();

        $this->_data = new Arr([
            'second' => $this->_datetime->format('s'),
            'minute' => $this->_datetime->format('i'),
            'hour' => $this->_datetime->format('G'),
            'day' => $this->_datetime->format('j'),
            'month' => $this->_datetime->format('n'),
            'year' => $this->_datetime->format('Y'),
            'timezone' => $this->_datetime->format('e'),
            'offset' => $this->_datetime->format('Z')
        ]);
    }

    private static function independentInput($value)
    {
        if ($value instanceof DateTimeInterface) {
            return DateTime::createFromInterface($value);
        }
        if ($value instanceof self) {
            $value->val();
            return DateTime::createFromInterface($value->datetime);
        }
        if ($value instanceof DateTime) {
            return $value;
        }
        if (is_object($value)) {
            throw new \InvalidArgumentException('Date value must be a date, timestamp, or parseable string.');
        }

        return $value;
    }

    /**
 * Magic getter for the internal DateTime object.
 *
 * @param string $name
 * @return DateTime|null
 */
    public function __get($name)
    {
        if ($name === 'datetime') {
            return $this->_datetime;
        }
    }



    /**
 * Gets or sets the formatted date value.
 *
 * @param mixed|null $value The new date value (optional)
 * @return mixed|string|$this The formatted date or self if setting
 */
    public function val($value = null): mixed
    {
        if ($value) {

            $value = self::independentInput($value);

            parent::val($value);

            $this->_value = $this->_data;

            $this->setValue($value);

            return $this;
        }

        $this->setValue($this->_value);

        return $this->_datetime->format($this->_format);
    }

    /** Add whole local calendar days in the current named timezone. */
    public function addCalendarDays(int $days): self
    {
        $this->val();
        if ($days === 0) {
            return $this;
        }

        $interval = new DateInterval('P' . ltrim((string)$days, '-') . 'D');
        $interval->invert = $days < 0 ? 1 : 0;
        $next = (($this->_datetime instanceof DateTime) ? DateTimeImmutable::createFromMutable($this->_datetime) : $this->_datetime)->add($interval);
        $this->_value = $this->_valueIsReference
            ? $next->format($this->_format)
            : DateTime::createFromInterface($next);
        $this->setValue($this->_value);
        $this->trigger(Event::CHANGE);

        return $this;
    }

    public function cast(): IVal
    {
        if ($this->val()) {
            $this->_value = $this->val();
            $this->trigger(Event::CHANGE);
        }

        return $this;
    }


    /**
 * Clears the current date value and resets to epoch.
 *
 * @return IVal
 */
    public function clear(): IVAl
    {
        parent::clear();

        $this->_value = 0;

        // Set a default time of the beginning of the epoch
        $this->setValue($this->_value);

        return $this;
    }



    /**
 * References an external value to sync with the date object.
 *
 * @param mixed $value
 * @return IVal
 */
    public function ref(&$value): IVal
    {
        $this->alter($value);

        $this->_value = &$value;
        $this->_value = $this->val();
        $this->_valueIsReference = true;

        $this->setValue($this->_value);

        return $this;
    }

    /**
     * Snapshot the current date value.
     *
     * @param int|null $limit Maximum number of snapshots to retain.
     * @return IVal
     */
    public function snapshot(?int $limit = null): IVal
    {
        if (!is_null($limit)) {
            $this->_snapshotLimit = max(1, $limit);
        }

        $this->_snapshots[] = $this->_value;
        while (count($this->_snapshots) > $this->_snapshotLimit) {
            array_shift($this->_snapshots);
        }

        $this->_snapshot = $this->_value;

        return $this;
    }

    public function reset(): IVal
    {
        $this->_value = count($this->_snapshots) > 0 ? array_pop($this->_snapshots) : 0;
        $this->_snapshot = count($this->_snapshots) > 0 ? $this->_snapshots[count($this->_snapshots) - 1] : null;

        $this->setValue($this->_value);

        return $this;

    }

    /**
     * Checks is value is a date as a DateTime, parseable date string, or valid unix timestamp
    * Determines if the current value is a valid timestamp.
     * @param mixed $value
     *
     * @return bool
     */
    public function _is(): bool
    {
        return ($this->_datetime instanceof DateTime || $this->_datetime instanceof DateTimeImmutable)
            && self::isValidTimestamp($this->timestamp());
    }

    /**
     * Checks if a value is a valid unix timestamp
     *
     * @param  int  $timestamp the proposed unix timestamp
     * @return bool 		 true if the value is a valid unix timestamp
     */
    private static function isValidTimestamp($timestamp): bool
    {
        return is_numeric($timestamp)
            && ($timestamp <= PHP_INT_MAX)
            && ($timestamp >= ~PHP_INT_MAX)
            && ((string) (int) $timestamp === (string) $timestamp)
            && ($timestamp <= strtotime('+100 year'))  // Any timestamps too far in the future may be invalid
            && (date('U', $timestamp) === (string)$timestamp);
    }

    /**
     * Returns the timestamp value of the date.
     *
     * @param mixed|null $data Optional date input
     * @return int|null
     */

    public function _timestamp($data = null): int|null
    {
        if (is_null($data)) {
            $timestamp = $this->_datetime->getTimestamp();
        } elseif (Num::is($data)) {
            $timestamp = $this->isValidTimestamp($data) ? $data : null;
        } elseif ($data instanceof DateTimeInterface) {
            $timestamp = $data->getTimestamp();
        } elseif ($this->_explicitTimezone && is_string($data)) {
            try {
                $timestamp = (new DateTimeImmutable($data, $this->_explicitTimezone))->getTimestamp();
            } catch (\Exception) {
                $timestamp = null;
            }
        } else {
            $timestamp = strtotime($data) !== false ? strtotime($data) : null;
        }

        return $timestamp;
    }

    /**
     * Get the time
     *
     *
     * @param int|null $hours Hours to set
     * @param int|null $minutes Minutes to set
     * @param int|null $seconds Seconds to set
     * @return string The formatted time
     */
    public function time(): string
    {
        $arg_count = func_num_args();
        $format = 'H:i:s';
        $time = null;

        switch ($arg_count) {
            default:
            case 0:
                $time = $this->_datetime->format($format);
                break;
            case 1:
                $timestamp = $this->timestamp(func_get_arg(0));
                break;
            case 2:
                $timestamp = mktime(func_get_arg(0), func_get_arg(1), 0, $this->_data['month'], $this->_data['day'], $this->_data['year']);
                break;
            case 3:
                $timestamp = mktime(func_get_arg(0), func_get_arg(1), func_get_arg(2), $this->_data['month'], $this->_data['day'], $this->_data['year']);
                break;
        }

        if (Val::isNull($time)) {
            $time = date($format, $timestamp);
        }

        return $time;
    }

    /**
     * Returns the current date as a new instance.
     *
     * @return Date
     */
    public static function now()
    {
        return new Date();
    }

    /**
     * set the format for the date
     *
     * @param string|null $format The format to set
     * @return IVal | string The format
     */
    public function format(string $format = null): IVal | string
    {
        if (Val::isNull($format)) {
            return $this->_format;
        }

        $this->_format = $format;

        return $this;
    }

    /**
     * Format the current value as a timestamp.
     *
     * @param string $format
     * @return string
     */
    public function _formatTimestamp(string $format = 'Y-m-d'): string
    {
        $timestamp = $this->timestamp($this->_value);

        if (Val::isNull($timestamp)) {
            $timestamp = $this->timestamp();
        }

        return date($format, (int)$timestamp);
    }

    /**
     * Get the change between the current value and the snapshot
     *
     * @return mixed
     */
    public function delta()
    {
        return Date::diff($this->_snapshot, $this->_data);
    }

    /**
     * Get the date
     *
     * @param string|null $date Date string in the format specified in config
     * @param int|null $month Month to set
     * @param int|null $day Day to set
     * @return string The formatted date
     */
    public function date(): string
    {
        $arg_count = func_num_args();
        $date = null;

        $format = 'Y-m-d';

        switch ($arg_count) {
            default:
            case 0:
                $date = $this->_datetime->format($format);
                break;
            case 1:
                if (version_compare(PHP_VERSION, '5.3.0', '>=')) {
                    $timestamp = $this->timestamp(func_get_arg(0));
                } else {
                    $timestamp = strtotime(func_get_arg(0));
                }
                break;
            case 3:
                if (version_compare(PHP_VERSION, '5.2.0', '>=')) {
                    $date = DateTime::setDate(func_get_arg(0), func_get_arg(1), func_get_arg(2));
                    $timestamp = $date->getTimestamp();
                } else {
                    $timestamp = $timestamp = mktime(null, null, null, func_get_arg(0), func_get_arg(1), func_get_arg(2));
                }
                break;
        }


        if (Val::isNull($date)) {
            $date = date($format, $timestamp);
        }

        return $date;
    }

    /**
     * Calculates the difference between two times
     *
     * @param string $time1 The first time
     * @param string $time2 The second time
     * @param string $interval The interval to measure the difference in, defaults to 'seconds'
     *
     * @return float The difference between the two times
     */
    public function _diff($time2, $interval = null): float
    {
        if (Val::isNull($interval)) {
            $interval = 'seconds';
        }
        $a = $this->timestamp();
        $b = $this->timestamp($time2);
        $difference = (($a > $b) ? ($a - $b) : ($b - $a));

        $div = 1;
        switch ($interval) {
            case 'years':
                $div *= 12;
                // no break
            case 'months':
                $div *= 4;
                // no break
            case 'weeks':
                $div *= 30;
                // no break
            case 'days':
                $div *= 24;
                // no break
            case 'hours':
                $div *= 60;
                // no break
            case 'minutes':
                $div *= 60;
                // no break
            default:
            case 'seconds':
                $div *= 1;
                break;
        }

        $output = ($difference / $div);
        return $output;
    }

    /**
     * Returns the string representation of the class instance.
     * @return string
     */
    public function __toString(): string
    {
        return $this->val();
    }
}
