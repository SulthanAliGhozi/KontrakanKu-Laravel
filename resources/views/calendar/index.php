<?php
$monthNames = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
$daysInMonth = (int)date('t', strtotime("$year-$month-01"));
$firstDayOfWeek = (int)date('N', strtotime("$year-$month-01")); // 1 (Mon) - 7 (Sun)
$isAdmin = \App\Core\Auth::isAdmin();
$currentUid = \App\Core\Auth::uid();
?>
<script>
function calendarApp() {
    return {
        eventModal: false,
        googleModal: false,
        copiedFeed: false,
        editEventModal: false,
        deleteEventModal: false,
        editPurchaseModal: false,
        deletePurchaseModal: false,
        selectedEvent: null,
        selectedPurchase: null,
        editEvent: {
            id: '',
            title: '',
            date: '',
            color: '#3b82f6',
            description: ''
        },
        editPurchase: {
            id: '',
            title: '',
            amount: 0,
            date: '',
            notes: ''
        },
        selectedDate: '<?= date('Y-m-d') ?>',
        eventsMap: <?= json_encode((object)$eventsByDate) ?>,
        
        getGoogleCalUrl(title, date, description) {
            const rawDate = (date || this.selectedDate).replace(/-/g, '');
            const targetDate = new Date(date || this.selectedDate);
            targetDate.setDate(targetDate.getDate() + 1);
            const rawEnd = targetDate.toISOString().slice(0, 10).replace(/-/g, '');
            const params = new URLSearchParams({
                action: 'TEMPLATE',
                text: title || 'Agenda KontrakanKu',
                dates: `${rawDate}/${rawEnd}`,
                details: description || 'Agenda bersama penghuni KontrakanKu.',
                location: 'Rumah Kontrakan'
            });
            return `https://calendar.google.com/calendar/render?${params.toString()}`;
        },

        copyFeedUrl(url) {
            navigator.clipboard.writeText(url).then(() => {
                this.copiedFeed = true;
                setTimeout(() => { this.copiedFeed = false; }, 3000);
            });
        },
        
        getSelectedEvents() {
            if (!this.eventsMap || typeof this.eventsMap !== 'object') return [];
            return this.eventsMap[this.selectedDate] || [];
        },
        openEdit(ev) {
            this.selectedEvent = ev;
            this.editEvent = {
                id: ev.id,
                title: ev.title,
                date: ev.date || this.selectedDate,
                color: ev.color || '#3b82f6',
                description: ev.description || ''
            };
            this.editEventModal = true;
            this.$nextTick(() => { if (window.lucide) window.lucide.createIcons(); });
        },
        openDelete(ev) {
            this.selectedEvent = ev;
            this.deleteEventModal = true;
            this.$nextTick(() => { if (window.lucide) window.lucide.createIcons(); });
        },
        openEditPurchase(p) {
            this.selectedPurchase = p;
            this.editPurchase = {
                id: p.id,
                title: p.title,
                amount: p.amount || 0,
                date: p.date || this.selectedDate,
                notes: p.notes || ''
            };
            this.editPurchaseModal = true;
            this.$nextTick(() => { if (window.lucide) window.lucide.createIcons(); });
        },
        openDeletePurchase(p) {
            this.selectedPurchase = p;
            this.deletePurchaseModal = true;
            this.$nextTick(() => { if (window.lucide) window.lucide.createIcons(); });
        }
    };
}
</script>
<div x-data="calendarApp()" class="space-y-6">

    <!-- Header & Month Switcher -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-6 border-b border-zinc-200">
        <div>
            <div class="flex items-center gap-2 mb-1.5 flex-wrap">
                <span class="text-[11px] font-mono uppercase tracking-wider text-zinc-600 font-semibold px-2 py-0.5 rounded bg-zinc-100 border border-zinc-200">
                    Jadwal & Riwayat
                </span>
                <span class="text-xs text-zinc-400 font-mono">Kalender Aktivitas Rumah</span>
                <?php if ($isAdmin): ?>
                <span class="text-[11px] font-mono font-bold px-2 py-0.5 rounded bg-zinc-900 text-white flex items-center gap-1">
                    <i data-lucide="shield-check" class="w-3 h-3"></i>
                    <span>Akses Penuh Admin</span>
                </span>
                <?php endif; ?>
            </div>
            <h1 class="text-2xl font-bold text-zinc-900 tracking-tight">Kalender & Agenda Kontrakan</h1>
            <p class="text-xs sm:text-sm text-zinc-500 mt-0.5">
                Pemantauan tanggal pembelian barang, estimasi habis, dan jadwal kegiatan bareng penghuni.
            </p>
        </div>

        <div class="flex items-center gap-2">
            <!-- Prev Month -->
            <a href="/calendar?year=<?= $month == 1 ? $year - 1 : $year ?>&month=<?= $month == 1 ? 12 : $month - 1 ?>" 
                class="p-2 rounded-lg bg-white hover:bg-zinc-50 border border-zinc-200 text-zinc-600 transition-colors shadow-xs">
                <i data-lucide="chevron-left" class="w-4 h-4"></i>
            </a>

            <!-- Month Title -->
            <span class="px-3.5 py-1.5 rounded-lg bg-white border border-zinc-200 font-bold text-zinc-800 text-xs sm:text-sm min-w-[140px] text-center font-mono shadow-xs">
                <?= $monthNames[$month] ?> <?= $year ?>
            </span>

            <!-- Next Month -->
            <a href="/calendar?year=<?= $month == 12 ? $year + 1 : $year ?>&month=<?= $month == 12 ? 1 : $month + 1 ?>" 
                class="p-2 rounded-lg bg-white hover:bg-zinc-50 border border-zinc-200 text-zinc-600 transition-colors shadow-xs">
                <i data-lucide="chevron-right" class="w-4 h-4"></i>
            </a>

            <button type="button" 
                    @click="googleModal = true; $nextTick(() => { if (window.lucide) window.lucide.createIcons(); })" 
                    class="px-2.5 sm:px-3 py-1.5 rounded-lg bg-blue-50 hover:bg-blue-100 text-blue-700 dark:bg-blue-950/40 dark:text-blue-300 dark:hover:bg-blue-900/50 border border-blue-200 dark:border-blue-800 font-semibold text-xs flex items-center gap-1.5 transition-colors shadow-2xs cursor-pointer">
                <i data-lucide="calendar-plus" class="w-3.5 h-3.5 text-blue-600 dark:text-blue-400"></i>
                <span class="hidden sm:inline">Google Calendar</span>
                <span class="sm:hidden">G-Cal</span>
            </button>

            <button @click="eventModal = true" class="ml-1 px-3 py-1.5 rounded-lg bg-zinc-900 hover:bg-zinc-800 text-white font-semibold text-xs flex items-center gap-1.5 shadow-sm cursor-pointer">
                <i data-lucide="plus" class="w-3.5 h-3.5"></i>
                <span>+ Agenda</span>
            </button>
        </div>
    </div>

    <!-- Duration Consumption Tracker Bar -->
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
        <?php foreach ($consumptionStats as $stat): ?>
        <div class="p-3.5 rounded-xl bg-white border border-zinc-200/80 shadow-xs relative">
            <div class="flex items-center justify-between mb-1">
                <span class="text-xs font-bold text-zinc-800"><?= e($stat['name']) ?></span>
                <span class="w-2 h-2 rounded-full" style="background-color: <?= e($stat['color']) ?>;"></span>
            </div>
            <p class="text-[11px] font-mono text-zinc-400">Rata-rata habis:</p>
            <p class="text-sm font-extrabold font-mono text-zinc-900 mt-0.5">± <?= (int)$stat['avg_duration'] ?> Hari</p>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- Calendar Grid -->
    <div class="p-4 sm:p-5 rounded-xl bg-white border border-zinc-200/80 shadow-xs">
        <!-- Weekday Headers -->
        <div class="grid grid-cols-7 gap-1 text-center font-mono font-bold text-[11px] text-zinc-400 mb-2 py-1 border-b border-zinc-100">
            <div>Sen</div>
            <div>Sel</div>
            <div>Rab</div>
            <div>Kam</div>
            <div>Jum</div>
            <div class="text-amber-600">Sab</div>
            <div class="text-rose-600">Min</div>
        </div>

        <!-- Days Grid -->
        <div class="grid grid-cols-7 gap-1.5">
            <!-- Empty cells before first day of month -->
            <?php for ($i = 1; $i < $firstDayOfWeek; $i++): ?>
            <div class="min-h-[60px] sm:min-h-[85px] p-1.5 rounded-lg bg-zinc-50/50 border border-transparent"></div>
            <?php endfor; ?>

            <!-- Days -->
            <?php for ($day = 1; $day <= $daysInMonth; $day++): ?>
            <?php 
                $dateStr = sprintf('%04d-%02d-%02d', $year, $month, $day);
                $isToday = ($dateStr === date('Y-m-d'));
                $dayEvents = $eventsByDate[$dateStr] ?? [];
            ?>
            <div 
                @click="selectedDate = '<?= $dateStr ?>'"
                :class="selectedDate === '<?= $dateStr ?>' ? 'border-zinc-900 ring-2 ring-zinc-200 bg-zinc-50' : 'border-zinc-100 bg-white hover:bg-zinc-50/60'"
                class="min-h-[60px] sm:min-h-[85px] p-2 rounded-lg border cursor-pointer transition-all flex flex-col justify-between">
                
                <div class="flex items-center justify-between">
                    <span class="text-xs font-mono font-bold <?= $isToday ? 'px-1.5 py-0.5 rounded bg-zinc-900 text-white' : 'text-zinc-700' ?>">
                        <?= $day ?>
                    </span>
                    <?php if (count($dayEvents) > 0): ?>
                    <span class="w-1.5 h-1.5 rounded-full bg-zinc-900"></span>
                    <?php endif; ?>
                </div>

                <!-- Event badges / dots -->
                <div class="space-y-1 mt-1">
                    <?php foreach (array_slice($dayEvents, 0, 2) as $ev): ?>
                    <div class="px-1 py-0.5 rounded text-[9px] font-mono font-semibold truncate text-white" style="background-color: <?= e($ev['color'] ?? '#3b82f6') ?>ee;">
                        <?= e($ev['title']) ?>
                    </div>
                    <?php endforeach; ?>
                    <?php if (count($dayEvents) > 2): ?>
                    <span class="text-[9px] font-mono text-zinc-400 font-bold block">+<?= count($dayEvents) - 2 ?> lagi</span>
                    <?php endif; ?>
                </div>
            </div>
            <?php endfor; ?>
        </div>
    </div>

    <!-- Selected Date Details Panel -->
    <div class="p-5 rounded-xl bg-white border border-zinc-200/80 shadow-xs">
        <div class="flex items-center justify-between mb-4">
            <h3 class="font-bold text-zinc-900 text-sm flex items-center gap-2">
                <i data-lucide="info" class="w-4 h-4 text-zinc-400"></i>
                <span>Agenda Tanggal:</span>
                <span class="font-mono text-zinc-900 px-2 py-0.5 rounded bg-zinc-100 border border-zinc-200 text-xs" x-text="selectedDate"></span>
            </h3>
        </div>

        <div x-show="getSelectedEvents().length === 0" class="py-6 text-center text-zinc-400 text-xs font-mono">
            Tidak ada riwayat belanja atau agenda di tanggal ini.
        </div>

        <div x-show="getSelectedEvents().length > 0" class="space-y-2.5">
            <template x-for="ev in getSelectedEvents()" :key="ev.id">
                <div class="p-3 rounded-lg bg-zinc-50 border border-zinc-200/80 flex items-start justify-between gap-3 group">
                    <div class="flex items-start gap-3 flex-1 min-w-0">
                        <div class="w-2.5 h-2.5 rounded-full mt-1 flex-shrink-0" :style="'background-color: ' + (ev.color || '#3b82f6')"></div>
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center gap-2 flex-wrap">
                                <h4 class="font-bold text-xs text-zinc-900 truncate" x-text="ev.title"></h4>
                                <span class="text-[10px] font-mono font-bold px-1.5 py-0.5 rounded uppercase" 
                                    :class="ev.type === 'PURCHASE' ? 'bg-emerald-50 text-emerald-700' : 'bg-zinc-100 text-zinc-700'"
                                    x-text="ev.type === 'PURCHASE' ? 'Pembelian' : 'Agenda'"></span>
                            </div>
                            <p class="text-xs text-zinc-500 mt-0.5" x-text="ev.description || 'Tidak ada catatan.'"></p>
                        </div>
                    </div>

                    <!-- Actions for Agenda Events -->
                    <template x-if="ev.type === 'AGENDA'">
                        <div class="flex items-center gap-1 flex-shrink-0">
                            <a :href="getGoogleCalUrl(ev.title, ev.date, ev.description)" 
                               target="_blank"
                               class="p-1 rounded text-zinc-400 hover:text-blue-600 hover:bg-blue-50 dark:hover:bg-blue-950/40 transition-colors cursor-pointer"
                               title="Tambah Agenda ini ke Google Calendar Saya">
                                <i data-lucide="calendar-plus" class="w-3.5 h-3.5"></i>
                            </a>
                            <button type="button" @click="openEdit(ev)" 
                                    class="p-1 rounded text-zinc-400 hover:text-zinc-900 hover:bg-zinc-200/60 transition-colors cursor-pointer"
                                    title="Edit Agenda">
                                <i data-lucide="edit-3" class="w-3.5 h-3.5"></i>
                            </button>
                            <button type="button" @click="openDelete(ev)" 
                                    class="p-1 rounded text-zinc-400 hover:text-rose-600 hover:bg-rose-50 transition-colors cursor-pointer"
                                    title="Hapus Agenda">
                                <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                            </button>
                        </div>
                    </template>

                    <!-- Actions for Purchase Events (Admin) -->
                    <template x-if="ev.type === 'PURCHASE' && <?= $isAdmin ? 'true' : 'false' ?>">
                        <div class="flex items-center gap-1 flex-shrink-0">
                            <button type="button" @click="openEditPurchase(ev)" 
                                    class="p-1 rounded text-zinc-400 hover:text-zinc-900 hover:bg-zinc-200/60 transition-colors cursor-pointer"
                                    title="Edit Catatan Pembelian (Admin)">
                                <i data-lucide="edit-3" class="w-3.5 h-3.5"></i>
                            </button>
                            <button type="button" @click="openDeletePurchase(ev)" 
                                    class="p-1 rounded text-zinc-400 hover:text-rose-600 hover:bg-rose-50 transition-colors cursor-pointer"
                                    title="Hapus Catatan Pembelian (Admin)">
                                <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                            </button>
                        </div>
                    </template>
                </div>
            </template>
        </div>
    </div>

    <!-- Modal Buat Agenda Baru -->
    <div x-cloak x-show="eventModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-zinc-900/50 backdrop-blur-xs">
        <div @click.away="eventModal = false" class="w-full max-w-md bg-white border border-zinc-200 rounded-xl p-6 shadow-xl">
            <div class="flex items-center justify-between mb-4 pb-3 border-b border-zinc-100">
                <h3 class="font-bold text-zinc-900 text-sm">Tambah Agenda Kontrakan</h3>
                <button @click="eventModal = false" class="text-zinc-400 hover:text-zinc-700 cursor-pointer">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>

            <form action="/calendar/events/store" method="POST" class="space-y-4">
                <?= csrf_field() ?>
                <div>
                    <label for="title" class="block text-[11px] font-mono font-semibold text-zinc-500 uppercase tracking-wider mb-1">Judul Agenda</label>
                    <input type="text" id="title" name="title" required placeholder="misal: Laprak Bareng / Kerja Bakti Kontrakan"
                        class="w-full px-3 py-2 rounded-lg bg-white border border-zinc-300 text-zinc-900 text-xs focus:border-zinc-900 focus:outline-none">
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="event_date" class="block text-[11px] font-mono font-semibold text-zinc-500 uppercase tracking-wider mb-1">Tanggal</label>
                        <input type="date" id="event_date" name="date" :value="selectedDate" required
                            class="w-full px-3 py-2 rounded-lg bg-white border border-zinc-300 text-zinc-900 text-xs focus:border-zinc-900 focus:outline-none">
                    </div>
                    <div>
                        <label for="event_color" class="block text-[11px] font-mono font-semibold text-zinc-500 uppercase tracking-wider mb-1">Warna Badge</label>
                        <input type="color" id="event_color" name="color" value="#0284c7"
                            class="w-full h-[36px] rounded-lg bg-white border border-zinc-300 p-1 cursor-pointer">
                    </div>
                </div>

                <div>
                    <label for="description" class="block text-[11px] font-mono font-semibold text-zinc-500 uppercase tracking-wider mb-1">Keterangan / Lokasi</label>
                    <textarea id="description" name="description" rows="2" placeholder="misal: Di ruang tengah jam 20.00 WIB"
                        class="w-full px-3 py-2 rounded-lg bg-white border border-zinc-300 text-zinc-900 text-xs focus:border-zinc-900 focus:outline-none"></textarea>
                </div>

                <div class="pt-2 flex gap-2">
                    <button type="button" @click="eventModal = false" class="flex-1 py-2 rounded-lg bg-zinc-100 hover:bg-zinc-200 text-zinc-700 font-semibold text-xs cursor-pointer">Batal</button>
                    <button type="submit" class="flex-1 py-2 rounded-lg bg-zinc-900 hover:bg-zinc-800 text-white font-semibold text-xs shadow-sm cursor-pointer">Simpan Agenda</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Edit Agenda -->
    <div x-cloak x-show="editEventModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-zinc-900/50 backdrop-blur-xs">
        <div @click.away="editEventModal = false" class="w-full max-w-md bg-white border border-zinc-200 rounded-xl p-6 shadow-xl">
            <div class="flex items-center justify-between mb-4 pb-3 border-b border-zinc-100">
                <h3 class="font-bold text-zinc-900 text-sm">Edit Agenda Kontrakan</h3>
                <button @click="editEventModal = false" class="text-zinc-400 hover:text-zinc-700 cursor-pointer">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>

            <form action="/calendar/events/update" method="POST" class="space-y-4">
                <?= csrf_field() ?>
                <input type="hidden" name="event_id" :value="editEvent.id">

                <div>
                    <label class="block text-[11px] font-mono font-semibold text-zinc-500 uppercase tracking-wider mb-1">Judul Agenda</label>
                    <input type="text" name="title" x-model="editEvent.title" required
                        class="w-full px-3 py-2 rounded-lg bg-white border border-zinc-300 text-zinc-900 text-xs focus:border-zinc-900 focus:outline-none">
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[11px] font-mono font-semibold text-zinc-500 uppercase tracking-wider mb-1">Tanggal</label>
                        <input type="date" name="date" x-model="editEvent.date" required
                            class="w-full px-3 py-2 rounded-lg bg-white border border-zinc-300 text-zinc-900 text-xs focus:border-zinc-900 focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-[11px] font-mono font-semibold text-zinc-500 uppercase tracking-wider mb-1">Warna Badge</label>
                        <input type="color" name="color" x-model="editEvent.color"
                            class="w-full h-[36px] rounded-lg bg-white border border-zinc-300 p-1 cursor-pointer">
                    </div>
                </div>

                <div>
                    <label class="block text-[11px] font-mono font-semibold text-zinc-500 uppercase tracking-wider mb-1">Keterangan / Lokasi</label>
                    <textarea name="description" x-model="editEvent.description" rows="2"
                        class="w-full px-3 py-2 rounded-lg bg-white border border-zinc-300 text-zinc-900 text-xs focus:border-zinc-900 focus:outline-none"></textarea>
                </div>

                <div class="pt-2 flex gap-2">
                    <button type="button" @click="editEventModal = false" class="flex-1 py-2 rounded-lg bg-zinc-100 hover:bg-zinc-200 text-zinc-700 font-semibold text-xs cursor-pointer">Batal</button>
                    <button type="submit" class="flex-1 py-2 rounded-lg bg-zinc-900 hover:bg-zinc-800 text-white font-semibold text-xs shadow-sm cursor-pointer">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Hapus Agenda -->
    <div x-cloak x-show="deleteEventModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-zinc-900/50 backdrop-blur-xs">
        <div @click.away="deleteEventModal = false" class="w-full max-w-sm bg-white border border-zinc-200 rounded-xl p-6 shadow-xl">
            <div class="flex items-center gap-3 mb-4">
                <div class="p-2.5 rounded-xl bg-rose-50 text-rose-600 border border-rose-200">
                    <i data-lucide="alert-triangle" class="w-5 h-5"></i>
                </div>
                <div>
                    <h3 class="font-bold text-zinc-900 text-sm">Hapus Agenda?</h3>
                    <p class="text-xs text-zinc-500" x-text="'Yakin menghapus ' + (selectedEvent ? selectedEvent.title : '') + '?'"></p>
                </div>
            </div>
            <p class="text-xs text-zinc-600 mb-5 bg-zinc-50 p-3 rounded-lg border border-zinc-200">
                Agenda ini akan dihapus dari kalender kontrakan bersama.
            </p>
            <form action="/calendar/events/delete" method="POST" class="flex gap-2">
                <?= csrf_field() ?>
                <input type="hidden" name="event_id" :value="selectedEvent ? selectedEvent.id : ''">
                <button type="button" @click="deleteEventModal = false" class="flex-1 py-2 rounded-lg bg-zinc-100 hover:bg-zinc-200 text-zinc-700 font-semibold text-xs cursor-pointer">
                    Batal
                </button>
                <button type="submit" class="flex-1 py-2 rounded-lg bg-rose-600 hover:bg-rose-700 text-white font-semibold text-xs shadow-sm cursor-pointer">
                    Ya, Hapus
                </button>
            </form>
        </div>
    </div>

    <!-- Modal Edit Pembelian Belanja (Admin) -->
    <div x-cloak x-show="editPurchaseModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-zinc-900/50 backdrop-blur-xs">
        <div @click.away="editPurchaseModal = false" class="w-full max-w-md bg-white border border-zinc-200 rounded-xl p-6 shadow-xl">
            <div class="flex items-center justify-between mb-4 pb-3 border-b border-zinc-100">
                <h3 class="font-bold text-zinc-900 text-sm flex items-center gap-2">
                    <i data-lucide="edit-3" class="w-4 h-4 text-emerald-600"></i>
                    <span>Edit Catatan Pembelian (Admin)</span>
                </h3>
                <button @click="editPurchaseModal = false" class="text-zinc-400 hover:text-zinc-700 cursor-pointer">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>

            <form action="/calendar/purchases/update" method="POST" class="space-y-4">
                <?= csrf_field() ?>
                <input type="hidden" name="purchase_id" :value="editPurchase.id">

                <div>
                    <label class="block text-[11px] font-mono font-semibold text-zinc-500 uppercase tracking-wider mb-1">Item / Deskripsi</label>
                    <p class="text-xs font-bold text-zinc-900 p-2.5 rounded-lg bg-zinc-50 border border-zinc-200" x-text="editPurchase.title"></p>
                </div>

                <div>
                    <label for="purchase_amount" class="block text-[11px] font-mono font-semibold text-zinc-500 uppercase tracking-wider mb-1">Nominal Pembelian (Rp)</label>
                    <input type="number" id="purchase_amount" name="amount" x-model.number="editPurchase.amount" required min="100" max="100000000" step="500"
                        class="w-full px-3 py-2 rounded-lg bg-white border border-zinc-300 text-zinc-900 text-xs font-mono font-bold focus:border-zinc-900 focus:outline-none">
                </div>

                <div>
                    <label for="purchase_date" class="block text-[11px] font-mono font-semibold text-zinc-500 uppercase tracking-wider mb-1">Tanggal Pembelian</label>
                    <input type="date" id="purchase_date" name="date" x-model="editPurchase.date" required
                        class="w-full px-3 py-2 rounded-lg bg-white border border-zinc-300 text-zinc-900 text-xs focus:border-zinc-900 focus:outline-none">
                </div>

                <div>
                    <label for="purchase_notes" class="block text-[11px] font-mono font-semibold text-zinc-500 uppercase tracking-wider mb-1">Catatan</label>
                    <textarea id="purchase_notes" name="notes" x-model="editPurchase.notes" rows="2" placeholder="Catatan pembelian..."
                        class="w-full px-3 py-2 rounded-lg bg-white border border-zinc-300 text-zinc-900 text-xs focus:border-zinc-900 focus:outline-none"></textarea>
                </div>

                <div class="pt-2 flex gap-2">
                    <button type="button" @click="editPurchaseModal = false" class="flex-1 py-2 rounded-lg bg-zinc-100 hover:bg-zinc-200 text-zinc-700 font-semibold text-xs cursor-pointer">Batal</button>
                    <button type="submit" class="flex-1 py-2 rounded-lg bg-zinc-900 hover:bg-zinc-800 text-white font-semibold text-xs shadow-sm cursor-pointer">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Hapus Pembelian Belanja (Admin) -->
    <div x-cloak x-show="deletePurchaseModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-zinc-900/50 backdrop-blur-xs">
        <div @click.away="deletePurchaseModal = false" class="w-full max-w-sm bg-white border border-zinc-200 rounded-xl p-6 shadow-xl">
            <div class="flex items-center gap-3 mb-4">
                <div class="p-2.5 rounded-xl bg-rose-50 text-rose-600 border border-rose-200">
                    <i data-lucide="alert-triangle" class="w-5 h-5"></i>
                </div>
                <div>
                    <h3 class="font-bold text-zinc-900 text-sm">Hapus Catatan Pembelian?</h3>
                    <p class="text-xs text-zinc-500" x-text="'Yakin menghapus catatan ' + (selectedPurchase ? selectedPurchase.title : '') + '?'"></p>
                </div>
            </div>
            <p class="text-xs text-zinc-600 mb-5 bg-zinc-50 p-3 rounded-lg border border-zinc-200">
                Catatan pembelian ini akan dihapus dari histori belanja kontrakan dan kalender.
            </p>
            <form action="/calendar/purchases/delete" method="POST" class="flex gap-2">
                <?= csrf_field() ?>
                <input type="hidden" name="purchase_id" :value="selectedPurchase ? selectedPurchase.id : ''">
                <button type="button" @click="deletePurchaseModal = false" class="flex-1 py-2 rounded-lg bg-zinc-100 hover:bg-zinc-200 text-zinc-700 font-semibold text-xs cursor-pointer">
                    Batal
                </button>
                <button type="submit" class="flex-1 py-2 rounded-lg bg-rose-600 hover:bg-rose-700 text-white font-semibold text-xs shadow-sm cursor-pointer">
                    Ya, Hapus
                </button>
            </form>
        </div>
    </div>

    <!-- Modal Integrasi Google Calendar -->
    <div x-cloak x-show="googleModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-zinc-900/50 backdrop-blur-xs">
        <div @click.away="googleModal = false" class="w-full max-w-lg bg-white dark:bg-zinc-900 border border-zinc-200 dark:border-zinc-800 rounded-2xl p-6 shadow-2xl text-xs space-y-4">
            <div class="flex items-center justify-between pb-3 border-b border-zinc-100 dark:border-zinc-800">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-xl bg-blue-50 dark:bg-blue-950/60 text-blue-600 dark:text-blue-400 flex items-center justify-center font-bold">
                        <i data-lucide="calendar" class="w-4 h-4"></i>
                    </div>
                    <div>
                        <h3 class="font-bold text-sm text-zinc-900 dark:text-zinc-100">Integrasi Google Calendar</h3>
                        <p class="text-[11px] text-zinc-500">Sinkronkan jadwal rumah ke HP & dapatkan push notifikasi otomatis.</p>
                    </div>
                </div>
                <button type="button" @click="googleModal = false" class="text-zinc-400 hover:text-zinc-600 dark:hover:text-zinc-200 p-1">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>

            <!-- Opsi 1: Sinkronisasi Langganan Kalender Otomatis (Webcal / iCal) -->
            <div class="p-4 rounded-xl bg-blue-50/60 dark:bg-blue-950/30 border border-blue-200/80 dark:border-blue-800/60 space-y-2.5">
                <div class="flex items-center justify-between">
                    <span class="font-bold text-blue-950 dark:text-blue-200 flex items-center gap-1.5">
                        <i data-lucide="rss" class="w-3.5 h-3.5 text-blue-600"></i>
                        <span>Langganan Otomatis (Recommended)</span>
                    </span>
                    <span class="text-[10px] font-mono px-1.5 py-0.5 rounded bg-blue-100 dark:bg-blue-900/60 text-blue-700 dark:text-blue-300 font-bold">iCal Feed</span>
                </div>
                <p class="text-[11px] text-blue-800 dark:text-blue-300 leading-relaxed">
                    Tautkan sekali di Google Calendar. Setiap ada agenda atau giliran belanja baru, otomatis masuk ke kalender HP Anda dan memberi notifikasi pengingat.
                </p>

                <!-- Copy Link Bar -->
                <?php 
                    $feedUrl = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'kontrakan.logikain.xyz') . '/calendar/feed.ics?token=' . urlencode(\App\Core\Auth::user()['house_invite_code'] ?? 'KTRK');
                ?>
                <div class="flex items-center gap-2 pt-1">
                    <input type="text" readonly value="<?= e($feedUrl) ?>" 
                           class="flex-1 px-3 py-1.5 rounded-lg bg-white dark:bg-zinc-800 border border-blue-200 dark:border-blue-700 font-mono text-[11px] text-zinc-700 dark:text-zinc-200 select-all focus:outline-none">
                    <button type="button" 
                            @click="copyFeedUrl('<?= e($feedUrl) ?>')" 
                            class="px-3 py-1.5 rounded-lg font-bold text-xs bg-blue-600 hover:bg-blue-700 text-white transition-colors flex items-center gap-1 shadow-xs cursor-pointer flex-shrink-0">
                        <i data-lucide="copy" class="w-3 h-3" x-show="!copiedFeed"></i>
                        <i data-lucide="check" class="w-3 h-3 text-white" x-show="copiedFeed" x-cloak></i>
                        <span x-text="copiedFeed ? 'Tersalin!' : 'Salin Link'"></span>
                    </button>
                </div>

                <div class="pt-2 text-[10px] text-zinc-500 dark:text-zinc-400 space-y-1">
                    <p class="font-bold text-zinc-700 dark:text-zinc-300">Cara Memasang di Google Calendar:</p>
                    <ol class="list-decimal list-inside space-y-0.5 pl-0.5 leading-relaxed">
                        <li>Buka <strong>calendar.google.com</strong> di browser HP/Laptop.</li>
                        <li>Di sebelah <em>Kalender Lain (Other calendars)</em>, klik <strong>+</strong> &rarr; Pilih <strong>"Dari URL" (From URL)</strong>.</li>
                        <li>Tempelkan link di atas, lalu klik <strong>Tambahkan Kalender</strong>. Selesai!</li>
                    </ol>
                </div>
            </div>

            <!-- Opsi 2: Aksi Cepat Google Calendar Web & Download File -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 pt-1">
                <a :href="getGoogleCalUrl('Agenda Bersama Kontrakan', selectedDate, 'Agenda kumpul/kegiatan kontrakan')" 
                   target="_blank"
                   class="p-3 rounded-xl bg-white dark:bg-zinc-800 border border-zinc-200 dark:border-zinc-700 hover:bg-zinc-50 dark:hover:bg-zinc-700/60 transition-colors flex items-center gap-2.5 text-zinc-800 dark:text-zinc-200">
                    <i data-lucide="external-link" class="w-4 h-4 text-blue-600 flex-shrink-0"></i>
                    <div>
                        <p class="font-bold">Buka Google Calendar Web</p>
                        <p class="text-[10px] text-zinc-400">Buat jadwal tanggal terpilih</p>
                    </div>
                </a>

                <a href="/calendar/feed.ics" download="agenda-kontrakan.ics"
                   class="p-3 rounded-xl bg-white dark:bg-zinc-800 border border-zinc-200 dark:border-zinc-700 hover:bg-zinc-50 dark:hover:bg-zinc-700/60 transition-colors flex items-center gap-2.5 text-zinc-800 dark:text-zinc-200">
                    <i data-lucide="download" class="w-4 h-4 text-emerald-600 flex-shrink-0"></i>
                    <div>
                        <p class="font-bold">Unduh File .ICS</p>
                        <p class="text-[10px] text-zinc-400">Import langsung ke kalender</p>
                    </div>
                </a>
            </div>

            <div class="pt-2 text-right">
                <button type="button" @click="googleModal = false" class="px-4 py-2 rounded-xl bg-zinc-100 hover:bg-zinc-200 dark:bg-zinc-800 dark:hover:bg-zinc-700 text-zinc-700 dark:text-zinc-200 font-semibold text-xs transition-colors cursor-pointer">
                    Tutup
                </button>
            </div>
        </div>
    </div>

</div>
