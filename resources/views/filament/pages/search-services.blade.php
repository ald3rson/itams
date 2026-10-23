<x-filament::page>
    <form wire:submit="search">
        {{ $this->form }}
    </form>
    {{ $this->table }}

<div
        x-data
        x-show="$wire.isDeviceSupportModalOpen"
        x-transition:enter="transition ease-out duration-300"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition ease-in duration-200"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        class="fixed inset-0 z-50 overflow-y-auto"
        style="display: none; background-color: rgba(156, 163, 175, 0.6);">
        <div class="fixed inset-0 bg-gray-50 dark:bg-gray-7000 bg-opacity-80 dark:bg-gray-900 dark:bg-opacity-80 transition-opacity"></div>
        
        <div class="flex items-end justify-center min-h-screen p-4 text-center sm:items-center sm:p-0">
        <div
            x-show="$wire.isDeviceSupportModalOpen"
            x-transition:enter="transition ease-out duration-300"
            x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
            x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
            x-transition:leave="transition ease-in duration-200"
            x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
            x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
            class="relative transform overflow-hidden rounded-lg bg-white dark:bg-gray-800 px-4 pb-4 pt-5 text-left shadow-2xl ring-1 ring-gray-300 dark:ring-gray-700 transition-all sm:my-8 sm:w-full sm:max-w-6xl sm:p-6">
                <div class="absolute right-0 top-0 pr-4 pt-4 sm:block">
                    <button 
                        type="button" 
                        class="rounded-md bg-white dark:bg-gray-800 text-gray-400 hover:text-gray-500 dark:text-gray-400 dark:hover:text-gray-300 focus:outline-none" 
                        wire:click="closeDeviceSupportModal">
                        <span class="sr-only">Close</span>
                        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
                
                <div class="mb-5 sm:flex sm:items-start">
                    <div class="mt-3 text-center sm:ml-4 sm:mt-0 sm:text-left w-full">
                    <h3 class="text-lg font-medium leading-6 text-gray-900 dark:text-white">Device Support Request</h3>
                    </div>
                </div>
                
                <div class="p-4 space-y-6">
                    @if ($selectedPeripheral)
                        <div class="p-4 bg-primary-50 dark:bg-primary-950 border border-primary-200 dark:border-primary-800 rounded-lg">
                            <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100 dark:text-gray-100">Selected Device</h3>
                            <div class="mt-2 flex flex-wrap items-center gap-x-6">
                                <div class="flex items-center">
                                    <span class="text-sm font-medium text-gray-500 dark:text-gray-400 mr-1">SN:</span>
                                    <span class="text-sm text-gray-900 dark:text-white">{{ $selectedPeripheral['sn'] }}</span>
                                </div>
                                <div class="flex items-center">
                                    <span class="text-sm font-medium text-gray-500 dark:text-gray-400 mr-1">Owner:</span>
                                    <span class="text-sm text-gray-900 dark:text-gray-100 dark:text-gray-100">{{ $selectedPeripheral['owner'] }}</span>
                                </div>
                                <div class="flex items-center">
                                    <span class="text-sm font-medium text-gray-500 dark:text-gray-400 mr-1">Brand:</span>
                                    <span class="text-sm text-gray-900 dark:text-gray-100 dark:text-gray-100">{{ $selectedPeripheral['brand'] }}</span>
                                </div>
                                <div class="flex items-center">
                                    <span class="text-sm font-medium text-gray-500 dark:text-gray-400 mr-1">Type:</span>
                                    <span class="text-sm text-gray-900 dark:text-gray-100 dark:text-gray-100">{{ $selectedPeripheral['type'] }}</span>
                                </div>
                            </div>
                            <button type="button" class="mt-3 inline-flex items-center text-sm text-primary-600 hover:text-primary-500" wire:click="selectPeripheral('')">
                                <svg class="w-4 h-4 mr-1" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9.75 9.75l4.5 4.5m0-4.5l-4.5 4.5M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                                Select a different device
                            </button>
                        </div>
                    @endif
        
                    @if (!$peripheralId)
                        <div class="space-y-4">
                        <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100">Search for a Device</h3>
                        @if (auth()->user()->hasRole('panel_user'))
                        <p class="text-sm text-gray-600 mb-3 dark:text-gray-400">Only devices currently assigned to you will be shown in search results</p>
                        @endif
                        <div class="p-4 border border-gray-200 dark:border-gray-700 rounded-lg">
                            <div class="mb-4">
                            <label for="searchQuery" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Search by Serial Number or Employee Name</label>
                                <input 
                                    type="text" 
                                    id="searchQuery" 
                                    wire:model.live.debounce.500ms="searchQuery" 
                                    placeholder="Enter at least 3 characters to search"
                                    class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-white shadow-sm focus:border-primary-500 focus:ring-primary-500">
                            </div>
        
                                <div id="searchResults" class="mt-4">
                                @php
                                    $query = $searchQuery;
                                    $results = null;
                                    $userId = auth()->id();
                                    $isPanelUser = auth()->user()->hasRole('panel_user');
                                    
                                    if ($query && strlen($query) >= 3) {
                                        $queryBuilder = \App\Models\Peripheral::query();
                                        
                                        // Join with services to get ownership information
                                        $queryBuilder->with(['type', 'brand', 'services' => function($query) {
                                            $query->latest()->with('user');
                                        }]);
                                        
                                        // For panel users, only show devices they own
                                        if ($isPanelUser) {
                                            $queryBuilder->whereHas('services', function ($query) use ($userId) {
                                                $query->where('owner_id', $userId);
                                            });
                                        }
                                        
                                        // Apply search filters on peripheral attributes
                                        $queryBuilder->where(function($query) use ($searchQuery) {
                                            $query->where('sn', 'like', "%{$searchQuery}%")
                                                ->orWhere('computer_name', 'like', "%{$searchQuery}%");
                                        });
                                        
                                        // Also search by user name (while maintaining ownership restriction for panel users)
                                        if (!$isPanelUser) {
                                            $userIds = \App\Models\User::searchByName($searchQuery)->pluck('id');
                                            if ($userIds->isNotEmpty()) {
                                                $queryBuilder->orWhereHas('services', function ($query) use ($userIds) {
                                                    $query->whereIn('owner_id', $userIds);
                                                });
                                            }
                                        } else {
                                            $queryBuilder->orWhere(function($query) use ($searchQuery, $userId) {
                                                $userIds = \App\Models\User::searchByName($searchQuery)->pluck('id');
                                                if ($userIds->isNotEmpty()) {
                                                    $query->whereHas('services', function ($query) use ($userIds, $userId) {
                                                        $query->where('owner_id', $userId)
                                                            ->whereIn('owner_id', $userIds);
                                                    });
                                                }
                                            });
                                        }
                                        
                                        $results = $queryBuilder->limit(10)->get();
                                    }
                                @endphp

                                @if(auth()->user()->hasRole('panel_user') && empty($searchQuery) && count($this->userDevices) > 0)
                                    <div class="space-y-2 mb-4">
                                        <h3 class="text-sm font-medium text-gray-900 dark:text-gray-100 mb-2">Your Devices</h3>
                                        @foreach($this->userDevices as $device)
                                            <div class="p-2 border border-gray-200 dark:border-gray-700 rounded-lg cursor-pointer transition hover:border-primary-500 hover:shadow-md bg-primary-50 dark:bg-primary-950"
                                                wire:click="selectPeripheral('{{ $device['id'] }}')">
                                                <div class="flex justify-between items-center space-x-2">
                                                    <div class="flex-grow">
                                                        <div class="font-medium text-gray-900 dark:text-gray-100 text-sm">{{ $device['sn'] }}</div>
                                                        <div class="text-xs text-gray-600 dark:text-gray-300">{{ $device['brand'] }} - {{ $device['type'] }}</div>
                                                    </div>
                                                    <div class="text-right">
                                                        <div class="text-xs font-medium text-gray-900 dark:text-gray-100">Owner</div>
                                                        <div class="text-xs text-primary-600 font-medium">
                                                            {{ $device['owner'] }} (You)
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                @elseif(!$query || strlen($query) < 3)
                                    <div class="p-4 rounded-lg bg-gray-50 dark:bg-gray-700 text-center">
                                        <p class="text-sm text-gray-500 dark:text-gray-400">Enter at least 3 characters to search by serial number or device name</p>
                                        @if (auth()->user()->hasRole('panel_user'))
                                            <p class="mt-1 text-sm text-gray-600 dark:text-gray-300 font-medium">Only devices assigned to you will be shown</p>
                                        @endif
                                    </div>
                                @elseif($results && $results->isEmpty())
                                    <div class="p-4 rounded-lg bg-gray-50 dark:bg-gray-700 text-center">
                                        <h3 class="mt-2 text-sm font-medium text-gray-900 dark:text-gray-100">No devices found</h3>
                                        @if (auth()->user()->hasRole('panel_user'))
                                            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">No matching devices assigned to you were found</p>
                                        @else
                                            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Try a different search term or contact IT support if you need help finding your device</p>
                                        @endif
                                    </div>
                                @elseif($results)
                                    <div class="space-y-2 mb-4">
                                        @foreach($results as $peripheral)
                                            @php
                                                $latestService = $peripheral->services->first();
                                                $ownerName = $latestService?->user?->name ?? 'N/A';
                                                $isCurrentUserOwner = $latestService && $latestService->owner_id === auth()->id();
                                            @endphp
                                            <div class="p-2 border border-gray-200 dark:border-gray-700 rounded-lg cursor-pointer transition hover:border-primary-500 hover:shadow-md 
                                                        {{ $isCurrentUserOwner ? 'bg-primary-50 dark:bg-primary-950' : '' }}"
                                                wire:click="selectPeripheral('{{ $peripheral->id }}')">
                                                <div class="flex justify-between items-center space-x-2">
                                                    <div class="flex-grow">
                                                        <div class="font-medium text-gray-900 dark:text-gray-100 text-sm">{{ $peripheral->sn }}</div>
                                                        <div class="text-xs text-gray-600 dark:text-gray-300">{{ $peripheral->brand->name ?? 'Unknown' }} - {{ $peripheral->type->name ?? 'Unknown' }}</div>
                                                    </div>
                                                    <div class="text-right">
                                                        <div class="text-xs font-medium text-gray-900 dark:text-gray-100">Owner</div>
                                                        <div class="text-xs {{ $isCurrentUserOwner ? 'text-primary-600 font-medium' : 'text-gray-600 dark:text-gray-300' }}">
                                                            {{ $ownerName }}
                                                            @if ($isCurrentUserOwner)
                                                                <span class="ml-1">(You)</span>
                                                            @endif
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                @endif
                                </div>
                            </div>
                        </div>
                    @else
                        <div class="space-y-6">
                            <form wire:submit="processServiceRequest">
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                                    <div>
                                        <label for="relation_type" class="block text-sm font-medium text-gray-500 dark:text-gray-400">Service Type</label>
                                        <select 
                                            id="relation_type" 
                                            wire:model.live="relation_type" 
                                            class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-white shadow-sm focus:border-primary-500 focus:ring-primary-500">
                                            @if(auth()->user()->hasRole('panel_user'))
                                                <option value="" selected>New Service</option>
                                                <option value="{{ \App\Enums\RelationType::RTS->value }}">Return to Store</option>
                                                <option value="{{ \App\Enums\RelationType::TRANSFER->value }}">Transfer</option>
                                            @else
                                                @foreach(\App\Enums\RelationType::getKeyValues() as $key => $value)
                                                    <option value="{{ $value }}">{{ $key }}</option>
                                                @endforeach
                                            @endif
                                        </select>
                                    </div>
                                    
                                    <div>
                                        <label for="owner_id" class="block text-sm font-medium text-gray-500 dark:text-gray-400">Current User</label>
                                        <select 
                                            id="owner_id" 
                                            wire:model="owner_id" 
                                            disabled
                                            class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-white shadow-sm focus:border-primary-500 focus:ring-primary-500 cursor-not-allowed">
                                                @foreach(\App\Models\User::limit(100)->get() as $user)
                                                    <option value="{{ $user->id }}">{{ $user->name }}</option>
                                                @endforeach
                                        </select>
                                        <input type="hidden" wire:model="owner_id">
                                    </div>
                                </div>
                                <!-- New User field for Transfer -->
                                @if($relation_type === \App\Enums\RelationType::TRANSFER->value)
                                    <div class="mb-6">
                                        <label for="new_owner_id" class="block text-sm font-medium text-gray-500 dark:text-gray-400">New User</label>
                                        <select 
                                            id="new_owner_id" 
                                            wire:model="new_owner_id" 
                                            class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-primary-500 focus:ring-primary-500">
                                            <option value="">Select new user...</option>
                                            @foreach(\App\Models\User::limit(100)->get() as $user)
                                                <option value="{{ $user->id }}">{{ $user->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                @endif


                                @if($relation_type === \App\Enums\RelationType::PMS->value)
                                    <div class="p-4 bg-gray-50 dark:bg-gray-700 rounded-lg border border-gray-200 dark:border-gray-700 mb-6">
                                        <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-4">PMS Checklist</h3>
                                        <div class="mb-4">
                                            <h4 class="text-sm font-medium text-gray-900 dark:text-gray-100 mb-2">Hardware Maintenance</h4>
                                            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                                <label class="inline-flex items-center">
                                                    <input type="checkbox" wire:model="hardware_checks" value="cleaning" class="rounded border-gray-300 dark:border-gray-600 dark:bg-gray-700 text-primary-600 shadow-sm focus:border-primary-300 focus:ring focus:ring-primary-200 focus:ring-opacity-50">
                                                    <span class="ml-2 text-gray-900 dark:text-gray-100">Physical Cleaning</span>
                                                </label>
                                                <label class="inline-flex items-center">
                                                    <input type="checkbox" wire:model="hardware_checks" value="components" class="rounded border-gray-300 dark:border-gray-600 dark:bg-gray-700 text-primary-600 shadow-sm focus:border-primary-300 focus:ring focus:ring-primary-200 focus:ring-opacity-50">
                                                    <span class="ml-2 text-gray-900 dark:text-gray-100">Component Check</span>
                                                </label>
                                                <label class="inline-flex items-center">
                                                    <input type="checkbox" wire:model="hardware_checks" value="thermal" class="rounded border-gray-300 dark:border-gray-600 dark:bg-gray-700 text-primary-600 shadow-sm focus:border-primary-300 focus:ring focus:ring-primary-200 focus:ring-opacity-50">
                                                    <span class="ml-2 text-gray-900 dark:text-gray-100">Thermal Management</span>
                                                </label>
                                            </div>
                                        </div>
                                        
                                        <div class="mb-4">
                                            <h4 class="text-sm font-medium text-gray-900 dark:text-gray-100 mb-2">Software Updates</h4>
                                            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                                                <label class="inline-flex items-center">
                                                    <input type="checkbox" wire:model="software_checks" value="windows" class="rounded border-gray-300 dark:border-gray-600 dark:bg-gray-700 text-primary-600 shadow-sm focus:border-primary-300 focus:ring focus:ring-primary-200 focus:ring-opacity-50">
                                                    <span class="ml-2 text-gray-900 dark:text-gray-100">Windows Update</span>
                                                </label>
                                                <label class="inline-flex items-center">
                                                    <input type="checkbox" wire:model="software_checks" value="office365" class="rounded border-gray-300 dark:border-gray-600 dark:bg-gray-700 text-primary-600 shadow-sm focus:border-primary-300 focus:ring focus:ring-primary-200 focus:ring-opacity-50">
                                                    <span class="ml-2 text-gray-900 dark:text-gray-100">Office 365</span>
                                                </label>
                                                <label class="inline-flex items-center">
                                                    <input type="checkbox" wire:model="software_checks" value="antivirus" class="rounded border-gray-300 dark:border-gray-600 dark:bg-gray-700 text-primary-600 shadow-sm focus:border-primary-300 focus:ring focus:ring-primary-200 focus:ring-opacity-50">
                                                    <span class="ml-2 text-gray-900 dark:text-gray-100">Antivirus</span>
                                                </label>
                                                <label class="inline-flex items-center">
                                                <input type="checkbox" wire:model="software_checks" value="ninjaone" class="rounded border-gray-300 dark:border-gray-600 dark:bg-gray-700 text-primary-600 shadow-sm focus:border-primary-300 focus:ring focus:ring-primary-200 focus:ring-opacity-50">
                                                    <span class="ml-2 text-gray-900 dark:text-gray-100">NinjaOne Agent</span>
                                                </label>
                                            </div>
                                        </div>
                                        
                                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                            <div>
                                                <label for="system_health" class="block text-sm font-medium text-gray-500 dark:text-gray-400">Overall Health</label>
                                                <select 
                                                    id="system_health" 
                                                    wire:model="system_health" 
                                                    class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-white shadow-sm focus:border-primary-500 focus:ring-primary-500">
                                                    <option value="">Select health status...</option>
                                                    <option value="good">Good</option>
                                                    <option value="fair">Fair</option>
                                                    <option value="poor">Poor</option>
                                                </select>
                                            </div>
                                            <div>
                                                <label for="remarks" class="block text-sm font-medium text-gray-500 dark:text-gray-400">Additional Remarks</label>
                                                <textarea
                                                    id="remarks"
                                                    wire:model="remarks"
                                                    rows="2"
                                                    class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-white shadow-sm focus:border-primary-500 focus:ring-primary-500"></textarea>
                                            </div>
                                        </div>
                                    </div>
                                @endif
        
                                @if($relation_type === \App\Enums\RelationType::RTS->value)
                                    <div class="p-4 bg-gray-50 dark:bg-gray-700 rounded-lg border border-gray-200 dark:border-gray-700 mb-6">
                                        <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-4">Return to Store (RTS) Details</h3>
                                        
                                        <div class="mb-4">
                                            <label for="rts_reason" class="block text-sm font-medium text-gray-500 dark:text-gray-400">Reason for Return</label>
                                            <textarea
                                                id="rts_reason"
                                                wire:model="rts_reason"
                                                rows="3"
                                                class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-white shadow-sm focus:border-primary-500 focus:ring-primary-500"></textarea>
                                            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Please provide a detailed reason why this device is being returned to the store</p>
                                        </div>
                                        
                                        <div>
                                            <label for="rts_image" class="block text-sm font-medium text-gray-500 dark:text-gray-400">Image of the Device</label>
                                            <div 
                                                x-data="{ uploading: false, progress: 0 }" 
                                                x-on:livewire-upload-start="uploading = true" 
                                                x-on:livewire-upload-finish="uploading = false" 
                                                x-on:livewire-upload-error="uploading = false" 
                                                x-on:livewire-upload-progress="progress = $event.detail.progress"
                                                class="mt-1">
                                                <input 
                                                    type="file" 
                                                    id="rts_image" 
                                                    wire:model="rts_image" 
                                                    class="block w-full text-sm text-gray-500 dark:text-gray-400 file:mr-4 file:py-2 file:px-4 file:rounded-md file:border-0 file:text-sm file:font-semibold file:bg-primary-50 dark:bg-primary-950 file:text-primary-700 hover:file:bg-primary-100"
                                                    accept="image/jpeg,image/png">
                                                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Please upload a photo showing the current condition of the device</p>
                                                
                                                <div x-show="uploading">
                                                    <div class="w-full bg-gray-200 rounded-full h-2.5 mt-2">
                                                        <div class="bg-primary-600 h-2.5 rounded-full" x-bind:style="'width: ' + progress + '%'"></div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                @endif
        
                                <!-- Show problem description field for New Service -->
                                @if((auth()->user()->hasRole('panel_user') && !in_array($relation_type, [\App\Enums\RelationType::PMS->value, \App\Enums\RelationType::RTS->value, \App\Enums\RelationType::TRANSFER->value])) || 
                                (!auth()->user()->hasRole('panel_user') && !in_array($relation_type, [\App\Enums\RelationType::PMS->value, \App\Enums\RelationType::RTS->value, \App\Enums\RelationType::TRANSFER->value])))
                                    <div class="mb-6">
                                        <label for="problemDescription" class="block text-sm font-medium text-gray-500 dark:text-gray-400">Problem Description</label>
                                        <textarea
                                            id="problemDescription"
                                            wire:model="problemDescription"
                                            rows="2"
                                            placeholder="Please provide details about the problem you're experiencing with this device"
                                            class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-white shadow-sm focus:border-primary-500 focus:ring-primary-500"></textarea>
                                    </div>
                                @endif
                                
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                                    @if(!auth()->user()->hasRole('panel_user'))
                                        <div>
                                            <label for="priority" class="block text-sm font-medium text-gray-500 dark:text-gray-400">Priority</label>
                                            <select 
                                                id="priority" 
                                                wire:model="priority" 
                                                class="mt-1 block w-full rounded-md border-gray-300  dark:border-gray-700 dark:bg-gray-800 dark:text-white shadow-sm focus:border-primary-500 focus:ring-primary-500">
                                                <option value="low">Low - Not urgent, can wait</option>
                                                <option value="medium">Medium - Normal priority</option>
                                                <option value="high">High - Urgent issue affecting work</option>
                                            </select>
                                        </div>
                                        
                                        <div>
                                            <label for="support_type" class="block text-sm font-medium text-gray-500 dark:text-gray-400">Support Type</label>
                                            <select 
                                                id="support_type" 
                                                wire:model="support_type" 
                                                class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-white shadow-sm focus:border-primary-500 focus:ring-primary-500">
                                                <option value="onsite">Onsite</option>
                                                <option value="remote">Remote</option>
                                                <option value="pullout">Pull-Out</option>
                                            </select>
                                        </div>
                                    @endif

                                    <!-- Add hidden inputs to ensure the values are submitted with default values for panel users -->
                                    @if(auth()->user()->hasRole('panel_user'))
                                        <input type="hidden" wire:model="priority" value="medium">
                                        <input type="hidden" wire:model="support_type" value="onsite">
                                    @endif
                                </div>
                                
                                @if(!auth()->user()->hasRole('panel_user'))
                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                                        <div>
                                            <label for="date_attended" class="block text-sm font-medium text-gray-500 dark:text-gray-400">Date Attended</label>
                                            <input 
                                                type="datetime-local" 
                                                id="date_attended" 
                                                wire:model="date_attended" 
                                                class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-white shadow-sm focus:border-primary-500 focus:ring-primary-500">
                                        </div>
                                        
                                        <div>
                                            <label for="date_finished" class="block text-sm font-medium text-gray-500 dark:text-gray-400">Date Finished</label>
                                            <input 
                                                type="datetime-local" 
                                                id="date_finished" 
                                                wire:model="date_finished" 
                                                class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-white shadow-sm focus:border-primary-500 focus:ring-primary-500">
                                        </div>
                                    </div>
                                    
                                    @if(!auth()->user()->hasRole('panel_user'))
                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                                        <div>
                                            <label for="status" class="block text-sm font-medium text-gray-500 dark:text-gray-400">Status</label>
                                            <select 
                                                id="status" 
                                                wire:model="status" 
                                                class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-white shadow-sm focus:border-primary-500 focus:ring-primary-500">
                                                <option value="open" selected>Open</option>
                                                <option value="in_progress">In Progress</option>
                                                <option value="completed">Completed</option>
                                            </select>
                                        </div>
                                        
                                        @if(auth()->user()->hasRole(['technician', 'super_admin', 'admin']))
                                            <div>
                                                <label for="assignee_id" class="block text-sm font-medium text-gray-500 dark:text-gray-400">Assign To</label>
                                                <select 
                                                    id="assignee_id" 
                                                    wire:model="assignee_id" 
                                                    class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-white shadow-sm focus:border-primary-500 focus:ring-primary-500">
                                                    <option value="">Select staff member...</option>
                                                    @foreach(\App\Models\User::role(['technician', 'super_admin', 'admin'])->get() as $user)
                                                        <option value="{{ $user->id }}">{{ $user->name }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                        @endif
                                    </div>
                                @endif
                                @endif
                            </form>
                        </div>
                    @endif
                </div>
                
                <div class="mt-5 sm:mt-4 sm:flex sm:flex-row-reverse gap-3">
                    @if($peripheralId)
                        <button
                            type="button"
                            wire:click="processServiceRequest"
                            class="inline-flex w-full justify-center rounded-md bg-primary-600 px-3 py-2 text-sm font-semibold text-white shadow-sm hover:bg-primary-50 dark:bg-primary-9500 sm:w-auto">
                            Submit Request
                        </button>
                    @endif
                    <button
                        type="button"
                        wire:click="closeDeviceSupportModal"
                        class="mt-3 inline-flex w-full justify-center rounded-md bg-white px-3 py-2 text-sm font-semibold text-gray-500 dark:text-gray-100 shadow-sm ring-1 ring-inset ring-gray-300 hover:bg-gray-50 dark:bg-gray-700 sm:mt-0 sm:w-auto">
                        Cancel
                    </button>
                </div>
            </div>
        </div>
    </div>
</x-filament-panels::page>