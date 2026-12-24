/** The invoices URLs agreed in #17. Replaced by the generated `@/routes/invoices` once #19 and #20 add the routes. */
export const invoiceUrls = {
    index: '/invoices',
    create: '/invoices/create',
    store: '/invoices',
    edit: (id: number) => `/invoices/${id}/edit`,
    update: (id: number) => `/invoices/${id}`,
    destroy: (id: number) => `/invoices/${id}`,
    status: (id: number) => `/invoices/${id}/status`,
    pdf: (id: number) => `/invoices/${id}/pdf`,
};
