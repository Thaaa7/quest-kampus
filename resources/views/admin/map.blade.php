<x-layouts.admin title="Denah Lokasi QR" active="map">
    <div class="space-y-6 text-slate-100">
        {{-- Header & Switch Lantai --}}
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-white">Denah Lokasi QR FTK</h1>
                <p class="text-sm text-slate-400">Pilih ruangan lalu klik titik pada denah untuk menandai lokasi stiker QR.</p>
            </div>

            <div class="inline-flex rounded-lg bg-slate-900 p-1 border border-slate-800">
                <a href="{{ route('admin.map', ['lantai' => 1]) }}"
                   class="px-4 py-2 rounded-md text-sm font-semibold transition {{ $floor === 1 ? 'bg-emerald-600 text-white' : 'text-slate-400 hover:text-white' }}">
                    Lantai 1
                </a>
                <a href="{{ route('admin.map', ['lantai' => 2]) }}"
                   class="px-4 py-2 rounded-md text-sm font-semibold transition {{ $floor === 2 ? 'bg-emerald-600 text-white' : 'text-slate-400 hover:text-white' }}">
                    Lantai 2
                </a>
            </div>
        </div>

        {{-- Kartu Statistik Singkat --}}
        <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
            <div class="bg-slate-900/90 border border-slate-800 rounded-xl p-4">
                <div class="text-xs text-slate-400">Total Ruangan</div>
                <div class="text-2xl font-bold text-white mt-1">{{ $stats['total'] }}</div>
            </div>
            <div class="bg-slate-900/90 border border-emerald-900/60 rounded-xl p-4">
                <div class="text-xs text-emerald-400">QR Terpasang</div>
                <div class="text-2xl font-bold text-emerald-400 mt-1">{{ $stats['installed'] }}</div>
            </div>
            <div class="bg-slate-900/90 border border-rose-900/60 rounded-xl p-4">
                <div class="text-xs text-rose-400">Belum Ada QR</div>
                <div class="text-2xl font-bold text-rose-400 mt-1">{{ $stats['uninstalled'] }}</div>
            </div>
            <div class="bg-slate-900/90 border border-sky-900/60 rounded-xl p-4">
                <div class="text-xs text-sky-400">Sudah Dipetakan</div>
                <div class="text-2xl font-bold text-sky-400 mt-1">{{ $stats['mapped'] }}</div>
            </div>
        </div>

        @if (session('status'))
            <div class="bg-emerald-950/80 border border-emerald-700 text-emerald-200 px-4 py-3 rounded-xl text-sm">
                {{ session('status') }}
            </div>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            {{-- Panel Kiri: Daftar Ruangan & Form Simpan Titik --}}
            <div class="lg:col-span-4 space-y-4">
                <div class="bg-slate-900 border border-slate-800 rounded-xl p-4 space-y-3">
                    <div class="flex items-center justify-between">
                        <h2 class="font-semibold text-sm text-white">Daftar Ruangan (Lt. {{ $floor }})</h2>
                        <select id="filterStatus" class="bg-slate-950 border border-slate-700 text-xs rounded-lg px-2.5 py-1.5 text-slate-200">
                            <option value="all">Semua</option>
                            <option value="installed">QR Terpasang</option>
                            <option value="uninstalled">Belum Ada QR</option>
                            <option value="unmapped">Belum Punya Titik</option>
                        </select>
                    </div>

                    <input type="text" id="searchRoom" placeholder="Cari nama atau kode ruangan..."
                           class="w-full bg-slate-950 border border-slate-700 rounded-lg px-3 py-2 text-sm text-white placeholder-slate-500 focus:outline-none focus:border-emerald-500">

                    <div id="roomList" class="max-h-72 overflow-y-auto space-y-1.5 pr-1">
                        @foreach ($visibleRooms as $room)
                            @php
                                $hasPin = !is_null($room->map_x) && !is_null($room->map_y);
                            @endphp
                            <button type="button"
                                    class="room-item w-full text-left p-2.5 rounded-lg border border-slate-800 bg-slate-950/60 hover:border-slate-600 transition flex items-start justify-between gap-2"
                                    data-id="{{ $room->id }}"
                                    data-code="{{ $room->code }}"
                                    data-name="{{ $room->name }}"
                                    data-building="{{ $room->building->name ?? '-' }}"
                                    data-x="{{ $room->map_x }}"
                                    data-y="{{ $room->map_y }}"
                                    data-installed="{{ $room->qr_installed ? '1' : '0' }}"
                                    data-note="{{ $room->qr_location_note }}"
                                    data-update-url="{{ route('admin.map.update', $room) }}"
                                    data-reset-url="{{ route('admin.map.reset', $room) }}"
                                    data-edit-url="{{ route('admin.rooms.edit', $room) }}">
                                <div>
                                    <div class="text-xs font-mono text-slate-400">{{ $room->code }} • {{ $room->building->code ?? '' }}</div>
                                    <div class="text-sm font-medium text-white">{{ $room->name }}</div>
                                    @if ($room->qr_location_note)
                                        <div class="text-xs text-slate-400 mt-0.5">Letak: {{ $room->qr_location_note }}</div>
                                    @endif
                                </div>
                                <div class="flex flex-col items-end gap-1 shrink-0">
                                    @if ($room->qr_installed)
                                        <span class="px-2 py-0.5 text-[11px] font-semibold rounded bg-emerald-500/20 text-emerald-300 border border-emerald-500/40">Ada QR</span>
                                    @else
                                        <span class="px-2 py-0.5 text-[11px] font-semibold rounded bg-rose-500/20 text-rose-300 border border-rose-500/40">Belum QR</span>
                                    @endif

                                    @if ($hasPin)
                                        <span class="text-[10px] text-sky-400">● Tertandai</span>
                                    @else
                                        <span class="text-[10px] text-slate-500">○ Belum ditandai</span>
                                    @endif
                                </div>
                            </button>
                        @endforeach
                    </div>
                </div>

                {{-- Form Editor Titik Ruangan Terpilih --}}
                <div id="editorPanel" class="hidden bg-slate-900 border border-emerald-700/60 rounded-xl p-4 space-y-3">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <span id="edCode" class="text-xs font-mono text-emerald-400"></span>
                            <h3 id="edName" class="text-base font-bold text-white"></h3>
                            <p id="edBuilding" class="text-xs text-slate-400"></p>
                        </div>
                        <a id="edEditLink" href="#" class="text-xs text-sky-400 hover:underline">Detail / Cetak QR →</a>
                    </div>

                    <div class="text-xs bg-slate-950 border border-slate-800 rounded-lg p-2.5 text-slate-300">
                        Klik langsung pada gambar denah di sebelah kanan untuk menentukan posisi pin ruangan ini.
                    </div>

                    <form id="pinForm" method="POST" action="" class="space-y-3">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="floor" value="{{ $floor }}">
                        <input type="hidden" name="map_x" id="inputMapX">
                        <input type="hidden" name="map_y" id="inputMapY">

                        <div class="grid grid-cols-2 gap-2 text-xs">
                            <div class="bg-slate-950 border border-slate-800 rounded-lg px-3 py-2">
                                <span class="text-slate-500">Koordinat X:</span>
                                <span id="displayX" class="font-mono text-white ml-1">-</span>
                            </div>
                            <div class="bg-slate-950 border border-slate-800 rounded-lg px-3 py-2">
                                <span class="text-slate-500">Koordinat Y:</span>
                                <span id="displayY" class="font-mono text-white ml-1">-</span>
                            </div>
                        </div>

                        <label class="flex items-center gap-2.5 cursor-pointer bg-slate-950 border border-slate-800 rounded-lg p-2.5">
                            <input type="checkbox" name="qr_installed" id="inputQrInstalled" value="1"
                                   class="rounded border-slate-600 bg-slate-900 text-emerald-500 focus:ring-emerald-500">
                            <span class="text-sm text-slate-200">Stiker QR sudah terpasang di ruangan ini</span>
                        </label>

                        <div>
                            <label class="block text-xs text-slate-400 mb-1">Catatan Letak Stiker QR (opsional)</label>
                            <input type="text" name="qr_location_note" id="inputQrNote"
                                   placeholder="Contoh: Samping pintu masuk sebelah kanan"
                                   class="w-full bg-slate-950 border border-slate-700 rounded-lg px-3 py-2 text-sm text-white">
                        </div>

                        <div class="flex items-center gap-2 pt-1">
                            <button type="submit"
                                    class="flex-1 bg-emerald-600 hover:bg-emerald-500 text-white font-semibold text-sm py-2 px-4 rounded-lg transition">
                                Simpan Titik & Status
                            </button>
                        </div>
                    </form>

                    <form id="resetForm" method="POST" action="" class="hidden">
                        @csrf
                        @method('DELETE')
                        <button type="submit"
                                class="w-full text-xs text-rose-400 hover:text-rose-300 py-1.5 border border-rose-900/50 rounded-lg">
                            Hapus Pin dari Denah
                        </button>
                    </form>
                </div>
            </div>

            {{-- Panel Kanan: Kanvas Gambar Denah --}}
            <div class="lg:col-span-8 space-y-3">
                <div class="bg-slate-900 border border-slate-800 rounded-xl p-3">
                    <div class="flex flex-wrap items-center justify-between gap-2 mb-3 px-1">
                        <div class="flex items-center gap-4 text-xs">
                            <span class="flex items-center gap-1.5 text-slate-300">
                                <span class="w-3 h-3 rounded-full bg-emerald-500 inline-block ring-2 ring-emerald-300/40"></span>
                                QR Terpasang
                            </span>
                            <span class="flex items-center gap-1.5 text-slate-300">
                                <span class="w-3 h-3 rounded-full bg-rose-500 inline-block ring-2 ring-rose-300/40"></span>
                                Belum Ada QR
                            </span>
                            <span class="flex items-center gap-1.5 text-slate-300">
                                <span class="w-3 h-3 rounded-full bg-amber-400 inline-block ring-2 ring-amber-200"></span>
                                Sedang Dipilih
                            </span>
                        </div>
                        <span id="mapHint" class="text-xs text-slate-400">Pilih ruangan di kiri untuk menempatkan pin</span>
                    </div>

                    {{-- Container Denah --}}
                    <div id="mapCanvas" class="relative w-full overflow-hidden rounded-lg border border-slate-700 bg-white select-none">
                        <img src="{{ asset('img_denah/denah_' . $floor . '.png') }}"
                             onerror="if(!this.dataset.triedJpg){this.dataset.triedJpg='1';this.src='{{ asset('img_denah/denah_' . $floor . '.jpg') }}';}"
                             alt="Denah FTK Lantai {{ $floor }}"
                             class="w-full h-auto block pointer-events-none">

                        {{-- Render Pin Ruangan yang Sudah Punya Koordinat --}}
                        @foreach ($visibleRooms as $room)
                            @if (!is_null($room->map_x) && !is_null($room->map_y) && (int) $room->floor === $floor)
                                <button type="button"
                                        data-pin-id="{{ $room->id }}"
                                        style="left: {{ $room->map_x }}%; top: {{ $room->map_y }}%;"
                                        title="{{ $room->code }} - {{ $room->name }} ({{ $room->qr_installed ? 'QR Terpasang' : 'Belum Ada QR' }})"
                                        class="map-pin group absolute -translate-x-1/2 -translate-y-1/2 z-10 focus:outline-none">
                                    <span class="pin-dot flex items-center justify-center w-6 h-6 rounded-full text-[10px] font-bold text-white shadow-lg border-2 border-white transition-transform group-hover:scale-125
                                        {{ $room->qr_installed ? 'bg-emerald-600' : 'bg-rose-600' }}">
                                        QR
                                    </span>
                                    <span class="hidden group-hover:block absolute left-1/2 -translate-x-1/2 bottom-full mb-1.5 whitespace-nowrap bg-slate-950 text-white text-[11px] px-2 py-1 rounded shadow-lg border border-slate-700 z-20">
                                        {{ $room->name }} — {{ $room->qr_installed ? 'Terpasang' : 'Belum QR' }}
                                    </span>
                                </button>
                            @endif
                        @endforeach

                        {{-- Pin Preview Sementara Saat Admin Klik Denah --}}
                        <div id="previewPin"
                             class="hidden absolute -translate-x-1/2 -translate-y-1/2 z-20 pointer-events-none">
                            <span class="flex items-center justify-center w-7 h-7 rounded-full bg-amber-400 text-slate-950 text-[10px] font-extrabold shadow-xl border-2 border-slate-950 animate-bounce">
                                NEW
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const roomItems = document.querySelectorAll('.room-item');
            const mapPins = document.querySelectorAll('.map-pin');
            const mapCanvas = document.getElementById('mapCanvas');
            const previewPin = document.getElementById('previewPin');
            const editorPanel = document.getElementById('editorPanel');
            const mapHint = document.getElementById('mapHint');

            const edCode = document.getElementById('edCode');
            const edName = document.getElementById('edName');
            const edBuilding = document.getElementById('edBuilding');
            const edEditLink = document.getElementById('edEditLink');
            const pinForm = document.getElementById('pinForm');
            const resetForm = document.getElementById('resetForm');
            const inputMapX = document.getElementById('inputMapX');
            const inputMapY = document.getElementById('inputMapY');
            const displayX = document.getElementById('displayX');
            const displayY = document.getElementById('displayY');
            const inputQrInstalled = document.getElementById('inputQrInstalled');
            const inputQrNote = document.getElementById('inputQrNote');

            let selectedRoom = null;

            function selectRoom(btn) {
                selectedRoom = btn;

                roomItems.forEach(item => item.classList.remove('ring-2', 'ring-amber-400', 'border-amber-400'));
                btn.classList.add('ring-2', 'ring-amber-400', 'border-amber-400');

                mapPins.forEach(pin => {
                    const dot = pin.querySelector('.pin-dot');
                    dot.classList.remove('ring-4', 'ring-amber-400', 'scale-125');
                    if (pin.dataset.pinId === btn.dataset.id) {
                        dot.classList.add('ring-4', 'ring-amber-400', 'scale-125');
                    }
                });

                editorPanel.classList.remove('hidden');
                previewPin.classList.add('hidden');
                mapCanvas.classList.add('cursor-crosshair');
                mapHint.textContent = `Mode Tandai Aktif: Klik lokasi "${btn.dataset.name}" pada denah`;
                mapHint.classList.replace('text-slate-400', 'text-amber-400');

                edCode.textContent = btn.dataset.code;
                edName.textContent = btn.dataset.name;
                edBuilding.textContent = btn.dataset.building;
                edEditLink.href = btn.dataset.editUrl;
                pinForm.action = btn.dataset.updateUrl;
                resetForm.action = btn.dataset.resetUrl;

                const x = btn.dataset.x;
                const y = btn.dataset.y;
                inputMapX.value = x || '';
                inputMapY.value = y || '';
                displayX.textContent = x ? `${x}%` : 'Belum diatur';
                displayY.textContent = y ? `${y}%` : 'Belum diatur';

                if (x && y) {
                    resetForm.classList.remove('hidden');
                } else {
                    resetForm.classList.add('hidden');
                }

                inputQrInstalled.checked = btn.dataset.installed === '1';
                inputQrNote.value = btn.dataset.note || '';
            }

            roomItems.forEach(btn => {
                btn.addEventListener('click', () => selectRoom(btn));
            });

            mapPins.forEach(pin => {
                pin.addEventListener('click', (e) => {
                    e.stopPropagation();
                    const matchingBtn = document.querySelector(`.room-item[data-id="${pin.dataset.pinId}"]`);
                    if (matchingBtn) {
                        selectRoom(matchingBtn);
                        matchingBtn.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                    }
                });
            });

            mapCanvas.addEventListener('click', (e) => {
                if (!selectedRoom) return;

                const rect = mapCanvas.getBoundingClientRect();
                const x = (((e.clientX - rect.left) / rect.width) * 100).toFixed(2);
                const y = (((e.clientY - rect.top) / rect.height) * 100).toFixed(2);

                inputMapX.value = x;
                inputMapY.value = y;
                displayX.textContent = `${x}%`;
                displayY.textContent = `${y}%`;

                previewPin.style.left = `${x}%`;
                previewPin.style.top = `${y}%`;
                previewPin.classList.remove('hidden');
            });

            const searchInput = document.getElementById('searchRoom');
            const filterSelect = document.getElementById('filterStatus');

            function applyFilters() {
                const keyword = searchInput.value.toLowerCase();
                const status = filterSelect.value;

                roomItems.forEach(item => {
                    const text = `${item.dataset.code} ${item.dataset.name} ${item.dataset.building}`.toLowerCase();
                    const matchesText = text.includes(keyword);

                    let matchesStatus = true;
                    if (status === 'installed') matchesStatus = item.dataset.installed === '1';
                    if (status === 'uninstalled') matchesStatus = item.dataset.installed === '0';
                    if (status === 'unmapped') matchesStatus = !item.dataset.x || !item.dataset.y;

                    item.classList.toggle('hidden', !(matchesText && matchesStatus));
                });
            }

            searchInput.addEventListener('input', applyFilters);
            filterSelect.addEventListener('change', applyFilters);
        });
    </script>
</x-layouts.admin>