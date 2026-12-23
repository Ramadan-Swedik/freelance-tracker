/** The clients URLs agreed in #12. Replaced by the generated `@/routes/clients` once #13 adds the routes. */
export const clientUrls = {
    index: '/clients',
    create: '/clients/create',
    store: '/clients',
    edit: (id: number) => `/clients/${id}/edit`,
    update: (id: number) => `/clients/${id}`,
    destroy: (id: number) => `/clients/${id}`,
};
