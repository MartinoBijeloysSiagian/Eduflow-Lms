@props([
    'files' => [],
    'routeName',
    'routeParams' => [],
    'storageService',
])

@if (count($files) > 0)
    <div x-data="{ previewUrl: null, previewName: '', previewType: '' }" class="space-y-2">
        @foreach ($files as $index => $file)
            @php
                $name = $file['name'] ?? 'berkas';
                $size = \App\Services\AttachmentStorageService::formatBytes((int) ($file['size'] ?? 0));
                $mime = $file['mime_type'] ?? '';
                $isPreviewable = $storageService->isPreviewable($mime, $name);
                $isPdf = str_contains(strtolower($mime), 'pdf') || str_ends_with(strtolower($name), '.pdf');
                $downloadUrl = route($routeName, array_merge($routeParams, ['index' => $index]));
                $inlineUrl = route($routeName, array_merge($routeParams, ['index' => $index, 'inline' => 1]));
            @endphp

            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5">
                <div class="flex items-center gap-3 min-w-0">
                    <div class="h-9 w-9 rounded-lg bg-white border border-slate-200 flex items-center justify-center text-[#4F46E5] shrink-0">
                        <i data-lucide="{{ $isPdf ? 'file-text' : ($isPreviewable ? 'image' : 'paperclip') }}" class="w-4 h-4"></i>
                    </div>
                    <div class="min-w-0">
                        <p class="text-sm font-medium text-slate-800 truncate">{{ $name }}</p>
                        <p class="text-xs text-slate-500 tabular-nums">{{ $size }}</p>
                    </div>
                </div>

                <div class="flex items-center gap-2 shrink-0">
                    @if ($isPreviewable)
                        <button
                            type="button"
                            @click="previewUrl = '{{ $inlineUrl }}'; previewName = @js($name); previewType = '{{ $isPdf ? 'pdf' : 'image' }}'"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold bg-white border border-slate-200 text-slate-700 hover:border-slate-300 hover:text-slate-900 transition"
                        >
                            <i data-lucide="eye" class="w-3.5 h-3.5"></i>
                            Pratinjau
                        </button>
                    @endif
                    <a
                        href="{{ $downloadUrl }}"
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold bg-[#4F46E5] text-white hover:bg-indigo-700 transition"
                    >
                        <i data-lucide="download" class="w-3.5 h-3.5"></i>
                        Unduh
                    </a>
                </div>
            </div>
        @endforeach

        {{-- Inline File Preview Modal --}}
        <div
            x-show="previewUrl !== null"
            x-cloak
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-[2px]"
            @keydown.escape.window="previewUrl = null"
        >
            <div
                x-show="previewUrl !== null"
                x-transition:enter="transition ease-out duration-200"
                x-transition:enter-start="opacity-0 scale-95"
                x-transition:enter-end="opacity-100 scale-100"
                x-transition:leave="transition ease-in duration-150"
                x-transition:leave-start="opacity-100 scale-100"
                x-transition:leave-end="opacity-0 scale-95"
                @click.outside="previewUrl = null"
                class="w-full max-w-4xl bg-white rounded-2xl shadow-2xl overflow-hidden border border-slate-200 flex flex-col max-h-[90vh]"
            >
                <div class="px-5 py-3 border-b border-slate-200 flex items-center justify-between gap-4">
                    <h4 class="font-heading font-semibold text-sm text-slate-900 truncate" x-text="previewName"></h4>
                    <div class="flex items-center gap-2">
                        <a :href="previewUrl" target="_blank" class="px-3 py-1.5 rounded-lg text-xs font-semibold border border-slate-200 text-slate-700 hover:bg-slate-50">
                            Tab Baru
                        </a>
                        <button type="button" @click="previewUrl = null" class="p-1.5 rounded-lg text-slate-400 hover:bg-slate-100 hover:text-slate-700">
                            <i data-lucide="x" class="w-4 h-4"></i>
                        </button>
                    </div>
                </div>
                <div class="flex-1 bg-slate-100 overflow-auto p-3 flex items-center justify-center">
                    <template x-if="previewType === 'pdf'">
                        <iframe :src="previewUrl" class="w-full h-[72vh] rounded-lg bg-white border border-slate-200"></iframe>
                    </template>
                    <template x-if="previewType === 'image'">
                        <img :src="previewUrl" :alt="previewName" class="max-h-[72vh] rounded-lg shadow-sm object-contain">
                    </template>
                </div>
            </div>
        </div>
    </div>
@endif
