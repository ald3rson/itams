<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transfer Request Form</title>
    <style>
        @page { size: A5 landscape; margin: 5mm; }
        body { 
            font-family: "Times New Roman", Times, serif;
            font-size: 11px; 
            line-height: 1;
        }
        .header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 10px;
        }
        .logo, .qr-code {
            width: 40px;
            height: 40px;
        }
        .header-text {
            text-align: center;
        }
        .header-text h3 { 
            font-size: 10px; 
            margin: 0;
        }
        .header-text h2 { 
            font-size: 12px; 
            margin: 5px 0;
        }
        table { 
            width: 100%; 
            border-collapse: collapse;
            margin-bottom: 10px;
        }
        td { 
            padding: 2px; 
            border: 0.5px solid black;
        }
        .no-border td {
            border: none;
        }
        .section-header { 
            background-color: #f2f2f2; 
            font-weight: bold;
        }
        .status {
            font-weight: bold;
            font-size: 14px;
            text-align: center;
            padding: 5px;
            margin-bottom: 10px;
        }
        .status-pending {
            color: #FFA500;
        }
        .status-approved {
            color: #008000;
        }
        .status-rejected {
            color: #FF0000;
        }
    </style>
</head>
<body>
    <div class="header">
        <table class="no-border">
            <tr>
                <td width="10%">
                    <img src="{{ asset('images/doe_logo.png') }}" alt="DOE Logo" class="logo">
                </td>
                <td width="55%" style="text-align: left;font-size:13px">
                    <div>
                        Department of Energy<br>
                        Information Technology and Management Services<br>
                        Information Services Division
                    </div>
                </td>
                <td width="20%">
                </td>
                <td width="10%" style="text-align: right;">
                    <img src="{{ $qrCodeSrc }}" alt="QR Code" class="qr-code">
                </td>
                <td width="55%" style="font-size:13px">
                    <div>
                        Client Satisfaction Measurement<br>
                        Computer Maintenance Section
                    </div>
                </td>
            </tr>
            <tr>
                <td colspan="5" style="text-align: center;font-size:15px"><b>Transfer Request Form</b></td>
            </tr>
        </table>
    </div>

    <div class="status status-{{ strtolower($transferStatus) }}">
        Transfer Status: {{ $transferStatus }}
    </div>

    <table>
        <tr>
            <td width="50%">Transfer Request No.: {{ $service->job_order_no ?? '' }}</td>
            <td width="50%">Date: {{ now()->format('Y-m-d') }}</td>
        </tr>
        <tr>
            <td width="50%">Equipment: {{ $peripheral->type->name ?? '' }}</td>
            <td width="50%">Brand/Model: {{ $peripheral->brand->name ?? '' }}</td>
        </tr>
        <tr>
            <td width="50%">Serial Number: {{ $peripheral->sn ?? '' }}</td>
            <td width="50%"></td>
        </tr>
    </table>

    <table>
        <tr class="section-header">
            <td colspan="2">Current User Information</td>
        </tr>
        <tr>
            <td width="50%">Name: {{ $service->user->name ?? '' }}</td>
            <td width="50%">Bureau / Division: {{ $service->user->bureau ?? '' }} / {{ $service->user->division ?? '' }}</td>
        </tr>
    </table>

    <table>
        <tr class="section-header">
            <td colspan="2">New User Information</td>
        </tr>
        <tr>
            <td width="50%">Name: {{ $newUser->name ?? 'N/A' }}</td>
            <td width="50%">Bureau / Division: {{ $newUser->bureau ?? 'N/A' }} / {{ $newUser->division ?? 'N/A' }}</td>
        </tr>
    </table>

    <table>
        <tr class="section-header">
            <td colspan="2">Reason for Transfer</td>
        </tr>
        <tr>
            <td colspan="2" style="height: 50px;"></td>
        </tr>
    </table>

    <table>
        <tr class="section-header">
            <td width="33%">Requested by:</td>
            <td width="33%">Approved by:</td>
            <td width="33%">Received by:</td>
        </tr>
        <tr>
            <td style="height: 50px;"></td>
            <td style="height: 50px;"></td>
            <td style="height: 50px;"></td>
        </tr>
        <tr>
            <td>{{ $service->createdBy->name ?? 'N/A' }}</td>
            <td>{{ $transferStatus === 'Approved' ? (Auth::user()->name ?? 'N/A') : '' }}</td>
            <td>{{ $newUser->name ?? 'N/A' }}</td>
        </tr>
        <tr>
            <td>Date: {{ $service->created_at->format('Y-m-d') ?? 'N/A' }}</td>
            <td>Date: {{ $transferStatus === 'Approved' ? now()->format('Y-m-d') : '___________________' }}</td>
            <td>Date: {{ $transferStatus === 'Approved' ? now()->format('Y-m-d') : '___________________' }}</td>
        </tr>
    </table>
</body>
</html>