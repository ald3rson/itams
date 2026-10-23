<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Stock Request Report</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            font-size: 10px;
        }
        h2 {
            text-align: center;
            margin-bottom: 5px;
        }
        .filters {
            text-align: center;
            margin-bottom: 15px;
            font-size: 9px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        th, td {
            border: 1px solid #ddd;
            padding: 6px;
            text-align: left;
        }
        th {
            background-color: #f2f2f2;
            font-weight: bold;
        }
        tr:nth-child(even) {
            background-color: #f9f9f9;
        }
    </style>
</head>
<body>
    <h2>Stock Request Report</h2>
    
    <div class="filters">
        @if($dateFrom || $dateTo)
            <strong>Date Range:</strong> 
            {{ $dateFrom ? \Carbon\Carbon::parse($dateFrom)->format('M d, Y') : 'Start' }} 
            to 
            {{ $dateTo ? \Carbon\Carbon::parse($dateTo)->format('M d, Y') : 'End' }}
            <br>
        @endif
        
        @if($selectedCategories)
            <strong>Categories:</strong> {{ $selectedCategories }}
        @endif
    </div>

    <table>
        <thead>
            <tr>
                <th style="width: 4%;">No.</th>
                <th style="width: 12%;">Request Number</th>
                <th style="width: 15%;">Received By</th>
                <th style="width: 10%;">Bureau</th>
                <th style="width: 10%;">Division</th>
                <th style="width: 18%;">Item</th>
                <th style="width: 5%;">Qty</th>
                <th style="width: 12%;">Serial Number</th>
                <th style="width: 8%;">Category</th>
                <th style="width: 8%;">Date Released</th>
            </tr>
        </thead>
        <tbody>
            @foreach($data as $index => $record)
            <tr>
                <td>{{ $startingNumber + $index }}</td>
                <td>{{ $record->stockRequest->request_number }}</td>
                <td>{{ $record->stockRequest->receiver->name ?? 'N/A' }}</td>
                <td>{{ $record->stockRequest->receiver->bureau ?? 'N/A' }}</td>
                <td>{{ $record->stockRequest->receiver->division ?? 'N/A' }}</td>
                <td>{{ $record->stock->name }}</td>
                <td>{{ $record->quantity }}</td>
                <td>{{ $record->serialNumber->serial_number ?? 'N/A' }}</td>
                <td>
                    @php
                        $category = match($record->stock->category) {
                            'ink_toner' => 'Ink Toner',
                            'imaging_kit' => 'Imaging Kit',
                            'ssd' => 'SSD',
                            'ram' => 'RAM',
                            'laptop' => 'Laptop',
                            'desktop' => 'Desktop',
                            default => $record->stock->category,
                        };
                    @endphp
                    {{ $category }}
                </td>
                <td>{{ $record->stockRequest->date_released ? $record->stockRequest->date_released->format('M d, Y') : 'N/A' }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>