<div x-data="{ 
    newReportModal: false, 
    updateModal: false, 
    selectedTask: null,
    editTaskModal: false,
    deleteTaskModal: false,
    editTask: {
        id: '',
        title: '',
        category: 'GENERAL',
        description: '',
        cost_estimate: 0,
        actual_cost: 0,
        status: 'OPEN',
        assignee_id: '',
        date: ''
    },
    openEdit(task) {
        this.selectedTask = task;
        this.editTask = {
            id: task.id,
            title: task.title,
            category: task.category || 'GENERAL',
            description: task.description || '',
            cost_estimate: task.cost_estimate || 0,
            actual_cost: task.actual_cost || 0,
            status: task.status || 'OPEN',
            assignee_id: task.assignee_id || '',
            date: task.date || ''
        };
        this.editTaskModal = true;
    },
    openDelete(task) {
        this.selectedTask = task;
        this.deleteTaskModal = true;
    }
}" class="space-y-6">

    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-6 border-b border-zinc-200">
        <div>
            <div class="flex items-center gap-2 mb-1.5 flex-wrap">
                <span class="text-[11px] font-mono uppercase tracking-wider text-rose-700 font-semibold px-2 py-0.5 rounded bg-rose-50 border border-rose-200">
                    Pemeliharaan
                </span>
                <span class="text-xs text-zinc-400 font-mono">Lapor & Pantau Fasilitas</span>
                <?php if ($isAdmin): ?>
                <span class="text-[11px] font-mono font-bold px-2 py-0.5 rounded bg-zinc-900 text-white flex items-center gap-1">
                    <i data-lucide="shield-check" class="w-3 h-3"></i>
                    <span>Akses Penuh Admin</span>
                </span>
                <?php endif; ?>
            </div>
            <h1 class="text-2xl font-bold text-zinc-900 tracking-tight">Perbaikan Fasilitas Kontrakan</h1>
            <p class="text-xs sm:text-sm text-zinc-500 mt-0.5">
                Catat kerusakan fasilitas (keran bocor, lampu mati, pompa air, genteng), pantau penanganan, dan estimasi biaya perbaikan.
            </p>
        </div>

        <button @click="newReportModal = true" class="inline-flex items-center gap-2 px-3.5 py-2 rounded-lg bg-zinc-900 hover:bg-zinc-800 text-white font-semibold text-xs transition-colors shadow-sm self-start sm:self-auto cursor-pointer">
            <i data-lucide="plus" class="w-4 h-4"></i>
            <span>Lapor Kerusakan</span>
        </button>
    </div>

    <!-- Tasks Grid -->
    <?php if (empty($tasks)): ?>
    <div class="p-12 text-center rounded-xl bg-white border border-zinc-200/80 shadow-xs">
        <i data-lucide="check-circle" class="w-8 h-8 text-emerald-600 mx-auto mb-3"></i>
        <h3 class="text-sm font-bold text-zinc-800">Semua Fasilitas Dalam Kondisi Baik</h3>
        <p class="text-xs text-zinc-500 mt-1 max-w-sm mx-auto">Tidak ada laporan kerusakan atau perbaikan yang sedang berjalan saat ini.</p>
    </div>
    <?php else: ?>
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
        <?php foreach ($tasks as $task): ?>
        <?php 
            $status = $task['status'];
            $isResolved = ($status === 'RESOLVED');
            $isInProgress = ($status === 'IN_PROGRESS');
            $canManage = (!empty($isAdmin) || $task['reporter_id'] === $currentUid);
        ?>
        <div class="p-5 rounded-xl bg-white border border-zinc-200/80 shadow-xs flex flex-col justify-between transition-all group">
            <div>
                <div class="flex items-start justify-between gap-3 mb-3">
                    <span class="inline-block px-2 py-0.5 rounded text-[10px] font-mono font-bold bg-zinc-100 text-zinc-700 border border-zinc-200 uppercase">
                        <?= e($task['category']) ?>
                    </span>

                    <div class="flex items-center gap-1.5">
                        <?php if ($isResolved): ?>
                        <span class="px-2 py-0.5 rounded text-[10px] font-mono font-bold bg-emerald-50 text-emerald-700 border border-emerald-200 uppercase">Selesai</span>
                        <?php elseif ($isInProgress): ?>
                        <span class="px-2 py-0.5 rounded text-[10px] font-mono font-bold bg-amber-50 text-amber-700 border border-amber-200 uppercase">Dikerjakan</span>
                        <?php else: ?>
                        <span class="px-2 py-0.5 rounded text-[10px] font-mono font-bold bg-rose-50 text-rose-700 border border-rose-200 uppercase">Perlu Tangani</span>
                        <?php endif; ?>

                        <?php if ($canManage): ?>
                        <div class="flex items-center gap-1 ml-1 border-l border-zinc-200 pl-2">
                            <button type="button" 
                                    @click="openEdit(<?= htmlspecialchars(json_encode($task), ENT_QUOTES, 'UTF-8') ?>)"
                                    class="p-1 rounded text-zinc-400 hover:text-zinc-900 hover:bg-zinc-100 transition-colors cursor-pointer"
                                    title="Edit Laporan">
                                <i data-lucide="edit-3" class="w-3.5 h-3.5"></i>
                            </button>
                            <button type="button" 
                                    @click="openDelete(<?= htmlspecialchars(json_encode($task), ENT_QUOTES, 'UTF-8') ?>)"
                                    class="p-1 rounded text-zinc-400 hover:text-rose-600 hover:bg-rose-50 transition-colors cursor-pointer"
                                    title="Hapus Laporan">
                                <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                            </button>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>

                <h3 class="font-bold text-base text-zinc-900"><?= e($task['title']) ?></h3>
                <p class="text-xs text-zinc-600 mt-1 leading-relaxed"><?= e($task['description'] ?: 'Tidak ada deskripsi rinci.') ?></p>

                <div class="mt-4 pt-3 border-t border-zinc-100 space-y-1.5 text-xs font-mono text-zinc-500">
                    <div class="flex justify-between">
                        <span>Pelapor:</span>
                        <span class="text-zinc-800 font-semibold"><?= e($task['reporter_name']) ?></span>
                    </div>
                    <?php if (!empty($task['assignee_name'])): ?>
                    <div class="flex justify-between">
                        <span>Ditugaskan ke:</span>
                        <span class="text-zinc-900 font-semibold"><?= e($task['assignee_name']) ?></span>
                    </div>
                    <?php endif; ?>
                    <div class="flex justify-between">
                        <span>Estimasi Biaya:</span>
                        <span class="text-zinc-800"><?= formatRupiah($task['cost_estimate']) ?></span>
                    </div>
                    <?php if ($task['actual_cost'] > 0): ?>
                    <div class="flex justify-between">
                        <span>Biaya Riil:</span>
                        <span class="text-emerald-700 font-bold"><?= formatRupiah($task['actual_cost']) ?></span>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Action Button: Quick Update Status -->
            <div class="mt-4 pt-3 border-t border-zinc-100">
                <button 
                    @click="selectedTask = <?= htmlspecialchars(json_encode($task), ENT_QUOTES, 'UTF-8') ?>; updateModal = true"
                    class="w-full py-2 px-3 rounded-lg bg-zinc-50 hover:bg-zinc-100 border border-zinc-200 text-xs font-semibold text-zinc-700 transition-colors flex items-center justify-center gap-1.5 cursor-pointer">
                    <i data-lucide="refresh-cw" class="w-3.5 h-3.5"></i>
                    <span><?= $isResolved ? 'Ubah Status / Buka Kembali' : 'Update Status / Selesai' ?></span>
                </button>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <!-- Modal Lapor Kerusakan Baru -->
    <div x-cloak x-show="newReportModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-zinc-900/50 backdrop-blur-xs">
        <div @click.away="newReportModal = false" class="w-full max-w-md bg-white border border-zinc-200 rounded-xl p-6 shadow-xl">
            <div class="flex items-center justify-between mb-4 pb-3 border-b border-zinc-100">
                <h3 class="font-bold text-zinc-900 text-sm">Lapor Kerusakan Fasilitas</h3>
                <button @click="newReportModal = false" class="text-zinc-400 hover:text-zinc-700 cursor-pointer">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>

            <form action="/maintenance/store" method="POST" class="space-y-4">
                <?= csrf_field() ?>
                <div>
                    <label for="title" class="block text-[11px] font-mono font-semibold text-zinc-500 uppercase tracking-wider mb-1">Nama Fasilitas yang Rusak</label>
                    <input type="text" id="title" name="title" required placeholder="misal: Keran kamar mandi belakang bocor"
                        class="w-full px-3 py-2 rounded-lg bg-white border border-zinc-300 text-zinc-900 text-xs focus:border-zinc-900 focus:outline-none">
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="category" class="block text-[11px] font-mono font-semibold text-zinc-500 uppercase tracking-wider mb-1">Kategori</label>
                        <select id="category" name="category" class="w-full px-3 py-2 rounded-lg bg-white border border-zinc-300 text-zinc-900 text-xs focus:border-zinc-900 focus:outline-none">
                            <option value="PLUMBING">Pipa / Air / Keran</option>
                            <option value="ELECTRICITY">Kelistrikan / Lampu</option>
                            <option value="ROOF">Atap / Genteng</option>
                            <option value="DOOR_LOCK">Kunci / Pintu</option>
                            <option value="ELECTRONICS">Elektronik / Kulkas</option>
                            <option value="GENERAL">Umum</option>
                        </select>
                    </div>
                    <div>
                        <label for="cost_estimate" class="block text-[11px] font-mono font-semibold text-zinc-500 uppercase tracking-wider mb-1">Estimasi Biaya (Rp)</label>
                        <input type="number" id="cost_estimate" name="cost_estimate" value="50000" min="0"
                            class="w-full px-3 py-2 rounded-lg bg-white border border-zinc-300 text-zinc-900 font-mono text-xs focus:border-zinc-900 focus:outline-none">
                    </div>
                </div>

                <div>
                    <label for="assignee_id" class="block text-[11px] font-mono font-semibold text-zinc-500 uppercase tracking-wider mb-1">Tugaskan ke Penghuni (Opsional)</label>
                    <select id="assignee_id" name="assignee_id" class="w-full px-3 py-2 rounded-lg bg-white border border-zinc-300 text-zinc-900 text-xs focus:border-zinc-900 focus:outline-none">
                        <option value="">-- Bebas / Siapa saja --</option>
                        <?php foreach ($members as $m): ?>
                        <option value="<?= e($m['uid']) ?>"><?= e($m['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label for="description" class="block text-[11px] font-mono font-semibold text-zinc-500 uppercase tracking-wider mb-1">Deskripsi Kerusakan</label>
                    <textarea id="description" name="description" rows="2" placeholder="Jelaskan detail posisi atau penyebab kerusakan..."
                        class="w-full px-3 py-2 rounded-lg bg-white border border-zinc-300 text-zinc-900 text-xs focus:border-zinc-900 focus:outline-none"></textarea>
                </div>

                <div class="pt-2 flex gap-2">
                    <button type="button" @click="newReportModal = false" class="flex-1 py-2 rounded-lg bg-zinc-100 hover:bg-zinc-200 text-zinc-700 font-semibold text-xs cursor-pointer">Batal</button>
                    <button type="submit" class="flex-1 py-2 rounded-lg bg-zinc-900 hover:bg-zinc-800 text-white font-semibold text-xs shadow-sm cursor-pointer">Kirim Laporan</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Quick Update Status Penanganan -->
    <div x-cloak x-show="updateModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-zinc-900/50 backdrop-blur-xs">
        <div @click.away="updateModal = false" class="w-full max-w-md bg-white border border-zinc-200 rounded-xl p-6 shadow-xl">
            <div class="flex items-center justify-between mb-4 pb-3 border-b border-zinc-100">
                <h3 class="font-bold text-zinc-900 text-sm">Update Status Penanganan</h3>
                <button @click="updateModal = false" class="text-zinc-400 hover:text-zinc-700 cursor-pointer">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>

            <form action="/maintenance/status" method="POST" class="space-y-4">
                <?= csrf_field() ?>
                <input type="hidden" name="task_id" :value="selectedTask ? selectedTask.id : ''">

                <div>
                    <label class="block text-[11px] font-mono font-semibold text-zinc-500 uppercase tracking-wider mb-1">Kerusakan</label>
                    <p class="text-xs font-bold text-zinc-900 p-2.5 rounded-lg bg-zinc-50 border border-zinc-200" x-text="selectedTask ? selectedTask.title : ''"></p>
                </div>

                <div>
                    <label for="status" class="block text-[11px] font-mono font-semibold text-zinc-500 uppercase tracking-wider mb-1">Status Penanganan</label>
                    <select id="status" name="status" class="w-full px-3 py-2 rounded-lg bg-white border border-zinc-300 text-zinc-900 text-xs focus:border-zinc-900 focus:outline-none">
                        <option value="OPEN">Perlu Penanganan (Open)</option>
                        <option value="IN_PROGRESS">Sedang Dikerjakan / Belanja Alat</option>
                        <option value="RESOLVED">Selesai Diperbaiki (Resolved)</option>
                    </select>
                </div>

                <div>
                    <label for="actual_cost" class="block text-[11px] font-mono font-semibold text-zinc-500 uppercase tracking-wider mb-1">Biaya Riil Dikeluarkan (Rp)</label>
                    <input type="number" id="actual_cost" name="actual_cost" placeholder="0 jika gratis"
                        class="w-full px-3 py-2 rounded-lg bg-white border border-zinc-300 text-zinc-900 font-mono text-xs focus:border-zinc-900 focus:outline-none">
                    <p class="text-[11px] text-zinc-400 mt-1 font-mono">Dapat direimburse dari Kas Kontrakan jika disepakati bersama.</p>
                </div>

                <div class="pt-2 flex gap-2">
                    <button type="button" @click="updateModal = false" class="flex-1 py-2 rounded-lg bg-zinc-100 hover:bg-zinc-200 text-zinc-700 font-semibold text-xs cursor-pointer">Batal</button>
                    <button type="submit" class="flex-1 py-2 rounded-lg bg-zinc-900 hover:bg-zinc-800 text-white font-semibold text-xs shadow-sm cursor-pointer">Simpan Update</button>
                </div>
            </form>
        </div>
    </div>

    <!-- ========================================================================= -->
    <!-- MODAL EDIT LENGKAP LAPORAN FASILITAS (ADMIN & PELAPOR)                     -->
    <!-- ========================================================================= -->
    <div x-cloak x-show="editTaskModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-zinc-900/50 backdrop-blur-xs">
        <div @click.away="editTaskModal = false" class="w-full max-w-lg bg-white border border-zinc-200 rounded-2xl p-6 shadow-2xl overflow-y-auto max-h-[90vh]">
            <div class="flex items-center justify-between mb-4 pb-3 border-b border-zinc-100">
                <div class="flex items-center gap-2">
                    <span class="p-2 rounded-lg bg-zinc-900 text-white">
                        <i data-lucide="edit-3" class="w-4 h-4"></i>
                    </span>
                    <div>
                        <h3 class="font-bold text-zinc-900 text-sm">Edit Data Laporan Fasilitas</h3>
                        <p class="text-xs text-zinc-500">Perbarui informasi kerusakan, estimasi biaya, atau penanggung jawab.</p>
                    </div>
                </div>
                <button type="button" @click="editTaskModal = false" class="text-zinc-400 hover:text-zinc-700 cursor-pointer">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>

            <form action="/maintenance/update" method="POST" class="space-y-4">
                <?= csrf_field() ?>
                <input type="hidden" name="task_id" :value="editTask.id">

                <div>
                    <label class="block text-[11px] font-mono font-semibold text-zinc-500 uppercase tracking-wider mb-1">Nama Fasilitas / Kerusakan</label>
                    <input type="text" name="title" x-model="editTask.title" required
                           class="w-full px-3 py-2 rounded-lg bg-white border border-zinc-300 text-zinc-900 text-xs font-semibold focus:border-zinc-900 focus:outline-none">
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[11px] font-mono font-semibold text-zinc-500 uppercase tracking-wider mb-1">Kategori</label>
                        <select name="category" x-model="editTask.category"
                                class="w-full px-3 py-2 rounded-lg bg-white border border-zinc-300 text-zinc-900 text-xs focus:border-zinc-900 focus:outline-none">
                            <option value="PLUMBING">Pipa / Air / Keran</option>
                            <option value="ELECTRICITY">Kelistrikan / Lampu</option>
                            <option value="ROOF">Atap / Genteng</option>
                            <option value="DOOR_LOCK">Kunci / Pintu</option>
                            <option value="ELECTRONICS">Elektronik / Kulkas</option>
                            <option value="GENERAL">Umum</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[11px] font-mono font-semibold text-zinc-500 uppercase tracking-wider mb-1">Status Penanganan</label>
                        <select name="status" x-model="editTask.status"
                                class="w-full px-3 py-2 rounded-lg bg-white border border-zinc-300 text-zinc-900 text-xs font-semibold focus:border-zinc-900 focus:outline-none">
                            <option value="OPEN">Perlu Penanganan (Open)</option>
                            <option value="IN_PROGRESS">Sedang Dikerjakan (In Progress)</option>
                            <option value="RESOLVED">Selesai (Resolved)</option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[11px] font-mono font-semibold text-zinc-500 uppercase tracking-wider mb-1">Estimasi Biaya (Rp)</label>
                        <input type="number" name="cost_estimate" x-model="editTask.cost_estimate" min="0"
                               class="w-full px-3 py-2 rounded-lg bg-white border border-zinc-300 text-zinc-900 text-xs font-mono font-bold focus:border-zinc-900 focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-[11px] font-mono font-semibold text-zinc-500 uppercase tracking-wider mb-1">Biaya Riil Dikeluarkan (Rp)</label>
                        <input type="number" name="actual_cost" x-model="editTask.actual_cost" min="0"
                               class="w-full px-3 py-2 rounded-lg bg-white border border-zinc-300 text-zinc-900 text-xs font-mono font-bold focus:border-zinc-900 focus:outline-none">
                    </div>
                </div>

                <div>
                    <label class="block text-[11px] font-mono font-semibold text-zinc-500 uppercase tracking-wider mb-1">Ditugaskan ke Penghuni</label>
                    <select name="assignee_id" x-model="editTask.assignee_id"
                            class="w-full px-3 py-2 rounded-lg bg-white border border-zinc-300 text-zinc-900 text-xs focus:border-zinc-900 focus:outline-none">
                        <option value="">-- Bebas / Siapa saja --</option>
                        <?php foreach ($members as $m): ?>
                        <option value="<?= e($m['uid']) ?>"><?= e($m['name']) ?> (@<?= e($m['username']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label class="block text-[11px] font-mono font-semibold text-zinc-500 uppercase tracking-wider mb-1">Deskripsi Kerusakan</label>
                    <textarea name="description" x-model="editTask.description" rows="3"
                              class="w-full px-3 py-2 rounded-lg bg-white border border-zinc-300 text-zinc-900 text-xs focus:border-zinc-900 focus:outline-none"></textarea>
                </div>

                <div class="pt-2 flex gap-2">
                    <button type="button" @click="editTaskModal = false" class="flex-1 py-2 rounded-lg bg-zinc-100 hover:bg-zinc-200 text-zinc-700 font-semibold text-xs cursor-pointer">
                        Batal
                    </button>
                    <button type="submit" class="flex-1 py-2 rounded-lg bg-zinc-900 hover:bg-zinc-800 text-white font-semibold text-xs shadow-sm cursor-pointer">
                        Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- ========================================================================= -->
    <!-- MODAL HAPUS LAPORAN FASILITAS (ADMIN & PELAPOR)                           -->
    <!-- ========================================================================= -->
    <div x-show="deleteTaskModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-zinc-900/50 backdrop-blur-xs">
        <div @click.away="deleteTaskModal = false" class="w-full max-w-sm bg-white border border-zinc-200 rounded-2xl p-6 shadow-2xl">
            <div class="flex items-center gap-3 mb-4">
                <div class="p-2.5 rounded-xl bg-rose-50 text-rose-600 border border-rose-200">
                    <i data-lucide="alert-triangle" class="w-5 h-5"></i>
                </div>
                <div>
                    <h3 class="font-bold text-zinc-900 text-sm">Hapus Laporan?</h3>
                    <p class="text-xs text-zinc-500" x-text="'Yakin menghapus laporan ' + (selectedTask ? selectedTask.title : '') + '?'"></p>
                </div>
            </div>
            <p class="text-xs text-zinc-600 mb-5 bg-zinc-50 p-3 rounded-lg border border-zinc-200">
                Laporan kerusakan fasilitas ini akan dihapus permanen dari sistem.
            </p>
            <form action="/maintenance/delete" method="POST" class="flex gap-2">
                <?= csrf_field() ?>
                <input type="hidden" name="task_id" :value="selectedTask ? selectedTask.id : ''">
                <button type="button" @click="deleteTaskModal = false" class="flex-1 py-2 rounded-lg bg-zinc-100 hover:bg-zinc-200 text-zinc-700 font-semibold text-xs cursor-pointer">
                    Batal
                </button>
                <button type="submit" class="flex-1 py-2 rounded-lg bg-rose-600 hover:bg-rose-700 text-white font-semibold text-xs shadow-sm cursor-pointer">
                    Ya, Hapus
                </button>
            </form>
        </div>
    </div>

</div>
