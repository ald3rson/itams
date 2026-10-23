<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Preventive Maintenance Report</title>
    <style>
        @page { 
            size: A4 portrait; 
            margin: 5mm;
        }
        body { 
            font-family: "Times New Roman", Times, serif;
            font-size: 10px; 
            line-height: 1.3;
            margin: 0;
            padding: 0;
            width: 100%;
            height: 148.5mm; /* Half of A4 height (297mm / 2) */
            box-sizing: border-box;
        }
        .header {
            margin-bottom: 8px;
        }
        .logo, .qr-code {
            width: 45px;
            height: 45px;
        }
        table { 
            width: 100%; 
            table-layout: fixed;
            border-collapse: collapse;
            margin-bottom: 8px;
        }
        td { 
            padding: 3px 4px; 
            border: 0.5px solid black;
            word-wrap: break-word;
            overflow-wrap: break-word;
            font-size: 10px;
            line-height: 1.4;
        }
        .no-border td {
            border: none;
        }
        .section-header { 
            background-color: #f2f2f2; 
            font-weight: bold;
        }
        .checkbox { 
            width: 8px; 
            height: 8px; 
            border: 0.5px solid black; 
            display: inline-block; 
            margin-right: 2px;
            vertical-align: middle;
        }
        .checked {
            background-color: black;
        }
        .col-50 {
            width: 50%;
        }
        .header-table {
            margin-bottom: 5px;
        }
        .title-cell {
            text-align: center;
            font-size: 14px;
            font-weight: bold;
            padding: 4px !important;
        }
    </style>
</head>
<body>
<div class="header">
    <table class="no-border">
        <tr>
            <td width="10%" style="vertical-align: middle;">
                <img src="{{ asset('images/doe_logo.png') }}" alt="DOE Logo" class="logo">
            </td>
            <td width="35%" style="text-align: left; font-size: 10px; vertical-align: middle; white-space: nowrap;">
                Department of Energy<br>
                Information Technology and Management Services<br>
                Information Services Division
            </td>
            <td width="10%" style="text-align: right; vertical-align: middle;">
                
            </td>
            <td width="10%" style="text-align: right; vertical-align: middle;">
                <img src="{{ $qrCodeSrc }}" alt="QR Code" class="qr-code">
            </td>
            <td width="35%" style="font-size: 10px; vertical-align: middle; text-align: left;">
                Client Satisfaction Measurement<br>
                Computer Maintenance Section
            </td>
        </tr>

        <tr>
            <td colspan="5" style="text-align: center; font-size: 15px;"><b>Preventive Maintenance Report</b></td>
        </tr>           
    </table>
</div>

<table>
    <colgroup>
        <col class="col-50">
        <col class="col-50">
    </colgroup>
    <tr>
        <td colspan="2">Control Number: {{ $service->job_order_no ?? '' }}</td>
    </tr>
    <tr>
        <td>End-User: {{ $service->user->name ?? '' }}</td>
        <td>Date & Time Attended: {{ $service->date_attended ?? '' }}</td>
    </tr>
    <tr>
        <td>Office/Bu./Serv./Div.: {{ $service->user->bureau ?? '' }} / {{ $service->user->division ?? '' }}</td>
        <td>ISD-CSS personnel: {{ $service->assignee->name ?? $service->createdBy->name ?? 'N/A' }}</td>
    </tr>
    <tr>
        <td>Equipment Brand/Model: {{ $peripheral->brand->name ?? '' }} / {{ $peripheral->type->name ?? '' }}</td>
        <td>Overall Health: {{ ucfirst($service->system_health ?? '') }}</td>
    </tr>
    <tr>
        <td>S/N: {{ $peripheral->sn ?? '' }}</td>
        <td>Date Finished: {{ $service->date_finished ?? '' }}</td>
    </tr>
    <tr>
        <td class="section-header">Computer System Specifications</td>
        <td class="section-header">Maintenance Checklist</td>
    </tr>
    <tr>
        <td style="vertical-align: top;">
            Computer Name: {{ $peripheral->computer_name ?? '_________________' }}<br>
            Computer Type: {{ $peripheral->type?->name ?? '_________________' }}<br>
            Processor: {{ $peripheral->processor?->name ?? '_________________' }}<br>
            Storage: {{ $peripheral->scapacity?->name ?? '_________' }}<br>
            RAM: {{ $peripheral->rcapacity?->name ?? '_________' }}<br>
            OS: {{ $peripheral->osystem?->name ?? '_________' }}<br>
            Domain: {{ $peripheral->domain ?? 'N/A' }}<br>
            IP Address: {{ $peripheral->ip_config ?? 'N/A' }}<br>
            Monitor Brand: {{ $peripheral->brand?->name ?? '_________' }}<br>
            Monitor S/N: {{ $peripheral->sn ?? '_________________' }}
        </td>
        <td style="vertical-align: top;">
            Hardware Maintenance:<br>
            @php
    $hardware_checks = $service->hardware_checks ?? [];
@endphp
<span class="checkbox {{ in_array('cleaning', $hardware_checks) ? 'checked' : '' }}"></span>Physical Cleaning<br>
<span class="checkbox {{ in_array('components', $hardware_checks) ? 'checked' : '' }}"></span>Component Check<br>
<span class="checkbox {{ in_array('thermal', $hardware_checks) ? 'checked' : '' }}"></span>Thermal Management<br>
            <br>
            Software Updates:<br>
            @php
    $software_checks = $service->software_checks ?? [];
@endphp
<span class="checkbox {{ in_array('windows', $software_checks) ? 'checked' : '' }}"></span>Windows Update<br>
<span class="checkbox {{ in_array('office365', $software_checks) ? 'checked' : '' }}"></span>Office 365<br>
<span class="checkbox {{ in_array('antivirus', $software_checks) ? 'checked' : '' }}"></span>Antivirus<br>
<span class="checkbox {{ in_array('ninjaone', $software_checks) ? 'checked' : '' }}"></span>NinjaOne Agent
        </td>
    </tr>
    <tr>
        <td colspan="2">
            Remarks: {{ $service->remarks ?? '' }}
        </td>
    </tr>
    <tr>
        <td style="vertical-align: top;">
            Terms:<br>
            1.) Make it a habit to back-up your files. IT personnel is not liable for any lost damage of file that may occur during the preventive maintenance inspection.
        </td>
        <td style="vertical-align: top;">
            Acknowledged by:<br><br>
            ________________________________<br>
            End-user name and signature
        </td>
    </tr>
</table>
</body>
</html>