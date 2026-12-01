@props([
    'classroom',
    'comments',
    'targetType',
    'targetId',
    'isTeacher' => false,
    'teacherIds' => null,
    'placeholder' => 'Tulis komentar atau pertanyaan diskusi...',
    'title' => 'Diskusi & Komentar',
    'allowReplies' => true,
])

<div class="space-y-5">
    <div class="flex items-center justify-between border-b border-slate-100 pb-3">
        <h3 class="font-heading font-bold text-base text-slate-900 flex items-center gap-2">
            <i data-lucide="message-square" class="w-4 h-4 text-[#4F46E5]"></i>
            <span>{{ $title }}</span>
            <span class="text-xs font-semibold px-2 py-0.5 rounded-md bg-slate-100 text-slate-600 tabular-nums">{{ $comments->count() }}</span>
        </h3>
    </div>

    {{-- Form Tambah Komentar --}}
    <form method="POST" action="{{ route('comments.store', $classroom) }}" class="flex items-start gap-3">
        @csrf
        <input type="hidden" name="target_type" value="{{ $targetType }}">
        <input type="hidden" name="target_id" value="{{ $targetId }}">

        <x-ui.avatar :user="auth()->user()" size="sm" class="mt-0.5 hidden sm:flex" />

        <div class="flex-1 space-y-2">
            <textarea
                name="body"
                rows="2"
                required
                placeholder="{{ $placeholder }}"
                class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm focus:border-[#4F46E5] focus:ring-2 focus:ring-indigo-500/15 outline-none resize-y"
            ></textarea>
            <div class="flex justify-end">
                <button
                    type="submit"
                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-semibold bg-[#4F46E5] text-white hover:bg-indigo-700 transition"
                >
                    <i data-lucide="send" class="w-3.5 h-3.5"></i>
                    Kirim
                </button>
            </div>
        </div>
    </form>

    {{-- Daftar Komentar --}}
    <div class="divide-y divide-slate-100">
        @forelse ($comments as $comment)
            @php
                $authorIsTeacher = $teacherIds !== null
                    ? in_array($comment->user_id, $teacherIds, true)
                    : ($comment->user && $comment->user->isTeacherOf($classroom));
                $canDelete = $comment->user_id === auth()->id() || $isTeacher;
            @endphp
            <div x-data="{ replyOpen: false }" class="py-4 first:pt-2 last:pb-0 space-y-3">
                <div class="flex items-start justify-between gap-3">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <x-ui.avatar :user="$comment->user" size="sm" />
                        <div class="min-w-0">
                            <div class="flex items-center gap-2 flex-wrap">
                                <span class="text-sm font-semibold text-slate-900">{{ $comment->user?->name ?? 'Pengguna' }}</span>
                                @if ($authorIsTeacher)
                                    <span class="px-1.5 py-0.5 rounded text-[10px] font-bold uppercase tracking-wide bg-indigo-50 text-[#4F46E5] border border-indigo-200">
                                        Pengajar
                                    </span>
                                @endif
                                <span class="text-xs text-slate-400">&bull; {{ $comment->created_at->diffForHumans() }}</span>
                            </div>
                        </div>
                    </div>

                    <div class="flex items-center gap-1">
                        @if ($allowReplies)
                            <button
                                type="button"
                                @click="replyOpen = !replyOpen"
                                class="px-2 py-1 rounded-lg text-xs font-medium text-slate-500 hover:bg-slate-100 hover:text-slate-900 transition"
                            >
                                Balas
                            </button>
                        @endif
                        @if ($canDelete)
                            <form method="POST" action="{{ route('comments.destroy', [$classroom, $comment]) }}" onsubmit="return confirm('Hapus komentar ini?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="p-1.5 rounded-lg text-slate-400 hover:bg-rose-50 hover:text-rose-600 transition" title="Hapus">
                                    <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                                </button>
                            </form>
                        @endif
                    </div>
                </div>

                <p class="text-sm text-slate-700 leading-relaxed whitespace-pre-line sm:pl-11">{{ $comment->body }}</p>

                {{-- Replies --}}
                @if ($allowReplies && $comment->replies->isNotEmpty())
                    <div class="sm:ml-11 pl-3.5 border-l-2 border-slate-200 space-y-2.5 pt-1">
                        @foreach ($comment->replies as $reply)
                            @php
                                $replyAuthorIsTeacher = $teacherIds !== null
                                    ? in_array($reply->user_id, $teacherIds, true)
                                    : ($reply->user && $reply->user->isTeacherOf($classroom));
                                $canDeleteReply = $reply->user_id === auth()->id() || $isTeacher;
                            @endphp
                            <div class="rounded-xl bg-slate-50 border border-slate-200/70 p-3 space-y-1">
                                <div class="flex items-center justify-between gap-2">
                                    <div class="flex items-center gap-2">
                                        <x-ui.avatar :user="$reply->user" size="xs" />
                                        <span class="text-xs font-semibold text-slate-800">{{ $reply->user?->name ?? 'Pengguna' }}</span>
                                        @if ($replyAuthorIsTeacher)
                                            <span class="px-1.5 py-0.5 rounded text-[10px] font-bold bg-indigo-50 text-[#4F46E5]">Pengajar</span>
                                        @endif
                                        <span class="text-[11px] text-slate-400">{{ $reply->created_at->diffForHumans() }}</span>
                                    </div>
                                    @if ($canDeleteReply)
                                        <form method="POST" action="{{ route('comments.destroy', [$classroom, $reply]) }}">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="p-1 rounded text-slate-400 hover:text-rose-600" title="Hapus">
                                                <i data-lucide="trash-2" class="w-3 h-3"></i>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                                <p class="text-xs sm:text-sm text-slate-700 whitespace-pre-line">{{ $reply->body }}</p>
                            </div>
                        @endforeach
                    </div>
                @endif

                {{-- Reply Form --}}
                @if ($allowReplies)
                    <form
                        x-show="replyOpen"
                        x-cloak
                        x-transition:enter="transition ease-out duration-150"
                        x-transition:enter-start="opacity-0 -translate-y-1"
                        x-transition:enter-end="opacity-100 translate-y-0"
                        x-transition:leave="transition ease-in duration-100"
                        x-transition:leave-start="opacity-100 translate-y-0"
                        x-transition:leave-end="opacity-0 -translate-y-1"
                        method="POST"
                        action="{{ route('comments.store', $classroom) }}"
                        class="sm:ml-11 flex items-center gap-2 pt-1"
                    >
                        @csrf
                        <input type="hidden" name="target_type" value="{{ $targetType }}">
                        <input type="hidden" name="target_id" value="{{ $targetId }}">
                        <input type="hidden" name="parent_id" value="{{ $comment->id }}">
                        <input
                            type="text"
                            name="body"
                            required
                            placeholder="Tulis balasan..."
                            class="flex-1 rounded-xl border border-slate-200 px-3 py-2 text-xs sm:text-sm focus:border-[#4F46E5] outline-none"
                        >
                        <button type="submit" class="px-3 py-2 rounded-xl text-xs font-semibold bg-[#4F46E5] text-white hover:bg-indigo-700">
                            Kirim
                        </button>
                    </form>
                @endif
            </div>
        @empty
            <div class="py-8 text-center text-sm text-slate-400">
                Belum ada diskusi pada bagian ini.
            </div>
        @endforelse
    </div>
</div>
