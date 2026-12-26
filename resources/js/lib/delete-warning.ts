/** "1 project", "3 projects". */
export function countOf(count: number, noun: string) {
    return `${count} ${noun}${count === 1 ? '' : 's'}`;
}

/**
 * What a delete takes with it, for the delete warning. Leaves out what there is none of:
 * `deleteWarning({ project: 3, invoice: 0 })` → "This also deletes its 3 projects. This cannot be undone."
 */
export function deleteWarning(counts: Record<string, number>) {
    const lost = Object.entries(counts)
        .filter(([, count]) => count > 0)
        .map(([noun, count]) => countOf(count, noun));

    return lost.length
        ? `This also deletes its ${lost.join(' and ')}. This cannot be undone.`
        : 'This cannot be undone.';
}
