<?php

namespace BlueFission\Tests\Examples;

use BlueFission\Net\HTTP;
use PHPUnit\Framework\TestCase;

class ExamplesSmokeTest extends TestCase
{
    public function testRunnableExamplesProduceExpectedOutput(): void
    {
        $workflow = HTTP::jsonDecode($this->runExample(['examples/helpers/workflow.php']));

        $this->assertSame('=== DevElation helper workflow ===', $workflow['title']);
        $this->assertSame(3, $workflow['name_count']);
        $this->assertTrue($workflow['source_file_exists']);
        $this->assertTrue($workflow['source_file_reachable']);
        $this->assertContains('names.txt', $workflow['fixture_entries']);
        $this->assertSame('Ada Lovelace', $workflow['collection_name_summaries'][0]['name']);
        $this->assertSame(0, $workflow['collection_name_summaries'][0]['index']);
        $this->assertSame('ada-lovelace', $workflow['collection_name_summaries'][0]['slug']);
        $this->assertTrue($workflow['admin_match']);
        $this->assertTrue($workflow['enabled_flag']);
        $this->assertSame('HTTP/1.1 200 OK', $workflow['status_line']);
        $this->assertSame('Example%20Report.md', $workflow['encoded_path_segment']);

        $packet = HTTP::jsonDecode($this->runExample(['examples/http/api_packet.php']));

        $this->assertSame('GET', $packet['request']['method']);
        $this->assertSame('https', $packet['request']['scheme']);
        $this->assertSame('api.example.test', $packet['request']['host']);
        $this->assertSame('Example%20Report.md', $packet['request']['path_segment']);
        $this->assertSame('HTTP/1.1 202 Accepted', $packet['expected_response']['status']);
        $this->assertStringStartsWith('api-example:', $packet['content_id']);

        $cli = $this->runExample([
            'examples/cli/report.php',
            '--limit',
            '2',
            '--delay',
            '0',
            '--title',
            'Smoke Report',
        ]);

        $this->assertStringContainsString('Smoke Report', $cli);
        $this->assertStringContainsString('Item 1', $cli);
        $this->assertStringContainsString('total: 2', $cli);

        $game = $this->runExample(['examples/game/gangs.php', 'script']);

        $this->assertStringContainsString('Scripted DevElation Gangs simulation.', $game);
        $this->assertStringContainsString('Player territory=', $game);
        $this->assertStringContainsString('Rival  territory=', $game);
        $this->assertStringContainsString('Statements recorded:', $game);
        $this->assertStringContainsString('Exchange records:', $game);
        $this->assertStringContainsString('Recap:', $game);

        $thermostat = $this->runExample(['examples/cybernetics/thermostat.php']);

        $this->assertStringContainsString('Thermostat feedback demonstration', $thermostat);
        $this->assertStringContainsString('action=heat', $thermostat);
        $this->assertStringContainsString('action=hold', $thermostat);
        $this->assertStringContainsString('actuation acknowledgement alone is not proof', $thermostat);

        $smartHome = $this->runExample(['examples/cybernetics/smart_home_security.php']);

        $this->assertStringContainsString('Smart-home and home-security demonstration', $smartHome);
        $this->assertStringContainsString('mode: armed-away', $smartHome);
        $this->assertStringContainsString('alarm: active', $smartHome);
        $this->assertStringContainsString('alarm activated', $smartHome);
        $this->assertStringContainsString('entry lights on', $smartHome);
        $this->assertStringContainsString('No real devices or external services were contacted.', $smartHome);


        $stateMachineFeedback = $this->runExample(['examples/cybernetics/state_machine_feedback.php']);

        $this->assertStringContainsString('StateMachine and Operation feedback composition', $stateMachineFeedback);
        $this->assertStringContainsString('Normal state: operation=executed', $stateMachineFeedback);
        $this->assertStringContainsString('Maintenance state: operation=blocked', $stateMachineFeedback);
        $this->assertStringContainsString('Trace records: 2', $stateMachineFeedback);

        $todo = $this->runExample(['examples/todo/index.php']);

        $this->assertStringContainsString('<title>DevElation Todo List</title>', $todo);
        $this->assertStringContainsString('Session-backed list using DevElation Session storage', $todo);
        $this->assertStringContainsString('table class="dev_table"', $todo);
        $this->assertStringNotContainsString('{$', $todo);
        $this->assertStringNotContainsString('{@', $todo);

        $comments = $this->runExample(['examples/comments/index.php']);

        $this->assertStringContainsString('<title>DevElation Comment Thread</title>', $comments);
        $this->assertStringContainsString('Thread backed by DevElation Session storage', $comments);
        $this->assertStringContainsString('table class="dev_table"', $comments);
        $this->assertStringNotContainsString('{$', $comments);
        $this->assertStringNotContainsString('{@', $comments);
    }

    private function runExample(array $arguments): string
    {
        $pipes = [];
        $process = proc_open(
            array_merge([PHP_BINARY], $arguments),
            [
                1 => ['pipe', 'w'],
                2 => ['pipe', 'w'],
            ],
            $pipes,
            $this->projectRoot()
        );

        $this->assertIsResource($process);

        $output = stream_get_contents($pipes[1]);
        $error = stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);

        $status = proc_close($process);

        $this->assertSame(0, $status, $error);

        return $output;
    }

    private function projectRoot(): string
    {
        return dirname(__DIR__, 2);
    }
}
