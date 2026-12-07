<?php

namespace BlueFission\Tests\Data\Storage\Structure;

use BlueFission\Behavioral\Behaviors\Action;
use BlueFission\Behavioral\Behaviors\Event;
use BlueFission\Behavioral\Behaviors\Meta;
use BlueFission\Connections\Database\SQLiteLink;
use BlueFission\Data\Storage\Structure\SQLiteScaffold;
use BlueFission\Data\Storage\Structure\SQLiteStructure;
use BlueFission\Tests\Support\TestEnvironment;
use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../../../Support/TestEnvironment.php';

class SQLiteScaffoldTest extends TestCase
{
    private array $links = [];
    private array $tempDirectories = [];

    protected function setUp(): void
    {
        if (!class_exists('SQLite3')) {
            $this->markTestSkipped('SQLiteScaffold tests require the sqlite3 extension');
        }
    }

    protected function tearDown(): void
    {
        foreach ($this->links as $link) {
            $link->close();
        }

        foreach ($this->tempDirectories as $directory) {
            TestEnvironment::removeDir($directory);
        }
    }

    public function testBorrowedConnectionSelectsTargetAndRemainsOpen(): void
    {
        $directory = TestEnvironment::tempDir('sqlite_scaffold');
        $this->tempDirectories[] = $directory;
        $target = $directory . DIRECTORY_SEPARATOR . 'target.sqlite';
        $other = $directory . DIRECTORY_SEPARATOR . 'other.sqlite';
        $link = $this->linkFor($target);
        $otherLink = $this->linkFor($other);
        $connection = $link->connection();
        $events = [];
        foreach ([Event::CREATED, Event::DELETED, Event::FAILURE] as $event) {
            $link->when($event, function ($behavior, $meta) use (&$events): void {
                $this->assertInstanceOf(Meta::class, $meta);
                $events[] = [
                    'event' => $behavior->name(),
                    'when' => $meta->when->name(),
                    'info' => $meta->info,
                    'data' => $meta->data,
                ];
            });
        }

        ob_start();
        try {
            SQLiteScaffold::create('fixture', function (SQLiteStructure $structure): void {
                $structure->text('label');
            }, $link);
            $this->assertSame(SQLiteLink::STATUS_SUCCESS, $link->status());
            $this->assertTrue(SQLiteLink::tableExists('fixture', $target));
            $this->assertFalse(SQLiteLink::tableExists('fixture', $other));

            try {
                SQLiteScaffold::create('fixture', function (SQLiteStructure $structure): void {
                    $structure->text('label');
                }, $link);
                $this->fail('A failed borrowed create should throw a catchable exception.');
            } catch (\RuntimeException $failure) {
                $this->assertStringContainsString('already exists', $failure->getMessage());
            }
            $this->assertNotSame(SQLiteLink::STATUS_SUCCESS, $link->status());

            SQLiteScaffold::delete('fixture', $link);
            $this->assertSame(SQLiteLink::STATUS_SUCCESS, $link->status());
            $this->assertFalse(SQLiteLink::tableExists('fixture', $target));
            $this->assertSame($connection, $link->connection());
            $this->assertSame(SQLiteLink::STATUS_SUCCESS, $link->query('SELECT 1')->status());
            $this->assertSame(SQLiteLink::STATUS_CONNECTED, $otherLink->status());
            $this->assertSame('', ob_get_contents());
            $this->assertSame([
                [
                    'event' => Event::CREATED,
                    'when' => Action::CREATE,
                    'info' => SQLiteLink::STATUS_SUCCESS,
                    'data' => ['entity' => 'fixture', 'operation' => 'create'],
                ],
                [
                    'event' => Event::FAILURE,
                    'when' => Action::CREATE,
                    'info' => $events[1]['info'],
                    'data' => ['entity' => 'fixture', 'operation' => 'create'],
                ],
                [
                    'event' => Event::DELETED,
                    'when' => Action::DELETE,
                    'info' => SQLiteLink::STATUS_SUCCESS,
                    'data' => ['entity' => 'fixture', 'operation' => 'delete'],
                ],
            ], $events);
            $this->assertNotSame(SQLiteLink::STATUS_SUCCESS, $events[1]['info']);
        } finally {
            ob_end_clean();
        }
    }

    public function testBorrowedConnectionDoesNotCommitHostTransaction(): void
    {
        $directory = TestEnvironment::tempDir('sqlite_scaffold');
        $this->tempDirectories[] = $directory;
        $link = $this->linkFor($directory . DIRECTORY_SEPARATOR . 'transaction.sqlite');
        $connection = $link->connection();

        $this->assertTrue($connection->exec('BEGIN'));
        ob_start();
        try {
            SQLiteScaffold::create('fixture', function (SQLiteStructure $structure): void {
                $structure->text('label');
            }, $link);
            $this->assertSame('', ob_get_contents());
        } finally {
            ob_end_clean();
        }

        $this->assertTrue($connection->exec('ROLLBACK'));
        $this->assertSame($connection, $link->connection());
        $this->assertFalse(SQLiteLink::tableExists('fixture', $directory . DIRECTORY_SEPARATOR . 'transaction.sqlite'));
    }

    public function testBorrowedDeleteCanBeRolledBackByHost(): void
    {
        $directory = TestEnvironment::tempDir('sqlite_scaffold');
        $this->tempDirectories[] = $directory;
        $database = $directory . DIRECTORY_SEPARATOR . 'delete_rollback.sqlite';
        $link = $this->linkFor($database);
        $connection = $link->connection();
        $link->query('CREATE TABLE fixture (label TEXT)');
        $this->assertSame(SQLiteLink::STATUS_SUCCESS, $link->status());

        $events = [];
        $link->when(Event::DELETED, function ($behavior, $meta) use (&$events): void {
            $this->assertInstanceOf(Meta::class, $meta);
            $events[] = [
                'event' => $behavior->name(),
                'when' => $meta->when->name(),
                'info' => $meta->info,
                'data' => $meta->data,
            ];
        });

        $this->assertTrue($connection->exec('BEGIN'));
        ob_start();
        try {
            SQLiteScaffold::delete('fixture', $link);
            $this->assertSame(SQLiteLink::STATUS_SUCCESS, $link->status());
            $this->assertFalse(SQLiteLink::tableExists('fixture', $database));
            $this->assertSame('', ob_get_contents());
        } finally {
            ob_end_clean();
        }

        $this->assertTrue($connection->exec('ROLLBACK'));
        $this->assertTrue(SQLiteLink::tableExists('fixture', $database));
        $this->assertSame($connection, $link->connection());
        $this->assertSame(SQLiteLink::STATUS_SUCCESS, $link->query('SELECT 1')->status());
        $this->assertSame([[
            'event' => Event::DELETED,
            'when' => Action::DELETE,
            'info' => SQLiteLink::STATUS_SUCCESS,
            'data' => ['entity' => 'fixture', 'operation' => 'delete'],
        ]], $events);
    }

    public function testFailedBorrowedCreateEmitsMetadataAndThrowsForThatOperation(): void
    {
        $directory = TestEnvironment::tempDir('sqlite_scaffold');
        $this->tempDirectories[] = $directory;
        $link = $this->linkFor($directory . DIRECTORY_SEPARATOR . 'failure.sqlite');

        $failures = [];
        $link->when(Event::FAILURE, function ($behavior, $meta) use (&$failures): void {
            $failures[] = $meta;
        });

        SQLiteScaffold::create('fixture', function (SQLiteStructure $structure): void {
            $structure->text('label');
        }, $link);

        $exception = null;
        try {
            SQLiteScaffold::create('fixture', function (SQLiteStructure $structure): void {
                $structure->text('label');
            }, $link);
        } catch (\RuntimeException $failure) {
            $exception = $failure;
        }

        $this->assertInstanceOf(\RuntimeException::class, $exception);
        $this->assertStringContainsString('already exists', $exception->getMessage());
        $this->assertCount(1, $failures);
        $this->assertInstanceOf(Meta::class, $failures[0]);
        $this->assertSame(Action::CREATE, $failures[0]->when->name());
        $this->assertSame(['entity' => 'fixture', 'operation' => 'create'], $failures[0]->data);
        $this->assertStringContainsString('already exists', $failures[0]->info);

        $this->assertSame(SQLiteLink::STATUS_SUCCESS, $link->query('SELECT 1')->status());
        $this->assertStringContainsString('already exists', $exception->getMessage());
    }

    private function linkFor(string $database): SQLiteLink
    {
        $link = new SQLiteLink(['database' => $database]);
        $link->open();
        $this->links[] = $link;

        return $link;
    }
}
