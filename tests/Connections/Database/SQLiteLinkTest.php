<?php

namespace BlueFission\Tests\Connections\Database;

use BlueFission\Connections\Database\SQLiteLink;
use BlueFission\Tests\Support\TestEnvironment;

require_once __DIR__ . '/../../Support/TestEnvironment.php';

class SQLiteLinkTest extends \PHPUnit\Framework\TestCase
{
    private array $links = [];
    private array $tempDirectories = [];

    protected function setUp(): void
    {
        if (!class_exists('SQLite3')) {
            $this->markTestSkipped('SQLiteLink tests require the sqlite3 extension');
        }
    }

    protected function tearDown(): void
    {
        foreach ($this->links as $link) {
            if ($link instanceof SQLiteLink) {
                $link->close();
            }
        }

        foreach ($this->tempDirectories as $directory) {
            TestEnvironment::removeDir($directory);
        }
    }

    public function testUsesDistinctConnectionsForDifferentDatabasePaths(): void
    {
        [$databaseA, $databaseB] = $this->databasePair();

        $linkA = $this->linkFor($databaseA);
        $linkB = $this->linkFor($databaseB);

        $this->assertNotSame($linkA->connection(), $linkB->connection());

        $this->assertTrue($linkA->connection()->exec('CREATE TABLE alpha (id INTEGER PRIMARY KEY, name TEXT)'));
        $this->assertTrue(SQLiteLink::tableExists('alpha', $databaseA));
        $this->assertFalse(SQLiteLink::tableExists('alpha', $databaseB));

        $this->assertTrue($linkB->connection()->exec('CREATE TABLE beta (id INTEGER PRIMARY KEY, body TEXT)'));
        $this->assertFalse(SQLiteLink::tableExists('beta', $databaseA));
        $this->assertTrue(SQLiteLink::tableExists('beta', $databaseB));
    }

    public function testSwitchesConnectionsWhenDatabaseChangesOnSameInstance(): void
    {
        [$databaseA, $databaseB] = $this->databasePair();

        $link = $this->linkFor($databaseA);
        $connectionA = $link->connection();

        $this->assertTrue($connectionA->exec('CREATE TABLE alpha (id INTEGER PRIMARY KEY, name TEXT)'));

        $link->database($databaseB);
        $link->open();

        $connectionB = $link->connection();

        $this->assertNotSame($connectionA, $connectionB);
        $this->assertTrue($connectionB->exec('CREATE TABLE beta (id INTEGER PRIMARY KEY, body TEXT)'));

        $this->assertTrue(SQLiteLink::tableExists('alpha', $databaseA));
        $this->assertFalse(SQLiteLink::tableExists('alpha', $databaseB));
        $this->assertFalse(SQLiteLink::tableExists('beta', $databaseA));
        $this->assertTrue(SQLiteLink::tableExists('beta', $databaseB));
    }

    public function testSuccessfulRawQueryReportsSuccess(): void
    {
        [$database] = $this->databasePair();
        $link = $this->linkFor($database);

        $link->query('SELECT 1');

        $this->assertSame(SQLiteLink::STATUS_SUCCESS, $link->status());
    }

    public function testFailedRawQueryPreservesSqliteError(): void
    {
        [$database] = $this->databasePair();
        $link = $this->linkFor($database);

        $link->query('SELECT * FROM missing_table');

        $this->assertStringContainsString('no such table', $link->status());
    }

    public function testBoundQueryPreservesQuotedAndTypedValues(): void
    {
        [$database] = $this->databasePair();
        $link = $this->linkFor($database);
        $link->query('CREATE TABLE fixture (label TEXT, count INTEGER, enabled INTEGER, optional TEXT)');

        $link->query(
            'INSERT INTO fixture (label, count, enabled, optional) VALUES (?, ?, ?, ?)',
            ["O'Reilly", 7, false, null]
        );

        $this->assertSame(SQLiteLink::STATUS_SUCCESS, $link->status());
        $row = $link->query('SELECT label, count, enabled, optional FROM fixture')->result()->fetchArray(SQLITE3_ASSOC);
        $this->assertSame("O'Reilly", $row['label']);
        $this->assertSame(7, $row['count']);
        $this->assertSame(0, $row['enabled']);
        $this->assertNull($row['optional']);
    }

    public function testNamedBindingsAndMissingValuesHaveExplicitOutcomes(): void
    {
        [$database] = $this->databasePair();
        $link = $this->linkFor($database);
        $link->query('CREATE TABLE fixture (label TEXT)');

        $link->query('INSERT INTO fixture (label) VALUES (:label)', ['label' => 'named']);
        $this->assertSame(SQLiteLink::STATUS_SUCCESS, $link->status());

        $link->query('INSERT INTO fixture (label) VALUES (?)', []);
        $this->assertNotSame(SQLiteLink::STATUS_SUCCESS, $link->status());

        $link->query('INSERT INTO fixture (label) VALUES (?)', [['unsupported']]);
        $this->assertNotSame(SQLiteLink::STATUS_SUCCESS, $link->status());

        $link->query('INSERT INTO fixture (label) VALUES (?)', null);
        $this->assertNotSame(SQLiteLink::STATUS_SUCCESS, $link->status());

        $link->query('INSERT INTO fixture (label) VALUES (:label)', ['missing' => 'value']);
        $this->assertNotSame(SQLiteLink::STATUS_SUCCESS, $link->status());
        $this->assertSame(1, $link->query('SELECT COUNT(*) AS total FROM fixture')->result()->fetchArray(SQLITE3_ASSOC)['total']);
    }

    public function testClosingSharedLinkDoesNotInvalidatePeerAndCanReopen(): void
    {
        [$database] = $this->databasePair();
        $linkA = $this->linkFor($database);
        $linkB = $this->linkFor($database);

        $this->assertSame($linkA->connection(), $linkB->connection());

        $linkA->close();

        $this->assertTrue($linkB->connection()->exec('CREATE TABLE shared_probe (id INTEGER PRIMARY KEY)'));
        $this->assertTrue(SQLiteLink::tableExists('shared_probe', $database));

        $linkA->open();

        $this->assertSame(SQLiteLink::STATUS_CONNECTED, $linkA->status());
        $this->assertSame($linkA->connection(), $linkB->connection());
    }

    public function testReplacingAndClosingLinkFinalizesOwnedResultsWithoutClosingSharedConnection(): void
    {
        [$database] = $this->databasePair();
        $link = $this->linkFor($database);
        $peer = $this->linkFor($database);

        $link->query('SELECT 1 AS value UNION ALL SELECT 2 AS value');
        $firstResult = $link->result();
        $this->assertSame(1, $firstResult->fetchArray(SQLITE3_ASSOC)['value']);

        $link->query('SELECT ? AS value', [3]);
        $secondResult = $link->result();
        $this->assertSame(3, $secondResult->fetchArray(SQLITE3_ASSOC)['value']);
        try {
            $firstResult->fetchArray(SQLITE3_ASSOC);
            $this->fail('Replacing the result should finalize the prior link-owned cursor.');
        } catch (\Error $exception) {
            $this->assertStringContainsString('already closed', $exception->getMessage());
        }

        $link->close();
        $this->assertNull($link->result());
        try {
            $secondResult->fetchArray(SQLITE3_ASSOC);
            $this->fail('Closing the link should finalize its current cursor.');
        } catch (\Error $exception) {
            $this->assertStringContainsString('already closed', $exception->getMessage());
        }

        $this->assertSame(4, $peer->query('SELECT 4 AS value')->result()->fetchArray(SQLITE3_ASSOC)['value']);
    }
    private function linkFor(string $database): SQLiteLink
    {
        $link = new SQLiteLink(['database' => $database]);
        $link->open();
        $this->links[] = $link;

        return $link;
    }

    private function databasePair(): array
    {
        $directory = TestEnvironment::tempDir('sqlite_link');
        $this->tempDirectories[] = $directory;

        return [
            $directory . DIRECTORY_SEPARATOR . 'alpha.sqlite',
            $directory . DIRECTORY_SEPARATOR . 'beta.sqlite',
        ];
    }
}
