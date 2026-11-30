<?php

declare(strict_types=1);

use App\Mcp\Tools\GetProjectMembersTool;
use App\Services\RedmineService;
use Illuminate\Support\Facades\Http;
use Laravel\Mcp\Request;

beforeEach(function (): void {
    config(['redmine.base_url' => 'https://redmine.test', 'redmine.api_key' => 'key']);
});

it('lists project members with id, name and roles', function (): void {
    Http::fake([
        'redmine.test/projects/3/memberships.json*' => Http::response([
            'memberships' => [
                ['id' => 1, 'user' => ['id' => 5, 'name' => 'Alice Smith'], 'roles' => [['id' => 3, 'name' => 'Manager'], ['id' => 4, 'name' => 'Developer']]],
                ['id' => 2, 'user' => ['id' => 6, 'name' => 'Bob Jones'], 'roles' => [['id' => 4, 'name' => 'Developer']]],
            ],
            'total_count' => 2,
        ], 200),
    ]);

    $response = (new GetProjectMembersTool)->handle(new Request(['project_id' => 3]), new RedmineService);

    $text = $response->content()->toArray()['text'];

    expect($response->isError())->toBeFalse()
        ->and($text)->toContain('2 member(s) in project #3')
        ->and($text)->toContain('#5  Alice Smith  — Manager, Developer')
        ->and($text)->toContain('#6  Bob Jones  — Developer');
});

it('labels group memberships', function (): void {
    Http::fake([
        'redmine.test/projects/3/memberships.json*' => Http::response([
            'memberships' => [
                ['id' => 1, 'group' => ['id' => 20, 'name' => 'QA Team'], 'roles' => [['id' => 5, 'name' => 'Reporter']]],
            ],
            'total_count' => 1,
        ], 200),
    ]);

    $response = (new GetProjectMembersTool)->handle(new Request(['project_id' => 3]), new RedmineService);

    expect($response->isError())->toBeFalse()
        ->and($response->content()->toArray()['text'])->toContain('#20  QA Team (group)  — Reporter');
});

it('skips memberships that have neither a user nor a group', function (): void {
    Http::fake([
        'redmine.test/projects/3/memberships.json*' => Http::response([
            'memberships' => [
                ['id' => 1, 'user' => ['id' => 5, 'name' => 'Alice Smith'], 'roles' => [['id' => 4, 'name' => 'Developer']]],
                ['id' => 2, 'roles' => [['id' => 4, 'name' => 'Developer']]],
            ],
            'total_count' => 2,
        ], 200),
    ]);

    $response = new GetProjectMembersTool()->handle(new Request(['project_id' => 3]), new RedmineService);

    $memberLines = array_filter(
        explode("\n", (string) $response->content()->toArray()['text']),
        fn (string $line): bool => str_starts_with($line, '•'),
    );

    expect($response->isError())->toBeFalse()
        ->and($memberLines)->toHaveCount(1)
        ->and(implode("\n", $memberLines))->toContain('#5  Alice Smith  — Developer');
});

it('shows pagination hint when more members exist', function (): void {
    Http::fake([
        'redmine.test/projects/3/memberships.json*' => Http::response([
            'memberships' => [
                ['id' => 1, 'user' => ['id' => 5, 'name' => 'Alice Smith'], 'roles' => []],
            ],
            'total_count' => 150,
        ], 200),
    ]);

    $response = (new GetProjectMembersTool)->handle(
        new Request(['project_id' => 3, 'offset' => 0, 'limit' => 1]),
        new RedmineService,
    );

    $text = $response->content()->toArray()['text'];

    expect($response->isError())->toBeFalse()
        ->and($text)->toContain('150 total')
        ->and($text)->toContain('offset=1')
        ->and($text)->toContain('no roles');

    Http::assertSent(fn ($req): bool => str_contains((string) $req->url(), 'offset=0')
        && str_contains((string) $req->url(), 'limit=1')
    );
});

it('returns message when project has no members', function (): void {
    Http::fake(['redmine.test/projects/3/memberships.json*' => Http::response(['memberships' => [], 'total_count' => 0], 200)]);

    $response = (new GetProjectMembersTool)->handle(new Request(['project_id' => 3]), new RedmineService);

    expect($response->isError())->toBeFalse()
        ->and($response->content()->toArray()['text'])->toContain('No members found for project #3');
});

it('returns error on api failure', function (): void {
    Http::fake(['redmine.test/projects/3/memberships.json*' => Http::response(null, 403)]);

    $response = (new GetProjectMembersTool)->handle(new Request(['project_id' => 3]), new RedmineService);

    expect($response->isError())->toBeTrue()
        ->and($response->content()->toArray()['text'])->toContain('Failed to retrieve project members');
});
