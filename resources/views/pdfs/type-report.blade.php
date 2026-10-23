<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Type Report</title>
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
<h1>Type Report</h1>
<p>
<strong>Start Date:</strong> {{ $startDate ?? 'Not specified' }}<br>
<strong>End Date:</strong> {{ $endDate ?? 'Not specified' }}<br>
<strong>Selected Types:</strong> {{ $selectedTypes ?? 'All' }}
</p>
<table>
<thead>
<tr>
<th>No.</th>
<th>Type</th>
<th>Name</th>
<th>Bureau</th>
<th>Division</th>
<th>Brand</th>
<th>Processor</th>
<th>Serial Number</th>
<th>Year Acquired</th>
</tr>
</thead>
<tbody>
 @foreach($data as $index => $item)
<tr>
<td>{{ $startingNumber + $index }}</td>
<td>{{ $item->computer_type ?? 'N/A' }}</td>
            <td>
                @if($item->user_id)
                    @php
                        $user = \App\Models\User::find($item->user_id);
                    @endphp
                    {{ $user ? $user->name : 'N/A' }}
                @else
                    N/A
                @endif
            </td>
<td>{{ $item->bureau ?? 'N/A' }}</td>
<td>{{ $item->division ?? 'N/A' }}</td>
<td>{{ $item->brand_name ?? 'N/A' }}</td>
<td>{{ $item->processor_name ?? 'N/A' }}</td>
<td>{{ $item->sn ?? 'N/A' }}</td>
<td>{{ $item->year_acquired ?? 'N/A' }}</td>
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