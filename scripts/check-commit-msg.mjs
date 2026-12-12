// Checks commit messages against RULES.md section 2: `type: what changed`.
//
//   node scripts/check-commit-msg.mjs <file>          the commit-msg hook (lefthook passes the file)
//   node scripts/check-commit-msg.mjs --range A..B    CI, every commit in a pull request
import { execFileSync } from 'node:child_process';
import { readFileSync } from 'node:fs';

const TYPES = ['feat', 'fix', 'docs', 'test', 'chore'];
const SHAPE = new RegExp(`^(${TYPES.join('|')}): [a-z0-9\`"'(].{2,}$`);

// Lines git writes itself and never needs checking.
const isGenerated = (subject) => /^(Merge|Revert|fixup!|squash!)/.test(subject);

function problem(subject) {
    if (isGenerated(subject)) return null;
    if (!SHAPE.test(subject)) {
        return `"${subject}" should be "type: what changed", lowercase, with type one of: ${TYPES.join(', ')}.`;
    }
    if (subject.length > 72)
        return `"${subject}" is ${subject.length} characters; keep it under 72.`;
    if (subject.endsWith('.'))
        return `"${subject}" should not end with a full stop.`;
    return null;
}

const args = process.argv.slice(2);
let subjects;
if (args[0] === '--range') {
    const log = execFileSync('git', ['log', '--format=%s', args[1]], {
        encoding: 'utf8',
    });
    subjects = log.split('\n').filter(Boolean);
} else {
    const text = readFileSync(args[0], 'utf8');
    subjects = [
        text.split('\n').find((line) => line.trim() && !line.startsWith('#')) ??
            '',
    ];
}

const problems = subjects.map(problem).filter(Boolean);
if (problems.length) {
    console.error(problems.join('\n'));
    console.error(
        'Examples: "feat: search clients by name", "fix: overdue sum counting paid invoices". See RULES.md.',
    );
    process.exit(1);
}
