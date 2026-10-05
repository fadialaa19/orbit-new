@extends('layouts.staff')

@section('title', $otherMember->name)
@section('breadcrumb', 'محادثة مع ' . $otherMember->name)

@section('content')
<div class="max-w-3xl mx-auto" x-data="staffDirectMessages()" x-init="init()">
    <a href="{{ route('staff.messages.index') }}" class="flex items-center gap-2 text-slate-500 hover:text-gold-600 font-bold transition text-sm w-fit mb-4">
        <span>{{ __('العودة للرسائل') }}</span>
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
    </a>

    <div class="bg-white rounded-[2rem] border border-slate-100 shadow-sm overflow-hidden flex flex-col" style="height: calc(100vh - 220px);">
        <div class="p-5 border-b border-slate-100 bg-slate-50/50 flex items-center gap-3">
            <div class="relative shrink-0">
                <div class="w-11 h-11 rounded-2xl bg-gold-100 text-gold-700 flex items-center justify-center text-sm font-black overflow-hidden">
                    @if($otherMember->avatar)
                        <img src="{{ $otherMember->avatar }}" class="w-full h-full object-cover">
                    @else
                        {{ mb_substr($otherMember->name, 0, 1) }}
                    @endif
                </div>
                @if($otherMember->is_online)
                    <span class="absolute -bottom-0.5 -left-0.5 w-3 h-3 bg-emerald-500 border-2 border-white rounded-full"></span>
                @endif
            </div>
            <div class="flex-1 min-w-0">
                <h1 class="font-black text-slate-900">{{ $otherMember->name }}</h1>
                <p class="text-[10px] text-slate-400 font-bold">{{ $otherMember->custom_status ?: ($otherMember->is_online ? 'متصل الآن' : 'غير متصل') }}</p>
            </div>
            <div class="flex items-center gap-2 shrink-0">
                <button type="button" @click="startOrJoinCall()"
                        x-show="!callActive"
                        class="flex items-center gap-2 bg-emerald-500 hover:bg-emerald-600 text-white px-4 py-2.5 rounded-2xl font-black text-xs transition" title="{{ __('بدء مكالمة عبر Google Meet') }}">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
                    <span class="hidden sm:inline">{{ __('بدء مكالمة') }}</span>
                </button>
                <button type="button" @click="startOrJoinCall()" x-show="callActive" x-cloak
                        class="flex items-center gap-2 bg-sky-500 hover:bg-sky-600 text-white px-4 py-2.5 rounded-2xl font-black text-xs transition animate-pulse"
                        :title="'مكالمة جارية بدأها ' + callStartedBy">
                    <span class="w-2 h-2 bg-white rounded-full shrink-0"></span>
                    <span class="hidden sm:inline">{{ __('انضم للمكالمة') }}</span>
                </button>
                <button type="button" @click="endCall()" x-show="callActive" x-cloak title="{{ __('إنهاء المكالمة') }}"
                        class="p-2.5 text-slate-300 hover:text-rose-500 transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
        </div>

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
                <p class="text-center text-slate-300 text-xs font-bold py-10">{{ __('ابدأ المحادثة 👋') }}</p>
            </template>
            <template x-for="msg in messages" :key="msg.id">
                <div class="flex gap-3 group/msg" :class="msg.sender_id === currentUserId ? 'flex-row-reverse' : ''">
                    <div class="max-w-[75%]">
                        <div class="flex items-center gap-1.5" :class="msg.sender_id === currentUserId ? 'flex-row-reverse' : ''">
                            <div class="rounded-2xl px-4 py-2.5 text-sm font-bold relative"
                                 :class="[msg.sender_id === currentUserId ? 'bg-navy-900 text-white' : 'bg-slate-100 text-slate-700', msg.is_urgent ? 'ring-2 ring-rose-400' : '']">
                                <span x-show="msg.is_urgent" class="block text-[10px] font-black text-rose-400 mb-1">{{ __('🚨 مستعجلة') }}</span>
                                <p data-no-translate x-show="msg.message_text" x-text="msg.message_text" class="whitespace-pre-wrap"></p>
                                <a x-show="msg.file_url" :href="msg.file_url" target="_blank" class="underline text-xs" :class="msg.sender_id === currentUserId ? 'text-white' : 'text-gold-600'">{{ __('📎 مرفق') }}</a>
                            </div>
                            <button type="button" x-show="msg.sender_id === currentUserId" @click="deleteMessage(msg.id)"
                                    class="opacity-0 group-hover/msg:opacity-100 p-1.5 text-slate-300 hover:text-rose-500 transition shrink-0" title="{{ __('حذف الرسالة') }}">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                            </button>
                        </div>
                        <p class="text-[9px] text-slate-300 font-bold mt-1" :class="msg.sender_id === currentUserId ? 'text-left' : ''" x-text="msg.sender_id === currentUserId ? (msg.read_at ? '✓✓ تمت القراءة' : '✓ تم الإرسال') : ''"></p>
                    </div>
                </div>
            </template>
        </div>

        <form @submit.prevent="send()" class="p-4 border-t border-slate-100 space-y-2">
            <div class="flex items-center gap-3">
                <input type="file" x-ref="fileInput" class="hidden" @change="fileSelected = $event.target.files[0]">
                <button type="button" @click="$refs.fileInput.click()" class="p-2.5 text-slate-400 hover:text-gold-600 transition shrink-0" title="{{ __('إرفاق ملف') }}">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13"/></svg>
                </button>
                <input type="text" x-model="input" placeholder="{{ __('اكتب رسالة...') }}" class="flex-1 bg-slate-50 border-0 rounded-2xl px-4 py-3 text-sm font-bold focus:ring-2 focus:ring-gold-500 outline-none">
                <button type="submit" class="bg-gold-600 hover:bg-gold-700 text-white px-5 py-3 rounded-2xl font-black text-sm transition shrink-0">{{ __('إرسال') }}</button>
            </div>
            <label class="flex items-center gap-2 cursor-pointer w-fit">
                <input type="checkbox" x-model="isUrgent" class="w-4 h-4 rounded text-rose-500">
                <span class="text-[11px] font-black text-rose-500">{{ __('🚨 إرسال كرسالة مستعجلة (بتنبيه صوتي للمستلم)') }}</span>
            </label>
        </form>
    </div>
</div>

<script>
function staffDirectMessages() {
    return {
        messages: [],
        input: '',
        fileSelected: null,
        isUrgent: false,
        currentUserId: {{ auth()->guard('staff')->id() }},
        otherMemberId: {{ $otherMember->id }},
        callActive: false,
        callUrl: null,
        callStartedBy: null,
        callScope: 'dm:' + [{{ auth()->guard('staff')->id() }}, {{ $otherMember->id }}].sort((a, b) => a - b).join('-'),
        pendingShare: false,
        pendingUrl: '',

        async init() {
            await this.loadMessages();
            await this.loadCallStatus();
            this.subscribeToEcho();
            this.pollInterval = setInterval(() => this.loadMessages(true), 6000);
            this.callPollInterval = setInterval(() => this.loadCallStatus(), 6000);
        },

        async loadCallStatus() {
            try {
                const res = await fetch(`/staff/messages/${this.otherMemberId}/call`);
                const data = await res.json();
                this.callActive = !!data.active;
                this.callUrl = data.meet_url || null;
                this.callStartedBy = data.started_by || null;
            } catch (e) { console.error('Load call status error', e); }
        },

        // مافي طريقة نولّد رابط Google Meet صالح من عندنا - لازم أول شخص
        // يبدأ مكالمة يفتح meet.google.com/new بنفسه وينسخ الرابط الحقيقي.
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
                const res = await fetch(`/staff/messages/${this.otherMemberId}/call/start`, {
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
                await fetch(`/staff/messages/${this.otherMemberId}/call/end`, {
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
                const res = await fetch(`/staff/messages/${this.otherMemberId}/fetch`);
                const data = await res.json();
                if (silent) {
                    const existingIds = new Set(this.messages.map(m => m.id));
                    const fresh = (data.messages || []).filter(m => !existingIds.has(m.id));
                    if (fresh.length) { this.messages.push(...fresh); this.scrollToBottom(); }
                } else {
                    this.messages = data.messages || [];
                    this.scrollToBottom();
                }
            } catch (e) { console.error('Load DM messages error', e); }
        },

        subscribeToEcho() {
            if (!window.Echo || typeof window.Echo.private !== 'function') return;
            window.Echo.private('staff.member.' + this.currentUserId)
                .listen('StaffCallStarted', (e) => {
                    if (e.scope !== this.callScope) return;
                    this.callActive = true;
                    this.callUrl = e.meet_url;
                    this.callStartedBy = e.started_by;
                })
                .listen('StaffCallEnded', (e) => {
                    if (e.scope !== this.callScope) return;
                    this.callActive = false;
                    this.callUrl = null;
                    this.callStartedBy = null;
                })
                .listen('StaffDirectMessageSent', (e) => {
                    if (e.message.sender_id !== this.otherMemberId) return;
                    if (this.messages.some(m => m.id === e.message.id)) return;
                    this.messages.push(e.message);
                    this.scrollToBottom();
                    if (e.message.is_urgent) {
                        this.playUrgentBeep();
                    }
                })
                .listen('StaffDirectMessageDeleted', (e) => {
                    this.messages = this.messages.filter(m => m.id !== e.id);
                });
        },

        async deleteMessage(id) {
            if (!confirm('حذف هذه الرسالة نهائياً؟')) return;
            const token = document.querySelector('meta[name="csrf-token"]').content;
            try {
                const res = await fetch(`/staff/messages/message/${id}`, {
                    method: 'DELETE',
                    headers: { 'X-CSRF-TOKEN': token, 'Accept': 'application/json' },
                });
                const data = await res.json();
                if (data.success) {
                    this.messages = this.messages.filter(m => m.id !== id);
                }
            } catch (e) { console.error('Delete DM error', e); }
        },

        async send() {
            if (!this.input.trim() && !this.fileSelected) return;
            const formData = new FormData();
            if (this.input.trim()) formData.append('message', this.input.trim());
            if (this.fileSelected) formData.append('file', this.fileSelected);
            if (this.isUrgent) formData.append('is_urgent', '1');

            const token = document.querySelector('meta[name="csrf-token"]').content;
            try {
                const res = await fetch(`/staff/messages/${this.otherMemberId}/send`, {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': token, 'Accept': 'application/json' },
                    body: formData,
                });
                const data = await res.json();
                if (data.success) {
                    this.messages.push(data.message);
                    this.input = '';
                    this.fileSelected = null;
                    this.isUrgent = false;
                    this.$refs.fileInput.value = '';
                    this.scrollToBottom();
                }
            } catch (e) { console.error('Send DM error', e); }
        },

        scrollToBottom() {
            this.$nextTick(() => {
                if (this.$refs.scrollBox) this.$refs.scrollBox.scrollTop = this.$refs.scrollBox.scrollHeight;
            });
        },

        playUrgentBeep() {
            try {
                const ctx = new (window.AudioContext || window.webkitAudioContext)();
                [0, 0.18].forEach((delay) => {
                    const osc = ctx.createOscillator();
                    const gain = ctx.createGain();
                    osc.type = 'sine';
                    osc.frequency.value = 880;
                    gain.gain.setValueAtTime(0.15, ctx.currentTime + delay);
                    gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + delay + 0.15);
                    osc.connect(gain);
                    gain.connect(ctx.destination);
                    osc.start(ctx.currentTime + delay);
                    osc.stop(ctx.currentTime + delay + 0.15);
                });
            } catch (e) { console.error('Urgent beep error', e); }
        },
    };
}
</script>
@endsection
