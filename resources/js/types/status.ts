/** Project statuses (FR3). Laravel sends these exact values; #12 confirms them with the back end. */
export type ProjectStatus = 'active' | 'completed';

/** Invoice statuses (FR4). */
export type InvoiceStatus = 'draft' | 'pending' | 'paid' | 'overdue';

export type Status = ProjectStatus | InvoiceStatus;
