<div class="space-y-7">
    @php
        $statusLabels = ['improved' => 'Meningkat', 'no_change' => 'Tidak berubah', 'declined' => 'Menurun', 'monitoring' => 'Dipantau'];
        $statusClasses = ['improved' => 'bg-emerald-50 text-emerald-700 border-emerald-200', 'no_change' => 'bg-slate-50 text-slate-700 border-slate-200', 'declined' => 'bg-red-50 text-red-700 border-red-200', 'monitoring' => 'bg-amber-50 text-amber-700 border-amber-200'];
    @endphp

    <header class="flex flex-wrap items-start justify-between gap-4">
        <div>
            @if($selectedWebsite)
                <p class="text-xs font-semibold uppercase tracking-[.18em] text-indigo-600">Ruang kerja website</p>
                <h1 class="text-3xl font-bold mt-2 text-[var(--text-primary)]">{{ $selectedWebsite->name }}</h1>
                <p class="text-sm text-[var(--text-tertiary)] mt-1">Semua catatan di bawah hanya milik website ini.</p>
            @else
                <p class="text-xs font-semibold uppercase tracking-[.18em] text-indigo-600">SEO journal</p>
                <h1 class="text-3xl font-bold mt-2 text-[var(--text-primary)]">Website Tracking</h1>
                <p class="text-sm text-[var(--text-tertiary)] mt-1">Pilih satu website untuk membuka riwayat optimasinya.</p>
            @endif
        </div>
        <button wire:click="openWebsiteCreate" class="btn-primary">+ Tambah Website</button>
    </header>

    @if($showWebsiteForm)
        <section class="bg-[var(--color-surface)] border border-indigo-200 rounded-2xl p-5 shadow-sm">
            <div class="flex items-center justify-between mb-4"><h2 class="text-lg font-semibold">{{ $editingWebsiteId ? 'Edit Website' : 'Website Baru' }}</h2><button wire:click="$set('showWebsiteForm', false)" aria-label="Tutup" class="text-xl text-[var(--text-tertiary)]">&times;</button></div>
            <form wire:submit="saveWebsite" class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div><label class="wp-form-label" for="website-name">Nama website</label><input id="website-name" wire:model="websiteName" class="wp-form-input" placeholder="Website Klien A" autofocus>@error('websiteName')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror</div>
                <div><label class="wp-form-label" for="website-url">URL website</label><input id="website-url" type="url" wire:model="websiteUrl" class="wp-form-input" placeholder="https://contoh.com">@error('websiteUrl')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror</div>
                <div class="md:col-span-2"><label class="wp-form-label" for="website-description">Catatan singkat</label><textarea id="website-description" wire:model="websiteDescription" class="wp-form-input" rows="2" placeholder="Target SEO atau catatan umum"></textarea></div>
                <div class="md:col-span-2 flex justify-end gap-3"><button type="button" wire:click="$set('showWebsiteForm', false)" class="btn-secondary">Batal</button><button class="btn-primary" type="submit">Simpan Website</button></div>
            </form>
        </section>
    @endif

    @if(! $selectedWebsite)
        @if($websites->isEmpty())
            <section class="bg-[var(--color-surface)] border border-dashed border-[var(--color-border)] rounded-2xl p-12 text-center"><h2 class="text-xl font-semibold">Belum ada website</h2><p class="text-sm text-[var(--text-tertiary)] mt-2">Buat ruang tracking pertama untuk menyimpan progress SEO tanpa tercampur.</p><button wire:click="openWebsiteCreate" class="btn-primary mt-5">Tambah Website Pertama</button></section>
        @else
            <section aria-labelledby="website-list-title">
                <div class="flex items-end justify-between mb-3"><div><h2 id="website-list-title" class="text-lg font-semibold">Pilih website</h2><p class="text-sm text-[var(--text-tertiary)]">{{ $websites->count() }} ruang tracking tersimpan</p></div></div>
                <div class="divide-y divide-[var(--color-border)] bg-[var(--color-surface)] border border-[var(--color-border)] rounded-2xl overflow-hidden">
                    @foreach($websites as $website)
                        <button wire:click="selectTracker({{ $website->id }})" class="w-full text-left p-5 sm:p-6 hover:bg-indigo-50/40 focus:bg-indigo-50/40 focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-indigo-500 transition flex items-center gap-4">
                            <span class="w-11 h-11 shrink-0 rounded-xl bg-indigo-100 text-indigo-700 flex items-center justify-center font-bold">{{ strtoupper(substr($website->name, 0, 1)) }}</span>
                            <span class="min-w-0 flex-1"><strong class="block text-base truncate">{{ $website->name }}</strong><span class="block text-sm text-indigo-600 truncate mt-1">{{ $website->url }}</span><span class="block text-xs text-[var(--text-tertiary)] mt-2">{{ $website->entries_count }} update @if($website->latestEntry) · terakhir {{ $website->latestEntry->tracked_at->translatedFormat('d M Y') }} @endif</span></span>
                            <span class="text-[var(--text-tertiary)] text-xl" aria-hidden="true">→</span>
                        </button>
                    @endforeach
                </div>
            </section>
        @endif
    @else
        <section class="bg-[var(--color-surface)] border border-[var(--color-border)] rounded-2xl p-5 sm:p-7">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div class="min-w-0"><button wire:click="$set('selectedTrackerId', null)" class="text-sm text-indigo-600 hover:underline">← Semua website</button><a href="{{ $selectedWebsite->url }}" target="_blank" rel="noopener noreferrer" class="block text-sm text-indigo-600 truncate mt-4">{{ $selectedWebsite->url }}</a>@if($selectedWebsite->description)<p class="text-sm text-[var(--text-secondary)] mt-2">{{ $selectedWebsite->description }}</p>@endif</div>
                <div class="flex gap-2 shrink-0"><button wire:click="openWebsiteEdit({{ $selectedWebsite->id }})" class="btn-secondary">Edit website</button><button wire:click="deleteWebsite({{ $selectedWebsite->id }})" wire:confirm="Hapus website beserta seluruh riwayat trackingnya?" class="btn-secondary text-red-600">Hapus</button></div>
            </div>
        </section>

        <nav class="flex items-center gap-1 border-b border-[var(--color-border)]" aria-label="Menu website tracking">
            <button wire:click="selectTab('timeline')" class="px-4 py-3 text-sm font-semibold border-b-2 {{ $activeTab === 'timeline' ? 'border-indigo-600 text-indigo-700' : 'border-transparent text-[var(--text-tertiary)] hover:text-indigo-600' }}">Timeline progress</button>
            <button wire:click="selectTab('settings')" class="px-4 py-3 text-sm font-semibold border-b-2 {{ $activeTab === 'settings' ? 'border-indigo-600 text-indigo-700' : 'border-transparent text-[var(--text-tertiary)] hover:text-indigo-600' }}">Pengaturan tampilan</button>
        </nav>

        @if($activeTab === 'settings')
            <section class="bg-[var(--color-surface)] border border-[var(--color-border)] rounded-2xl p-5 sm:p-7 max-w-3xl">
                <p class="text-xs font-semibold uppercase tracking-[.18em] text-indigo-600">Pengaturan galeri</p>
                <h2 class="text-2xl font-bold mt-2">Ukuran foto di timeline</h2>
                <p class="text-sm text-[var(--text-tertiary)] mt-2">Ini hanya mengatur ukuran tampilan thumbnail. File asli, resolusi, dan proses background tidak berubah.</p>
                <div class="grid grid-cols-2 sm:grid-cols-5 gap-3 mt-6">
                    @foreach([25 => 'Kecil', 40 => 'Ringkas', 60 => 'Standar', 80 => 'Besar', 100 => 'Penuh'] as $scale => $label)
                        <button wire:click="$set('imageDisplayScale', {{ $scale }})" class="rounded-xl border p-3 text-center {{ $imageDisplayScale === $scale ? 'border-indigo-500 bg-indigo-50 text-indigo-700 ring-2 ring-indigo-100' : 'border-[var(--color-border)] hover:border-indigo-300' }}"><span class="block text-lg font-bold">{{ $scale }}%</span><span class="text-xs">{{ $label }}</span></button>
                    @endforeach
                </div>
                <div class="mt-6 flex items-center gap-3"><div class="h-2 flex-1 rounded-full bg-indigo-100"><div class="h-2 rounded-full bg-indigo-600 transition-all" style="width: {{ $imageDisplayScale }}%"></div></div><span class="text-sm font-semibold text-indigo-700">{{ $imageDisplayScale }}%</span></div>
                @error('imageDisplayScale')<p class="text-xs text-red-600 mt-2">{{ $message }}</p>@enderror
                <div class="flex justify-end mt-6"><button wire:click="saveDisplaySettings" class="btn-primary">Simpan ukuran</button></div>
            </section>
        @else
        <section class="flex flex-wrap items-end justify-between gap-4"><div><p class="text-xs font-semibold uppercase tracking-[.18em] text-indigo-600">Progress log</p><h2 class="text-2xl font-bold mt-1">Riwayat optimasi</h2><p class="text-sm text-[var(--text-tertiary)] mt-1">Klik satu titik untuk membaca detail update.</p></div><button wire:click="openEntryCreate" class="btn-primary">+ Tambah Update</button></section>

        @if($showEntryForm)
            <section class="bg-[var(--color-surface)] border-2 border-indigo-200 rounded-2xl p-5 shadow-sm"><h3 class="font-semibold mb-4">{{ $editingEntryId ? 'Edit progress' : 'Catat progress baru' }}</h3><form wire:submit="saveEntry" enctype="multipart/form-data" class="space-y-4">
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4"><div><label class="wp-form-label" for="entry-date">Tanggal</label><input id="entry-date" type="date" wire:model="entryDate" class="wp-form-input">@error('entryDate')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror</div><div class="md:col-span-2"><label class="wp-form-label" for="entry-title">Judul update</label><input id="entry-title" wire:model="entryTitle" class="wp-form-input" placeholder="Perbaikan title halaman utama">@error('entryTitle')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror</div></div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4"><div><label class="wp-form-label" for="entry-status">Efek optimasi</label><select id="entry-status" wire:model="entryEffectStatus" class="wp-form-input"><option value="monitoring">Belum terlihat / dipantau</option><option value="improved">Meningkat</option><option value="no_change">Tidak ada perubahan</option><option value="declined">Menurun</option></select></div><div><label class="wp-form-label" for="entry-summary">Ringkasan dampak</label><input id="entry-summary" wire:model="entryEffectSummary" class="wp-form-input" placeholder="Klik 120 → 180, LCP 4,2s → 2,1s"></div></div>
                <div><label class="wp-form-label" for="entry-description">Keterangan</label><textarea id="entry-description" wire:model="entryDescription" class="wp-form-input" rows="5" placeholder="Apa yang dilakukan dan apa yang diukur..."></textarea></div>
                <div><label class="wp-form-label" for="entry-images">Screenshot (bisa beberapa foto)</label><input id="entry-images" type="file" wire:model="entryImages" multiple accept="image/jpeg,image/png,image/webp" class="wp-form-input"><p class="text-xs text-[var(--text-tertiary)] mt-1">Pilih beberapa foto sekaligus. Capture full sampai 50 MB per foto diperbolehkan. File disimpan privat dan WebP diproses di background.</p>@error('entryImages')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror @error('entryImages.*')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror</div>
                <div class="flex justify-end gap-3"><button type="button" wire:click="$set('showEntryForm', false)" class="btn-secondary">Batal</button><button type="submit" class="btn-primary">Simpan Progress</button></div>
            </form></section>
        @endif

        <section aria-label="Timeline progress website" class="relative pl-3 sm:pl-8">
            <div class="absolute left-[22px] sm:left-[38px] top-3 bottom-3 w-px bg-indigo-200" aria-hidden="true"></div>
            <div class="space-y-3">
                @forelse($selectedWebsite->entries as $entry)
                    @php $status = $entry->effect_status ?: 'monitoring'; @endphp
                    <div class="relative pl-8 sm:pl-10">
                        <span class="absolute left-[4px] sm:left-[20px] top-5 w-4 h-4 rounded-full bg-white border-4 border-indigo-500 z-10" aria-hidden="true"></span>
                        <button wire:click="toggleEntry({{ $entry->id }})" class="w-full text-left bg-[var(--color-surface)] border border-[var(--color-border)] rounded-xl p-4 sm:p-5 hover:border-indigo-300 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 transition">
                            <div class="flex flex-wrap items-center gap-x-3 gap-y-2"><time class="text-xs font-bold uppercase tracking-wide text-indigo-600">{{ $entry->tracked_at->translatedFormat('d F Y') }}</time><span class="text-xs px-2 py-1 rounded-full border {{ $statusClasses[$status] ?? $statusClasses['monitoring'] }}">{{ $statusLabels[$status] ?? 'Dipantau' }}</span><span class="ml-auto text-xs text-[var(--text-tertiary)]">{{ $expandedEntryId === $entry->id ? 'Tutup detail ↑' : 'Lihat detail ↓' }}</span></div>
                            <h3 class="text-base sm:text-lg font-semibold mt-2">{{ $entry->title }}</h3>@if($entry->effect_summary)<p class="text-sm text-[var(--text-secondary)] mt-1 line-clamp-1">{{ $entry->effect_summary }}</p>@endif
                        </button>
                        @if($expandedEntryId === $entry->id)
                            <article class="mt-2 bg-[var(--color-surface)] border border-indigo-100 rounded-xl p-5 shadow-sm"><div class="flex justify-end gap-3 mb-3"><button wire:click="openEntryEdit({{ $entry->id }})" class="text-sm text-indigo-600 hover:underline">Edit progress</button><button wire:click="deleteEntry({{ $entry->id }})" wire:confirm="Hapus update tracking ini?" class="text-sm text-red-600 hover:underline">Hapus</button></div>@if($entry->effect_summary)<p class="font-medium text-[var(--text-primary)] mb-3">{{ $entry->effect_summary }}</p>@endif<p class="text-sm text-[var(--text-secondary)] whitespace-pre-line leading-relaxed">{{ $entry->description ?: 'Tidak ada keterangan.' }}</p>@if($entry->images->isNotEmpty())<div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mt-5">@foreach($entry->images as $image)<div class="min-w-0"><a href="{{ route('website-tracking.image', $image->id) }}" target="_blank" rel="noopener noreferrer" class="group block rounded-lg overflow-hidden border border-[var(--color-border)] bg-[var(--color-bg)] focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500"><img src="{{ route('website-tracking.image', $image->id) }}" alt="{{ $image->original_name ?: 'Screenshot '.$entry->title }}" style="width: {{ $imageDisplayScale }}%" class="max-w-full max-h-[420px] object-contain transition group-hover:scale-[1.02]"><span class="block text-center text-xs text-[var(--text-tertiary)] py-2 group-hover:text-indigo-600">Klik untuk memperbesar</span></a><p class="text-xs text-[var(--text-tertiary)] mt-1">{{ $image->width && $image->height ? $image->width.' × '.$image->height.' px' : 'Dimensi belum tercatat' }} @if($image->file_size) · {{ number_format($image->file_size / 1024, 0, ',', '.') }} KB @endif @if($image->processing_status === 'processing') · sedang diproses @elseif($image->processing_status === 'failed') · file asli @endif</p></div>@endforeach</div>@elseif($entry->image_path)<a href="{{ route('website-tracking.image', $entry->id) }}" target="_blank" rel="noopener noreferrer" class="block mt-5"><img src="{{ route('website-tracking.image', $entry->id) }}" alt="Screenshot {{ $entry->title }}" class="w-full max-h-[520px] object-contain rounded-lg border border-[var(--color-border)] bg-[var(--color-bg)]"></a>@endif</article>
                        @endif
                    </div>
                @empty
                    <div class="bg-[var(--color-surface)] border border-dashed border-[var(--color-border)] rounded-xl p-10 text-center"><h3 class="font-semibold">Belum ada progress</h3><p class="text-sm text-[var(--text-tertiary)] mt-2">Tambahkan update pertama untuk website ini.</p></div>
                @endforelse
            </div>
        </section>
        @endif
    @endif
</div>
