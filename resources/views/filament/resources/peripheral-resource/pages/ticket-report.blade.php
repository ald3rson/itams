@php
use Carbon\Carbon;
@endphp

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ticket Report</title>
    <style>
        @page { size: A5 landscape; margin: 5mm; }
        body { 
            font-family: Arial, sans-serif; 
            font-size: 9px; 
            line-height: 1.2;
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
        }
        td { 
            padding: 2px; 
            border: 0.5px solid black;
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
        }
    </style>
</head>
<body>
    <table width="100%" height="50%" cellpadding="0" cellspacing="0" border="0">
        <tr>
            <td width="70" align="left" valign="top">
                <img src="{{ public_path('images/doe_logo.png') }}" alt="Logo" width="90" height="90" style="object-fit: contain;">
            </td>
            <td align="center" valign="top">
                <h3 style="margin: 0;">Department of Energy<br>Information Technology and Management Services<br>Information Services Division</h3>
                <h2 style="margin: 10px 0;">SERVICE REPORT</h2>
            </td>
            <td width="70" align="right" valign="top">
                <img src="{{ $qrCodeSrc }}" alt="QR Code" width="90" height="90" style="object-fit: contain;">
            </td>
        </tr>
    </table>

    <table width="100%" cellspacing="0" cellpadding="4" border="1">
        <tr>
            <td width="50%">Contact Person: {{ $ticket->requester }}</td>
            <td width="50%">Ticket No.: {{ $ticket->id }}</td>
        </tr>
        <tr>
            <td width="50%">Organization: {{ $ticket->organization }}</td>
            <td width="50%">Contact No.: N/A</td>
        </tr>
        <tr>
            <td width="50%">Subject: {{ $ticket->subject }}</td>
            <td width="50%">Created Date & Time: {{ Carbon::createFromTimestamp($ticket->createTime)->format('Y-m-d H:i') }}</td>
        </tr>
        <tr>
            <td width="50%">Status: {{ $ticket->status }}</td>
            <td width="50%">Solved Date & Time: {{ $ticket->solvedTime ? Carbon::createFromTimestamp($ticket->solvedTime)->format('Y-m-d H:i') : 'N/A' }}</td>
    </tr>
        </tr>
        <tr>
            <td width="50%">Assigned To: {{ $ticket->assignedAppUser }}</td>
            <td width="50%"></td>
        </tr>
    </table>

    <table width="100%" cellspacing="0" cellpadding="4" border="1">
        <tr class="section-header">
            <td colspan="4">Reported Problem/s:</td>
        </tr>
        <tr>
            <td colspan="4" style="height: 40px;">{{ $ticket->description }}</td>
        </tr>
    </table>

    <table width="100%" cellspacing="0" cellpadding="4" border="1">
        <tr class="section-header">
            <td colspan="2" width="50%">Eng'r / Tech. Findings:</td>
            <td colspan="2" width="50%">Action/s Taken:</td>
        </tr>
        <tr>
            <td width="25%">
                <div><span class="checkbox"></span> Defective Monitor / port</div>
                <div><span class="checkbox"></span> Defective Keyboard / port</div>
                <div><span class="checkbox"></span> Defective Printer / port / fuser assembly</div>
                <div><span class="checkbox"></span> Printer paper jam</div>
                <div><span class="checkbox"></span> Loose Cable</div>
                <div><span class="checkbox"></span> No printer installed</div>
                <div><span class="checkbox"></span> No LAN Connection</div>
                <div><span class="checkbox"></span> Others pls. specify: _________</div>
            </td>
            <td width="25%">
                <div><span class="checkbox"></span> Corrupted OS</div>
                <div><span class="checkbox"></span> Corrupted Office Application</div>
                <div><span class="checkbox"></span> Problem w/ Internet/Email Configuration</div>
                <div><span class="checkbox"></span> Incorrect/ Not configured</div>
                <div><span class="checkbox"></span> Infected with virus</div>
                <div><span class="checkbox"></span> Others pls. specify: _________</div>
            </td>
            <td width="25%">
                <div><span class="checkbox"></span> Replaced defective parts</div>
                <div><span class="checkbox"></span> Reset / clean device</div>
                <div><span class="checkbox"></span> Removed paper jam</div>
                <div><span class="checkbox"></span> Clean mouse</div>
                <div><span class="checkbox"></span> Provided service unit</div>
                <div><span class="checkbox"></span> Others pls. specify: _________</div>
            </td>
            <td width="25%">
                <div><span class="checkbox"></span> Installed and configured device driver</div>
                <div><span class="checkbox"></span> Repaired/ re-installed OS</div>
                <div><span class="checkbox"></span> Re-installed/ reconfigured office apps</div>
                <div><span class="checkbox"></span> Activated software installed</div>
                <div><span class="checkbox"></span> Updated software patches</div>
                <div><span class="checkbox"></span> Copy, Backup & Restored files</div>
                <div><span class="checkbox"></span> Scan / Clean</div>
                <div><span class="checkbox"></span> Others pls. specify: _________</div>
            </td>
        </tr>
    </table>

    <table width="100%" cellspacing="0" cellpadding="4" border="1">
        <tr class="section-header">
            <td colspan="2">Equipment Status:</td>
        </tr>
        <tr>
            <td colspan="2">
                <span class="checkbox"></span> Operational
                <span class="checkbox"></span> For repair by authorized serv. provider
                <span class="checkbox"></span> Pull-out to ISD-CSS for
            </td>
        </tr>
        <tr>
            <td colspan="2">
                <span class="checkbox"></span> Others pls. specify: ________________________________________________
            </td>
        </tr>
    </table>

    <table width="100%" cellspacing="0" cellpadding="4" border="1">
        <tr class="section-header">
            <td width="50%">Terms:</td>
            <td width="25%">Acknowledged by:</td>
            <td width="25%">Noted by:</td>
        </tr>
        <tr>
            <td width="50%">Make it a habit to back-up your files. IT personnel is not liable for any lost or damage <br>of file that may occur during the repair.</td>
            <td width="25%"></td>
            <td width="25%"></td>
        </tr>
    </table>

</body>
</html>