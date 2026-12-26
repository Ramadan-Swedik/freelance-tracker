/** A link in Laravel's page list ("« Previous", "1", "2", "Next »"). */
export type PaginationLink = {
    url: string | null;
    label: string;
    active: boolean;
};

/**
 * One page of a list, exactly as Laravel's `->paginate()` sends it (LengthAwarePaginator).
 * `from` and `to` are null when the list is empty.
 */
export type Paginated<T> = {
    data: T[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    from: number | null;
    to: number | null;
    path: string;
    first_page_url: string;
    last_page_url: string;
    prev_page_url: string | null;
    next_page_url: string | null;
    links: PaginationLink[];
};
