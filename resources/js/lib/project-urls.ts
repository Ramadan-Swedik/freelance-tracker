/** The projects URLs agreed in #17. Replaced by the generated `@/routes/projects` once #18 adds the routes. */
export const projectUrls = {
    index: '/projects',
    create: '/projects/create',
    edit: (id: number) => `/projects/${id}/edit`,
    destroy: (id: number) => `/projects/${id}`,
    status: (id: number) => `/projects/${id}/status`,
};
