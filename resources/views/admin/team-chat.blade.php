@extends('layouts.admin')

@section('title', __('شات المدراء'))
@section('breadcrumb', __('شات المدراء الداخلي'))

@section('content')
<div class="max-w-3xl mx-auto" x-data="adminTeamChat()" x-init="init()">
    <div class="bg-white rounded-[2rem] border border-slate-100 shadow-sm overflow-hidden flex flex-col" style="height: calc(100vh - 180px);">
        <div class="p-5 border-b border-slate-100 bg-slate-50/50 flex items-center gap-3">
            <div class="w-11 h-11 bg-navy-900 rounded-2xl flex items-center justify-center text-white text-lg">💼</div>
            <div>
                <h1 class="font-black text-slate-900">{{ __('شات المدراء') }}</h1>
                <p class="text-[10px] text-slate-400 font-bold">{{ __('مساحة تواصل داخلية بين حسابات الأدمن فقط') }}</p>
            </div>
        </div>

        <div class="flex-1 overflow-y-auto p-5 space-y-4" x-ref="scrollBox">
            <template x-if="messages.length === 0">
                <p class="text-center text-slate-300 text-xs font-bold py-10">{{ __('لا توجد رسائل بعد، ابدأ المحادثة 👋') }}</p>
            </template>
            <template x-for="msg in messages" :key="msg.id">
                <div class="flex gap-3" :class="msg.sender?.id === currentUserId ? 'flex-row-reverse' : ''">
                    <div class="w-9 h-9 rounded-xl bg-gold-100 text-gold-700 flex items-center justify-center text-xs font-black shrink-0 overflow-hidden">
                        <template x-if="msg.sender?.avatar"><img :src="msg.sender.avatar" class="w-full h-full object-cover"></template>
                        <template x-if="!msg.sender?.avatar" x-text="(msg.sender?.name || '؟').charAt(0)"></template>
                    </div>
                    <div class="max-w-[75%]" :class="msg.sender?.id === currentUserId ? 'items-end text-left' : ''">
                        <p class="text-[10px] font-black text-slate-400 mb-1" x-text="msg.sender?.name || 'أدمن'"></p>
                        <div class="rounded-2xl px-4 py-2.5 text-sm font-bold" :class="msg.sender?.id === currentUserId ? 'bg-navy-900 text-white' : 'bg-slate-100 text-slate-700'">
                            <p data-no-translate x-show="msg.message_text" x-text="msg.message_text" class="whitespace-pre-wrap"></p>
                            <a x-show="msg.file_url" :href="msg.file_url" target="_blank" class="underline text-xs" :class="msg.sender?.id === currentUserId ? 'text-white' : 'text-gold-600'">{{ __('📎 مرفق') }}</a>
                        </div>
                    </div>
                </div>
            </template>
        </div>

        <form @submit.prevent="send()" class="p-4 border-t border-slate-100 flex items-center gap-3">
            <input type="file" x-ref="fileInput" class="hidden" @change="fileSelected = $event.target.files[0]">
            <button type="button" @click="$refs.fileInput.click()" class="p-2.5 text-slate-400 hover:text-gold-600 transition shrink-0" title="{{ __('إرفاق ملف') }}">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13"/></svg>
            </button>
            <input type="text" x-model="input" placeholder="{{ __('اكتب رسالة...') }}" class="flex-1 bg-slate-50 border-0 rounded-2xl px-4 py-3 text-sm font-bold focus:ring-2 focus:ring-gold-500 outline-none">
            <button type="submit" class="bg-gold-600 hover:bg-gold-700 text-white px-5 py-3 rounded-2xl font-black text-sm transition shrink-0">{{ __('إرسال') }}</button>
        </form>
        <p x-show="fileSelected" class="px-4 pb-3 text-[10px] text-slate-400 font-bold" x-text="fileSelected ? '📎 ' + fileSelected.name : ''"></p>
    </div>
</div>

<script>
function adminTeamChat() {
    return {
        messages: [],
        input: '',
        fileSelected: null,
        currentUserId: {{ auth()->id() }},

        async init() {
            await this.loadMessages();
            this.subscribeToEcho();
            this.pollInterval = setInterval(() => this.loadMessages(true), 8000);
        },

        async loadMessages(silent = false) {
            try {
                const res = await fetch('{{ route('admin.team-chat.messages') }}');
                const data = await res.json();
                if (silent) {
                    const existingIds = new Set(this.messages.map(m => m.id));
                    const fresh = (data.messages || []).filter(m => !existingIds.has(m.id));
                    if (fresh.length) {
                        this.messages.push(...fresh);
                        this.scrollToBottom();
                    }
                } else {
                    this.messages = data.messages || [];
                    this.scrollToBottom();
                }
            } catch (e) { console.error('Load admin chat messages error', e); }
        },

        subscribeToEcho() {
            if (!window.Echo || typeof window.Echo.private !== 'function') return;
            window.Echo.private('admin.team-chat')
                .listen('AdminChatMessageSent', (e) => {
                    if (this.messages.some(m => m.id === e.message.id)) return;
                    this.messages.push(e.message);
                    this.scrollToBottom();
                });
        },

        async send() {
            if (!this.input.trim() && !this.fileSelected) return;
            const formData = new FormData();
            if (this.input.trim()) formData.append('message', this.input.trim());
            if (this.fileSelected) formData.append('file', this.fileSelected);

            const token = document.querySelector('meta[name="csrf-token"]').content;
            try {
                const res = await fetch('{{ route('admin.team-chat.send') }}', {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': token, 'Accept': 'application/json' },
                    body: formData,
                });
                const data = await res.json();
                if (data.success) {
                    this.messages.push(data.message);
                    this.input = '';
                    this.fileSelected = null;
                    this.$refs.fileInput.value = '';
                    this.scrollToBottom();
                }
            } catch (e) { console.error('Send admin chat message error', e); }
        },

        scrollToBottom() {
            this.$nextTick(() => {
                if (this.$refs.scrollBox) this.$refs.scrollBox.scrollTop = this.$refs.scrollBox.scrollHeight;
            });
        },
    };
}
</script>
@endsection
