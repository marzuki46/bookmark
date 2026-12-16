<div class="space-y-6">
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-[var(--text-primary)]">Website Tracking</h1>
            <p class="text-sm text-[var(--text-tertiary)] mt-1">Simpan perkembangan SEO setiap website secara terpisah dan berkelanjutan.</p>
        </div>
        <button wire:click="openWebsiteCreate" class="btn-primary">
            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
            Tambah Website
        </button>
    </div>

    @if($showWebsiteForm)
        <div class="bg-[var(--color-surface)] border border-[var(--color-border)] rounded-xl p-5">
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-lg font-semibold">{{ $editingWebsiteId ? 'Edit Website' : 'Website Baru' }}</h2>
                <button wire:click="$set('showWebsiteForm', false)" class="text-[var(--text-tertiary)]" aria-label="Tutup">&times;</button>
            </div>
            <form wire:submit="saveWebsite" class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div><label class="wp-form-label">Nama website</label><input wire:model="websiteName" class="wp-form-input" placeholder="Website Klien A" autofocus>@error('websiteName')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror</div>
                <div><label class="wp-form-label">URL website</label><input type="url" wire:model="websiteUrl" class="wp-form-input" placeholder="https://contoh.com">@error('websiteUrl')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror</div>
                <div class="md:col-span-2"><label class="wp-form-label">Catatan singkat (opsional)</label><textarea wire:model="websiteDescription" class="wp-form-input" rows="2" placeholder="Target SEO, jenis klien, atau catatan umum"></textarea></div>
                <div class="md:col-span-2 flex justify-end gap-3"><button type="button" wire:click="$set('showWebsiteForm', false)" class="btn-secondary">Batal</button><button class="btn-primary" type="submit">Simpan Website</button></div>
            </form>
        </div>
    @endif

    <div class="grid grid-cols-1 {{ $selectedWebsite ? 'lg:grid-cols-[280px_1fr]' : '' }} gap-5 items-start">
        <aside class="{{ $selectedWebsite ? '' : 'hidden' }} bg-[var(--color-surface)] border border-[var(--color-border)] rounded-xl overflow-hidden">
            <div class="px-4 py-3 border-b border-[var(--color-border)]"><h2 class="font-semibold">Website Saya</h2><p class="text-xs text-[var(--text-tertiary)] mt-1">{{ $websites->count() }} website tersimpan</p></div>
            @forelse($websites as $website)
                <button wire:click="selectTracker({{ $website->id }})" class="w-full text-left px-4 py-3 border-b border-[var(--color-border)] transition {{ $selectedTrackerId === $website->id ? 'bg-indigo-50 border-l-4 border-l-indigo-500' : 'hover:bg-[var(--color-bg)]' }}">
                    <div class="font-medium text-sm truncate">{{ $website->name }}</div>
                    <div class="text-xs text-[var(--text-tertiary)] truncate mt-1">{{ $website->url }}</div>
                    <div class="text-xs text-[var(--text-quaternary)] mt-2">{{ $website->entries_count }} update</div>
                </button>
            @empty
                <div class="p-5 text-sm text-[var(--text-tertiary)]">Belum ada website. Tambahkan website pertama untuk mulai tracking.</div>
            @endforelse
        </aside>

        <main class="space-y-5">
            @if($selectedWebsite)
                <div class="bg-[var(--color-surface)] border border-[var(--color-border)] rounded-xl p-5">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <button wire:click="$set('selectedTrackerId', null)" class="text-sm text-indigo-600 hover:underline mb-3">← Kembali ke daftar website</button>
                            <h2 class="text-xl font-bold">{{ $selectedWebsite->name }}</h2>
                            <a href="{{ $selectedWebsite->url }}" target="_blank" rel="noopener noreferrer" class="text-sm text-indigo-600 hover:underline break-all">{{ $selectedWebsite->url }}</a>
                            @if($selectedWebsite->description)<p class="text-sm text-[var(--text-secondary)] mt-3">{{ $selectedWebsite->description }}</p>@endif
                        </div>
                        <div class="flex gap-2"><button wire:click="openWebsiteEdit({{ $selectedWebsite->id }})" class="btn-secondary">Edit</button><button wire:click="deleteWebsite({{ $selectedWebsite->id }})" wire:confirm="Hapus website beserta seluruh riwayat trackingnya?" class="btn-secondary text-red-600">Hapus</button></div>
                    </div>
                </div>

                <div class="flex items-center justify-between gap-3"><div><h2 class="text-lg font-semibold">Riwayat optimasi</h2><p class="text-sm text-[var(--text-tertiary)]">GSC, CWV, Crawl Stats, dan catatan perubahan website ini.</p></div><button wire:click="openEntryCreate" class="btn-primary">Tambah Update</button></div>

                @if($showEntryForm)
                    <div class="bg-[var(--color-surface)] border border-indigo-200 rounded-xl p-5">
                        <h3 class="font-semibold mb-4">{{ $editingEntryId ? 'Edit progress tracking' : 'Catat perkembangan baru' }}</h3>
                        <form wire:submit="saveEntry" enctype="multipart/form-data" class="space-y-4">
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                <div><label class="wp-form-label">Tanggal</label><input type="date" wire:model="entryDate" class="wp-form-input">@error('entryDate')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror</div>
                                <div class="md:col-span-2"><label class="wp-form-label">Judul update</label><input wire:model="entryTitle" class="wp-form-input" placeholder="GSC setelah optimasi konten">@error('entryTitle')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror</div>
                            </div>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div><label class="wp-form-label">Efek optimasi</label><select wire:model="entryEffectStatus" class="wp-form-input"><option value="monitoring">Belum terlihat / dipantau</option><option value="improved">Meningkat</option><option value="no_change">Tidak ada perubahan</option><option value="declined">Menurun</option></select>@error('entryEffectStatus')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror</div>
                                <div><label class="wp-form-label">Ringkasan dampak (opsional)</label><input wire:model="entryEffectSummary" class="wp-form-input" placeholder="Klik GSC 120 → 180, LCP 4,2s → 2,1s">@error('entryEffectSummary')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror</div>
                            </div>
                            <div><label class="wp-form-label">Keterangan</label><textarea wire:model="entryDescription" class="wp-form-input" rows="5" placeholder="Apa yang diukur, perubahan yang dilakukan, dan hasilnya..."></textarea>@error('entryDescription')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror</div>
                            <div><label class="wp-form-label">Capture / screenshot (opsional)</label><input type="file" wire:model="entryImage" accept="image/jpeg,image/png,image/webp" class="wp-form-input"> <p class="text-xs text-[var(--text-tertiary)] mt-1">Otomatis dikompres dan dikonversi ke WebP kualitas tinggi. Resolusi maksimal sekitar 3 MP, file upload maksimal 10 MB.</p>@error('entryImage')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror</div>
                            @if($existingEntryImagePath)<p class="text-xs text-[var(--text-tertiary)]">Capture saat ini tersimpan. Upload gambar baru jika ingin menggantinya.</p>@endif
                            <div class="flex justify-end gap-3"><button type="button" wire:click="$set('showEntryForm', false)" class="btn-secondary">Batal</button><button type="submit" class="btn-primary">Simpan Update</button></div>
                        </form>
                    </div>
                @endif

                <div class="space-y-4">
                    @forelse($selectedWebsite->entries as $entry)
                        @php
                            $entryStatusLabel = ['improved' => 'Meningkat', 'no_change' => 'Tidak berubah', 'declined' => 'Menurun', 'monitoring' => 'Dipantau'][$entry->effect_status] ?? 'Dipantau';
                            $entryStatusClass = ['improved' => 'bg-emerald-50 text-emerald-700 border-emerald-200', 'no_change' => 'bg-slate-50 text-slate-700 border-slate-200', 'declined' => 'bg-red-50 text-red-700 border-red-200', 'monitoring' => 'bg-amber-50 text-amber-700 border-amber-200'][$entry->effect_status] ?? 'bg-amber-50 text-amber-700 border-amber-200';
                        @endphp
                        <article class="bg-[var(--color-surface)] border border-[var(--color-border)] rounded-xl overflow-hidden">
                            <div class="px-5 py-4 flex flex-wrap items-start justify-between gap-3 border-b border-[var(--color-border)]"><div><div class="text-xs font-semibold uppercase tracking-wide text-indigo-600">{{ $entry->tracked_at->translatedFormat('d F Y') }}</div><h3 class="text-lg font-semibold mt-1">{{ $entry->title }}</h3></div><div class="flex items-center gap-3"><span class="text-xs px-2.5 py-1 rounded-full border {{ $entryStatusClass }}">{{ $entryStatusLabel }}</span><button wire:click="openEntryEdit({{ $entry->id }})" class="text-xs text-indigo-600 hover:underline">Edit</button><button wire:click="deleteEntry({{ $entry->id }})" wire:confirm="Hapus update tracking ini?" class="text-xs text-red-600 hover:underline">Hapus update</button></div></div>
                            <div class="p-5 grid grid-cols-1 {{ $entry->image_path ? 'lg:grid-cols-[1fr_360px]' : '' }} gap-5">
                                <div class="text-sm text-[var(--text-secondary)] whitespace-pre-line leading-relaxed">@if($entry->effect_summary)<p class="font-medium text-[var(--text-primary)] mb-3">{{ $entry->effect_summary }}</p>@endif{{ $entry->description ?: 'Tidak ada keterangan.' }}</div>
                                @if($entry->image_path)<a href="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($entry->image_path) }}" target="_blank" rel="noopener noreferrer" class="block"><img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($entry->image_path) }}" alt="Capture {{ $entry->title }}" class="w-full max-h-[420px] object-contain rounded-lg border border-[var(--color-border)] bg-[var(--color-bg)]"></a>@endif
                            </div>
                        </article>
                    @empty
                        <div class="bg-[var(--color-surface)] border border-dashed border-[var(--color-border)] rounded-xl p-10 text-center"><div class="text-lg font-semibold">Belum ada riwayat tracking</div><p class="text-sm text-[var(--text-tertiary)] mt-2">Tambahkan capture dan catatan optimasi pertama untuk website ini.</p></div>
                    @endforelse
                </div>
            @else
                @if($websites->isEmpty())
                    <div class="bg-[var(--color-surface)] border border-dashed border-[var(--color-border)] rounded-xl p-12 text-center"><div class="text-lg font-semibold">Belum ada website tracking</div><p class="text-sm text-[var(--text-tertiary)] mt-2">Tambahkan website pertama untuk menyimpan riwayat GSC, CWV, Crawl Stats, dan hasil optimasi.</p><button wire:click="openWebsiteCreate" class="btn-primary mt-5">Tambah Website Pertama</button></div>
                @else
                    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
                        @foreach($websites as $website)
                            @php
                                $latestStatus = $website->latestEntry?->effect_status ?? 'monitoring';
                                $statusLabel = ['improved' => 'Meningkat', 'no_change' => 'Tidak berubah', 'declined' => 'Menurun', 'monitoring' => 'Dipantau'][$latestStatus] ?? 'Dipantau';
                                $statusClass = ['improved' => 'bg-emerald-50 text-emerald-700 border-emerald-200', 'no_change' => 'bg-slate-50 text-slate-700 border-slate-200', 'declined' => 'bg-red-50 text-red-700 border-red-200', 'monitoring' => 'bg-amber-50 text-amber-700 border-amber-200'][$latestStatus] ?? 'bg-amber-50 text-amber-700 border-amber-200';
                            @endphp
                            <button wire:click="selectTracker({{ $website->id }})" class="text-left bg-[var(--color-surface)] border border-[var(--color-border)] rounded-xl p-5 hover:border-indigo-300 hover:shadow-md transition">
                                <div class="flex items-start justify-between gap-3"><div class="w-10 h-10 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center"><svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3a14 14 0 010 18M12 3a14 14 0 000 18"/></svg></div><span class="text-xs px-2 py-1 rounded-full border {{ $statusClass }}">{{ $statusLabel }}</span></div>
                                <h2 class="font-semibold text-lg mt-4 truncate">{{ $website->name }}</h2><p class="text-xs text-indigo-600 truncate mt-1">{{ $website->url }}</p>
                                <div class="mt-5 pt-4 border-t border-[var(--color-border)] text-xs text-[var(--text-tertiary)]"><span>{{ $website->entries_count }} update</span>@if($website->latestEntry)<span class="mx-2">•</span><span>Terakhir {{ $website->latestEntry->tracked_at->translatedFormat('d M Y') }}</span>@endif</div>
                                @if($website->latestEntry?->effect_summary)<p class="text-sm text-[var(--text-secondary)] mt-3 line-clamp-2">{{ $website->latestEntry->effect_summary }}</p>@endif
                            </button>
                        @endforeach
                    </div>
                @endif
            @endif
        </main>
    </div>
</div>
