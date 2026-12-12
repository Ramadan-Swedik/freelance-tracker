// Claude Code PreToolUse hook: refuses any git command that skips the commit hooks.
// RULES.md section 3. Exit code 2 blocks the call and shows the message to Claude.
let input = '';
process.stdin.on('data', (chunk) => (input += chunk));
process.stdin.on('end', () => {
    const raw = JSON.parse(input || '{}').tool_input?.command ?? '';
    // Drop quoted text first, so a commit message that mentions "-n" is not mistaken for the flag.
    const command = raw.replace(/"(?:[^"\\]|\\.)*"|'[^']*'/gs, '""');

    const skipsHooks =
        /\bgit\b.*--no-verify\b/s.test(command) ||
        /\bgit\s+(?:-c\s+\S+\s+)*commit\b[^|;&]*\s-[a-zA-Z]*n[a-zA-Z]*(?=\s|$)/.test(
            command,
        ) ||
        /\bLEFTHOOK=0\b|core\.hooksPath/.test(command);

    if (skipsHooks) {
        console.error(
            'Blocked: this repo never skips the commit hooks (RULES.md section 3). ' +
                'Commit without --no-verify / -n and fix whatever the hook reports.',
        );
        process.exit(2);
    }
});
