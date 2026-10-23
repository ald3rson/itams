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
            font-size: 8px;
            line-height: 1.2;
        }
        .satisfaction-text {
            font-size: 9px;
            text-align: left;
            line-height: 1.2;
        }
        .main-title {
            font-size: 14px;
            font-weight: bold;
            text-align: center;
            padding: 10px 0;
        }
        .detail-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
        }
        .detail-table td {
            padding: 5px;
        }
        .equipment-table {
            width: 100%;
            border-collapse: collapse;
            margin: 10px 0;
        }
        .equipment-table th, 
        .equipment-table td {
            border: 0.5px solid #000;
            padding: 5px;
            text-align: left;
        }
        .signatures {
            width: 100%;
            margin-top: 20px;
            page-break-inside: avoid;
        }
        .signature-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 55px;
        }
        .signature-table td {
            
            padding: 5px;
            width: 50%;
            vertical-align: top;
        }
        .accessories-table td {
            padding: 5px;
            width: 50%;
        }
        .signature-line {
            border-top: 0.5px solid #000;
            width: 180px;
            margin-top: 25px;
            margin-bottom: 2px;
        }
        .signature-name {
            font-size: 11px;
            margin-top: 5px;
        }
        .status-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }
        .status-table td {
            border: 0.5px solid #000;
            padding: 5px;
        }
    </style>
</head>
<body>
    <div class="page">
        <!-- Left Form -->
        <div class="form-container">
            <div class="container">
                <!-- Header Section -->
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
                        <td colspan="5" style="height: 25px;"></td>
                    </tr>
                    <tr>
                        <td colspan="5" class="main-title" style="text-align: center;font-size:15px; height: 25px;">
                            REQUEST FOR TECHNICAL SUPPORT/ ICT EQUIPMENT
                        </td>
                    </tr>
                </table>

                <!-- Request Details -->
                <table class="detail-table">
                    <tr>
                        <td width="50%">
                            <strong>Request Type:</strong> {{ $supportRequest->request_type }}
                        </td>
                        <td width="50%">
                            <strong>Control No:</strong> {{ $supportRequest->control_number }}
                        </td>
                    </tr>
                    <tr>
                        <td>
                            <strong>Requested By:</strong> {{ $supportRequest->receivedBy?->name }}
                        </td>
                        <td>
                            <strong>Date:</strong> {{ $supportRequest->date ? $supportRequest->date->format('M d, Y') : '' }}
                        </td>
                    </tr>
                    <tr>
                        <td colspan="2">
                            <strong>Purpose/Title of Activity:</strong> {{ $supportRequest->purpose }}
                        </td>
                    </tr>
                    <tr>
                        <td>
                            <strong>Time/Duration:</strong> {{ $supportRequest->time_duration }}
                        </td>
                        <td>
                            <strong>Location of Activity:</strong> {{ $supportRequest->location_of_activity }}
                        </td>
                    </tr>
                </table>

            <!-- Equipment Details -->
            <table class="equipment-table">
                <thead>
                    <tr>
                        <th>Equipment</th>
                        <th>Brand/Model</th>
                        <th>Serial Number</th>
                    </tr>
                </thead>
                <tbody>
                    @if($peripherals->count() > 0)
                        @foreach($peripherals as $peripheral)
                        <tr>
                            <td>{{ $peripheral->type->name }}</td>
                            <td>{{ $peripheral->brand->name }}</td>
                            <td>{{ $peripheral->sn }}</td>
                        </tr>
                        @endforeach
                    @else
                        <tr>
                            <td colspan="3" style="text-align: center;">No equipment requested</td>
                        </tr>
                    @endif
                </tbody>
            </table>

                <!-- Accessories Section -->
                @if($supportRequest->accessories)
                <table class="accessories-table">
                    <tr>
                        <td>
                            <strong>Other Accessories:</strong> {{ $supportRequest->accessories }}
                        </td>
                    </tr>
                </table>
                @endif

                <!-- Signature Sections -->
                <table class="signature-table">
                    <tr>
                        <td>
                            @if($supportRequest->request_type == 'HYBRID MEETING SUPPORT' && $peripherals->count() == 0)
                                <h4 style="margin: 5px 0;">Request Details:</h4>
                                <p><strong>Date Requested:</strong> 
                                    {{ $supportRequest->date_released ? $supportRequest->date_released->format('M d, Y') : '' }}
                                </p>
                                <div class="signature-line"></div>
                                <p class="signature-name">Approved By: {{ $supportRequest->releasedBy?->name }}</p>
                                <div class="signature-line"></div>
                                <p class="signature-name">Requested By: {{ $supportRequest->receivedBy?->name }}</p>
                            @else
                                <h4 style="margin: 5px 0;">Release Details:</h4>
                                <p><strong>Date Released:</strong> 
                                    {{ $supportRequest->date_released ? $supportRequest->date_released->format('M d, Y') : '' }}
                                </p>
                                <div class="signature-line"></div>
                                <p class="signature-name">Released By: {{ $supportRequest->releasedBy?->name }}</p>
                                <div class="signature-line"></div>
                                <p class="signature-name">Received By: {{ $supportRequest->receivedBy?->name }}</p>
                            @endif
                        </td>
                        <td>
                            @if(!($supportRequest->request_type == 'HYBRID MEETING SUPPORT' && $peripherals->count() == 0))
                                <h4 style="margin: 5px 0;">Return Details:</h4>
                                <p><strong>Date Returned:</strong> 
                                    {{ $supportRequest->date_returned ? $supportRequest->date_returned->format('M d, Y') : '' }}
                                </p>
                                <div class="signature-line"></div>
                                <p class="signature-name">Returned By: {{ $supportRequest->returnedBy?->name }}</p>
                                <div class="signature-line"></div>
                                <p class="signature-name">Received By: {{ $supportRequest->returnReceivedBy?->name }}</p>
                            @endif
                        </td>
                    </tr>
                </table>

                <!-- Status Section -->
                @if($supportRequest->status_upon_return && !($supportRequest->request_type == 'HYBRID MEETING SUPPORT' && $peripherals->count() == 0))
                <table class="status-table">
                    <tr>
                        <td>
                            <h4 style="margin: 5px 0;">Status Upon Return:</h4>
                            <p style="margin: 3px 0;">{{ $supportRequest->status_upon_return }}</p>
                        </td>
                    </tr>
                </table>
                @endif
            </div>
        </div>

        <!-- Spacer -->
        <div class="spacer"></div>

        <!-- Right Form (Duplicate) -->
        <div class="form-container">
            <div class="container">
                <!-- Copy the entire content from above -->
                <!-- Header Section -->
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
                        <td colspan="5" style="height: 25px;"></td>
                    </tr>
                    <tr>
                        <td colspan="5" class="main-title" style="text-align: center;font-size:15px; height: 25px;">
                            REQUEST FOR TECHNICAL SUPPORT/ICT EQUIPMENT
                        </td>
                    </tr>
                </table>

                <!-- Request Details -->
                <table class="detail-table">
                    <tr>
                        <td width="50%">
                            <strong>Request Type:</strong> {{ $supportRequest->request_type }}
                        </td>
                        <td width="50%">
                            <strong>Control No:</strong> {{ $supportRequest->control_number }}
                        </td>
                    </tr>
                    <tr>
                        <td>
                            <strong>Requested By:</strong> {{ $supportRequest->receivedBy?->name }}
                        </td>
                        <td>
                            <strong>Date:</strong> {{ $supportRequest->date ? $supportRequest->date->format('M d, Y') : '' }}
                        </td>
                    </tr>
                    <tr>
                        <td colspan="2">
                            <strong>Purpose/Title of Activity:</strong> {{ $supportRequest->purpose }}
                        </td>
                    </tr>
                    <tr>
                        <td>
                            <strong>Time/Duration:</strong> {{ $supportRequest->time_duration }}
                        </td>
                        <td>
                            <strong>Location of Activity:</strong> {{ $supportRequest->location_of_activity }}
                        </td>
                    </tr>
                </table>

                <!-- Equipment Details -->
                <table class="equipment-table">
                    <thead>
                        <tr>
                            <th>Equipment</th>
                            <th>Brand/Model</th>
                            <th>Serial Number</th>
                        </tr>
                    </thead>
                    <tbody>
                        @if($peripherals->count() > 0)
                            @foreach($peripherals as $peripheral)
                            <tr>
                                <td>{{ $peripheral->type->name }}</td>
                                <td>{{ $peripheral->brand->name }}</td>
                                <td>{{ $peripheral->sn }}</td>
                            </tr>
                            @endforeach
                        @else
                            <tr>
                                <td colspan="3" style="text-align: center;">No equipment requested</td>
                            </tr>
                        @endif
                    </tbody>
                </table>

                <!-- Accessories Section -->
                @if($supportRequest->accessories)
                <table class="accessories-table">
                    <tr>
                        <td>
                            <strong>Other Accessories:</strong> {{ $supportRequest->accessories }}
                        </td>
                    </tr>
                </table>
                @endif

                <!-- Signature Sections -->
                <table class="signature-table">
                    <tr>
                        <td>
                            @if($supportRequest->request_type == 'HYBRID MEETING SUPPORT' && $peripherals->count() == 0)
                                <h4 style="margin: 5px 0;">Request Details:</h4>
                                <p><strong>Date Requested:</strong> 
                                    {{ $supportRequest->date_released ? $supportRequest->date_released->format('M d, Y') : '' }}
                                </p>
                                <div class="signature-line"></div>
                                <p class="signature-name">Approved By: {{ $supportRequest->releasedBy?->name }}</p>
                                <div class="signature-line"></div>
                                <p class="signature-name">Requested By: {{ $supportRequest->receivedBy?->name }}</p>
                            @else
                                <h4 style="margin: 5px 0;">Release Details:</h4>
                                <p><strong>Date Released:</strong> 
                                    {{ $supportRequest->date_released ? $supportRequest->date_released->format('M d, Y') : '' }}
                                </p>
                                <div class="signature-line"></div>
                                <p class="signature-name">Released By: {{ $supportRequest->releasedBy?->name }}</p>
                                <div class="signature-line"></div>
                                <p class="signature-name">Received By: {{ $supportRequest->receivedBy?->name }}</p>
                            @endif
                        </td>
                        <td>
                            @if(!($supportRequest->request_type == 'HYBRID MEETING SUPPORT' && $peripherals->count() == 0))
                                <h4 style="margin: 5px 0;">Return Details:</h4>
                                <p><strong>Date Returned:</strong> 
                                    {{ $supportRequest->date_returned ? $supportRequest->date_returned->format('M d, Y') : '' }}
                                </p>
                                <div class="signature-line"></div>
                                <p class="signature-name">Returned By: {{ $supportRequest->returnedBy?->name }}</p>
                                <div class="signature-line"></div>
                                <p class="signature-name">Received By: {{ $supportRequest->returnReceivedBy?->name }}</p>
                            @endif
                        </td>
                    </tr>
                </table>

                <!-- Status Section -->
                @if($supportRequest->status_upon_return && !($supportRequest->request_type == 'HYBRID MEETING SUPPORT' && $peripherals->count() == 0))
                <table class="status-table">
                    <tr>
                        <td>
                            <h4 style="margin: 5px 0;">Status Upon Return:</h4>
                            <p style="margin: 3px 0;">{{ $supportRequest->status_upon_return }}</p>
                        </td>
                    </tr>
                </table>
                @endif
            </div>
        </div>
    </div>
</body>
</html>