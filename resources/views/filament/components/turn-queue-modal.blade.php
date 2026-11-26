<div class="space-y-4">
    <div class="overflow-x-auto rounded-lg border border-gray-200 dark:border-gray-700">
        <table class="w-full text-left text-sm text-gray-600 dark:text-gray-300">
            <thead class="bg-gray-50 text-xs uppercase text-gray-700 dark:bg-gray-800 dark:text-gray-400">
                <tr>
                    <th scope="col" class="px-4 py-3 text-center">Urutan</th>
                    <th scope="col" class="px-4 py-3">Nama Penghuni</th>
                    <th scope="col" class="px-4 py-3 text-center">Poin Giliran</th>
                    <th scope="col" class="px-4 py-3">Terakhir Membeli</th>
                    <th scope="col" class="px-4 py-3 text-center">Status</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                @forelse ($ranking as $index => $user)
                    <tr class="{{ $index === 0 ? 'bg-amber-50 dark:bg-amber-950/30 font-medium text-amber-900 dark:text-amber-200' : 'hover:bg-gray-50 dark:hover:bg-gray-800/50' }}">
                        <td class="px-4 py-3 text-center font-bold">
                            #{{ $index + 1 }}
                        </td>
                        <td class="px-4 py-3 flex items-center gap-2">
                            <span>{{ $user->name }}</span>
                            @if ($index === 0)
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold bg-amber-200 text-amber-900 dark:bg-amber-800 dark:text-amber-100">
                                    Giliran Beli
                                </span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-center">
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-blue-100 text-blue-800 dark:bg-blue-900 dark:text-blue-200">
                                {{ (int) ($user->pivot->turn_points ?? 0) }} pts
                            </span>
                        </td>
                        <td class="px-4 py-3 text-xs">
                            @if ($user->pivot->last_purchased_at)
                                {{ \Carbon\Carbon::parse($user->pivot->last_purchased_at)->format('d M Y H:i') }}
                            @else
                                <span class="text-gray-400 italic">Belum pernah</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-center">
                            @if ($index === 0)
                                <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-bold bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200">
                                    Prioritas 1
                                </span>
                            @else
                                <span class="text-gray-400 text-xs">Menunggu</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-4 py-6 text-center text-gray-500 italic">
                            Belum ada anggota yang terdaftar di cluster ini.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
