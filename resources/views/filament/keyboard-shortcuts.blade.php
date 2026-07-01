@props(['routes'])

<div
    x-data="{
        showHelp: false,
        pendingG: false,
        pendingGTimeout: null,
        routes: @js($routes),
    }"
    x-init="
        window.addEventListener('keydown', (event) => {
            const tag = (event.target.tagName || '').toLowerCase();
            const isTyping = tag === 'input' || tag === 'textarea' || tag === 'select' || event.target.isContentEditable;
            if (isTyping || event.metaKey || event.ctrlKey || event.altKey) return;

            if (pendingG) {
                pendingG = false;
                clearTimeout(pendingGTimeout);
                if (routes[event.key]) { window.location.href = routes[event.key]; }
                return;
            }

            if (event.key === 'g') {
                pendingG = true;
                pendingGTimeout = setTimeout(() => { pendingG = false; }, 1200);
                return;
            }

            if (event.key === 'c') {
                window.location.href = routes.newTask;
                return;
            }

            if (event.key === '?') {
                showHelp = !showHelp;
            }
        });
    "
>
    <div
        x-show="showHelp"
        x-cloak
        x-transition
        class="fixed inset-0 z-50 flex items-center justify-center bg-gray-900/50 p-4"
        @click.self="showHelp = false"
        @keydown.escape.window="showHelp = false"
    >
        <div class="w-full max-w-sm rounded-xl bg-white p-6 shadow-xl dark:bg-gray-800">
            <h2 class="mb-4 text-base font-semibold text-gray-950 dark:text-white">Keyboard shortcuts</h2>
            <dl class="space-y-2 text-sm">
                <div class="flex items-center justify-between">
                    <dt class="text-gray-500 dark:text-gray-400">New task</dt>
                    <dd><kbd class="rounded border border-gray-300 bg-gray-100 px-1.5 py-0.5 font-mono text-xs text-gray-700 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200">c</kbd></dd>
                </div>
                <div class="flex items-center justify-between">
                    <dt class="text-gray-500 dark:text-gray-400">Go to Dashboard</dt>
                    <dd><kbd class="rounded border border-gray-300 bg-gray-100 px-1.5 py-0.5 font-mono text-xs text-gray-700 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200">g</kbd> <kbd class="rounded border border-gray-300 bg-gray-100 px-1.5 py-0.5 font-mono text-xs text-gray-700 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200">d</kbd></dd>
                </div>
                <div class="flex items-center justify-between">
                    <dt class="text-gray-500 dark:text-gray-400">Go to Projects</dt>
                    <dd><kbd class="rounded border border-gray-300 bg-gray-100 px-1.5 py-0.5 font-mono text-xs text-gray-700 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200">g</kbd> <kbd class="rounded border border-gray-300 bg-gray-100 px-1.5 py-0.5 font-mono text-xs text-gray-700 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200">p</kbd></dd>
                </div>
                <div class="flex items-center justify-between">
                    <dt class="text-gray-500 dark:text-gray-400">Go to Tasks</dt>
                    <dd><kbd class="rounded border border-gray-300 bg-gray-100 px-1.5 py-0.5 font-mono text-xs text-gray-700 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200">g</kbd> <kbd class="rounded border border-gray-300 bg-gray-100 px-1.5 py-0.5 font-mono text-xs text-gray-700 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200">t</kbd></dd>
                </div>
                <div class="flex items-center justify-between">
                    <dt class="text-gray-500 dark:text-gray-400">Go to Board</dt>
                    <dd><kbd class="rounded border border-gray-300 bg-gray-100 px-1.5 py-0.5 font-mono text-xs text-gray-700 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200">g</kbd> <kbd class="rounded border border-gray-300 bg-gray-100 px-1.5 py-0.5 font-mono text-xs text-gray-700 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200">b</kbd></dd>
                </div>
                <div class="flex items-center justify-between">
                    <dt class="text-gray-500 dark:text-gray-400">Go to Calendar</dt>
                    <dd><kbd class="rounded border border-gray-300 bg-gray-100 px-1.5 py-0.5 font-mono text-xs text-gray-700 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200">g</kbd> <kbd class="rounded border border-gray-300 bg-gray-100 px-1.5 py-0.5 font-mono text-xs text-gray-700 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200">c</kbd></dd>
                </div>
                <div class="flex items-center justify-between">
                    <dt class="text-gray-500 dark:text-gray-400">Go to Timeline</dt>
                    <dd><kbd class="rounded border border-gray-300 bg-gray-100 px-1.5 py-0.5 font-mono text-xs text-gray-700 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200">g</kbd> <kbd class="rounded border border-gray-300 bg-gray-100 px-1.5 py-0.5 font-mono text-xs text-gray-700 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200">l</kbd></dd>
                </div>
                <div class="flex items-center justify-between">
                    <dt class="text-gray-500 dark:text-gray-400">Global search</dt>
                    <dd><kbd class="rounded border border-gray-300 bg-gray-100 px-1.5 py-0.5 font-mono text-xs text-gray-700 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200">⌘</kbd> <kbd class="rounded border border-gray-300 bg-gray-100 px-1.5 py-0.5 font-mono text-xs text-gray-700 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200">K</kbd></dd>
                </div>
                <div class="flex items-center justify-between">
                    <dt class="text-gray-500 dark:text-gray-400">Show this help</dt>
                    <dd><kbd class="rounded border border-gray-300 bg-gray-100 px-1.5 py-0.5 font-mono text-xs text-gray-700 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200">?</kbd></dd>
                </div>
            </dl>
            <button type="button" @click="showHelp = false" class="mt-4 text-xs text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200">
                Press <kbd class="rounded border border-gray-300 bg-gray-100 px-1 font-mono dark:border-gray-600 dark:bg-gray-700">?</kbd> or click outside to close
            </button>
        </div>
    </div>
</div>
