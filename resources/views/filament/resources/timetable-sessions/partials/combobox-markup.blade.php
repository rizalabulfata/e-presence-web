@props([
    'triggerClass' => 'h-9 w-full border-0 bg-transparent px-2 text-xs',
])

<div class="relative w-full" x-on:click.outside="close()" x-on:keydown.escape.stop="close(true)">
    <button
        type="button"
        x-ref="trigger"
        x-on:click="toggle()"
        x-on:keydown="handleTriggerKey($event)"
        :data-row="getRowIndex()"
        :data-col="getColIndex()"
        :aria-expanded="open ? 'true' : 'false'"
        class="flex items-center justify-between gap-1.5 text-left transition {{ $triggerClass }}"
    >
        <span
            class="truncate"
            :class="hasValue ? '' : 'text-gray-400 dark:text-gray-500'"
            x-text="selectedLabel"
        ></span>
        <svg class="h-3.5 w-3.5 shrink-0 text-gray-400" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" />
        </svg>
    </button>

    <div
        x-show="open"
        x-cloak
        :style="panelStyle"
        class="overflow-hidden rounded-lg border border-gray-200 bg-white shadow-xl ring-1 ring-black/5 dark:border-white/15 dark:bg-gray-900 dark:ring-white/10"
    >
        <div class="border-b border-gray-100 p-1.5 dark:border-white/10">
            <input
                type="text"
                x-ref="searchInput"
                x-model="search"
                x-on:input="highlightedIndex = 0"
                x-on:keydown.arrow-down.prevent="moveHighlight(1)"
                x-on:keydown.arrow-up.prevent="moveHighlight(-1)"
                x-on:keydown.enter.prevent="selectHighlighted()"
                x-on:keydown.escape.prevent.stop="close(true)"
                :placeholder="searchPlaceholderText"
                class="w-full rounded-md border border-gray-200 bg-gray-50 px-2.5 py-1 text-xs text-gray-900 placeholder-gray-400 focus:border-primary-500 focus:bg-white focus:outline-none dark:border-white/15 dark:bg-gray-800 dark:text-white dark:focus:bg-gray-950"
            />
        </div>

        <div x-ref="listbox" role="listbox" class="max-h-56 overflow-y-auto py-1">
            <template x-if="filteredOptions.length === 0">
                <div class="px-3 py-2 text-center text-xs text-gray-400 dark:text-gray-500" x-text="emptyTextLabel"></div>
            </template>

            <template x-for="(opt, idx) in filteredOptions" :key="String(opt.value) + '-' + idx">
                <button
                    type="button"
                    role="option"
                    x-on:click="selectOption(opt)"
                    x-on:mouseenter="highlightedIndex = idx"
                    :class="[
                        highlightedIndex === idx ? 'bg-primary-50 text-primary-700 dark:bg-primary-500/20 dark:text-primary-200' : 'text-gray-700 dark:text-gray-200',
                        String(opt.value) === currentValue ? 'font-semibold' : 'font-normal'
                    ]"
                    class="flex w-full items-center justify-between gap-2 px-3 py-1.5 text-left text-xs transition"
                >
                    <span class="truncate" x-text="opt.label"></span>
                    <template x-if="String(opt.value) === currentValue">
                        <svg class="h-3.5 w-3.5 shrink-0 text-primary-600 dark:text-primary-400" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                        </svg>
                    </template>
                </button>
            </template>
        </div>
    </div>
</div>
