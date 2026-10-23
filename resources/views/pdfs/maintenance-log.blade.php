<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        @page {
            size: A4 landscape;
            margin: 1cm;
        }
        
        body { 
            font-family: Arial, sans-serif;
            line-height: 1.3;
            font-size: 11px;
            margin: 0;
            padding: 0;
        }

        .page {
            width: 100%;
            display: table;
        }

        .form-container {
            width: 48%;
            display: table-cell;
            vertical-align: top;
        }

        .spacer {
            width: 3.5%;
            display: table-cell;
        }

        .container {
            width: 100%;
        }
        
        .header-table {
            width: 100%;
            margin-bottom: 15px;
            border-collapse: collapse;
        }
        
        .header-table td {
            border: none;
            vertical-align: top;
            padding: 2px;
        }
        
        .logo {
            width: 40px;
            height: 40px;
        }
        
        .qr-code {
            width: 40px;
            height: 40px;
        }
        
        .dept-info {
            font-size: 11px;
            line-height: 1.2;
        }
        
        .satisfaction-text {
            font-size: 11px;
            text-align: left;
            line-height: 1.2;
        }
        
        .main-title {
            font-size: 14px;
            font-weight: bold;
            text-align: center;
            padding: 10px 0;
        }
        
        .content-table { 
            width: 100%; 
            border-collapse: collapse; 
            margin-top: 20px;
        }
        
        .content-table th, 
        .content-table td { 
            border: 1px solid #ddd; 
            padding: 8px; 
            text-align: left; 
        }
        
        .content-table th { 
            background-color: #f4f4f4; 
            width: 25%;
        }
    </style>
</head>
<body>
    <div class="page">
        <!-- Left Form -->
        <div class="form-container">
            <div class="container">
                <table class="header-table">
                    <tr>
                        <td width="10%">
                            <img src="{{ public_path('images/doe_logo.png') }}" alt="DOE Logo" class="logo">
                        </td>
                        <td width="45%" class="dept-info">
                            Department of Energy<br>
                            Information Technology and Management Services<br>
                            Information Services Division
                        </td>
                        <td width="10%"></td>
                        <td width="10%" style="text-align: right;">
                            <img src="{{ $qrCodeSrc }}" alt="QR Code" class="qr-code">
                        </td>
                        <td width="45%" class="satisfaction-text">
                            Client Satisfaction Measurement<br>
                            Computer Maintenance Section
                        </td>
                    </tr>
                    <tr>
                        <td colspan="5" class="main-title">
                            <div style="margin: 15px 0 0 0;">LED WALL MAINTENANCE LOG</div>
                        </td>
                    </tr>
                </table>

                <table class="content-table">
                    <tr>
                        <th>Date</th>
                        <td>{{ $maintenance->date->format('d-M-Y') }}</td>
                    </tr>
                    <tr>
                        <th>Location</th>
                        <td>{{ $locations[$maintenance->location] ?? $maintenance->location }}</td>
                    </tr>
                    <tr>
                        <th>Activity Type</th>
                        <td>
                            @if(is_array($maintenance->activity_type))
                                {{ collect($maintenance->activity_type)
                                    ->map(fn($type) => $activityTypes[$type] ?? $type)
                                    ->join(', ') }}
                            @else
                                {{ $activityTypes[$maintenance->activity_type] ?? $maintenance->activity_type }}
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <th>Issues Found</th>
                        <td>{{ $maintenance->issues_found }}</td>
                    </tr>
                    <tr>
                        <th>Actions Taken</th>
                        <td>{{ $maintenance->actions_taken }}</td>
                    </tr>
                    <tr>
                        <th>Status</th>
                        <td>{{ ucfirst($maintenance->status) }}</td>
                    </tr>
                    <tr>
                        <th>Technician</th>
                        <td>{{ $maintenance->technician->name }}</td>
                    </tr>
                    <tr>
                        <th>Approved By</th>
                        <td>Raul C. Drapete</td>
                    </tr>
                </table>
            </div>
        </div>

        <!-- Spacer -->
        <div class="spacer"></div>

        <!-- Right Form (Duplicate) -->
        <div class="form-container">
            <div class="container">
                <table class="header-table">
                    <tr>
                        <td width="10%">
                            <img src="{{ public_path('images/doe_logo.png') }}" alt="DOE Logo" class="logo">
                        </td>
                        <td width="45%" class="dept-info">
                            Department of Energy<br>
                            Information Technology and Management Services<br>
                            Information Services Division
                        </td>
                        <td width="10%"></td>
                        <td width="10%" style="text-align: right;">
                            <img src="{{ $qrCodeSrc }}" alt="QR Code" class="qr-code">
                        </td>
                        <td width="45%" class="satisfaction-text">
                            Client Satisfaction Measurement<br>
                            Computer Maintenance Section
                        </td>
                    </tr>
                    <tr>
                        <td colspan="5" class="main-title">
                            <div style="margin: 15px 0 0 0;">LED WALL MAINTENANCE LOG</div>
                        </td>
                    </tr>
                </table>

                <table class="content-table">
                    <tr>
                        <th>Date</th>
                        <td>{{ $maintenance->date->format('d-M-Y') }}</td>
                    </tr>
                    <tr>
                        <th>Location</th>
                        <td>{{ $locations[$maintenance->location] ?? $maintenance->location }}</td>
                    </tr>
                    <tr>
                        <th>Activity Type</th>
                        <td>
                            @if(is_array($maintenance->activity_type))
                                {{ collect($maintenance->activity_type)
                                    ->map(fn($type) => $activityTypes[$type] ?? $type)
                                    ->join(', ') }}
                            @else
                                {{ $activityTypes[$maintenance->activity_type] ?? $maintenance->activity_type }}
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <th>Issues Found</th>
                        <td>{{ $maintenance->issues_found }}</td>
                    </tr>
                    <tr>
                        <th>Actions Taken</th>
                        <td>{{ $maintenance->actions_taken }}</td>
                    </tr>
                    <tr>
                        <th>Status</th>
                        <td>{{ ucfirst($maintenance->status) }}</td>
                    </tr>
                    <tr>
                        <th>Technician</th>
                        <td>{{ $maintenance->technician->name }}</td>
                    </tr>
                    <tr>
                        <th>Approved By</th>
                        <td>Raul C. Drapete</td>
                    </tr>
                </table>
            </div>
        </div>
    </div>
</body>
</html>