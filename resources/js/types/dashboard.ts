/**
 * Props of the `dashboard` page (FR5). Back end: #14. Front end: #15.
 */
export type DashboardProps = {
    /** How many clients the freelancer has. 0 shows the "add your first client" empty state. */
    totalClients: number;
    /**
     * The sum of the freelancer's Overdue invoices only (not Draft, Pending or Paid), in LYD,
     * as a decimal string with 3 decimals: "1250.500". "0.000" when nothing is overdue, never null.
     */
    overdueSum: string;
};
