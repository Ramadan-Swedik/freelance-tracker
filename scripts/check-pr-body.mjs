// Checks a pull request against RULES.md section 4 and the pr-description skill.
// CI passes the title and body as PR_TITLE and PR_BODY.
const title = (process.env.PR_TITLE ?? '').trim();
const body = (process.env.PR_BODY ?? '')
    .replace(/<!--[\s\S]*?-->/g, '')
    .replace(/\r/g, '');

const SECTIONS = ['What', 'Why', 'How I checked it', 'Test plan'];
const problems = [];

if (/^(feat|fix|docs|test|chore)(\(.*\))?!?:/i.test(title)) {
    problems.push(
        `Title "${title}": drop the type prefix. The title says the change in plain words.`,
    );
}
if (title.length < 10)
    problems.push(`Title "${title}" is too short to say the change.`);

// The text under each "## Section" heading, up to the next heading.
const sectionText = (name) => {
    const match = body.match(
        new RegExp(
            `^##\\s+${name}\\s*$([\\s\\S]*?)(?=^##\\s|$(?![\\s\\S]))`,
            'mi',
        ),
    );
    return match ? match[1] : null;
};

for (const name of SECTIONS) {
    const text = sectionText(name);
    if (text === null) {
        problems.push(`Missing the "## ${name}" section.`);
        continue;
    }
    // The template's own checklist does not count as content.
    const own = text
        .split('\n')
        .filter(
            (line) =>
                !/^\s*- \[[ xX]\] (lint, types and tests|no console\.log)/.test(
                    line,
                ),
        )
        .join('\n')
        .replace(/^\s*\d+\.\s*$/gm, '')
        .trim();
    if (!own)
        problems.push(
            `The "## ${name}" section is empty. Write "None" and why, if it truly has nothing.`,
        );
}

const plan = sectionText('Test plan');
if (
    plan !== null &&
    !/^\s*\d+\.\s+\S/m.test(plan) &&
    !/^\s*none\b/im.test(plan)
) {
    problems.push(
        'The test plan needs numbered steps (1. 2. 3.) someone else can repeat.',
    );
}

if (problems.length) {
    console.error(problems.join('\n'));
    console.error(
        'Shape: .claude/skills/pr-description/SKILL.md. Edit the PR and this check runs again.',
    );
    process.exit(1);
}
console.log('PR title and body have every section.');
