@extends('layouts.admin')

@section('title', 'تذكرة #' . $ticket->id)
@section('breadcrumb', $ticket->subject)

@section('content')
@php
    $isDocumentTicket = str_starts_with($ticket->subject ?? '', '📄 طلب استخراج مستند:');
    $listRouteName = $isDocumentTicket ? 'admin.document-requests.index' : 'admin.tickets.index';
@endphp
<div class="max-w-3xl mx-auto space-y-6" x-data="ticketChatPage({{ $ticket->id }})" x-init="init()">

    <div class="flex items-center justify-between">
        <a href="javascript:window.close()" onclick="if (window.history.length <= 1) { window.location.href='{{ route($listRouteName) }}'; }" class="flex items-center gap-2 text-slate-500 hover:text-gold-600 font-bold transition text-sm">
            <span>{{ __('إغلاق التاب') }}</span>
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
        </a>
    </div>

    <div class="bg-white rounded-[2.5rem] border border-slate-100 shadow-sm overflow-hidden flex flex-col" style="height: 80vh;">
        {{-- Header --}}
        <div class="p-6 border-b border-slate-50 flex items-center justify-between bg-slate-50/50 shrink-0">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 bg-gold-600 rounded-2xl flex items-center justify-center text-white shadow-lg font-black">#{{ $ticket->id }}</div>
                <div>
                    <h3 class="text-sm font-black text-slate-900" x-text="ticket.subject"></h3>
                    <span class="text-[10px] font-black uppercase px-2 py-0.5 rounded" :class="statusClass(ticket.status)" x-text="ticket.status"></span>
                </div>
            </div>
            <div class="flex items-center gap-2">
                <button x-show="ticket.status !== 'resolved'" @click="updateStatus('resolve')" class="px-3 py-1.5 bg-emerald-600 text-white rounded-lg text-[10px] font-black hover:bg-emerald-700 shadow-sm transition-all">{{ __('حلّ') }}</button>
                <button x-show="ticket.status !== 'closed'" @click="updateStatus('close')" class="px-3 py-1.5 bg-slate-500 text-white rounded-lg text-[10px] font-black hover:bg-slate-600 shadow-sm transition-all">{{ __('إغلاق') }}</button>
                <button @click="renameTicket()" title="{{ __('إعادة تسمية') }}" class="p-1.5 rounded-lg text-slate-400 hover:text-gold-600 hover:bg-gold-50 transition-all">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                </button>
                <button @click="deleteTicket()" title="{{ __('حذف التذكرة') }}" class="p-1.5 rounded-lg text-slate-400 hover:text-red-600 hover:bg-red-50 transition-all">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                </button>
            </div>
        </div>

        {{-- Messages --}}
        <div id="admin-chat-messages" class="flex-1 overflow-y-auto p-6 space-y-4 bg-slate-50/30">
            <template x-for="msg in messages" :key="msg.id">
                <div class="group/msg flex gap-3 items-start" :class="msg.sender_type === 'admin' ? 'flex-row-reverse' : ''">
                    <div class="w-8 h-8 rounded-xl flex items-center justify-center text-white text-[10px] font-black shrink-0"
                         :class="msg.sender_type === 'admin' ? 'bg-emerald-600' : (msg.sender_type === 'ai' ? 'bg-gold-500' : 'bg-slate-700')"
                         x-text="msg.sender_type === 'admin' ? 'A' : (msg.sender_type === 'ai' ? 'AI' : 'ط')"></div>
                    <div class="p-3 rounded-2xl text-xs font-bold leading-relaxed max-w-[80%]"
                         :class="msg.sender_type === 'admin' ? 'bg-emerald-600 text-white rounded-tr-sm' : 'bg-white text-slate-700 rounded-tl-sm shadow-sm border border-slate-100'">
                        <p data-no-translate x-text="msg.message_text" class="whitespace-pre-line"></p>
                        <p class="text-[8px] opacity-60 mt-1" x-text="msg.created_at"></p>
                    </div>
                    <button @click="deleteMessage(msg)" title="{{ __('حذف الرسالة') }}"
                            class="opacity-0 group-hover/msg:opacity-100 p-1 rounded-lg text-slate-300 hover:text-red-600 hover:bg-red-50 transition-all shrink-0 self-center">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                    </button>
                </div>
            </template>
        </div>

        {{-- Input --}}
        <div class="p-6 bg-white border-t border-slate-50 shrink-0">
            <form @submit.prevent="sendReply()" class="flex gap-3">
                <input type="text" x-model="replyText" placeholder="{{ __('اكتب ردك...') }}" class="flex-1 bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-sm font-bold outline-none focus:border-gold-500 transition-all" :disabled="loading">
                <button type="submit" class="bg-gold-600 text-white px-6 py-2.5 rounded-xl text-xs font-black hover:bg-gold-700 disabled:opacity-50" :disabled="loading || !replyText.trim()">{{ __('إرسال') }}</button>
            </form>
        </div>
    </div>
</div>

<script>
function ticketChatPage(ticketId) {
    return {
        ticket: { id: ticketId, subject: @js($ticket->subject), status: @js($ticket->status) },
        messages: [],
        replyText: '',
        loading: false,

        init() {
            this.loadTicket();

            if (window.Echo) {
                Echo.private('admin.support')
                    .listen('ChatMessageSent', (e) => {
                        if (this.ticket.id == e.message.messageable_id) {
                            this.messages.push({
                                id: e.message.id,
                                sender_type: e.message.sender_type,
                                message_text: e.message.message_text,
                                file_path: e.message.file_path,
                                created_at: e.message.created_at
                            });
                            this.scrollToBottom();
                        }
                    });
            }

            this.pollInterval = setInterval(() => this.pollMessages(), 3000);
        },

        loadTicket() {
            fetch(`/admin/tickets/${this.ticket.id}`, { headers: { 'Accept': 'application/json' } })
                .then(res => res.json())
                .then(data => {
                    this.ticket = data;
                    this.messages = data.messages || [];
                    this.scrollToBottom();
                }).catch(err => console.error("Error loading ticket:", err));
        },

        pollMessages() {
            fetch(`/admin/tickets/${this.ticket.id}`, { headers: { 'Accept': 'application/json' } })
                .then(res => res.json())
                .then(data => {
                    if (!data || data.error) return;
                    const existingIds = new Set(this.messages.map(m => m.id));
                    const newMessages = (data.messages || []).filter(m => !existingIds.has(m.id));
                    if (newMessages.length) {
                        this.messages.push(...newMessages);
                        this.scrollToBottom();
                    }
                    this.ticket.status = data.status;
                }).catch(err => console.error("Poll messages error", err));
        },

        statusClass(status) {
            const classes = { 'pending': 'bg-amber-50 text-amber-600', 'resolved': 'bg-emerald-50 text-emerald-600', 'closed': 'bg-slate-100 text-slate-500' };
            return classes[status] || 'bg-slate-50 text-slate-400';
        },

        async sendReply() {
            if (!this.replyText.trim() || this.loading) return;
            this.loading = true;

            try {
                const token = document.querySelector('meta[name="csrf-token"]').content;
                const res = await fetch(`/admin/tickets/${this.ticket.id}/reply`, {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': token, 'Content-Type': 'application/json', 'Accept': 'application/json' },
                    body: JSON.stringify({ message: this.replyText })
                });

                const data = await res.json();
                if (res.ok && data.success) {
                    this.messages.push(data.message);
                    this.replyText = '';
                    this.scrollToBottom();
                } else {
                    alert(data.error || 'فشل إرسال الرد');
                }
            } catch (e) {
                console.error("Reply Error:", e);
            } finally {
                this.loading = false;
            }
        },

        scrollToBottom() {
            this.$nextTick(() => {
                const container = document.getElementById('admin-chat-messages');
                if (container) container.scrollTop = container.scrollHeight;
            });
        },

        async updateStatus(action) {
            try {
                const token = document.querySelector('meta[name="csrf-token"]').content;
                const res = await fetch(`/admin/tickets/${this.ticket.id}/${action}`, {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': token, 'Content-Type': 'application/json', 'Accept': 'application/json' },
                });
                const data = await res.json();
                if (res.ok && data.success) {
                    this.ticket.status = action === 'resolve' ? 'resolved' : 'closed';
                } else {
                    alert(data.message || 'فشل تحديث حالة التذكرة');
                }
            } catch (e) {
                console.error("Update status error:", e);
            }
        },

        async renameTicket() {
            const newSubject = window.prompt('العنوان الجديد للتذكرة:', this.ticket.subject || '');
            if (newSubject === null || !newSubject.trim() || newSubject.trim() === this.ticket.subject) return;

            try {
                const token = document.querySelector('meta[name="csrf-token"]').content;
                const res = await fetch(`/admin/tickets/${this.ticket.id}/rename`, {
                    method: 'PATCH',
                    headers: { 'X-CSRF-TOKEN': token, 'Content-Type': 'application/json', 'Accept': 'application/json' },
                    body: JSON.stringify({ subject: newSubject.trim() })
                });
                const data = await res.json();
                if (data.success) {
                    this.ticket.subject = data.subject;
                } else {
                    alert('تعذّر تغيير العنوان');
                }
            } catch (e) {
                console.error('Rename ticket error', e);
                alert('تعذّر تغيير العنوان');
            }
        },

        async deleteTicket() {
            if (!confirm('هل أنت متأكد من حذف هذه التذكرة نهائياً؟ سيتم حذف كل رسائلها ولا يمكن التراجع.')) return;

            try {
                const token = document.querySelector('meta[name="csrf-token"]').content;
                const res = await fetch(`/admin/tickets/${this.ticket.id}`, {
                    method: 'DELETE',
                    headers: { 'X-CSRF-TOKEN': token, 'Accept': 'application/json' }
                });
                const data = await res.json();
                if (data.success) {
                    window.close();
                    window.location.href = '{{ route($listRouteName) }}';
                } else {
                    alert('تعذّر حذف التذكرة');
                }
            } catch (e) {
                console.error('Delete ticket error', e);
                alert('تعذّر حذف التذكرة');
            }
        },

        async deleteMessage(msg) {
            if (!confirm('حذف هذه الرسالة؟')) return;

            try {
                const token = document.querySelector('meta[name="csrf-token"]').content;
                const res = await fetch(`/admin/tickets/${this.ticket.id}/messages/${msg.id}`, {
                    method: 'DELETE',
                    headers: { 'X-CSRF-TOKEN': token, 'Accept': 'application/json' }
                });
                const data = await res.json();
                if (data.success) {
                    this.messages = this.messages.filter(m => m.id !== msg.id);
                } else {
                    alert('تعذّر حذف الرسالة');
                }
            } catch (e) {
                console.error('Delete message error', e);
                alert('تعذّر حذف الرسالة');
            }
        }
    };
}
</script>
@endsection
