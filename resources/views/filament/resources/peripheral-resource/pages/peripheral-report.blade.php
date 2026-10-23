<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Peripheral Report</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            line-height: 1.6;
        }
        h1 {
            color: #333;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        th, td {
            border: 1px solid #ddd;
            padding: 8px;
            text-align: left;
        }
        th {
            background-color: #f2f2f2;
        }
    </style>
</head>
<body>
    <h1>Peripheral Report</h1>
    
    <table>
        <tr>
            <th>Type</th>
            <td>{{ $peripheral->type->name }}</td>
        </tr>
        <tr>
            <th>Serial Number</th>
            <td>{{ $peripheral->sn }}</td>
        </tr>
        <tr>
            <th>Brand</th>
            <td>{{ $peripheral->brand->name }}</td>
        </tr>
        @if($peripheral->osystem)
        <tr>
            <th>Operating System</th>
            <td>{{ $peripheral->osystem->name }}</td>
        </tr>
        @endif
        @if($peripheral->processor)
        <tr>
            <th>Processor</th>
            <td>{{ $peripheral->processor->name }}</td>
        </tr>
        @endif
        @if($peripheral->scapacity)
        <tr>
            <th>Storage Capacity</th>
            <td>{{ $peripheral->scapacity->name }}</td>
        </tr>
        @endif
        @if($peripheral->rcapacity)
        <tr>
            <th>RAM Capacity</th>
            <td>{{ $peripheral->rcapacity->name }}</td>
        </tr>
        @endif
        <tr>
            <th>Remarks</th>
            <td>{{ $peripheral->computer_name }}</td>
        </tr>
        <tr>
            <th>Patch Version</th>
            <td>{{ $peripheral->patch }}</td>
        </tr>
    </table>

    @if($peripheral->services->isNotEmpty())
    <h2>Services</h2>
    <table>
        <thead>
            <tr>
                <th>Owner</th>
                <th>Division</th>
                <th>Bureau</th>
            </tr>
        </thead>
        <tbody>
            @foreach($peripheral->services as $service)
            <tr>
                <td>{{ $service->owner->name }}</td>
                <td>{{ $service->owner->division }}</td>
                <td>{{ $service->owner->bureau }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
    @endif
</body>
</html>