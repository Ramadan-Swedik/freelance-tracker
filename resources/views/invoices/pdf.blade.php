<!DOCTYPE html>
<html lang="en">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>{{ $invoiceNumber }}</title>
    <style>
        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 12px;
            line-height: 1.5;
            color: #18181b;
            margin: 0;
            padding: 28px 32px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        .header-table {
            table-layout: fixed;
            width: 100%;
            margin-bottom: 28px;
            border-bottom: 2px solid #e4e4e7;
            padding-bottom: 16px;
        }

        .header-table td {
            width: 50%;
            vertical-align: top;
            padding-bottom: 16px;
        }

        .brand {
            font-size: 18px;
            font-weight: bold;
            color: #18181b;
            margin: 0 0 4px 0;
        }

        .subtitle {
            font-size: 11px;
            color: #71717a;
            margin: 0;
        }

        .invoice-meta {
            text-align: right;
        }

        .invoice-number {
            font-size: 20px;
            font-weight: bold;
            color: #18181b;
            margin: 0 0 6px 0;
        }

        .meta-row {
            font-size: 11px;
            color: #52525b;
            margin: 2px 0;
        }

        .status-badge {
            display: inline-block;
            padding: 2px 10px;
            font-size: 10px;
            font-weight: bold;
            border-radius: 4px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 6px;
        }

        .status-draft {
            background-color: #f4f4f5;
            color: #3f3f46;
            border: 1px solid #d4d4d8;
        }

        .status-pending {
            background-color: #fef3c7;
            color: #92400e;
            border: 1px solid #fde68a;
        }

        .status-paid {
            background-color: #dcfce7;
            color: #166534;
            border: 1px solid #bbf7d0;
        }

        .status-overdue {
            background-color: #fee2e2;
            color: #991b1b;
            border: 1px solid #fecaca;
        }

        .parties-table {
            table-layout: fixed;
            width: 100%;
            margin-bottom: 28px;
        }

        .parties-table td {
            width: 50%;
            vertical-align: top;
            padding-right: 16px;
            overflow-wrap: break-word;
            word-wrap: break-word;
            word-break: break-word;
        }

        .section-label {
            font-size: 10px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            color: #71717a;
            margin: 0 0 6px 0;
        }

        .party-name {
            font-size: 13px;
            font-weight: bold;
            color: #18181b;
            margin: 0 0 3px 0;
            overflow-wrap: break-word;
            word-wrap: break-word;
            word-break: break-word;
        }

        .party-detail {
            font-size: 11px;
            color: #52525b;
            margin: 2px 0;
            overflow-wrap: break-word;
            word-wrap: break-word;
            word-break: break-word;
        }

        .items-table {
            table-layout: fixed;
            width: 100%;
            margin-bottom: 24px;
        }

        .items-table th {
            background-color: #f4f4f5;
            color: #3f3f46;
            font-size: 10px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            text-align: left;
            padding: 10px 12px;
            border-top: 1px solid #e4e4e7;
            border-bottom: 1px solid #e4e4e7;
        }

        .items-table th.description-col,
        .items-table td.description-col {
            width: 72%;
            overflow-wrap: break-word;
            word-wrap: break-word;
            word-break: break-word;
        }

        .items-table th.amount-col,
        .items-table td.amount-col {
            width: 28%;
            text-align: right;
            white-space: nowrap;
        }

        .items-table td {
            padding: 12px;
            vertical-align: top;
            border-bottom: 1px solid #e4e4e7;
        }

        .project-title {
            font-size: 13px;
            font-weight: bold;
            color: #18181b;
            margin: 0 0 4px 0;
            overflow-wrap: break-word;
            word-wrap: break-word;
            word-break: break-word;
        }

        .invoice-purpose {
            font-size: 12px;
            font-weight: bold;
            color: #3f3f46;
            margin: 0 0 4px 0;
            overflow-wrap: break-word;
            word-wrap: break-word;
            word-break: break-word;
        }

        .project-meta {
            font-size: 11px;
            color: #52525b;
            margin: 0 0 4px 0;
        }

        .project-description {
            font-size: 11px;
            color: #52525b;
            margin: 4px 0 0 0;
            overflow-wrap: break-word;
            word-wrap: break-word;
            word-break: break-word;
        }

        .shaped-text {
            white-space: pre-line;
        }

        .totals-table {
            width: 45%;
            margin-left: 55%;
            margin-bottom: 32px;
        }

        .totals-table td {
            padding: 6px 10px;
            font-size: 12px;
        }

        .totals-table .label {
            color: #52525b;
        }

        .totals-table .value {
            text-align: right;
            white-space: nowrap;
        }

        .totals-table .total-row td {
            font-size: 14px;
            font-weight: bold;
            color: #18181b;
            border-top: 2px solid #18181b;
            padding-top: 10px;
        }

        .footer {
            border-top: 1px solid #e4e4e7;
            padding-top: 12px;
            font-size: 10px;
            color: #71717a;
        }
    </style>
</head>
<body>
    <table class="header-table">
        <tr>
            <td>
                <p class="brand">INVOICE</p>
                <p class="subtitle">Freelance Client &amp; Invoice Tracker</p>
            </td>
            <td class="invoice-meta">
                <p class="invoice-number">{{ $invoiceNumber }}</p>
                <span class="status-badge status-{{ $invoice->status }}">{{ ucfirst($invoice->status) }}</span>
                <p class="meta-row">Due Date: {{ $invoice->due_date->format('Y-m-d') }}</p>
            </td>
        </tr>
    </table>

    <table class="parties-table">
        <tr>
            <td>
                <p class="section-label">From</p>
                <p class="party-name shaped-text">{{ $freelancerName ?? $freelancer->name }}</p>
                <p class="party-detail">{{ $freelancer->email }}</p>
            </td>
            <td>
                <p class="section-label">Bill To</p>
                @if ($client)
                    <p class="party-name shaped-text">{{ $clientName ?? $client->name }}</p>
                    @if ($client->company && $client->company !== $client->name)
                        <p class="party-detail shaped-text">{{ $clientCompany ?? $client->company }}</p>
                    @endif
                    @if ($client->email)
                        <p class="party-detail">{{ $client->email }}</p>
                    @endif
                    @if ($client->phone)
                        <p class="party-detail">{{ $client->phone }}</p>
                    @endif
                @endif
            </td>
        </tr>
    </table>

    <table class="items-table">
        <thead>
            <tr>
                <th class="description-col">Project &amp; Description</th>
                <th class="amount-col">Amount (LYD)</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td class="description-col">
                    @if ($project)
                        <p class="project-title shaped-text">{{ $projectTitle ?? $project->title }}</p>
                        @if ($invoice->purpose)
                            <p class="invoice-purpose shaped-text">{{ $invoicePurpose ?? $invoice->purpose }}</p>
                        @endif
                        <p class="project-meta">Project Status: {{ ucfirst($project->status) }}</p>
                        @if ($project->description)
                            <p class="project-description shaped-text">{{ $projectDescription ?? $project->description }}</p>
                        @endif
                    @endif
                </td>
                <td class="amount-col">{{ $formattedAmount }}</td>
            </tr>
        </tbody>
    </table>

    <table class="totals-table">
        <tr>
            <td class="label">Subtotal</td>
            <td class="value">{{ $formattedAmount }}</td>
        </tr>
        <tr class="total-row">
            <td class="label">Total</td>
            <td class="value">{{ $formattedAmount }}</td>
        </tr>
    </table>

    <div class="footer">
        All amounts are in Libyan Dinars (LYD). Thank you for your business.
    </div>
</body>
</html>
