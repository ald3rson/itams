<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Ticket Report</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            font-size: 12px;
            line-height: 1.4;
            color: #333;
        }
        .header {
            text-align: center;
            margin-bottom: 20px;
            border-bottom: 1px solid #ddd;
            padding-bottom: 10px;
        }
        .header h1 {
            font-size: 18px;
            margin: 0;
            color: #2563eb;
        }
        .header p {
            margin: 5px 0;
            color: #666;
        }
        .ticket-info {
            margin-bottom: 15px;
        }
        .ticket-info table {
            width: 100%;
            border-collapse: collapse;
        }
        .ticket-info table td {
            padding: 5px;
            vertical-align: top;
        }
        .ticket-info table td:first-child {
            font-weight: bold;
            width: 30%;
        }
        .section-title {
            font-size: 14px;
            font-weight: bold;
            margin: 15px 0 5px 0;
            border-bottom: 1px solid #eee;
            padding-bottom: 3px;
            color: #2563eb;
        }
        .badge {
            display: inline-block;
            padding: 3px 6px;
            border-radius: 3px;
            font-size: 10px;
            color: white;
            font-weight: bold;
            text-transform: uppercase;
        }
        .badge-info { background-color: #60a5fa; }
        .badge-primary { background-color: #3b82f6; }
        .badge-warning { background-color: #f59e0b; }
        .badge-danger { background-color: #ef4444; }
        .badge-success { background-color: #10b981; }
        .badge-gray { background-color: #6b7280; }
        .comment {
            margin-bottom: 10px;
            padding: 5px;
            border-left: 3px solid #ddd;
        }
        .comment-header {
            font-size: 10px;
            color: #666;
            margin-bottom: 3px;
        }
        .comment-body {
            font-size: 12px;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>Ticket Report</h1>
        <p>Job Order #: {{ $ticket->job_order_no ?? 'N/A' }}</p>
        <p>Generated on: {{ now()->format('F d, Y h:i A') }}</p>
    </div>

    <div class="ticket-info">
        <div class="section-title">Ticket Information</div>
        <table>
            <tr>
                <td>Description:</td>
                <td>{{ $ticket->description }}</td>
            </tr>
            <tr>
                <td>Type:</td>
                <td>
                    <span class="badge {{ $ticket->type->name == 'Incident' ? 'badge-danger' : 'badge-primary' }}">
                        {{ $ticket->type->name }}
                    </span>
                </td>
            </tr>
            <tr>
                <td>Status:</td>
                <td>
                    <span class="badge 
                        @if($ticket->status->name == 'New') badge-info 
                        @elseif($ticket->status->name == 'Open') badge-primary 
                        @elseif($ticket->status->name == 'In Progress') badge-warning 
                        @elseif($ticket->status->name == 'Waiting on Client') badge-danger 
                        @elseif($ticket->status->name == 'Resolved') badge-success 
                        @elseif($ticket->status->name == 'Closed') badge-gray 
                        @else badge-gray @endif">
                        {{ $ticket->status->name }}
                    </span>
                </td>
            </tr>
            <tr>
                <td>Priority:</td>
                <td>
                    <span class="badge 
                        @if($ticket->priority->name == 'Low') badge-info 
                        @elseif($ticket->priority->name == 'Medium') badge-warning 
                        @elseif($ticket->priority->name == 'High') badge-danger 
                        @elseif($ticket->priority->name == 'Critical') badge-danger 
                        @else badge-gray @endif">
                        {{ $ticket->priority->name }}
                    </span>
                </td>
            </tr>
            <tr>
                <td>Category:</td>
                <td>{{ $ticket->category->name }}</td>
            </tr>
            <tr>
                <td>Subcategory:</td>
                <td>
                    <span class="badge badge-info">
                        {{ $ticket->subcategory->name ?? 'None' }}
                    </span>
                </td>
            </tr>
            <tr>
                <td>Created By:</td>
                <td>{{ $ticket->creator->name ?? 'N/A' }}</td>
            </tr>
            <tr>
                <td>Assigned To:</td>
                <td>{{ $ticket->assignee->name ?? 'Unassigned' }}</td>
            </tr>
            <tr>
                <td>Created At:</td>
                <td>{{ $ticket->created_at->format('F d, Y h:i A') }}</td>
            </tr>
        </table>
    </div>

    @if($ticket->type->name == 'Incident')
    <div class="ticket-info">
        <div class="section-title">Incident Details</div>
        <table>
            <tr>
                <td>Impact:</td>
                <td>{{ ucfirst($ticket->impact) }}</td>
            </tr>
            <tr>
                <td>Urgency:</td>
                <td>{{ ucfirst($ticket->urgency) }}</td>
            </tr>
        </table>
    </div>
    @endif

    @if($ticket->type->name == 'Service Request')
    <div class="ticket-info">
        <div class="section-title">Request Details</div>
        <table>
            <tr>
                <td>Needed By:</td>
                <td>{{ is_string($ticket->needed_by) ? $ticket->needed_by : ($ticket->needed_by ? $ticket->needed_by->format('F d, Y') : 'N/A') }}</td>
            </tr>
            <tr>
                <td>Requires Approval:</td>
                <td>{{ $ticket->requires_approval ? 'Yes' : 'No' }}</td>
            </tr>
        </table>
    </div>
    @endif

    @if($ticket->slaPolicy)
    <div class="ticket-info">
        <div class="section-title">SLA Information</div>
        <table>
            <tr>
                <td>SLA Policy:</td>
                <td>{{ $ticket->slaPolicy->name }}</td>
            </tr>
            <tr>
                <td>Response Deadline:</td>
                <td>{{ $ticket->sla_response_deadline ? $ticket->sla_response_deadline->format('F d, Y h:i A') : 'N/A' }}</td>
            </tr>
            <tr>
                <td>Resolution Deadline:</td>
                <td>{{ $ticket->sla_resolution_deadline ? $ticket->sla_resolution_deadline->format('F d, Y h:i A') : 'N/A' }}</td>
            </tr>
            <tr>
                <td>First Response:</td>
                <td>{{ $ticket->first_response_at ? $ticket->first_response_at->format('F d, Y h:i A') : 'N/A' }}</td>
            </tr>
            <tr>
                <td>SLA Breach:</td>
                <td>{{ $ticket->isSlaResponseBreached() || $ticket->isSlaResolutionBreached() ? 'Yes' : 'No' }}</td>
            </tr>
        </table>
    </div>
    @endif

    @if(count($comments) > 0)
    <div class="ticket-info">
        <div class="section-title">Comments</div>
        @foreach($comments as $comment)
        <div class="comment">
            <div class="comment-header">
                <strong>{{ $comment->creator->name }}</strong> on {{ $comment->created_at->format('F d, Y h:i A') }}
            </div>
            <div class="comment-body">
                {{ $comment->content }}
            </div>
        </div>
        @endforeach
    </div>
    @endif

    @if(count($escalations) > 0)
    <div class="ticket-info">
        <div class="section-title">Escalations</div>
        @foreach($escalations as $escalation)
        <div class="comment">
            <div class="comment-header">
                <strong>{{ $escalation->escalatedBy->name }}</strong> escalated to <strong>{{ $escalation->escalatedTo->name }}</strong> on {{ $escalation->created_at->format('F d, Y h:i A') }}
            </div>
            <div class="comment-body">
                <strong>Reason:</strong> {{ $escalation->reason }}
                @if($escalation->resolved_at)
                <div>
                    <strong>Resolved:</strong> {{ $escalation->resolved_at->format('F d, Y h:i A') }}
                </div>
                @endif
            </div>
        </div>
        @endforeach
    </div>
    @endif

    <div style="text-align: center; margin-top: 30px; font-size: 10px; color: #666;">
        <p>This document is for internal use only.</p>
    </div>
</body>
</html>