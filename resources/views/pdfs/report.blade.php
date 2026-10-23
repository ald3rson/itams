<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Report</title>
<style>
body {
    font-family: Arial, sans-serif;
    font-size: 10px;
}
table {
    width: 100%;
    border-collapse: collapse;
}
th, td {
    border: 1px solid #ddd;
    padding: 4px;
    text-align: left;
}
th {
    background-color: #f2f2f2;
}
</style>
</head>
<body>
<h1>Report</h1>
<p>
    <strong>Start Date:</strong> {{ $startDate ?? 'Not specified' }}<br>
    <strong>End Date:</strong> {{ $endDate ?? 'Not specified' }}<br>
    <strong>Search Term:</strong> {{ $selectedBureau ?? 'Not specified' }}
</p>
<table>
    <thead>
        <tr>
            <th>No.</th>
            <th>User</th>
            <th>Bureau</th>
            <th>Division</th>
            <th>Peripheral Type</th>
            <th>Serial Number</th>
            <th>Brand</th>
            <th>Operating System</th>
            <th>IP Address</th>
        </tr>
    </thead>
    <tbody>
        @foreach($data as $index => $item)
        @php
            $ipConfig = $item->peripheral?->ip_config ?? 'N/A';
            if ($ipConfig === 'dhcp') {
                $ipConfig = 'DHCP';
            }
        @endphp
        <tr>
            <td>{{ $startingNumber + $index }}</td>
            <td>{{ $item->user->name ?? 'N/A' }}</td>
            <td>{{ $item->user->bureau ?? 'N/A' }}</td>
            <td>{{ $item->user->division ?? 'N/A' }}</td>
            <td>{{ $item->peripheral->type->name ?? 'N/A' }}</td>
            <td>{{ $item->peripheral->sn ?? 'N/A' }}</td>
            <td>{{ $item->peripheral->brand->name ?? 'N/A' }}</td>
            <td>{{ $item->peripheral->osystem->name ?? 'N/A' }}</td>
            <td>{{ $ipConfig }}</td>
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