<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Bulk Tickets Report</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            font-size: 12px;
            line-height: 1.4;
            color: #333;
        }
        .header {
            text-align: center;
            margin-bottom: 20px;
            border-bottom: 1px solid #ddd;
            padding-bottom: 10px;
        }
        .header h1 {
            font-size: 18px;
            margin: 0;
            color: #2563eb;
        }
        .header p {
            margin: 5px 0;
            color: #666;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        table thead th {
            background-color: #f3f4f6;
            border-bottom: 2px solid #ddd;
            padding: 8px;
            text-align: left;
            font-size: 11px;
        }
        table tbody td {
            padding: 8px;
            border-bottom: 1px solid #eee;
            font-size: 10px;
        }
        table tbody tr:nth-child(even) {
            background-color: #f9fafb;
        }
        .badge {
            display: inline-block;
            padding: 2px 4px;
            border-radius: 3px;
            font-size: 9px;
            color: white;
            font-weight: bold;
            text-transform: uppercase;
        }
        .badge-info { background-color: #60a5fa; }
        .badge-primary { background-color: #3b82f6; }
        .badge-warning { background-color: #f59e0b; }
        .badge-danger { background-color: #ef4444; }
        .badge-success { background-color: #10b981; }
        .badge-gray { background-color: #6b7280; }
        .page-break {
            page-break-after: always;
        }
        .footer {
            text-align: center;
            font-size: 10px;
            color: #666;
            margin-top: 20px;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>Bulk Tickets Report</h1>
        <p>Generated on: {{ now()->format('F d, Y h:i A') }}</p>
        <p>Total Tickets: {{ $tickets->count() }}</p>
    </div>

    <table>
        <thead>
            <tr>
                <th>Job Order #</th>
                <th>Description</th>
                <th>Type</th>
                <th>Status</th>
                <th>Priority</th>
                <th>Category</th>
                <th>Subcategory</th>
                <th>Created By</th>
                <th>Assigned To</th>
                <th>Created At</th>
            </tr>
        </thead>
        <tbody>
            @foreach($tickets as $ticket)
            <tr>
                <td>{{ $ticket->job_order_no ?? 'N/A' }}</td>
                <td>{{ $ticket->description }}</td>
                <td>
                    <span class="badge {{ $ticket->type->name == 'Incident' ? 'badge-danger' : 'badge-primary' }}">
                        {{ $ticket->type->name }}
                    </span>
                </td>
                <td>
                    <span class="badge 
                        @if($ticket->status->name == 'New') badge-info 
                        @elseif($ticket->status->name == 'Open') badge-primary 
                        @elseif($ticket->status->name == 'In Progress') badge-warning 
                        @elseif($ticket->status->name == 'Waiting on Client') badge-danger 
                        @elseif($ticket->status->name == 'Resolved') badge-success 
                        @elseif($ticket->status->name == 'Closed') badge-gray 
                        @else badge-gray @endif">
                        {{ $ticket->status->name }}
                    </span>
                </td>
                <td>
                    <span class="badge 
                        @if($ticket->priority->name == 'Low') badge-info 
                        @elseif($ticket->priority->name == 'Medium') badge-warning 
                        @elseif($ticket->priority->name == 'High') badge-danger 
                        @elseif($ticket->priority->name == 'Critical') badge-danger 
                        @else badge-gray @endif">
                        {{ $ticket->priority->name }}
                    </span>
                </td>
                <td>{{ $ticket->category->name }}</td>
                <td>
                    <span class="badge badge-info">
                        {{ $ticket->subcategory->name ?? 'None' }}
                    </span>
                </td>
                <td>{{ $ticket->creator->name ?? 'N/A' }}</td>
                <td>{{ $ticket->assignee->name ?? 'Unassigned' }}</td>
                <td>{{ $ticket->created_at->format('Y-m-d H:i') }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <div class="footer">
        <p>This document is for internal use only.</p>
        <script type="text/php">
            if (isset($pdf)) {
                $text = "Page {PAGE_NUM} of {PAGE_COUNT}";
                $font = $fontMetrics->getFont("Arial", "regular");
                $size = 10;
                $width = $fontMetrics->getTextWidth($text, $font, $size) / 2;
                $x = ($pdf->get_width() - $width) / 2;
                $y = $pdf->get_height() - 35;
                $pdf->page_text($x, $y, $text, $font, $size);
            }
        </script>
    </div>
</body>
</html>