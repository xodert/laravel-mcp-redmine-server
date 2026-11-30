<?php

declare(strict_types=1);

use App\Mcp\Servers\RedmineServer;
use Laravel\Mcp\Server\Transport\FakeTransporter;

function redmineServerInstructions(): string
{
    return new RedmineServer(new FakeTransporter)->createContext()->instructions;
}

it('uses only the built-in instructions when no extra instructions are configured', function (): void {
    config(['redmine.extra_instructions' => '']);

    expect(redmineServerInstructions())
        ->toStartWith('MCP Server for Redmine project management.')
        ->toEndWith('ask for clarification if hours or task description are ambiguous.');
});

it('ignores whitespace-only extra instructions', function (): void {
    config(['redmine.extra_instructions' => "  \n "]);

    expect(redmineServerInstructions())
        ->toEndWith('ask for clarification if hours or task description are ambiguous.');
});

it('appends configured extra instructions after the built-in instructions', function (): void {
    config(['redmine.extra_instructions' => "  Ask before creating tickets.\nUse the team template.  "]);

    expect(redmineServerInstructions())
        ->toStartWith('MCP Server for Redmine project management.')
        ->toEndWith("ambiguous.\n\nAsk before creating tickets.\nUse the team template.");
});

it('ignores non-string extra instructions', function (): void {
    config(['redmine.extra_instructions' => ['not', 'a', 'string']]);

    expect(redmineServerInstructions())
        ->toEndWith('ask for clarification if hours or task description are ambiguous.');
});
