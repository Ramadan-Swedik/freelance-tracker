/** The invoices URLs agreed in #17. Replaced by the generated `@/routes/invoices` once #19 and #20 add the routes. */
export const invoiceUrls = {
    index: '/invoices',
    create: '/invoices/create',
    edit: (id: number) => `/invoices/${id}/edit`,
    destroy: (id: number) => `/invoices/${id}`,
    status: (id: number) => `/invoices/${id}/status`,
    pdf: (id: number) => `/invoices/${id}/pdf`,
};
