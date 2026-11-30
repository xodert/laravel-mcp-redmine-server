<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Mcp\Concerns\CastsApiData;
use App\Services\RedmineService;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;
use RuntimeException;

#[Description(
    'List the members of a Redmine project with their user IDs and roles. '.
    "Use this to resolve a person's name to the assigned_to_id for create-issue-tool or update-issue-tool. ".
    'Does not require an admin API key, and only lists people who can be assigned issues in that project.'
)]
#[IsReadOnly]
final class GetProjectMembersTool extends Tool
{
    use CastsApiData;

    public function handle(Request $request, RedmineService $redmine): Response
    {
        try {
            $request->validate([
                'project_id' => ['required', 'integer', 'min:1'],
                'offset' => ['nullable', 'integer', 'min:0'],
                'limit' => ['nullable', 'integer', 'min:1', 'max:100'],
            ]);

            $projectId = $request->integer('project_id');
            $offset = $request->integer('offset', 0);
            $limit = $request->integer('limit', 100);

            $result = $redmine->getProjectMemberships($projectId, $offset, $limit);
            $memberships = $result['items'];
            $total = $result['total'];

            if ($memberships === []) {
                return Response::text(sprintf('No members found for project #%d.', $projectId));
            }

            $nextOffset = $offset + count($memberships);
            $header = $nextOffset < $total
                ? sprintf('%d total member(s) in project #%d, showing %d–%d. Use offset=%d for the next page.', $total, $projectId, $offset + 1, $nextOffset, $nextOffset)
                : sprintf('%d member(s) in project #%d:', count($memberships), $projectId);

            $lines = [$header."\n"];

            foreach ($memberships as $membership) {
                $line = $this->formatMembership($membership);

                if ($line !== null) {
                    $lines[] = $line;
                }
            }

            return Response::text(implode("\n", $lines));
        } catch (RuntimeException $runtimeException) {
            return Response::error('Failed to retrieve project members: '.$runtimeException->getMessage());
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'project_id' => $schema->integer()
                ->description('Redmine project ID')
                ->required(),
            'offset' => $schema->integer()
                ->description('Number of members to skip (0-based). Defaults to 0.')
                ->default(0),
            'limit' => $schema->integer()
                ->description('Number of members to return (1–100). Defaults to 100.')
                ->default(100),
        ];
    }

    /**
     * Formats one membership as "• #<id>  <name>  — <roles>". A membership
     * belongs to either a user or a group; groups are labelled so the agent
     * knows the ID is not a person. Returns null when neither is present.
     *
     * @param  array<string, mixed>  $membership
     */
    private function formatMembership(array $membership): ?string
    {
        $isGroup = false;
        $principal = $membership['user'] ?? null;

        if (! is_array($principal)) {
            $isGroup = true;
            $principal = $membership['group'] ?? null;
        }

        if (! is_array($principal)) {
            return null;
        }

        $name = $this->strOf($principal['name'] ?? '');

        if ($isGroup) {
            $name .= ' (group)';
        }

        $roleNames = [];

        foreach ((array) ($membership['roles'] ?? []) as $role) {
            $roleNames[] = $this->strOf(data_get($role, 'name'));
        }

        return sprintf(
            '• #%d  %s  — %s',
            $this->intOf($principal['id'] ?? 0),
            $name,
            $roleNames === [] ? 'no roles' : implode(', ', $roleNames),
        );
    }
}
