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
            margin-bottom: 30px;
        }
        
        .detail-table td {
            padding: 5px;
        }
        
        .equipment-table {
            width: 100%;
            border-collapse: collapse;
            margin: 0;
        }
        
        .equipment-table th {
            border: 0.5px solid #000;
            padding: 2px;
            text-align: left;
            height: 20px;
        }
        
        .equipment-table td {
            border: 0.5px solid #000;
            padding: 2px;
            text-align: left;
            height: 20px;
            vertical-align: top;
        }
        
        .equipment-table td p {
            margin: 0;
            padding: 0;
            line-height: 1.2;
        }
        
        .equipment-table td.quantity-column {
            text-align: center;
        }
        
        .signature-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 30px;
        }
        
        .signature-table td {
            padding: 5px;
            width: 33.33%;
            vertical-align: top;
        }
        
        .signature-line {
            border-top: 0.5px solid #000;
            width: 150px;
            margin-top: 25px;
            margin-bottom: 2px;
        }
        
        .signature-name {
            font-size: 11px;
            margin-top: 5px;
        }
        
        .peripheral-details {
            font-size: 10px;
            color: #666;
            margin-top: 2px;
        }
        
        .serial-details {
            font-size: 10px;
            color: #333;
            margin-top: 2px;
        }
        
        .total-label {
            text-align: right;
            font-weight: bold;
        }
        
        .total-value {
            text-align: center;
            font-weight: bold;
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
                            <img src="{{ $qrCode }}" alt="QR Code" class="qr-code">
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
                        <td colspan="5" class="main-title" style="height: 25px;">
                            IT SUPPLIES REQUEST FORM
                        </td>
                    </tr>
                </table>

                <!-- Request Details -->
                <table class="detail-table">
                    <tr>
                        <td width="33%">
                            <strong>Request Number:</strong><br> {{ $record->request_number }}
                        </td>
                        <td width="33%">
                            <strong>Date Created:</strong> {{ $record->created_at->format('M d, Y') }}
                        </td>
                        <td width="34%">
                            <strong>Date Released:</strong> {{ $record->date_released ? date('M d, Y', strtotime($record->date_released)) : 'N/A' }}
                        </td>
                    </tr>
                    <tr>
                        <td colspan="3">
                            <strong>Bureau/Div.:</strong> {{ $record->receiver->bureau ?? 'N/A' }} / {{ $record->receiver->division ?? 'N/A' }}
                        </td>
                    </tr>
                </table>

                <!-- Items Table -->
                <table class="equipment-table">
                    <thead>
                        <tr>
                            <th width="40%" style="text-align: center;">Item Description</th>
                            <th width="15%" class="quantity-column" style="text-align: center;">Quantity</th>
                            <th width="45%" style="text-align: center;">Device Details</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php
                            $itemCount = count($record->items);
                            $emptyRowsNeeded = max(0, 10 - $itemCount);
                            $totalQuantity = 0;
                        @endphp
                        
                        @foreach($record->items as $item)
                        @php
                            $totalQuantity += $item->quantity;
                        @endphp
                        <tr>
                            <td>
                                <p>{{ $item->stock->name ?? 'N/A' }}</p>
                            </td>
                            <td class="quantity-column">
                                <p>{{ $item->quantity }}</p>
                            </td>
                            <td>
                                @if($item->serialNumber)
                                    <p>
                                        <strong>Item S/N:</strong> {{ $item->serialNumber->serial_number }}
                                    </p>
                                @endif
                                
                                @if($item->peripheral)
                                    <p>
                                        <strong>Device S/N:</strong> {{ $item->peripheral->sn }}
                                        @if($item->peripheral->type)
                                            <span class="peripheral-details">Type: {{ $item->peripheral->type->name }}</span>
                                        @endif
                                        @if($item->peripheral->brand)
                                            <span class="peripheral-details">Brand: {{ $item->peripheral->brand->name }}</span>
                                        @endif
                                    </p>
                                @endif
                                
                                @if(!$item->serialNumber && !$item->peripheral)
                                    <p>N/A</p>
                                @endif
                            </td>
                        </tr>
                        @endforeach
                        
                        @for($i = 0; $i < $emptyRowsNeeded; $i++)
                        <tr>
                            <td>&nbsp;</td>
                            <td class="quantity-column">&nbsp;</td>
                            <td>&nbsp;</td>
                        </tr>
                        @endfor
                    </tbody>
                    <tfoot>
                        <tr>
                            <td class="total-label"><strong>Total Items:</strong></td>
                            <td class="quantity-column">{{ $totalQuantity }}</td>
                            <td></td>
                        </tr>
                    </tfoot>
                </table>

                <!-- Signature Section (3 columns now) -->
                <table class="signature-table">
                    <tr>
                        <td>
                            <div class="signature-line"></div>
                            <p class="signature-name">Received By: {{ $record->receiver->name }}</p>
                        </td>
                        <td>
                            <div class="signature-line"></div>
                            <p class="signature-name">Released By: {{ $record->releaser->name }}</p>
                        </td>
                        <td>
                            <div class="signature-line"></div>
                            <p class="signature-name">Approved By: Nixon B. Aguilar</p>
                        </td>
                    </tr>
                </table>
            </div>
        </div>

        <!-- Spacer -->
        <div class="spacer"></div>

        <!-- Right Form (Duplicate) -->
        <div class="form-container">
            <div class="container">
                <!-- Copy of the entire content from above -->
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
                            <img src="{{ $qrCode }}" alt="QR Code" class="qr-code">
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
                        <td colspan="5" class="main-title" style="height: 25px;">
                            IT SUPPLIES REQUEST FORM
                        </td>
                    </tr>
                </table>

                <!-- Request Details -->
                <table class="detail-table">
                    <tr>
                        <td width="33%">
                            <strong>Request Number:</strong> <br>{{ $record->request_number }}
                        </td>
                        <td width="33%">
                            <strong>Date Created:</strong> {{ $record->created_at->format('M d, Y') }}
                        </td>
                        <td width="34%">
                            <strong>Date Released:</strong> {{ $record->date_released ? date('M d, Y', strtotime($record->date_released)) : 'N/A' }}
                        </td>
                    </tr>
                    <tr>
                        <td colspan="3">
                            <strong>Bureau/Division:</strong> {{ $record->receiver->bureau ?? 'N/A' }} / {{ $record->receiver->division ?? 'N/A' }}
                        </td>
                    </tr>
                </table>

                <!-- Items Table -->
                <table class="equipment-table">
                    <thead>
                        <tr>
                            <th width="40%" style="text-align: center;">Item Description</th>
                            <th width="15%" class="quantity-column" style="text-align: center;">Quantity</th>
                            <th width="45%" style="text-align: center;">Device Details</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php
                            $itemCount = count($record->items);
                            $emptyRowsNeeded = max(0, 10 - $itemCount);
                            $totalQuantity = 0;
                        @endphp
                        
                        @foreach($record->items as $item)
                        @php
                            $totalQuantity += $item->quantity;
                        @endphp
                        <tr>
                            <td>
                                <p>{{ $item->stock->name ?? 'N/A' }}</p>
                            </td>
                            <td class="quantity-column">
                                <p>{{ $item->quantity }}</p>
                            </td>
                            <td>
                                @if($item->serialNumber)
                                    <p>
                                        <strong>Item S/N:</strong> {{ $item->serialNumber->serial_number }}
                                    </p>
                                @endif
                                
                                @if($item->peripheral)
                                    <p>
                                        <strong>Device S/N:</strong> {{ $item->peripheral->sn }}
                                        @if($item->peripheral->type)
                                            <span class="peripheral-details">Type: {{ $item->peripheral->type->name }}</span>
                                        @endif
                                        @if($item->peripheral->brand)
                                            <span class="peripheral-details">Brand: {{ $item->peripheral->brand->name }}</span>
                                        @endif
                                    </p>
                                @endif
                                
                                @if(!$item->serialNumber && !$item->peripheral)
                                    <p>N/A</p>
                                @endif
                            </td>
                        </tr>
                        @endforeach
                        
                        @for($i = 0; $i < $emptyRowsNeeded; $i++)
                        <tr>
                            <td>&nbsp;</td>
                            <td class="quantity-column">&nbsp;</td>
                            <td>&nbsp;</td>
                        </tr>
                        @endfor
                    </tbody>
                    <tfoot>
                        <tr>
                            <td class="total-label"><strong>Total Items:</strong></td>
                            <td class="quantity-column">{{ $totalQuantity }}</td>
                            <td></td>
                        </tr>
                    </tfoot>
                </table>

                <!-- Signature Section (3 columns now) -->
                <table class="signature-table">
                    <tr>
                        <td>
                            <div class="signature-line"></div>
                            <p class="signature-name">Received By: {{ $record->receiver->name }}</p>
                        </td>
                        <td>
                            <div class="signature-line"></div>
                            <p class="signature-name">Released By: {{ $record->releaser->name }}</p>
                        </td>
                        <td>
                            <div class="signature-line"></div>
                            <p class="signature-name">Approved By: Nixon B. Aguilar</p>
                        </td>
                    </tr>
                </table>
            </div>
        </div>
    </div>
</body>
</html>