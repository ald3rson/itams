<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>RTS List Report</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            font-size: 10px;
            margin: 0;
            padding: 0;
        }
        
        .header {
            text-align: center;
            margin-bottom: 20px;
            border-bottom: 2px solid #333;
            padding-bottom: 10px;
        }
        
        .header h1 {
            margin: 0;
            font-size: 18px;
            color: #333;
        }
        
        .header p {
            margin: 5px 0;
            color: #666;
        }
        
        .filters {
            margin-bottom: 15px;
            padding: 10px;
            background-color: #f5f5f5;
            border-radius: 5px;
        }
        
        .filters h3 {
            margin: 0 0 10px 0;
            font-size: 12px;
            color: #333;
        }
        
        .filter-item {
            margin-bottom: 5px;
        }
        
        .filter-label {
            font-weight: bold;
            color: #555;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }
        
        th, td {
            border: 1px solid #ddd;
            padding: 6px;
            text-align: left;
            font-size: 9px;
        }
        
        th {
            background-color: #4F46E5;
            color: white;
            font-weight: bold;
            text-align: center;
        }
        
        tr:nth-child(even) {
            background-color: #f9f9f9;
        }
        
        tr:hover {
            background-color: #f5f5f5;
        }
        
        .status-pending {
            background-color: #FEF3C7;
            color: #92400E;
            padding: 2px 6px;
            border-radius: 3px;
            font-size: 8px;
        }
        
        .status-in_progress {
            background-color: #DBEAFE;
            color: #1E40AF;
            padding: 2px 6px;
            border-radius: 3px;
            font-size: 8px;
        }
        
        .status-completed {
            background-color: #D1FAE5;
            color: #065F46;
            padding: 2px 6px;
            border-radius: 3px;
            font-size: 8px;
        }
        
        .status-cancelled {
            background-color: #FEE2E2;
            color: #991B1B;
            padding: 2px 6px;
            border-radius: 3px;
            font-size: 8px;
        }
        
        .footer {
            margin-top: 20px;
            text-align: center;
            font-size: 8px;
            color: #666;
            border-top: 1px solid #ddd;
            padding-top: 10px;
        }
        
        .page-break {
            page-break-before: always;
        }
        
        .summary {
            margin-bottom: 15px;
            padding: 10px;
            background-color: #e5f3ff;
            border-radius: 5px;
        }
        
        .summary h3 {
            margin: 0 0 10px 0;
            font-size: 12px;
            color: #333;
        }
        
        .summary-item {
            display: inline-block;
            margin-right: 20px;
            margin-bottom: 5px;
        }
        
        .summary-label {
            font-weight: bold;
            color: #555;
        }
        
        .text-truncate {
            max-width: 150px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>RTS (Return to Service) List Report</h1>
        <p>Generated on {{ now()->format('F d, Y \a\t g:i A') }}</p>
        @if($startDate && $endDate)
            <p>Period: {{ \Carbon\Carbon::parse($startDate)->format('M d, Y') }} to {{ \Carbon\Carbon::parse($endDate)->format('M d, Y') }}</p>
        @endif
    </div>
    
    <!-- Summary Section -->
    <div class="summary">
        <h3>Summary</h3>
        <div class="summary-item">
            <span class="summary-label">Total Records:</span> {{ $data->count() }}
        </div>
        <div class="summary-item">
            <span class="summary-label">Pending:</span> {{ $data->where('rts_status', 'pending')->count() }}
        </div>
        <div class="summary-item">
            <span class="summary-label">In Progress:</span> {{ $data->where('rts_status', 'in_progress')->count() }}
        </div>
        <div class="summary-item">
            <span class="summary-label">Completed:</span> {{ $data->where('rts_status', 'completed')->count() }}
        </div>
        <div class="summary-item">
            <span class="summary-label">Cancelled:</span> {{ $data->where('rts_status', 'cancelled')->count() }}
        </div>
    </div>
    
    <!-- Filters Applied -->
    @if($startDate || $endDate || !empty($selectedStatus))
    <div class="filters">
        <h3>Filters Applied</h3>
        @if($startDate && $endDate)
            <div class="filter-item">
                <span class="filter-label">Date Range:</span> {{ \Carbon\Carbon::parse($startDate)->format('M d, Y') }} to {{ \Carbon\Carbon::parse($endDate)->format('M d, Y') }}
            </div>
        @elseif($startDate)
            <div class="filter-item">
                <span class="filter-label">Start Date:</span> {{ \Carbon\Carbon::parse($startDate)->format('M d, Y') }}
            </div>
        @elseif($endDate)
            <div class="filter-item">
                <span class="filter-label">End Date:</span> {{ \Carbon\Carbon::parse($endDate)->format('M d, Y') }}
            </div>
        @endif
        @if(!empty($selectedStatus))
            <div class="filter-item">
                <span class="filter-label">Status:</span> {{ implode(', ', array_map('ucfirst', $selectedStatus)) }}
            </div>
        @endif
    </div>
    @endif
    
    <!-- Data Table -->
    <table>
        <thead>
            <tr>
                <th style="width: 5%;">#</th>
                <th style="width: 8%;">Job Order</th>
                <th style="width: 10%;">Serial Number</th>
                <th style="width: 10%;">Computer Name</th>
                <th style="width: 10%;">Owner</th>
                <th style="width: 8%;">Bureau</th>
                <th style="width: 8%;">Division</th>
                <th style="width: 8%;">Brand</th>
                <th style="width: 6%;">Type</th>
                <th style="width: 12%;">RTS Reason</th>
                <th style="width: 6%;">Status</th>
                <th style="width: 9%;">Assigned To</th>
            </tr>
        </thead>
        <tbody>
            @foreach($data as $index => $service)
            <tr>
                <td>{{ $startingNumber + $index }}</td>
                <td>{{ $service->job_order_no }}</td>
                <td>{{ $service->peripheral->sn ?? 'N/A' }}</td>
                <td>{{ $service->peripheral->computer_name ?? 'N/A' }}</td>
                <td>{{ $service->user->name ?? 'N/A' }}</td>
                <td>{{ $service->user->bureau ?? 'N/A' }}</td>
                <td>{{ $service->user->division ?? 'N/A' }}</td>
                <td>{{ $service->peripheral->brand->name ?? 'N/A' }}</td>
                <td>{{ $service->peripheral->type->name ?? 'N/A' }}</td>
                <td class="text-truncate">{{ $service->rts_reason ?? 'N/A' }}</td>
                <td>
                    <span class="status-{{ $service->rts_status }}">
                        {{ ucfirst(str_replace('_', ' ', $service->rts_status)) }}
                    </span>
                </td>
                <td>{{ $service->assignee->name ?? 'Not assigned' }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
    
    <div class="footer">
        <p>This report contains {{ $data->count() }} RTS records | Page generated automatically by the IT Asset Management System</p>
        <p>© {{ date('Y') }} Department of Energy - Information Technology Division</p>
    </div>
</body>
</html>