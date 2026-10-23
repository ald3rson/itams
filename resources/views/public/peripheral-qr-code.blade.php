<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Peripheral QR Code</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
            margin: 0;
            background-color: #f0f0f0;
        }
        
        .container {
            background-color: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
            text-align: center;
            max-width: 500px;
            width: 100%;
        }
        
        .dropdown {
            position: relative;
            display: inline-block;
            margin: 4px 2px;
        }
        
        .dropdown-button {
            background-color: #4CAF50;
            color: white;
            padding: 10px 20px;
            text-align: center;
            text-decoration: none;
            font-size: 16px;
            border-radius: 4px;
            cursor: pointer;
            border: none;
            min-width: 180px;
        }
        
        .dropdown-content {
            display: none;
            position: absolute;
            background-color: #f9f9f9;
            min-width: 180px;
            box-shadow: 0px 8px 16px 0px rgba(0,0,0,0.2);
            z-index: 1;
            border-radius: 4px;
            left: 0;
        }
        
        .dropdown-content a {
            color: black;
            padding: 12px 16px;
            text-decoration: none;
            display: block;
            text-align: left;
        }
        
        .dropdown-content a:hover {
            background-color: #f1f1f1;
            border-radius: 4px;
        }
        
        .dropdown:hover .dropdown-content {
            display: block;
        }
        
        .dropdown:hover .dropdown-button {
            background-color: #3e8e41;
        }
        
        .transfer-button {
            background-color: #FF0000;
        }
        
        .transfer-button:hover {
            background-color: #cc0000 !important;
        }
        
        .btn-container {
            display: flex;
            justify-content: center;
            gap: 10px;
            flex-wrap: wrap;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>Equipment Details</h1>
        
        <p><strong>Type:</strong> {{ $peripheral->type->name }}</p>
        <p><strong>Serial Number:</strong> {{ $peripheral->sn }}</p>
        <p><strong>Brand:</strong> {{ $peripheral->brand->name }}</p>
        <p><strong>Year Acquired:</strong> {{ $peripheral->year_acquired }}</p>
        <p><strong>Bureau / Division:</strong> 
            {{ $peripheral->services()->latest()->first()?->newOwner?->bureau ?? $peripheral->services()->latest()->first()?->user?->bureau ?? 'N/A' }} / 
            {{ $peripheral->services()->latest()->first()?->newOwner?->division ?? $peripheral->services()->latest()->first()?->user?->division ?? 'N/A' }}
        </p>
        
        <div class="btn-container">
            <div class="dropdown">
                <button class="dropdown-button">Request Support</button>
                <div class="dropdown-content">
                    <a href="https://doeitms.eastus2.cloudapp.azure.com/incidents/create">Report Incident</a>
                    <a href="https://doeitms.eastus2.cloudapp.azure.com/service-requests/create">Create Service Request</a>
                </div>
            </div>
            
            <div class="dropdown">
                <button class="dropdown-button transfer-button">Transfer / RTS</button>
                <div class="dropdown-content">
                    <a href="{{ route('peripherals.edit', ['peripheral' => $peripheral]) }}">Transfer Equipment</a>
                    <a href="{{ route('peripherals.edit', ['peripheral' => $peripheral, 'action' => 'return']) }}">Return Equipment</a>
                </div>
            </div>
            
            <div class="dropdown">
                <a href="{{ route('peripherals.edit', ['peripheral' => $peripheral]) }}" 
                   class="dropdown-button transfer-button" 
                   style="text-decoration: none; display: inline-block;">
                    Update Device
                </a>
            </div>
        </div>
    </div>
</body>
</html>