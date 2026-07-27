@extends('layouts.admin')

@section('title', 'طلبات الدعم')
@section('breadcrumb', 'الدعم الفني')

@section('content')
<div class="max-w-full mx-auto space-y-6" x-data="ticketApp('{{ $activeTab }}')" x-init="init()">
    {{-- تبويب: الدعم الفني مقابل طلبات الأوراق الرسمية - كل تبويب يظهر فقط لمن يملك صلاحيته --}}
    <div class="flex gap-2 bg-white p-1.5 rounded-2xl border border-slate-100 shadow-sm w-fit">
        @if($tabPermissions['support'])
        <a href="{{ route('admin.tickets.index') }}"
           class="px-5 py-2.5 rounded-xl text-xs font-black transition-all {{ $activeTab === 'support' ? 'bg-gold-600 text-white shadow-sm' : 'text-slate-500 hover:bg-slate-50' }}">
            💬 الدعم الفني
            <span class="mr-1 px-1.5 py-0.5 rounded-md text-[10px] {{ $activeTab === 'support' ? 'bg-white/20' : 'bg-slate-100' }}">{{ $counts['support'] }}</span>
        </a>
        @endif
        @if($tabPermissions['documents'])
        <a href="{{ route('admin.tickets.index', ['view' => 'documents']) }}"
           class="px-5 py-2.5 rounded-xl text-xs font-black transition-all {{ $activeTab === 'documents' ? 'bg-gold-600 text-white shadow-sm' : 'text-slate-500 hover:bg-slate-50' }}">
            📄 طلبات الأوراق الرسمية
            <span class="mr-1 px-1.5 py-0.5 rounded-md text-[10px] {{ $activeTab === 'documents' ? 'bg-white/20' : 'bg-slate-100' }}">{{ $counts['documents'] }}</span>
        </a>
        @endif
    </div>

    {{-- الإحصائيات --}}
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <div class="bg-white p-5 rounded-[1.5rem] border border-slate-100 shadow-sm relative overflow-hidden">
            <div class="absolute top-0 right-0 w-1 h-full bg-amber-400"></div>
            <p class="text-[10px] font-black text-slate-400 uppercase mb-1">قيد الانتظار</p>
            <span class="text-2xl font-black text-slate-800">{{ $stats['pending'] }}</span>
        </div>
        <div class="bg-white p-5 rounded-[1.5rem] border border-slate-100 shadow-sm relative overflow-hidden">
            <div class="absolute top-0 right-0 w-1 h-full bg-emerald-400"></div>
            <p class="text-[10px] font-black text-slate-400 uppercase mb-1">تم حلها</p>
            <span class="text-2xl font-black text-slate-800">{{ $stats['resolved'] }}</span>
        </div>
        <div class="bg-white p-5 rounded-[1.5rem] border border-slate-100 shadow-sm relative overflow-hidden">
            <div class="absolute top-0 right-0 w-1 h-full bg-slate-300"></div>
            <p class="text-[10px] font-black text-slate-400 uppercase mb-1">تذاكر مغلقة</p>
            <span class="text-2xl font-black text-slate-800">{{ $stats['closed'] }}</span>
        </div>
        <div class="bg-rose-50 p-5 rounded-[1.5rem] border border-rose-100 shadow-sm relative overflow-hidden">
            <div class="absolute top-0 right-0 w-1 h-full bg-rose-500"></div>
            <p class="text-[10px] font-black text-rose-400 uppercase mb-1">حالات عاجلة</p>
            <span class="text-2xl font-black text-rose-600">{{ sprintf('%02d', $stats['emergency']) }}</span>
        </div>
    </div>

    {{-- جدول التذاكر --}}
    <div class="bg-white rounded-[2rem] shadow-sm border border-slate-100 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-right">
                <thead class="bg-slate-50/50">
                    <tr>
                        <th class="px-6 py-4 text-[10px] font-black text-slate-400 uppercase">رقم الطلب</th>
                        <th class="px-6 py-4 text-[10px] font-black text-slate-400 uppercase">الطالب</th>
                        <th class="px-6 py-4 text-[10px] font-black text-slate-400 uppercase">الموضوع</th>
                        <th class="px-6 py-4 text-[10px] font-black text-slate-400 uppercase">الحالة</th>
                        <th class="px-6 py-4 text-[10px] font-black text-slate-400 uppercase text-left">الإجراءات</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-50">
                    @forelse($tickets as $ticket)
                    <tr class="hover:bg-slate-50/80 transition-all">
                        <td class="px-6 py-5">
                            <span class="text-xs font-black text-gold-600 bg-gold-100 px-2 py-1 rounded-lg">#{{ $ticket->id }}</span>
                        </td>
                        <td class="px-6 py-5">
                            <p class="text-xs font-black text-slate-800">{{ $ticket->user->name ?? 'مستخدم' }}</p>
                        </td>
                        <td class="px-6 py-5">
                            <p class="text-xs font-bold text-slate-600 truncate max-w-[200px]">{{ $ticket->subject }}</p>
                        </td>
                        <td class="px-6 py-5">
                            <span class="text-[10px] font-black px-2 py-1 rounded-lg uppercase" :class="statusClass('{{ $ticket->status }}')">{{ $ticket->status }}</span>
                        </td>
                        <td class="px-6 py-5 text-left">
                            <div class="flex items-center gap-2 justify-end">
                                <a href="{{ route('admin.tickets.show', $ticket->id) }}" target="_blank" rel="noopener" class="px-4 py-1.5 bg-gold-600 text-white rounded-lg text-[10px] font-black hover:bg-gold-700 shadow-sm transition-all">فتح المحادثة</a>
                                @if($ticket->status !== 'resolved')
                                <button @click="resolveTicket({{ $ticket->id }})" class="px-4 py-1.5 bg-emerald-600 text-white rounded-lg text-[10px] font-black hover:bg-emerald-700 shadow-sm transition-all">حلّ</button>
                                @endif
                                @if($ticket->status !== 'closed')
                                <button @click="closeTicket({{ $ticket->id }})" class="px-4 py-1.5 bg-slate-500 text-white rounded-lg text-[10px] font-black hover:bg-slate-600 shadow-sm transition-all">إغلاق</button>
                                @endif
                                <button @click="renameTicket({{ $ticket->id }}, @js($ticket->subject))" title="إعادة تسمية" class="p-1.5 rounded-lg text-slate-400 hover:text-gold-600 hover:bg-gold-50 transition-all">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                </button>
                                <button @click="deleteTicket({{ $ticket->id }})" title="حذف التذكرة" class="p-1.5 rounded-lg text-slate-400 hover:text-red-600 hover:bg-red-50 transition-all">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                </button>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="5" class="px-6 py-10 text-center text-slate-400 font-bold">{{ $activeTab === 'documents' ? 'لا توجد طلبات أوراق رسمية حالياً' : 'لا توجد تذاكر دعم فني حالياً' }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</div>

<script>
function ticketApp(activeTab) {
    return {
        activeTab: activeTab || 'support',

init() {
    // ✅ استمع لإنشاء تذكرة جديدة (Real-time)
    if (window.Echo) {
        Echo.private('admin.support')
            .listen('NewTicketCreated', (e) => {
                console.log('📥 New Ticket Created:', e.ticket);
                this.loadTickets();
            });
    }

    // ✅ Polling للتحديث التلقائي كل 5 ثوانٍ (احتياطي)
    this.pollInterval = setInterval(() => {
        this.loadTickets();
    }, 5000);

    // فتح تذكرة محددة تلقائياً بتاب جديد لو الصفحة انفتحت من رابط إشعار (?open=ID)
    const openId = new URLSearchParams(window.location.search).get('open');
    if (openId) window.location.href = `/admin/tickets/${openId}`;
},

loadTickets() {
    // تحديث قائمة التذاكر عبر JSON API (باستخدام query parameter)، مع الحفاظ على نفس التبويب المفتوح
    fetch(`/admin/tickets?api=true&view=${this.activeTab}`, {
        headers: { 
            'Accept': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content
        }
    })
    .then(res => res.json())
    .then(data => {
        if (data.tickets && data.stats) {
            // تحديث الإحصائيات
            const statBoxes = document.querySelectorAll('.grid.grid-cols-2 span.text-2xl');
            if (statBoxes[0]) statBoxes[0].textContent = data.stats.pending;
            if (statBoxes[1]) statBoxes[1].textContent = data.stats.resolved;
            if (statBoxes[2]) statBoxes[2].textContent = data.stats.closed;
            if (statBoxes[3]) statBoxes[3].textContent = String(data.stats.emergency).padStart(2, '0');
        }
    })
    .catch(err => console.error("Poll error:", err));
},

        statusClass(status) {
            const classes = { 'pending': 'bg-amber-50 text-amber-600', 'resolved': 'bg-emerald-50 text-emerald-600', 'closed': 'bg-slate-100 text-slate-500' };
            return classes[status] || 'bg-slate-50 text-slate-400';
        },

        async updateTicketStatus(ticketId, action) {
            try {
                const token = document.querySelector('meta[name="csrf-token"]').content;
                const res = await fetch(`/admin/tickets/${ticketId}/${action}`, {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': token, 'Content-Type': 'application/json', 'Accept': 'application/json' },
                });
                const data = await res.json();
                if (res.ok && data.success) {
                    this.loadTickets();
                    window.location.reload();
                } else {
                    alert(data.message || 'فشل تحديث حالة التذكرة');
                }
            } catch (e) {
                console.error("Update status error:", e);
            }
        },

        resolveTicket(ticketId) {
            this.updateTicketStatus(ticketId, 'resolve');
        },

        closeTicket(ticketId) {
            this.updateTicketStatus(ticketId, 'close');
        },

        async renameTicket(ticketId, currentSubject) {
            const newSubject = window.prompt('العنوان الجديد للتذكرة:', currentSubject || '');
            if (newSubject === null || !newSubject.trim() || newSubject.trim() === currentSubject) return;

            try {
                const token = document.querySelector('meta[name="csrf-token"]').content;
                const res = await fetch(`/admin/tickets/${ticketId}/rename`, {
                    method: 'PATCH',
                    headers: { 'X-CSRF-TOKEN': token, 'Content-Type': 'application/json', 'Accept': 'application/json' },
                    body: JSON.stringify({ subject: newSubject.trim() })
                });
                const data = await res.json();
                if (data.success) {
                    this.loadTickets();
                } else {
                    alert('تعذّر تغيير العنوان');
                }
            } catch (e) {
                console.error('Rename ticket error', e);
                alert('تعذّر تغيير العنوان');
            }
        },

        async deleteTicket(ticketId) {
            if (!confirm('هل أنت متأكد من حذف هذه التذكرة نهائياً؟ سيتم حذف كل رسائلها ولا يمكن التراجع.')) return;

            try {
                const token = document.querySelector('meta[name="csrf-token"]').content;
                const res = await fetch(`/admin/tickets/${ticketId}`, {
                    method: 'DELETE',
                    headers: { 'X-CSRF-TOKEN': token, 'Accept': 'application/json' }
                });
                const data = await res.json();
                if (data.success) {
                    this.loadTickets();
                    window.location.reload();
                } else {
                    alert('تعذّر حذف التذكرة');
                }
            } catch (e) {
                console.error('Delete ticket error', e);
                alert('تعذّر حذف التذكرة');
            }
        }
    };
}
</script>
@endsection