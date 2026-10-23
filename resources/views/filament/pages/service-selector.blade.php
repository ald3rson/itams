<x-filament-panels::page>
    <div class="space-y-6">
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8" x-data="{ selected: @entangle('serviceType') }">
            <!-- Device Support Card -->
            <div class="relative overflow-hidden rounded-xl border p-6 shadow-sm transition hover:border-primary-500 hover:ring-1 hover:ring-primary-500 cursor-pointer"
                :class="selected === 'device_support' ? 'border-primary-500 ring-1 ring-primary-500 bg-primary-50' : 'border-gray-200'"
                wire:click="selectServiceType('device_support')">
                <div class="flex h-full flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-center w-12 h-12 rounded-full bg-primary-100 mb-4">
                            <svg class="w-6 h-6 text-primary-600" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 17.25v1.007a3 3 0 01-.879 2.122L7.5 21h9l-.621-.621A3 3 0 0115 18.257V17.25m6-12V15a2.25 2.25 0 01-2.25 2.25H5.25A2.25 2.25 0 013 15V5.25m18 0A2.25 2.25 0 0018.75 3H5.25A2.25 2.25 0 003 5.25m18 0V12a2.25 2.25 0 01-2.25 2.25H5.25A2.25 2.25 0 013 12V5.25" />
                            </svg>
                        </div>
                        <h3 class="text-lg font-semibold text-gray-900">Device Support</h3>
                        <p class="mt-2 text-sm text-gray-600">Technical assistance for your IT equipment. Search for your device and describe the issue.</p>
                    </div>
                </div>
                <div class="absolute bottom-0 end-0 rounded-es-xl bg-primary-600 p-1" x-show="selected === 'device_support'">
                    <svg class="h-4 w-4 text-white" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 01.143 1.052l-8 10.5a.75.75 0 01-1.127.075l-4.5-4.5a.75.75 0 011.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 011.05-.143z" clip-rule="evenodd"></path>
                    </svg>
                </div>
            </div>

            <!-- Borrow Equipment Card -->
            <div class="relative overflow-hidden rounded-xl border p-6 shadow-sm transition hover:border-primary-500 hover:ring-1 hover:ring-primary-500 cursor-pointer"
                :class="selected === 'borrow_equipment' ? 'border-primary-500 ring-1 ring-primary-500 bg-primary-50' : 'border-gray-200'"
                wire:click="selectServiceType('borrow_equipment')">
                <div class="flex h-full flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-center w-12 h-12 rounded-full bg-primary-100 mb-4">
                            <svg class="w-6 h-6 text-primary-600" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 10.5V6a3.75 3.75 0 10-7.5 0v4.5m11.356-1.993l1.263 12c.07.665-.45 1.243-1.119 1.243H4.25a1.125 1.125 0 01-1.12-1.243l1.264-12A1.125 1.125 0 015.513 7.5h12.974c.576 0 1.059.435 1.119 1.007zM8.625 10.5a.375.375 0 11-.75 0 .375.375 0 01.75 0zm7.5 0a.375.375 0 11-.75 0 .375.375 0 01.75 0z" />
                            </svg>
                        </div>
                        <h3 class="text-lg font-semibold text-gray-900">Borrow ICT Equipment</h3>
                        <p class="mt-2 text-sm text-gray-600">Request to borrow available equipment for your needs. Submit details of your requirements.</p>
                    </div>
                </div>
                <div class="absolute bottom-0 end-0 rounded-es-xl bg-primary-600 p-1" x-show="selected === 'borrow_equipment'">
                    <svg class="h-4 w-4 text-white" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 01.143 1.052l-8 10.5a.75.75 0 01-1.127.075l-4.5-4.5a.75.75 0 011.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 011.05-.143z" clip-rule="evenodd"></path>
                    </svg>
                </div>
            </div>

            <!-- Hybrid Support Card -->
            <div class="relative overflow-hidden rounded-xl border p-6 shadow-sm transition hover:border-primary-500 hover:ring-1 hover:ring-primary-500 cursor-pointer"
                :class="selected === 'hybrid_support' ? 'border-primary-500 ring-1 ring-primary-500 bg-primary-50' : 'border-gray-200'"
                wire:click="selectServiceType('hybrid_support')">
                <div class="flex h-full flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-center w-12 h-12 rounded-full bg-primary-100 mb-4">
                            <svg class="w-6 h-6 text-primary-600" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 013.75 9.375v-4.5zM3.75 14.625c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5a1.125 1.125 0 01-1.125-1.125v-4.5zM13.5 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 0113.5 9.375v-4.5z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 6.75h.75v.75h-.75v-.75zM6.75 16.5h.75v.75h-.75v-.75zM16.5 6.75h.75v.75h-.75v-.75zM13.5 13.5h.75v.75h-.75v-.75zM13.5 19.5h.75v.75h-.75v-.75zM19.5 13.5h.75v.75h-.75v-.75zM19.5 19.5h.75v.75h-.75v-.75zM16.5 16.5h.75v.75h-.75v-.75z" />
                            </svg>
                        </div>
                        <h3 class="text-lg font-semibold text-gray-900">Hybrid Meeting Support</h3>
                        <p class="mt-2 text-sm text-gray-600">Request technical assistance for setting up hybrid meetings and presentations.</p>
                    </div>
                </div>
                <div class="absolute bottom-0 end-0 rounded-es-xl bg-primary-600 p-1" x-show="selected === 'hybrid_support'">
                    <svg class="h-4 w-4 text-white" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 01.143 1.052l-8 10.5a.75.75 0 01-1.127.075l-4.5-4.5a.75.75 0 011.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 011.05-.143z" clip-rule="evenodd"></path>
                    </svg>
                </div>
            </div>
            
            <!-- IT Supplies Card -->
            <div class="relative overflow-hidden rounded-xl border p-6 shadow-sm transition hover:border-primary-500 hover:ring-1 hover:ring-primary-500 cursor-pointer"
                :class="selected === 'it_supplies' ? 'border-primary-500 ring-1 ring-primary-500 bg-primary-50' : 'border-gray-200'"
                wire:click="selectServiceType('it_supplies')">
                <div class="flex h-full flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-center w-12 h-12 rounded-full bg-primary-100 mb-4">
                            <svg class="w-6 h-6 text-primary-600" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M20.25 7.5l-.625 10.632a2.25 2.25 0 01-2.247 2.118H6.622a2.25 2.25 0 01-2.247-2.118L3.75 7.5M10 11.25h4M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125z" />
                            </svg>
                        </div>
                        <h3 class="text-lg font-semibold text-gray-900">IT Supplies Request</h3>
                        <p class="mt-2 text-sm text-gray-600">Request additional IT supplies and inventory items for your department.</p>
                    </div>
                </div>
                <div class="absolute bottom-0 end-0 rounded-es-xl bg-primary-600 p-1" x-show="selected === 'it_supplies'">
                    <svg class="h-4 w-4 text-white" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 01.143 1.052l-8 10.5a.75.75 0 01-1.127.075l-4.5-4.5a.75.75 0 011.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 011.05-.143z" clip-rule="evenodd"></path>
                    </svg>
                </div>
            </div>

            <!-- Maintenance Card -->
            <div class="relative overflow-hidden rounded-xl border p-6 shadow-sm transition hover:border-primary-500 hover:ring-1 hover:ring-primary-500 cursor-pointer"
                :class="selected === 'maintenance' ? 'border-primary-500 ring-1 ring-primary-500 bg-primary-50' : 'border-gray-200'"
                wire:click="selectServiceType('maintenance')">
                <div class="flex h-full flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-center w-12 h-12 rounded-full bg-primary-100 mb-4">
                            <svg class="w-6 h-6 text-primary-600" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M11.42 15.17L17.25 21A2.652 2.652 0 0021 17.25l-5.877-5.877M11.42 15.17l2.496-3.03c.317-.384.461-.887.352-1.387a1.124 1.124 0 00-.836-.902 1.864 1.864 0 01-1.055-.885L7.58 4.674a1.645 1.645 0 00-1.882-.707l-.707.707a1.845 1.845 0 00-.372 2.085l.289.578a.812.812 0 00.927.436c.384-.101.777-.11 1.158-.022a2.992 2.992 0 001.067.524c.383.093.814.07 1.179-.045a1.489 1.489 0 00.971-.678l1.161-1.717a1.977 1.977 0 00.243-1.631a1.645 1.645 0 00-1.042-1.046l-1.222-.3a2.03 2.03 0 00-1.373.233l-3.038 1.68a2.195 2.195 0 00-.791.812l-2.08 3.538a1.807 1.807 0 00.237 2.047l7.42 7.42c.615.616 1.598.687 2.285.155l.662-.55z" />
                            </svg>
                        </div>
                        <h3 class="text-lg font-semibold text-gray-900">LED Maintenance</h3>
                        <p class="mt-2 text-sm text-gray-600">Log and track maintenance activities for LED displays and equipment.</p>
                    </div>
                </div>
                <div class="absolute bottom-0 end-0 rounded-es-xl bg-primary-600 p-1" x-show="selected === 'maintenance'">
                    <svg class="h-4 w-4 text-white" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 01.143 1.052l-8 10.5a.75.75 0 01-1.127.075l-4.5-4.5a.75.75 0 011.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 011.05-.143z" clip-rule="evenodd"></path>
                    </svg>
                </div>
            </div>
        </div>

        {{ $this->form }}
    </div>

    <!-- Device Support Modal -->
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
                                    <span class="text-sm text-gray-900">{{ $selectedPeripheral['sn'] }}</span>
                                </div>
                                <div class="flex items-center">
                                    <span class="text-sm font-medium text-gray-500 dark:text-gray-400 mr-1">Owner:</span>
                                    <span class="text-sm text-gray-900">{{ $selectedPeripheral['owner'] }}</span>
                                </div>
                                <div class="flex items-center">
                                    <span class="text-sm font-medium text-gray-500 dark:text-gray-400 mr-1">Brand:</span>
                                    <span class="text-sm text-gray-900">{{ $selectedPeripheral['brand'] }}</span>
                                </div>
                                <div class="flex items-center">
                                    <span class="text-sm font-medium text-gray-500 dark:text-gray-400 mr-1">Type:</span>
                                    <span class="text-sm text-gray-900">{{ $selectedPeripheral['type'] }}</span>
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
                                <div class="p-4 border border-gray-200 rounded-lg">
                                    <div class="mb-4">
                                        <label for="searchQuery" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Search by Serial Number or Device Name</label>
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
                                        $isPanelUser = auth()->user()->hasRole('panel_user');
                                        $userId = auth()->id();
                                        
                                        if ($query && strlen($query) >= 3) {
                                            // First, get matching user IDs using the encrypted search method
                                            $matchingUserIds = \App\Models\User::searchByName($query)->pluck('id')->toArray();
                                            
                                            $queryBuilder = \App\Models\Peripheral::query()
                                                ->with(['type', 'brand', 'services' => function($query) {
                                                    $query->latest()->with('user');
                                                }]);
                                            
                                            // For panel users, only show devices they own
                                            if ($isPanelUser) {
                                                $queryBuilder->whereHas('services', function ($query) use ($userId) {
                                                    $query->where('owner_id', $userId);
                                                });
                                            }
                                            
                                            // Apply search filters
                                            $queryBuilder->where(function($query) use ($searchQuery, $matchingUserIds, $isPanelUser, $userId) {
                                                // Search by serial number and device name
                                                $query->where('sn', 'like', "%{$searchQuery}%")
                                                    ->orWhere('computer_name', 'like', "%{$searchQuery}%");
                                                
                                                // Search by user name using pre-filtered user IDs
                                                if (!empty($matchingUserIds)) {
                                                    $query->orWhereHas('services', function ($query) use ($matchingUserIds, $isPanelUser, $userId) {
                                                        $query->whereIn('owner_id', $matchingUserIds);
                                                        
                                                        // For panel users, still restrict to their own devices
                                                        if ($isPanelUser) {
                                                            $query->where('owner_id', $userId);
                                                        }
                                                    });
                                                }
                                            });
                                            
                                            $results = $queryBuilder->limit(10)->get();
                                        }
                                    @endphp
            
                                    @if (!$query || strlen($query) < 3)
                                        <div class="p-4 rounded-lg bg-gray-50 text-center">
                                            <p class="text-sm text-gray-500">Enter at least 3 characters to search by serial number or device name</p>
                                            @if (auth()->user()->hasRole('panel_user'))
                                                <p class="mt-1 text-sm text-gray-600 font-medium">Only devices assigned to you will be shown</p>
                                            @endif
                                        </div>
                                    @elseif($results && $results->isEmpty())
                                        <div class="p-4 rounded-lg bg-gray-50 text-center">
                                            <h3 class="mt-2 text-sm font-medium text-gray-900">No devices found</h3>
                                            @if (auth()->user()->hasRole('panel_user'))
                                                <p class="mt-1 text-sm text-gray-500">No matching devices assigned to you were found</p>
                                            @else
                                                <p class="mt-1 text-sm text-gray-500">Try a different search term or contact IT support if you need help finding your device</p>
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
                                                <div class="p-2 border {{ $isCurrentUserOwner ? 'border-primary-300 bg-primary-50' : 'border-gray-200' }} rounded-lg cursor-pointer transition hover:border-primary-500 hover:shadow-md" wire:click="selectPeripheral('{{ $peripheral->id }}')">
                                                    <div class="flex justify-between items-center space-x-2">
                                                        <div class="flex-grow">
                                                            <div class="font-medium text-gray-900 text-sm">{{ $peripheral->sn }}</div>
                                                            <div class="text-xs text-gray-600">{{ $peripheral->brand->name ?? 'Unknown' }} - {{ $peripheral->type->name ?? 'Unknown' }}</div>
                                                        </div>
                                                        <div class="text-right">
                                                            <div class="text-xs font-medium text-gray-900">Owner</div>
                                                            <div class="text-xs {{ $isCurrentUserOwner ? 'text-primary-600 font-medium' : 'text-gray-600' }}">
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
                                        <label for="relation_type" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Service Type</label>
                                        <select 
                                            id="relation_type" 
                                            wire:model.live="relation_type" 
                                            class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-white shadow-sm focus:border-primary-500 focus:ring-primary-500">
                                            @foreach(\App\Enums\RelationType::getKeyValues() as $key => $value)
                                                <option value="{{ $value }}">{{ $key }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    
                                    <div>
                                        <label for="owner_id" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Current User</label>
                                        <select 
                                            id="owner_id" 
                                            wire:model="owner_id" 
                                            disabled
                                            class="mt-1 block w-full rounded-md border-gray-300 bg-gray-100 text-gray-500 shadow-sm focus:border-primary-500 focus:ring-primary-500 cursor-not-allowed">
                                            @foreach(\App\Models\User::all() as $user)
                                                <option value="{{ $user->id }}">{{ $user->name }}</option>
                                            @endforeach
                                        </select>
                                        <input type="hidden" wire:model="owner_id">
                                    </div>
                                </div>
        
                                @if($relation_type === \App\Enums\RelationType::PMS->value)
                                    <div class="p-4 bg-gray-50 rounded-lg border border-gray-200 mb-6">
                                        <h3 class="text-lg font-medium text-gray-900 mb-4 dark:text-gray-100">PMS Checklist</h3>
                                        <div class="mb-4">
                                            <h4 class="text-sm font-medium text-gray-900 mb-2">Hardware Maintenance</h4>
                                            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                                <label class="inline-flex items-center">
                                                    <input type="checkbox" wire:model="software_checks" value="office365" class="rounded border-gray-300 text-primary-600 shadow-sm focus:border-primary-300 focus:ring focus:ring-primary-200 focus:ring-opacity-50">
                                                    <span class="ml-2">Office 365</span>
                                                </label>
                                                <label class="inline-flex items-center">
                                                    <input type="checkbox" wire:model="software_checks" value="antivirus" class="rounded border-gray-300 text-primary-600 shadow-sm focus:border-primary-300 focus:ring focus:ring-primary-200 focus:ring-opacity-50">
                                                    <span class="ml-2">Antivirus</span>
                                                </label>
                                                <label class="inline-flex items-center">
                                                <input type="checkbox" wire:model="software_checks" value="ninjaone" class="rounded border-gray-300 text-primary-600 shadow-sm focus:border-primary-300 focus:ring focus:ring-primary-200 focus:ring-opacity-50">
                                                    <span class="ml-2">NinjaOne Agent</span>
                                                </label>
                                            </div>
                                        </div>
                                        
                                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                            <div>
                                                <label for="system_health" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Overall Health</label>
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
                                                <label for="remarks" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Additional Remarks</label>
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
                                    <div class="p-4 bg-gray-50 rounded-lg border border-gray-200 mb-6">
                                        <h3 class="text-lg font-medium text-gray-900 mb-4 dark:text-gray-100">Return to Store (RTS) Details</h3>
                                        
                                        <div class="mb-4">
                                            <label for="rts_reason" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Reason for Return</label>
                                            <textarea
                                                id="rts_reason"
                                                wire:model="rts_reason"
                                                rows="3"
                                                class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-white shadow-sm focus:border-primary-500 focus:ring-primary-500"></textarea>
                                            <p class="mt-1 text-sm text-gray-500">Please provide a detailed reason why this device is being returned to the store</p>
                                        </div>
                                        
                                        <div>
                                            <label for="rts_image" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Image of the Device</label>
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
                                                    class="block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-md file:border-0 file:text-sm file:font-semibold file:bg-primary-50 file:text-primary-700 hover:file:bg-primary-100"
                                                    accept="image/jpeg,image/png">
                                                <p class="mt-1 text-sm text-gray-500">Please upload a photo showing the current condition of the device</p>
                                                
                                                <div x-show="uploading">
                                                    <div class="w-full bg-gray-200 rounded-full h-2.5 mt-2">
                                                        <div class="bg-primary-600 h-2.5 rounded-full" x-bind:style="'width: ' + progress + '%'"></div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                @endif
        
                                @if(!in_array($relation_type, [\App\Enums\RelationType::PMS->value, \App\Enums\RelationType::RTS->value]))
                                    <div class="mb-6">
                                        <label for="problemDescription" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Problem Description</label>
                                        <textarea
                                            id="problemDescription"
                                            wire:model="problemDescription"
                                            rows="2"
                                            placeholder="Please provide details about the problem you're experiencing with this device"
                                            class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-white shadow-sm focus:border-primary-500 focus:ring-primary-500"></textarea>
                                    </div>
                                @endif
                                
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                                    <div>
                                        <label for="priority" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Priority</label>
                                        <select 
                                            id="priority" 
                                            wire:model="priority" 
                                            class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-white shadow-sm focus:border-primary-500 focus:ring-primary-500">
                                            <option value="low">Low - Not urgent, can wait</option>
                                            <option value="medium">Medium - Normal priority</option>
                                            <option value="high">High - Urgent issue affecting work</option>
                                        </select>
                                    </div>
                                    
                                    <div>
                                        <label for="support_type" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Support Type</label>
                                        <select 
                                            id="support_type" 
                                            wire:model="support_type" 
                                            class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-white shadow-sm focus:border-primary-500 focus:ring-primary-500">
                                            <option value="onsite">Onsite</option>
                                            <option value="remote">Remote</option>
                                            <option value="pullout">Pull-Out</option>
                                        </select>
                                    </div>
                                </div>
                                
                                @if(!auth()->user()->hasRole('panel_user'))
                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                                        <div>
                                            <label for="date_attended" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Date Attended</label>
                                            <input 
                                                type="datetime-local" 
                                                id="date_attended" 
                                                wire:model="date_attended" 
                                                class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-white shadow-sm focus:border-primary-500 focus:ring-primary-500">
                                        </div>
                                        
                                        <div>
                                            <label for="date_finished" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Date Finished</label>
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
                                                <label for="status" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Status</label>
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
                                                    <label for="assignee_id" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Assign To</label>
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
                            class="inline-flex w-full justify-center rounded-md bg-primary-600 px-3 py-2 text-sm font-semibold text-white shadow-sm hover:bg-primary-500 sm:w-auto">
                            Submit Request
                        </button>
                    @endif
                    <button
                        type="button"
                        wire:click="closeDeviceSupportModal"
                        class="mt-3 inline-flex w-full justify-center rounded-md bg-white px-3 py-2 text-sm font-semibold text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 hover:bg-gray-50 sm:mt-0 sm:w-auto">
                        Cancel
                    </button>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Borrow Equipment Modal -->
    <div
        x-data
        x-show="$wire.isBorrowEquipmentModalOpen"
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
                x-show="$wire.isBorrowEquipmentModalOpen"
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
                        wire:click="closeBorrowEquipmentModal">
                        <span class="sr-only">Close</span>
                        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
                
                <div class="mb-5 sm:flex sm:items-start">
                    <div class="mt-3 text-center sm:ml-4 sm:mt-0 sm:text-left w-full">
                        <h3 class="text-lg font-medium leading-6 text-gray-900 dark:text-white">Borrow ICT Equipment Request</h3>
                    </div>
                </div>
                
                <div class="p-4 space-y-6">
                    <div class="space-y-6">
                        <form wire:submit="processServiceRequest">
                            <!-- Selected Equipment Summary -->
                            @if (!empty($selectedEquipment))
                                <div class="p-4 bg-primary-50 border border-primary-200 rounded-lg mb-6">
                                    <div class="flex justify-between items-center mb-2">
                                        <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100">Selected Equipment</h3>
                                        <button type="button" class="text-sm text-primary-600 hover:text-primary-500" wire:click="$set('selectedEquipment', [])">
                                            Clear All
                                        </button>
                                    </div>
                                    <div class="space-y-2">
                                        @foreach($selectedEquipment as $equipment)
                                            <div class="p-2 border border-primary-200 bg-white rounded-lg flex justify-between items-center">
                                                <div>
                                                    <div class="font-medium text-gray-900 text-sm">{{ $equipment['type'] }} - {{ $equipment['brand'] }}</div>
                                                    <div class="text-xs text-gray-600">SN: {{ $equipment['sn'] }}</div>
                                                </div>
                                                <button type="button" class="text-gray-400 hover:text-gray-500" wire:click="toggleEquipmentSelection('{{ $equipment['id'] }}')">
                                                    <svg class="h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                                                    </svg>
                                                </button>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endif

                            <!-- Equipment Search -->
                            <div class="p-4 border border-gray-200 rounded-lg mb-6">
                                <h3 class="text-lg font-medium text-gray-900 mb-4 dark:text-gray-100">Available Equipment</h3>
                                <div class="mb-4">
                                    <label for="equipment_search" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Search Equipment</label>
                                    <input 
                                        type="text" 
                                        id="equipment_search" 
                                        wire:model.live.debounce.500ms="equipment_search" 
                                        placeholder="Enter at least 3 characters to search"
                                        class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-white shadow-sm focus:border-primary-500 focus:ring-primary-500">
                                    <p class="mt-1 text-xs text-gray-500">You can search by serial number, brand, or equipment type</p>
                                </div>

                                <div class="max-h-60 overflow-y-auto rounded-md border border-gray-200">
                                    @if(empty($equipment_search))
                                        <div class="p-4 text-center text-gray-500">
                                            <p>Enter at least 3 characters to search for equipment</p>
                                        </div>
                                    @elseif(strlen($equipment_search) < 3)
                                        <div class="p-4 text-center text-gray-500">
                                            <p>Enter at least 3 characters to search for equipment</p>
                                        </div>
                                    @else
                                        @php
                                            $availableEquipment = collect($this->getAvailableEquipment())
                                                ->filter(function ($item) use ($equipment_search) {
                                                    $searchString = strtolower($item['sn'] . ' ' . $item['brand'] . ' ' . $item['type']);
                                                    return str_contains($searchString, strtolower($equipment_search));
                                                })
                                                ->values()
                                                ->toArray();
                                        @endphp

                                        @if (empty($availableEquipment))
                                            <div class="p-4 text-center text-gray-500">
                                                <p>No equipment found matching your search criteria</p>
                                            </div>
                                        @else
                                            <div class="divide-y divide-gray-200">
                                                @foreach($availableEquipment as $equipment)
                                                    @php
                                                        $isSelected = collect($selectedEquipment)->contains('id', $equipment['id']);
                                                    @endphp
                                                    <div 
                                                        class="p-3 flex justify-between items-center hover:bg-gray-50 cursor-pointer {{ $isSelected ? 'bg-primary-50' : '' }}"
                                                        wire:click="toggleEquipmentSelection('{{ $equipment['id'] }}')">
                                                        <div class="flex-grow">
                                                            <div class="font-medium text-gray-900">{{ $equipment['type'] }} - {{ $equipment['brand'] }}</div>
                                                            <div class="text-sm text-gray-500">SN: {{ $equipment['sn'] }}</div>
                                                        </div>
                                                        <div class="flex-shrink-0">
                                                            @if($isSelected)
                                                                <svg class="h-5 w-5 text-primary-600" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
                                                                    <path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 01.143 1.052l-8 10.5a.75.75 0 01-1.127.075l-4.5-4.5a.75.75 0 011.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 011.05-.143z" clip-rule="evenodd" />
                                                                </svg>
                                                            @endif
                                                        </div>
                                                    </div>
                                                @endforeach
                                            </div>
                                        @endif
                                    @endif
                                </div>
                            </div>

                            <!-- Request Details -->
                            <div class="space-y-6">
                                <div class="mb-4">
                                    <label for="purpose" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Title of Event</label>
                                    <input 
                                        type="text" 
                                        id="purpose" 
                                        wire:model="purpose" 
                                        placeholder="Enter the title or purpose of the event"
                                        class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-white shadow-sm focus:border-primary-500 focus:ring-primary-500">
                                </div>
                                
                                <div class="mb-4">
                                    <label for="accessories" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Other Accessories</label>
                                    <input 
                                        type="text" 
                                        id="accessories" 
                                        wire:model="accessories" 
                                        placeholder="List any additional accessories needed"
                                        class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-white shadow-sm focus:border-primary-500 focus:ring-primary-500">
                                    <p class="mt-1 text-xs text-gray-500">Optional: Specify any other items not listed above</p>
                                </div>
                                
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                    <div>
                                        <label for="time_duration" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Time/Duration</label>
                                        <select 
                                            id="time_duration" 
                                            wire:model="time_duration" 
                                            class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-white shadow-sm focus:border-primary-500 focus:ring-primary-500">
                                            <option value="">Select duration...</option>
                                            <option value="1 HOUR">1 HOUR</option>
                                            <option value="2 HOURS">2 HOURS</option>
                                            <option value="3 HOURS">3 HOURS</option>
                                            <option value="4 HOURS">4 HOURS</option>
                                            <option value="5 HOURS">5 HOURS</option>
                                            <option value="6 HOURS">6 HOURS</option>
                                            <option value="7 HOURS">7 HOURS</option>
                                            <option value="8 HOURS">8 HOURS</option>
                                            <option value="1 DAY">1 DAY</option>
                                            <option value="2 DAYS">2 DAYS</option>
                                            <option value="3 DAYS">3 DAYS</option>
                                            <option value="4 DAYS">4 DAYS</option>
                                            <option value="5 DAYS">5 DAYS</option>
                                            <option value="1 WEEK">1 WEEK</option>
                                            <option value="2 WEEKS">2 WEEKS</option>
                                            <option value="3 WEEKS">3 WEEKS</option>
                                            <option value="1 MONTH">1 MONTH</option>
                                            <option value="2 MONTHS">2 MONTHS</option>
                                            <option value="3 MONTHS">3 MONTHS</option>
                                        </select>
                                    </div>
                                    
                                    <div>
                                        <label for="location_of_activity" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Location of Activity</label>
                                        <input 
                                            type="text" 
                                            id="location_of_activity" 
                                            wire:model="location_of_activity" 
                                            placeholder="Where will the equipment be used?"
                                            class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-white shadow-sm focus:border-primary-500 focus:ring-primary-500">
                                    </div>
                                </div>
                                
                                <div>
                                    <label for="date_requested" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Date Requested</label>
                                    <input 
                                        type="date" 
                                        id="date_requested" 
                                        wire:model="date_requested" 
                                        class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-white shadow-sm focus:border-primary-500 focus:ring-primary-500">
                                </div>

                                <div class="mb-4">
                                    <label for="received_by_id" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Requested By</label>
                                    <select 
                                        id="received_by_id" 
                                        wire:model="received_by_id" 
                                        class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-white shadow-sm focus:border-primary-500 focus:ring-primary-500">
                                        @foreach(\App\Models\User::all() as $user)
                                            <option value="{{ $user->id }}">{{ $user->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
                
                <div class="mt-5 sm:mt-4 sm:flex sm:flex-row-reverse gap-3">
                    <button
                        type="button"
                        wire:click="processServiceRequest"
                        class="inline-flex w-full justify-center rounded-md bg-primary-600 px-3 py-2 text-sm font-semibold text-white shadow-sm hover:bg-primary-500 sm:w-auto"
                        @if(empty($selectedEquipment)) disabled @endif>
                        Submit Request
                    </button>
                    <button
                        type="button"
                        wire:click="closeBorrowEquipmentModal"
                        class="mt-3 inline-flex w-full justify-center rounded-md bg-white px-3 py-2 text-sm font-semibold text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 hover:bg-gray-50 sm:mt-0 sm:w-auto">
                        Cancel
                    </button>
                </div>
            </div>
        </div>
    </div>
</x-filament-panels::page>