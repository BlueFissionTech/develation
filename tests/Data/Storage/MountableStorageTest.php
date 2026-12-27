<?php

namespace BlueFission\Tests\Data\Storage;

use BlueFission\Data\Storage\Cookie;
use BlueFission\Data\Storage\Local;
use BlueFission\Data\Storage\Memory;
use BlueFission\Data\Storage\Spreadsheet;
use BlueFission\Data\Storage\Session;
use PHPUnit\Framework\TestCase;

final class MountableStorageTest extends TestCase
{
    use MountableStorageContract;

    public function testLocalStorageExposesTopLevelRecords(): void
    {
        $storage = new Local();
        $storage->activate();
        $storage->contents([
            'alpha' => ['value' => 1],
            'beta' => 'two',
            'gamma' => null,
        ]);
        $storage->write();

        $items = $storage->mountContents();
        $this->assertMountDescriptorContract($items);

        $this->assertSame(['alpha', 'beta', 'gamma'], array_keys($items));
        $this->assertSame('storage/record', $items['alpha']['type']);
        $this->assertSame(['value' => 1], $items['alpha']['payload']);
        $this->assertNull($items['gamma']['payload']);
    }

    public function testLocalStorageSupportsKeyAddressingAndPagination(): void
    {
        $storage = new Local();
        $storage->activate();
        $storage->contents(['alpha' => 1, 'beta' => 2, 'gamma' => 3]);
        $storage->write();

        $this->assertSame(['beta'], array_keys($storage->mountContents('beta')));
        $this->assertSame(['beta'], array_keys($storage->mountContents(null, ['offset' => 1, 'limit' => 1])));
        $this->assertSame([], $storage->mountContents('missing'));
    }

    public function testMemoryStorageExposesDecodedRecordsWithoutChangingReadPosition(): void
    {
        $storage = new Memory(['target' => 'memory']);
        $storage->activate();
        $storage->contents(['alpha' => 1, 'beta' => ['value' => 2]]);
        $storage->write();

        $items = $storage->mountContents(null, ['offset' => 1]);
        $this->assertMountDescriptorContract($items);
        $this->assertSame(['beta'], array_keys($items));
        $this->assertSame(['value' => 2], $items['beta']['payload']);

        $storage->read();
        $this->assertSame(['alpha' => 1, 'beta' => ['value' => 2]], $storage->contents());
    }

    public function testMemoryStorageExposesScalarPayloadAsValueRecord(): void
    {
        $storage = new Memory(['target' => 'memory']);
        $storage->activate();
        $storage->contents('single value');
        $storage->write();

        $items = $storage->mountContents();
        $this->assertSame(['value'], array_keys($items));
        $this->assertSame('single value', $items['value']['payload']);
    }


    public function testCookieMountPreservesAnEmptyStringValue(): void
    {
        $key = 'develation_mount_empty';
        $existed = array_key_exists($key, $_COOKIE);
        $previous = $_COOKIE[$key] ?? null;
        $_COOKIE[$key] = '';

        try {
            $storage = new Cookie(['name' => $key]);
            $storage->activate();
            $items = $storage->mountContents();
            $this->assertMountDescriptorContract($items);

            $this->assertSame([$key], array_keys($items));
            $this->assertSame('', $items[$key]['payload']);
        } finally {
            if ($existed) {
                $_COOKIE[$key] = $previous;
            } else {
                unset($_COOKIE[$key]);
            }
        }
    }

    public function testCookieActivationDoesNotCreateAnUnsavedPlaceholder(): void
    {
        $key = 'develation_cookie_placeholder';
        $existed = array_key_exists($key, $_COOKIE);
        $previous = $_COOKIE[$key] ?? null;
        unset($_COOKIE[$key]);

        try {
            $storage = new Cookie(['name' => $key]);
            $storage->activate();
            $this->assertArrayNotHasKey($key, $_COOKIE);
            $this->assertNull($storage->contents());
        } finally {
            if ($existed) {
                $_COOKIE[$key] = $previous;
            } else {
                unset($_COOKIE[$key]);
            }
        }
    }

    public function testCookieRoundTripsFalseyValues(): void
    {
        $key = 'develation_cookie_falsey';
        $existed = array_key_exists($key, $_COOKIE);
        $previous = $_COOKIE[$key] ?? null;

        try {
            foreach ([false, 0, '', '0'] as $value) {
                $storage = new Cookie(['name' => $key]);
                $storage->activate();
                $storage->contents($value);
                $storage->write();
                $this->assertSame('Success.', $storage->status());
                $storage->read();
                $this->assertSame($value, $storage->contents());
            }
        } finally {
            if ($existed) {
                $_COOKIE[$key] = $previous;
            } else {
                unset($_COOKIE[$key]);
            }
        }
    }

    public function testActiveSessionWithoutConfiguredNameUsesTheExistingSession(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            self::markTestSkipped('An unrelated PHP session is already active.');
        }

        $previousName = session_name();
        $activeName = 'develation_' . bin2hex(random_bytes(5));
        if (session_name($activeName) === false || @session_start() === false) {
            session_name($previousName);
            self::markTestSkipped('PHP sessions cannot be started in this environment.');
        }

        try {
            $_SESSION[$activeName] = json_encode('active-session-value');
            $storage = new Session();
            $storage->activate();

            $items = $storage->mountContents();
            $this->assertMountDescriptorContract($items);

            $this->assertSame([$activeName], array_keys($items));
            $this->assertSame('active-session-value', $items[$activeName]['payload']);
        } finally {
            session_destroy();
            session_name($previousName);
        }
    }

    public function testActiveSessionRejectsAConflictingConfiguredName(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            self::markTestSkipped('An unrelated PHP session is already active.');
        }

        $previousName = session_name();
        $activeName = 'develation_' . bin2hex(random_bytes(5));
        if (session_name($activeName) === false || @session_start() === false) {
            session_name($previousName);
            self::markTestSkipped('PHP sessions cannot be started in this environment.');
        }

        try {
            $storage = new Session(['name' => $activeName . '_other']);
            $storage->activate();

            $this->assertSame(Session::STATUS_FAILED_INIT, $storage->status());
        } finally {
            session_destroy();
            session_name($previousName);
        }
    }

    public function testSpreadsheetMountsCsvRowsUsingHeaderNames(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'develation-');
        file_put_contents($path, "id,title\n1,First\n2,Second\n");

        try {
            $storage = new Spreadsheet(['location' => $path]);
            $storage->activate();
            $items = $storage->mountContents();
            $this->assertMountDescriptorContract($items);

            $this->assertSame([1, 2], array_keys($items));
            $this->assertSame(['id' => '1', 'title' => 'First'], $items['1']['payload']);
            $this->assertSame(['id' => '2', 'title' => 'Second'], $items['2']['payload']);
        } finally {
            @unlink($path);
        }
    }
}
