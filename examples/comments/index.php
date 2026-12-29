<?php

declare(strict_types=1);

require __DIR__ . '/../support.php';

use BlueFission\HTML\Template;
use BlueFission\HTML\Form;
use BlueFission\HTML\Table;
use BlueFission\Date;
use BlueFission\Num;
use BlueFission\Str;
use BlueFission\Arr;
use BlueFission\Data\Storage\Session;
use BlueFission\Prototypes\Activity;
use BlueFission\Prototypes\Macro;
use BlueFission\Prototypes\Operation;
use BlueFission\Prototypes\Statement;

// Backing store: DevElation Session storage for threads.
// This could be any IData/Storage (file, DB, spreadsheet adaptor) injected
// in place of Session to persist threads with the same interface.
$session = new Session(['name' => 'develation_comments']);
$session->activate()->read();

// Example logs are kept under .localappdata/examples so the package root stays tidy.
$logger = bf_example_logger('comments');

// Retrieve existing threads from the session object, defaulting to a basic structure.
$storedThreads = $session->field('threads');
$threadsArr = new Arr($storedThreads ?? ['main' => []]);

if (!$threadsArr->hasKey('main')) {
    $threadsArr->set('main', []);
}

$action = bf_example_input('action');

if (Str::match($action, 'add', Str::IGNORE_CASE)) {
    $author = bf_example_input('author');
    $body = bf_example_input('body');
    if ($body !== '') {
        $id = bf_example_id('comment');
        $main = new Arr($threadsArr->get('main'));
        $comment = [
            'id' => $id,
            'author' => $author !== '' ? $author : 'anonymous',
            'body' => $body,
            'votes' => 0,
            'created_at' => Date::formatTimestamp(time(), 'Y-m-d H:i:s'),
        ];
        $activity = new Activity('comment.publish', exchange: [
            'payload' => $comment,
            'source' => $comment['author'],
            'target' => 'thread:main',
            'channel' => 'web-form',
            'delivery_status' => 'staged',
            'persistence' => 'session',
        ]);
        $operation = new Operation(
            Macro::crud('create', 'comments/main/' . $id, ['data' => $comment]),
            static function () use ($main, $threadsArr, $id, $comment): array {
                $main->set($id, $comment);
                $threadsArr->set('main', $main->val());
                return $comment;
            },
            static fn (mixed $result): Statement => new Statement([
                'subject' => 'comments/main/' . $result['id'],
                'predicate' => 'contains',
                'object' => $result,
                'modality' => 'assertion',
            ])
        );
        $operation->addExpectation(new Statement([
            'subject' => 'comments/main/' . $id,
            'predicate' => 'contains',
            'object' => $comment,
            'modality' => 'expectation',
        ]));
        $operation->execute();
        $activity->result($operation->result())
            ->deliveryStatus('staged')
            ->receipt(['kind' => 'session-write-staged', 'resource' => 'comments/main/' . $id])
            ->recordLifecycle('staged', meta: ['operation_status' => $operation->status()]);

        $logger->push("comment.created: {$comment['author']} – " . Str::truncate($comment['body'] ?? '', 80));
    }
} elseif (Str::match($action, 'upvote', Str::IGNORE_CASE)) {
    $id = bf_example_input('id');
    $main = new Arr($threadsArr->get('main'));
    if ($main->hasKey($id)) {
        $comment = $main->get($id);
        $comment['votes'] = Num::add((int)($comment['votes'] ?? 0), 1);
        $operation = new Operation(
            Macro::crud('update', 'comments/main/' . $id, ['data' => $comment]),
            static function () use ($main, $threadsArr, $id, $comment): array {
                $main->set($id, $comment);
                $threadsArr->set('main', $main->val());
                return $comment;
            }
        );
        $operation->addCondition([
            'name' => 'comment-exists',
            'resolver' => static fn (array $scope): bool => $main->hasKey($id),
        ]);
        if ($operation->canExecute()) {
            $operation->execute();
        }

        $logger->push("comment.upvoted: {$comment['id']} [votes={$comment['votes']}]");
    }
}

// Persist updated thread list. Swapping Session for another Storage/Data
// implementation does not change the rest of the controller logic.
$session->assign(['threads' => $threadsArr->val()]);
$session->write();

$template = new Template([
    'file' => 'thread.vibe',
    'template_directory' => __DIR__ . '/templates',
    'module_directory' => __DIR__ . '/templates',
]);

$viewData = [
    'title' => 'DevElation Comment Thread',
];

// Build add-comment form via HTML\Form.
$addForm = '';
$addForm .= Form::open('', 'comment_add', 'post');
$addForm .= Form::field('text', 'author', 'Name', '');
$addForm .= Form::field('textarea', 'body', 'Comment', '');
$addForm .= Form::field('hidden', 'action', '', 'add');
$addForm .= Form::field('submit', 'submit', '', 'Post comment');
$addForm .= Form::close();
$viewData['add_form'] = $addForm;

// Build table of comments via HTML\Table.
$items = Arr::make($threadsArr->get('main') ?? [])
    ->values()
    ->sort(function (array $a, array $b): int {
        if ($a['votes'] === $b['votes']) {
            return Str::compare($b['created_at'], $a['created_at']);
        }
        return $b['votes'] <=> $a['votes'];
    })
    ->val();

$count = Arr::size($items);
// Append space so Template::field() does not treat zero as empty.
$viewData['comment_count'] = $count . ' ';
$viewData['comment_label'] = Str::pluralize('comment');

$rows = [];
foreach ($items as $comment) {
    $actions = '';
    $actions .= Form::open('', 'comment_vote_' . $comment['id'], 'post', false, 'class="inline-form"');
    $actions .= Form::field('hidden', 'id', '', $comment['id']);
    $actions .= Form::field('hidden', 'action', '', 'upvote');
    $actions .= Form::field('submit', 'submit', '', '▲', false, '', false, ['class' => 'secondary']);
    $actions .= Form::close();

    $rows[] = [
        bf_example_html($comment['votes']),
        bf_example_html($comment['author'] . ' | ' . $comment['created_at']),
        bf_example_html($comment['body']),
        $actions,
    ];
}

$table = new Table([
    'columns' => 4,
    'headers' => ['Votes', 'Meta', 'Comment', 'Actions'],
]);
$table->content($rows);
$viewData['items_table'] = $table->render();

$template->assign($viewData);

echo $template->render();
