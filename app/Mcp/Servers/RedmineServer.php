<?php

declare(strict_types=1);

namespace App\Mcp\Servers;

use App\Mcp\Tools\CheckUnloggedUsersTool;
use App\Mcp\Tools\CreateIssueTool;
use App\Mcp\Tools\DeleteIssueTool;
use App\Mcp\Tools\DeleteTimeEntryTool;
use App\Mcp\Tools\GetAssignedIssuesTool;
use App\Mcp\Tools\GetIssuePrioritiesTool;
use App\Mcp\Tools\GetIssueStatusesTool;
use App\Mcp\Tools\GetIssueTool;
use App\Mcp\Tools\GetMyTimesTool;
use App\Mcp\Tools\GetProjectIssuesTool;
use App\Mcp\Tools\GetProjectsTool;
use App\Mcp\Tools\GetTimeEntryActivitiesTool;
use App\Mcp\Tools\GetTrackersTool;
use App\Mcp\Tools\GetUsersTool;
use App\Mcp\Tools\LogTimeTool;
use App\Mcp\Tools\UpdateIssueStatusTool;
use Laravel\Mcp\Server;
use Laravel\Mcp\Server\Attributes\Instructions;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Version;
use Laravel\Mcp\Server\ServerContext;

#[Name('Redmine PM Server')]
#[Version('1.0.0')]
#[Instructions(
    'MCP Server for Redmine project management. '.
    'Use this server to log time, manage issues, and track work. '.
    'Always confirm actions with the user before making changes in Redmine. '.
    'When logging time, ask for clarification if hours or task description are ambiguous.'
)]
final class RedmineServer extends Server
{
    public int $defaultPaginationLength = 50;

    protected array $tools = [
        GetProjectsTool::class,
        GetTrackersTool::class,
        GetIssueStatusesTool::class,
        GetIssuePrioritiesTool::class,
        GetTimeEntryActivitiesTool::class,
        GetUsersTool::class,
        GetIssueTool::class,
        LogTimeTool::class,
        GetMyTimesTool::class,
        GetAssignedIssuesTool::class,
        CreateIssueTool::class,
        UpdateIssueStatusTool::class,
        DeleteIssueTool::class,
        DeleteTimeEntryTool::class,
        GetProjectIssuesTool::class,
        CheckUnloggedUsersTool::class,
    ];

    /**
     * Append deployment-specific guidance from config to the built-in instructions.
     */
    public function createContext(): ServerContext
    {
        $context = parent::createContext();

        $extraInstructions = config('redmine.extra_instructions');

        if (! is_string($extraInstructions) || mb_trim($extraInstructions) === '') {
            return $context;
        }

        $context->instructions = mb_rtrim($context->instructions)."\n\n".mb_trim($extraInstructions);

        return $context;
    }
}
