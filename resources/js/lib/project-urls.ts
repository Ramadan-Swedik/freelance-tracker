/** The projects URLs agreed in #17. Replaced by the generated `@/routes/projects` once #18 adds the routes. */
export const projectUrls = {
    index: '/projects',
    create: '/projects/create',
    store: '/projects',
    edit: (id: number) => `/projects/${id}/edit`,
    update: (id: number) => `/projects/${id}`,
    destroy: (id: number) => `/projects/${id}`,
    status: (id: number) => `/projects/${id}/status`,
};
