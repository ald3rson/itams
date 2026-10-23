<x-filament::layouts.base :livewire="$livewire">
    <div class="filament-app-layout flex h-full w-full overflow-x-clip">
        <div
            x-data="{
                isCollapsed: false,
                isResizing: false,
                width: localStorage.getItem('filamentSidebarWidth') || 256,
                minWidth: 150,
                maxWidth: 400,
                handleResize(e) {
                    if (!this.isResizing) return;
                    let newWidth = e.clientX;
                    if (newWidth < this.minWidth) newWidth = this.minWidth;
                    if (newWidth > this.maxWidth) newWidth = this.maxWidth;
                    this.width = newWidth;
                    localStorage.setItem('filamentSidebarWidth', this.width);
                },
                stopResizing() {
                    this.isResizing = false;
                    window.removeEventListener('mousemove', this.handleResize);
                    window.removeEventListener('mouseup', this.stopResizing);
                }
            }"
            class="filament-sidebar-container flex h-full flex-col"
            :style="{ width: width + 'px' }"
            x-on:resize.window="if (window.innerWidth < 768) { width = 256; localStorage.setItem('filamentSidebarWidth', width); }"
        >
            <x-filament::layouts.app.sidebar />

            <!-- Add resizer -->
            <div
                x-on:mousedown="
                    isResizing = true;
                    window.addEventListener('mousemove', handleResize);
                    window.addEventListener('mouseup', stopResizing);
                "
                class="absolute top-0 right-0 h-full w-1 cursor-col-resize bg-gray-200 hover:bg-primary-500"
            ></div>
        </div>

        <div 
            class="filament-main flex-1 w-full flex flex-col"
            :style="{ 'margin-left': width + 'px' }"
        >
            <x-filament::layouts.app.topbar :breadcrumbs="$breadcrumbs" />

            <main class="filament-main-content flex-1 w-full px-4 mx-auto md:px-6 lg:px-8 max-w-full">
                {{ $slot }}
            </main>

            <x-filament::layouts.app.footer />
        </div>
    </div>
</x-filament::layouts.base>