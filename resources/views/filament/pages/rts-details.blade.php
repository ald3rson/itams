<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <!-- Left Column - Basic Information -->
    <div class="space-y-6">
        <!-- Service Information -->
        <div class="bg-gray-50 rounded-lg p-4">
            <h3 class="text-lg font-semibold text-gray-900 mb-3">Service Information</h3>
            <div class="space-y-2">
                <div class="flex justify-between">
                    <span class="text-sm font-medium text-gray-600">Job Order No:</span>
                    <span class="text-sm text-gray-900">{{ $record->job_order_no }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-sm font-medium text-gray-600">Relation Type:</span>
                    <span class="text-sm text-gray-900">{{ $record->relation_type->value }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-sm font-medium text-gray-600">Created Date:</span>
                    <span class="text-sm text-gray-900">{{ $record->created_at->format('M d, Y H:i') }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-sm font-medium text-gray-600">Created By:</span>
                    <span class="text-sm text-gray-900">{{ $record->createdBy->name ?? 'N/A' }}</span>
                </div>
            </div>
        </div>

        <!-- Computer Information -->
        <div class="bg-gray-50 rounded-lg p-4">
            <h3 class="text-lg font-semibold text-gray-900 mb-3">Computer Information</h3>
            <div class="space-y-2">
                <div class="flex justify-between">
                    <span class="text-sm font-medium text-gray-600">Serial Number:</span>
                    <span class="text-sm text-gray-900">{{ $record->peripheral->sn }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-sm font-medium text-gray-600">Computer Name:</span>
                    <span class="text-sm text-gray-900">{{ $record->peripheral->computer_name ?? 'N/A' }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-sm font-medium text-gray-600">Brand:</span>
                    <span class="text-sm text-gray-900">{{ $record->peripheral->brand->name ?? 'N/A' }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-sm font-medium text-gray-600">Type:</span>
                    <span class="text-sm text-gray-900">{{ $record->peripheral->type->name ?? 'N/A' }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-sm font-medium text-gray-600">Operating System:</span>
                    <span class="text-sm text-gray-900">{{ $record->peripheral->osystem->name ?? 'N/A' }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-sm font-medium text-gray-600">Processor:</span>
                    <span class="text-sm text-gray-900">{{ $record->peripheral->processor->name ?? 'N/A' }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-sm font-medium text-gray-600">RAM:</span>
                    <span class="text-sm text-gray-900">{{ $record->peripheral->rcapacity->name ?? 'N/A' }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-sm font-medium text-gray-600">Storage:</span>
                    <span class="text-sm text-gray-900">{{ $record->peripheral->scapacity->name ?? 'N/A' }}</span>
                </div>
            </div>
        </div>

        <!-- Owner Information -->
        <div class="bg-gray-50 rounded-lg p-4">
            <h3 class="text-lg font-semibold text-gray-900 mb-3">Owner Information</h3>
            <div class="space-y-2">
                <div class="flex justify-between">
                    <span class="text-sm font-medium text-gray-600">Name:</span>
                    <span class="text-sm text-gray-900">{{ $record->user->name ?? 'N/A' }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-sm font-medium text-gray-600">Bureau:</span>
                    <span class="text-sm text-gray-900">{{ $record->user->bureau ?? 'N/A' }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-sm font-medium text-gray-600">Division:</span>
                    <span class="text-sm text-gray-900">{{ $record->user->division ?? 'N/A' }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-sm font-medium text-gray-600">Email:</span>
                    <span class="text-sm text-gray-900">{{ $record->user->email ?? 'N/A' }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-sm font-medium text-gray-600">Phone:</span>
                    <span class="text-sm text-gray-900">{{ $record->user->phone ?? 'N/A' }}</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Right Column - RTS Specific Information -->
    <div class="space-y-6">
        <!-- RTS Details -->
        <div class="bg-red-50 rounded-lg p-4 border border-red-200">
            <h3 class="text-lg font-semibold text-red-900 mb-3">RTS Details</h3>
            <div class="space-y-3">
                <div>
                    <span class="text-sm font-medium text-red-700">Status:</span>
                    <div class="mt-1">
                        @php
                            $statusColors = [
                                'pending' => 'bg-yellow-100 text-yellow-800',
                                'in_progress' => 'bg-blue-100 text-blue-800',
                                'completed' => 'bg-green-100 text-green-800',
                                'cancelled' => 'bg-red-100 text-red-800',
                            ];
                            $colorClass = $statusColors[$record->rts_status] ?? 'bg-gray-100 text-gray-800';
                        @endphp
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium {{ $colorClass }}">
                            {{ ucfirst(str_replace('_', ' ', $record->rts_status)) }}
                        </span>
                    </div>
                </div>
                <div>
                    <span class="text-sm font-medium text-red-700">Assigned To:</span>
                    <div class="mt-1 text-sm text-red-900">
                        {{ $record->assignee->name ?? 'Not assigned' }}
                    </div>
                </div>
                <div>
                    <span class="text-sm font-medium text-red-700">Reason:</span>
                    <div class="mt-1 text-sm text-red-900 bg-white p-3 rounded border">
                        {{ $record->rts_reason ?? 'No reason provided' }}
                    </div>
                </div>
            </div>
        </div>

        <!-- System Health -->
        @if($record->system_health)
        <div class="bg-blue-50 rounded-lg p-4 border border-blue-200">
            <h3 class="text-lg font-semibold text-blue-900 mb-3">System Health</h3>
            <div class="text-sm text-blue-900 bg-white p-3 rounded border">
                {{ $record->system_health }}
            </div>
        </div>
        @endif

        <!-- Hardware Checks -->
        @if($record->hardware_checks && count($record->hardware_checks) > 0)
        <div class="bg-green-50 rounded-lg p-4 border border-green-200">
            <h3 class="text-lg font-semibold text-green-900 mb-3">Hardware Checks</h3>
            <div class="space-y-2">
                @foreach($record->hardware_checks as $check)
                    <div class="flex items-center text-sm text-green-900">
                        <svg class="w-4 h-4 mr-2 text-green-600" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path>
                        </svg>
                        {{ $check }}
                    </div>
                @endforeach
            </div>
        </div>
        @endif

        <!-- Software Checks -->
        @if($record->software_checks && count($record->software_checks) > 0)
        <div class="bg-purple-50 rounded-lg p-4 border border-purple-200">
            <h3 class="text-lg font-semibold text-purple-900 mb-3">Software Checks</h3>
            <div class="space-y-2">
                @foreach($record->software_checks as $check)
                    <div class="flex items-center text-sm text-purple-900">
                        <svg class="w-4 h-4 mr-2 text-purple-600" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path>
                        </svg>
                        {{ $check }}
                    </div>
                @endforeach
            </div>
        </div>
        @endif

        <!-- RTS Images -->
        @if($record->rts_image && count($record->rts_image) > 0)
        <div class="bg-gray-50 rounded-lg p-4">
            <h3 class="text-lg font-semibold text-gray-900 mb-3">RTS Images</h3>
            <div class="grid grid-cols-2 gap-3">
                @foreach($record->getRtsImageUrlsAttribute() as $imageUrl)
                    <div class="aspect-square bg-white rounded-lg overflow-hidden border">
                        <img src="{{ $imageUrl }}" alt="RTS Image" class="w-full h-full object-cover">
                    </div>
                @endforeach
            </div>
        </div>
        @endif
    </div>
</div>