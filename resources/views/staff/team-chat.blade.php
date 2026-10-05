@extends('layouts.staff')

@section('title', __('شات الفريق'))
@section('breadcrumb', __('شات الفريق'))

@section('content')
<div class="max-w-3xl mx-auto" x-data="staffTeamChat()" x-init="init()">
    @if(session('success'))
        <div class="bg-emerald-50 border border-emerald-100 text-emerald-700 text-sm font-bold px-5 py-3 rounded-2xl mb-4">{{ __(session('success')) }}</div>
    @endif
    <div class="bg-white rounded-[2rem] border border-slate-100 shadow-sm overflow-hidden flex flex-col" style="height: calc(100vh - 180px);">
        <div class="p-5 border-b border-slate-100 bg-slate-50/50 flex items-center gap-3">
            <div class="w-11 h-11 bg-gold-600 rounded-2xl flex items-center justify-center text-white text-lg">👥</div>
            <div class="flex-1 min-w-0">
                <h1 class="font-black text-slate-900">{{ __('شات الفريق') }}</h1>
                <p class="text-[10px] text-slate-400 font-bold">{{ __('اكتب @ متبوعاً باسم زميلك لتنبيهه مباشرة') }}</p>
            </div>
            <div class="flex items-center gap-2 shrink-0">
                <button type="button" @click="startOrJoinCall()"
                        x-show="!callActive"
                        class="flex items-center gap-2 bg-emerald-500 hover:bg-emerald-600 text-white px-4 py-2.5 rounded-2xl font-black text-xs transition" title="{{ __('بدء مكالمة جماعية عبر Google Meet') }}">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
                    <span class="hidden sm:inline">{{ __('بدء مكالمة') }}</span>
                </button>
                <button type="button" @click="startOrJoinCall()" x-show="callActive" x-cloak
                        class="flex items-center gap-2 bg-sky-500 hover:bg-sky-600 text-white px-4 py-2.5 rounded-2xl font-black text-xs transition animate-pulse"
                        :title="'مكالمة جارية بدأها ' + callStartedBy">
                    <span class="w-2 h-2 bg-white rounded-full shrink-0"></span>
                    <span class="hidden sm:inline">{{ __('انضم للمكالمة') }}</span>
                </button>
                <button type="button" @click="endCall()" x-show="callActive" x-cloak title="{{ __('إنهاء المكالمة للجميع') }}"
                        class="p-2.5 text-slate-300 hover:text-rose-500 transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
        </div>

        @if(auth()->guard('staff')->user()->isManager())
        <form action="{{ route('staff.team-chat.purge-files') }}" method="POST" class="px-4 py-2 border-b border-slate-50 flex items-center justify-end"
              onsubmit="return confirm('تحذير: هذا الإجراء سيحذف نهائياً كل الملفات المرسلة سابقاً بشات الفريق وكل الرسائل الخاصة، بدون إمكانية التراجع. متأكد؟');">
            @csrf
            <button type="submit" class="text-[10px] font-black text-rose-400 hover:text-rose-600 transition flex items-center gap-1.5">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                <span>{{ __('تفريغ كل الملفات المرسلة (شات الفريق + الرسائل الخاصة)') }}</span>
            </button>
        </form>
        @endif

        <div x-show="pendingShare" x-cloak class="p-4 bg-sky-50 border-b border-sky-100 flex flex-col sm:flex-row items-stretch sm:items-center gap-2">
            <p class="text-[11px] font-bold text-sky-700 shrink-0">{{ __('📋 الصق رابط الاجتماع اللي فتحناه بتاب جديد:') }}</p>
            <input type="text" x-model="pendingUrl" placeholder="https://meet.google.com/xxx-xxxx-xxx" dir="ltr"
                   class="flex-1 bg-white border-2 border-sky-100 rounded-xl px-3 py-2 text-xs font-bold focus:border-sky-400 outline-none transition">
            <div class="flex gap-2 shrink-0">
                <button type="button" @click="shareCallLink()" class="bg-sky-600 hover:bg-sky-700 text-white px-4 py-2 rounded-xl font-black text-xs transition">{{ __('مشاركة') }}</button>
                <button type="button" @click="pendingShare = false; pendingUrl = ''" class="px-3 py-2 text-slate-400 hover:text-slate-600 font-bold text-xs transition">{{ __('إلغاء') }}</button>
            </div>
        </div>

        <div class="flex-1 overflow-y-auto p-5 space-y-4" x-ref="scrollBox">
            <template x-if="messages.length === 0">
                <p class="text-center text-slate-300 text-xs font-bold py-10">{{ __('لا توجد رسائل بعد، ابدأ المحادثة 👋') }}</p>
            </template>
            <template x-for="msg in messages" :key="msg.id">
                <div class="flex gap-3 group/msg" :class="msg.sender?.id === currentUserId ? 'flex-row-reverse' : ''">
                    <div class="w-9 h-9 rounded-xl bg-gold-100 text-gold-700 flex items-center justify-center text-xs font-black shrink-0 overflow-hidden">
                        <template x-if="msg.sender?.avatar"><img :src="msg.sender.avatar" class="w-full h-full object-cover"></template>
                        <template x-if="!msg.sender?.avatar" x-text="(msg.sender?.name || '؟').charAt(0)"></template>
                    </div>
                    <div class="max-w-[75%]" :class="msg.sender?.id === currentUserId ? 'items-end text-left' : ''">
                        <p class="text-[10px] font-black text-slate-400 mb-1" x-text="msg.sender?.name || 'موظف'"></p>
                        <div class="flex items-center gap-1.5" :class="msg.sender?.id === currentUserId ? 'flex-row-reverse' : ''">
                            <div class="rounded-2xl px-4 py-2.5 text-sm font-bold" :class="msg.sender?.id === currentUserId ? 'bg-navy-900 text-white' : 'bg-slate-100 text-slate-700'">
                                <p data-no-translate x-show="msg.message_text" x-text="msg.message_text" class="whitespace-pre-wrap"></p>
                                <a x-show="msg.file_url" :href="msg.file_url" target="_blank" class="underline text-xs" :class="msg.sender?.id === currentUserId ? 'text-white' : 'text-gold-600'">{{ __('📎 مرفق') }}</a>
                            </div>
                            <button type="button" x-show="msg.sender?.id === currentUserId || isManager" @click="deleteMessage(msg.id)"
                                    class="opacity-0 group-hover/msg:opacity-100 p-1.5 text-slate-300 hover:text-rose-500 transition shrink-0" title="{{ __('حذف الرسالة') }}">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                            </button>
                        </div>
                    </div>
                </div>
            </template>
        </div>

        <form @submit.prevent="send()" class="p-4 border-t border-slate-100 flex items-center gap-3 relative">
            <div x-show="showMentions" x-cloak class="absolute bottom-full right-4 mb-2 w-72 max-h-56 overflow-y-auto bg-white rounded-2xl shadow-xl border border-slate-100 py-2 z-20">
                <template x-if="mentionResults.length === 0">
                    <p class="px-4 py-2 text-[11px] font-bold text-slate-300">{{ __('لا يوجد تطابق') }}</p>
                </template>
                <template x-for="m in mentionResults" :key="m.id">
                    <button type="button" @click="pickMention(m)" class="w-full flex items-center gap-3 text-right px-4 py-2 text-xs font-bold text-slate-700 hover:bg-gold-50 hover:text-gold-700 transition">
                        <img :src="m.avatar || 'https://ui-avatars.com/api/?name=' + encodeURIComponent(m.name) + '&background=DB8A47&color=fff'" class="w-7 h-7 rounded-lg object-cover shrink-0">
                        <span x-text="m.name" class="whitespace-normal break-words"></span>
                    </button>
                </template>
            </div>
            <input type="file" x-ref="fileInput" class="hidden" @change="fileSelected = $event.target.files[0]">
            <button type="button" @click="$refs.fileInput.click()" class="p-2.5 text-slate-400 hover:text-gold-600 transition shrink-0" title="{{ __('إرفاق ملف') }}">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13"/></svg>
            </button>
            <input type="text" x-ref="messageInput" x-model="input" @input="onInputChange()" @keydown.escape="showMentions = false" placeholder="{{ __('اكتب رسالة... (@اسم للتنبيه)') }}" class="flex-1 bg-slate-50 border-0 rounded-2xl px-4 py-3 text-sm font-bold focus:ring-2 focus:ring-gold-500 outline-none">
            <button type="submit" class="bg-gold-600 hover:bg-gold-700 text-white px-5 py-3 rounded-2xl font-black text-sm transition shrink-0">{{ __('إرسال') }}</button>
        </form>
        <p x-show="fileSelected" class="px-4 pb-3 text-[10px] text-slate-400 font-bold" x-text="fileSelected ? '📎 ' + fileSelected.name : ''"></p>
    </div>
</div>

<script>
function staffTeamChat() {
    return {
        messages: [],
        input: '',
        fileSelected: null,
        currentUserId: {{ auth()->guard('staff')->id() }},
        isManager: {{ auth()->guard('staff')->user()->isManager() ? 'true' : 'false' }},
        members: @json($members),
        showMentions: false,
        mentionResults: [],
        callActive: false,
        callUrl: null,
        callStartedBy: null,
        pendingShare: false,
        pendingUrl: '',

        async init() {
            await this.loadMessages();
            await this.loadCallStatus();
            this.subscribeToEcho();
            this.pollInterval = setInterval(() => this.loadMessages(true), 8000);
            this.callPollInterval = setInterval(() => this.loadCallStatus(), 8000);
        },

        async loadCallStatus() {
            try {
                const res = await fetch('{{ route('staff.team-chat.call.status') }}');
                const data = await res.json();
                this.callActive = !!data.active;
                this.callUrl = data.meet_url || null;
                this.callStartedBy = data.started_by || null;
            } catch (e) { console.error('Load call status error', e); }
        },

        // مافي طريقة نولّد رابط Google Meet صالح من عندنا - أي كود نخترعه
        // بيرفضه Google. فأول شخص يبدأ مكالمة لازم يفتح meet.google.com/new
        // بنفسه وينسخ الرابط الحقيقي يلي طلع له، وهو يلي منشاركه مع الباقي.
        startOrJoinCall() {
            if (this.callActive) {
                window.open(this.callUrl, '_blank', 'noopener');
                return;
            }
            window.open('https://meet.google.com/new', '_blank', 'noopener');
            this.pendingShare = true;
        },

        async shareCallLink() {
            const url = this.pendingUrl.trim();
            if (!url.startsWith('https://meet.google.com/')) {
                alert('الرجاء لصق رابط Google Meet صحيح (يبدأ بـ https://meet.google.com/)');
                return;
            }
            const token = document.querySelector('meta[name="csrf-token"]').content;
            try {
                const res = await fetch('{{ route('staff.team-chat.call.start') }}', {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': token, 'Accept': 'application/json', 'Content-Type': 'application/json' },
                    body: JSON.stringify({ meet_url: url }),
                });
                const data = await res.json();
                if (data.active) {
                    this.callActive = true;
                    this.callUrl = data.meet_url;
                    this.callStartedBy = data.started_by;
                    this.pendingShare = false;
                    this.pendingUrl = '';
                }
            } catch (e) { console.error('Share call link error', e); }
        },

        async endCall() {
            const token = document.querySelector('meta[name="csrf-token"]').content;
            try {
                await fetch('{{ route('staff.team-chat.call.end') }}', {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': token, 'Accept': 'application/json' },
                });
            } catch (e) { console.error('End call error', e); }
            this.callActive = false;
            this.callUrl = null;
            this.callStartedBy = null;
        },

        async loadMessages(silent = false) {
            try {
                const res = await fetch('{{ route('staff.team-chat.messages') }}');
                const data = await res.json();
                if (silent) {
                    const existingIds = new Set(this.messages.map(m => m.id));
                    const fresh = (data.messages || []).filter(m => !existingIds.has(m.id));
                    if (fresh.length) { this.messages.push(...fresh); this.scrollToBottom(); }
                } else {
                    this.messages = data.messages || [];
                    this.scrollToBottom();
                }
            } catch (e) { console.error('Load team chat messages error', e); }
        },

        subscribeToEcho() {
            if (!window.Echo || typeof window.Echo.private !== 'function') return;
            window.Echo.private('staff.team-chat')
                .listen('StaffTeamMessageSent', (e) => {
                    if (this.messages.some(m => m.id === e.message.id)) return;
                    this.messages.push(e.message);
                    this.scrollToBottom();
                })
                .listen('StaffTeamMessageDeleted', (e) => {
                    this.messages = this.messages.filter(m => m.id !== e.id);
                })
                .listen('StaffCallStarted', (e) => {
                    this.callActive = true;
                    this.callUrl = e.meet_url;
                    this.callStartedBy = e.started_by;
                })
                .listen('StaffCallEnded', () => {
                    this.callActive = false;
                    this.callUrl = null;
                    this.callStartedBy = null;
                });
        },

        onInputChange() {
            const match = this.input.match(/@([\p{L}\p{N}_]*)$/u);
            if (!match) {
                this.showMentions = false;
                return;
            }
            const query = match[1].toLowerCase();
            this.mentionResults = this.members.filter(m => m.name.toLowerCase().includes(query)).slice(0, 6);
            this.showMentions = true;
        },

        pickMention(member) {
            const fullName = member.name.trim();
            this.input = this.input.replace(/@([\p{L}\p{N}_]*)$/u, '@' + fullName + ' ');
            this.showMentions = false;
            this.$nextTick(() => this.$refs.messageInput.focus());
        },

        async send() {
            if (!this.input.trim() && !this.fileSelected) return;
            const formData = new FormData();
            if (this.input.trim()) formData.append('message', this.input.trim());
            if (this.fileSelected) formData.append('file', this.fileSelected);

            const token = document.querySelector('meta[name="csrf-token"]').content;
            try {
                const res = await fetch('{{ route('staff.team-chat.send') }}', {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': token, 'Accept': 'application/json' },
                    body: formData,
                });
                const data = await res.json();
                if (data.success) {
                    this.messages.push(data.message);
                    this.input = '';
                    this.fileSelected = null;
                    this.showMentions = false;
                    this.$refs.fileInput.value = '';
                    this.scrollToBottom();
                }
            } catch (e) { console.error('Send team chat message error', e); }
        },

        async deleteMessage(id) {
            if (!confirm('حذف هذه الرسالة نهائياً؟')) return;
            const token = document.querySelector('meta[name="csrf-token"]').content;
            try {
                const res = await fetch(`/staff/team-chat/${id}`, {
                    method: 'DELETE',
                    headers: { 'X-CSRF-TOKEN': token, 'Accept': 'application/json' },
                });
                const data = await res.json();
                if (data.success) {
                    this.messages = this.messages.filter(m => m.id !== id);
                }
            } catch (e) { console.error('Delete team chat message error', e); }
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
