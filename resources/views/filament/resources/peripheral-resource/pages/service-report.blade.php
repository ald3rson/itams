<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Service Report</title>
    <style>
        @page { size: A4 landscape; margin: 5mm; }
        body { 
            font-family: "Times New Roman", Times, serif;
            font-size: 11px; 
            line-height: 1;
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
    <div class="page">
        <!-- Left Form -->
        <div class="form-container">
            <table class="no-border">
                <tr>
                    <td width="10%">
                        <img src="{{ asset('images/doe_logo.png') }}" alt="DOE Logo" class="logo">
                    </td>
                    <td width="55%" style="text-align: left;font-size:9px">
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
                    <td width="55%" style="font-size:11px">
                        <div>
                            Client Satisfaction Measurement<br>
                            Computer Maintenance Section
                        </div>
                    </td>
                </tr>
                <tr>
                    <td colspan="5" style="text-align: center;font-size:15px; height: 25px;"></td>
                </tr>
                <tr>
                    <td colspan="5" style="text-align: center;font-size:15px"><b>Service Report</b></td>
                </tr>
                <tr>
                    <td colspan="5" style="text-align: center;font-size:15px; height: 15px;"></td>
                </tr>                
            </table>

            <table>
                <tr>
                    <td width="50%">Contact Person: {{ $peripheral->services->last()->user->name ?? '' }}</td>
                    <td width="50%">Job No.: {{ $service->job_order_no ?? '' }}</td>
                </tr>
                <tr>
                    <td width="50%">Bureau / Div.: {{ $peripheral->services->last()->user->bureau ?? '' }} / {{ $peripheral->services->last()->user->division ?? '' }}</td>
                    <td width="50%">Contact No.:</td>
                </tr>
                <tr>
                    <td width="50%">Equipment Brand/Model: {{ $peripheral->brand->name ?? '' }} / {{ $peripheral->type->name ?? '' }}</td>
                    <td width="50%">Call Date & Time: {{ $service->date_attended ?? '' }}</td>
                </tr>
                <tr>
                    <td width="50%">S/N: {{ $peripheral->sn ?? '' }}</td>
                    <td width="50%">Date & Time Attended: {{ $service->date_attended ?? '' }}</td>
                </tr>
                <tr>
                    <td width="50%">Name of Attending Eng'r / Tech: 
                        @php
                            $attendingTech = '';
                            if ($service->assignee_id) {
                                $attendingTech = $service->assignee->name;
                            } elseif ($service->admin_updated_by) {
                                $attendingTech = \App\Models\User::find($service->admin_updated_by)->name;
                            } elseif ($service->createdBy && !$service->createdBy->hasRole('panel_user')) {
                                $attendingTech = $service->createdBy->name;
                            }
                        @endphp
                        {{ $attendingTech }}
                    </td>
                    <td width="50%">Date & Time Finished: {{ $service->date_finished ?? '' }}</td>
                </tr>
            </table>

            <table>
                <tr class="section-header">
                    <td colspan="4">Reported Problem/s:</td>
                </tr>
                <tr>
                    <td colspan="4" style="height: 60px;">{{ $service->problem ?? '' }}</td>
                </tr>
            </table>

            <table>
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

            <table>
                <tr class="section-header">
                    <td colspan="2">Equipment Status:</td>
                </tr>
                <tr>
                    <td colspan="2" style="height: 15px;">
                        <span class="checkbox"></span> Operational
                        <span class="checkbox"></span> For repair by authorized serv. provider
                        <span class="checkbox"></span> Pull-out to ISD-CSS for
                    </td>
                </tr>
                <tr>
                    <td colspan="2" style="height: 15px;">
                        <span class="checkbox"></span> Others pls. specify: ________________________________________________
                    </td>
                </tr>
            </table>

            <table>
                <tr class="section-header">
                    <td width="50%">Terms:</td>
                    <td width="25%">Acknowledged by:</td>
                    <td width="25%">Noted by:</td>
                </tr>
                <tr>
                    <td width="50%" style="height: 70px;">Make it a habit to back-up your files. IT personnel is not liable for any lost or damage of file that may occur during the repair.</td>
                    <td width="25%" style="text-align: center;">
                        <div style="margin-top: 20px;">
                            _______________________<br>
                            {{ $peripheral->services->last()->user->name ?? '' }}<br>
                            {{ $peripheral->services->last()->user->position ?? '' }}
                        </div>
                    </td>
                    <td width="25%" style="text-align: center;">
                        <div style="margin-top: 20px;">
                            _______________________<br>
                            ISD-CSS Representative<br>
                        </div>
                    </td>
                </tr>
            </table>
        </div>

        <!-- Spacer -->
        <div class="spacer"></div>

        <!-- Right Form (Duplicate) -->
        <div class="form-container">
            <!-- Duplicate of all the tables above -->
            <table class="no-border">
                <tr>
                    <td width="10%">
                        <img src="{{ asset('images/doe_logo.png') }}" alt="DOE Logo" class="logo">
                    </td>
                    <td width="55%" style="text-align: left;font-size:9px">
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
                    <td width="55%" style="font-size:11px">
                        <div>
                            Client Satisfaction Measurement<br>
                            Computer Maintenance Section
                        </div>
                    </td>
                </tr>
                <tr>
                    <td colspan="5" style="text-align: center;font-size:15px; height: 25px;"></td>
                </tr>
                <tr>
                    <td colspan="5" style="text-align: center;font-size:15px"><b>Service Report</b></td>
                </tr>
                <tr>
                    <td colspan="5" style="text-align: center;font-size:15px; height: 15px;"></td>
                </tr>    
            </table>

            <!-- Repeat all other tables here... -->
            <table>
                <tr>
                    <td width="50%">Contact Person: {{ $peripheral->services->last()->user->name ?? '' }}</td>
                    <td width="50%">Job No.: {{ $service->job_order_no ?? '' }}</td>
                </tr>
                <tr>
                    <td width="50%">Bureau / Div.: {{ $peripheral->services->last()->user->bureau ?? '' }} / {{ $peripheral->services->last()->user->division ?? '' }}</td>
                    <td width="50%">Contact No.:</td>
                </tr>
                <tr>
                    <td width="50%">Equipment Brand/Model: {{ $peripheral->brand->name ?? '' }} / {{ $peripheral->type->name ?? '' }}</td>
                    <td width="50%">Call Date & Time: {{ $service->date_attended ?? '' }}</td>
                </tr>
                <tr>
                    <td width="50%">S/N: {{ $peripheral->sn ?? '' }}</td>
                    <td width="50%">Date & Time Attended: {{ $service->date_attended ?? '' }}</td>
                </tr>
                <tr>
                    <td width="50%">Name of Attending Eng'r / Tech: 
                        @php
                            $attendingTech = '';
                            if ($service->assignee_id) {
                                $attendingTech = $service->assignee->name;
                            } elseif ($service->admin_updated_by) {
                                $attendingTech = \App\Models\User::find($service->admin_updated_by)->name;
                            } elseif ($service->createdBy && !$service->createdBy->hasRole('panel_user')) {
                                $attendingTech = $service->createdBy->name;
                            }
                        @endphp
                        {{ $attendingTech }}
                    </td>
                    <td width="50%">Date & Time Finished: {{ $service->date_finished ?? '' }}</td>
                </tr>
            </table>

            <table>
                <tr class="section-header">
                    <td colspan="4">Reported Problem/s:</td>
                </tr>
                <tr>
                    <td colspan="4" style="height: 60px;">{{ $service->problem ?? '' }}</td>
                </tr>
            </table>


            <table>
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

            <table>
                <tr class="section-header">
                    <td colspan="2">Equipment Status:</td>
                </tr>
                <tr>
                    <td colspan="2" style="height: 15px;">
                        <span class="checkbox"></span> Operational
                        <span class="checkbox"></span> For repair by authorized serv. provider
                        <span class="checkbox"></span> Pull-out to ISD-CSS for
                    </td>
                </tr>
                <tr>
                    <td colspan="2" style="height: 15px;">
                        <span class="checkbox"></span> Others pls. specify: ________________________________________________
                    </td>
                </tr>
            </table>

            <table>
                <tr class="section-header">
                    <td width="50%">Terms:</td>
                    <td width="25%">Acknowledged by:</td>
                    <td width="25%">Noted by:</td>
                </tr>
                <tr>
                    <td width="50%" style="height: 70px;">Make it a habit to back-up your files. IT personnel is not liable for any lost or damage of file that may occur during the repair.</td>
                    <td width="25%" style="text-align: center;">
                        <div style="margin-top: 20px;">
                            _______________________<br>
                            {{ $peripheral->services->last()->user->name ?? '' }}<br>
                            {{ $peripheral->services->last()->user->position ?? '' }}
                        </div>
                    </td>
                    <td width="25%" style="text-align: center;">
                        <div style="margin-top: 20px;">
                            _______________________<br>
                            ISD-CSS Representative<br>
                        </div>
                    </td>
                </tr>
            </table>
        </div>
    </div>
</body>
</html>