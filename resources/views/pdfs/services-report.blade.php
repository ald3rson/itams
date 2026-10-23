<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Services Report</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            font-size: 8px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        th, td {
            border: 1px solid #ddd;
            padding: 3px;
            text-align: left;
        }
        th {
            background-color: #f2f2f2;
        }
        .status-open { color: #EF4444; }
        .status-in_progress { color: #F59E0B; }
        .status-completed { color: #10B981; }
        .transfer-pending { color: #F59E0B; }
        .transfer-approved { color: #10B981; }
        .transfer-rejected { color: #EF4444; }
        .badge {
            padding: 2px 4px;
            border-radius: 4px;
            font-size: 7px;
        }
        .badge-success { background-color: #10B981; color: white; }
        .badge-warning { background-color: #F59E0B; color: white; }
        .badge-danger { background-color: #EF4444; color: white; }
    </style>
</head>
<body>
    <h1>Services Report</h1>
    <p>
        <strong>Start Date:</strong> {{ $startDate ?? 'Not specified' }}<br>
        <strong>End Date:</strong> {{ $endDate ?? 'Not specified' }}<br>
        <strong>Service Types:</strong> {{ $selectedRelationTypes ?? 'All' }}
    </p>
    <table>
        <thead>
            <tr>
                <th>No.</th>
                <th>Job Order No.</th>
                <th>Date</th>
                <th>User</th>
                <th>Bureau/Division</th>
                <th>Brand</th>
                <th>Peripheral SN</th>
                <th>Processor</th>
                <th>Year Acquired</th>
                <th>Type</th>
                <th>IP Address</th>
                <th>Windows Update</th>
                <th>Office 365</th>
                <th>Antivirus</th>
                <th>NinjaOne Agent</th>
                <th>Service Type</th>
                <th>Status</th>
                <th>Technician</th>
            </tr>
        </thead>
        <tbody>
            @foreach($data as $index => $item)
            @php
                $brand = is_string($item->peripheral?->brand) 
                    ? $item->peripheral?->brand 
                    : (json_decode($item->peripheral?->brand, true)['name'] ?? 'N/A');
                
                $processor = is_string($item->peripheral?->processor)
                    ? $item->peripheral?->processor
                    : (json_decode($item->peripheral?->processor, true)['name'] ?? 'N/A');
                
                $type = is_string($item->peripheral?->type)
                    ? $item->peripheral?->type
                    : (json_decode($item->peripheral?->type, true)['name'] ?? 'N/A');
                
                $softwareChecks = $item->software_checks ?? [];
                
                $ipConfig = $item->peripheral?->ip_config ?? 'N/A';
                if ($ipConfig === 'dhcp') {
                    $ipConfig = 'DHCP';
                }
                
                // Determine the technician (assignee or creator)
                $technician = $item->assignee?->name ?? $item->createdBy?->name ?? 'N/A';
            @endphp
            <tr>
                <td>{{ $startingNumber + $index }}</td>
                <td>{{ $item->job_order_no ?? 'N/A' }}</td>
                <td>{{ $item->created_at->format('Y-m-d') ?? 'N/A' }}</td>
                <td>{{ $item->user?->name ?? 'N/A' }}</td>
                <td>{{ $item->user?->division ?? 'N/A' }}</td>
                <td>{{ $brand }}</td>
                <td>{{ $item->peripheral?->sn ?? 'N/A' }}</td>
                <td>{{ $processor }}</td>
                <td>{{ $item->peripheral?->year_acquired ?? 'N/A' }}</td>
                <td>{{ $type }}</td>
                <td>{{ $ipConfig }}</td>
                <td>
                    <span class="badge badge-{{ in_array('windows', $softwareChecks) ? 'success' : 'gray' }}">
                        {{ in_array('windows', $softwareChecks) ? 'Updated' : 'Not Checked' }}
                    </span>
                </td>
                <td>
                    <span class="badge badge-{{ in_array('office365', $softwareChecks) ? 'success' : 'gray' }}">
                        {{ in_array('office365', $softwareChecks) ? 'Installed' : 'Not Checked' }}
                    </span>
                </td>
                <td>
                    <span class="badge badge-{{ in_array('antivirus', $softwareChecks) ? 'success' : 'gray' }}">
                        {{ in_array('antivirus', $softwareChecks) ? 'Installed' : 'Not Checked' }}
                    </span>
                </td>
                <td>
                    <span class="badge badge-{{ in_array('ninjaone', $softwareChecks) ? 'success' : 'gray' }}">
                        {{ in_array('ninjaone', $softwareChecks) ? 'Installed' : 'Not Checked' }}
                    </span>
                </td>
                <td>{{ $item->relation_type instanceof \App\Enums\RelationType ? $item->relation_type->value : ($item->relation_type ?? 'N/A') }}</td>
                <td>
                    @if($item->relation_type === \App\Enums\RelationType::TRANSFER)
                        <span class="transfer-{{ $item->transfer_status ?? 'pending' }}">
                            Transfer: {{ ucfirst($item->transfer_status ?? 'N/A') }}
                        </span>
                    @else
                        <span class="status-{{ $item->status ?? 'open' }}">
                            {{ ucfirst($item->status ?? 'N/A') }}
                        </span>
                    @endif
                </td>
                <td>{{ $technician }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
    <script type="text/php">
        if (isset($pdf)) {
            $text = "Page {PAGE_NUM} / {PAGE_COUNT}";
            $size = 8;
            $font = $fontMetrics->getFont("Arial");
            $width = $fontMetrics->get_text_width($text, $font, $size) / 2;
            $x = ($pdf->get_width() - $width) / 2;
            $y = $pdf->get_height() - 20;
            $pdf->page_text($x, $y, $text, $font, $size);
        }
    </script>
</body>
</html>