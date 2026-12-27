<?php

use App\Http\Resources\Linear\AttachmentResource;
use App\Http\Resources\Linear\CommentResource;
use App\Http\Resources\Linear\IssueHistoryResource;
use App\Http\Resources\Linear\IssueResource;
use App\Http\Resources\Linear\LabelResource;
use App\Http\Resources\Linear\SubIssueResource;
use App\Http\Resources\Linear\TeamResource;
use App\Http\Resources\Linear\UserResource;
use App\Http\Resources\Linear\ViewerResource;
use App\Http\Resources\Linear\WorkflowStateResource;
use Illuminate\Http\Request;
use Symfony\Component\Finder\Finder;

const SNAKE_CASE = '/^[a-z][a-z0-9]*(_[a-z0-9]+)*$/';

/**
 * @return string[]
 */
function nonSnakeCaseKeys(mixed $value, string $path = ''): array
{
    if (! is_array($value)) {
        return [];
    }

    $offenders = [];

    foreach ($value as $key => $child) {
        $here = $path === '' ? (string) $key : "{$path}.{$key}";

        if (is_string($key) && preg_match(SNAKE_CASE, $key) !== 1) {
            $offenders[] = $here;
        }

        $offenders = [...$offenders, ...nonSnakeCaseKeys($child, $here)];
    }

    return $offenders;
}

function upstreamUser(): array
{
    return ['id' => 'u1', 'name' => 'Ada', 'displayName' => 'ada', 'email' => 'ada@example.com', 'active' => true];
}

function upstreamState(): array
{
    return ['id' => 's1', 'name' => 'Todo', 'type' => 'unstarted', 'position' => 1, 'color' => '#fff'];
}

function upstreamTeam(): array
{
    return ['id' => 't1', 'key' => 'ENG', 'name' => 'Engineering'];
}

function upstreamLabel(): array
{
    return ['id' => 'l1', 'name' => 'Bug', 'color' => '#f00', 'description' => 'd', 'team' => upstreamTeam()];
}

function linearResourceFixtures(): array
{
    return [
        'user' => [UserResource::class, upstreamUser()],
        'team' => [TeamResource::class, upstreamTeam()],
        'workflow state' => [WorkflowStateResource::class, upstreamState()],
        'label' => [LabelResource::class, upstreamLabel()],
        'viewer' => [ViewerResource::class, [...upstreamUser(), 'teams' => ['nodes' => [upstreamTeam()]]]],
        'issue' => [IssueResource::class, [
            'id' => 'i1', 'identifier' => 'ENG-1', 'title' => 'T', 'url' => 'u', 'priority' => 2, 'priorityLabel' => 'High',
            'createdAt' => '2026-01-01T00:00:00Z', 'updatedAt' => '2026-01-01T00:00:00Z', 'archivedAt' => null,
            'state' => upstreamState(), 'team' => upstreamTeam(), 'description' => 'd',
            'labels' => ['nodes' => [upstreamLabel()]], 'assignee' => upstreamUser(),
            'cycle' => ['id' => 'c1', 'number' => 1, 'name' => 'C'], 'project' => ['id' => 'p1', 'name' => 'P'],
            'parent' => ['id' => 'i0', 'identifier' => 'ENG-0', 'title' => 'Parent'],
        ]],
        'sub issue' => [SubIssueResource::class, [
            'id' => 'i2', 'identifier' => 'ENG-2', 'title' => 'T', 'url' => 'u', 'priority' => 1,
            'state' => upstreamState(), 'assignee' => upstreamUser(), 'parent' => ['id' => 'i1'],
        ]],
        'comment' => [CommentResource::class, [
            'id' => 'c1', 'body' => 'b', 'url' => 'u', 'createdAt' => 'x', 'updatedAt' => 'x',
            'parent' => ['id' => 'c0'], 'user' => upstreamUser(),
        ]],
        'attachment' => [AttachmentResource::class, [
            'id' => 'a1', 'title' => 't', 'subtitle' => 's', 'url' => 'u', 'createdAt' => 'x', 'updatedAt' => 'x', 'creator' => upstreamUser(),
        ]],
        'issue history' => [IssueHistoryResource::class, [
            'id' => 'h1', 'createdAt' => 'x', 'updatedAt' => 'x', 'archived' => false, 'actor' => upstreamUser(),
            'fromState' => upstreamState(), 'toState' => upstreamState(),
            'fromAssignee' => upstreamUser(), 'toAssignee' => upstreamUser(),
            'fromParent' => ['id' => 'i0', 'identifier' => 'ENG-0'], 'toParent' => ['id' => 'i9', 'identifier' => 'ENG-9'],
            'fromPriority' => 1, 'toPriority' => 2, 'fromTitle' => 'a', 'toTitle' => 'b',
            'addedLabels' => [upstreamLabel()], 'removedLabels' => [upstreamLabel()],
        ]],
    ];
}

it('emits only snake_case keys from every Linear resource', function (string $resource, array $upstream) {
    $rendered = json_decode((new $resource($upstream))->toResponse(Request::create('/'))->getContent(), true);

    expect($rendered['data'] ?? $rendered)->not->toBeEmpty();
    expect(nonSnakeCaseKeys($rendered))->toBe([]);
})->with(linearResourceFixtures());

it('covers every Linear resource with a fixture', function () {
    $files = collect(Finder::create()->files()->name('*Resource.php')->in(base_path('app/Http/Resources/Linear')))
        ->map(fn ($file) => 'App\\Http\\Resources\\Linear\\'.$file->getBasename('.php'))
        ->sort()->values()->all();

    $covered = collect(linearResourceFixtures())->map(fn (array $case) => $case[0])->sort()->values()->all();

    expect($covered)->toBe($files);
});

it('uses snake_case rule keys in every Form Request', function () {
    $offenders = [];

    foreach (Finder::create()->files()->name('*Request.php')->in(base_path('app/Http/Requests')) as $file) {
        $class = 'App\\Http\\Requests\\'.str_replace(['/', '.php'], ['\\', ''], $file->getRelativePathname());
        $reflection = new ReflectionClass($class);

        if ($reflection->isAbstract()) {
            continue;
        }

        foreach (array_keys($reflection->newInstance()->rules()) as $key) {
            foreach (explode('.', str_replace('[]', '', $key)) as $segment) {
                if ($segment !== '*' && preg_match(SNAKE_CASE, $segment) !== 1) {
                    $offenders[] = "{$class}: {$key}";
                }
            }
        }
    }

    expect($offenders)->toBe([]);
});

it('documents only snake_case JSON keys', function () {
    $offenders = [];

    foreach (Finder::create()->files()->name('*.md')->in(base_path('resources/docs')) as $file) {
        preg_match_all('/"([A-Za-z_][A-Za-z0-9_]*)"\s*:/', $file->getContents(), $matches);

        foreach (array_unique($matches[1]) as $key) {
            if (preg_match(SNAKE_CASE, $key) !== 1) {
                $offenders[] = "{$file->getFilename()}: {$key}";
            }
        }
    }

    expect($offenders)->toBe([]);
});
