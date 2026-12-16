<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Models\WebsiteTracker;
use App\Models\WebsiteTrackingEntry;
use App\Jobs\OptimizeWebsiteTrackingImage;
use App\Services\ImageOptimizationService;
use Illuminate\Support\Facades\Storage;
use Livewire\Component;
use Livewire\WithFileUploads;

final class WebsiteTrackerManager extends Component
{
    use WithFileUploads;

    public ?int $selectedTrackerId = null;
    public ?int $expandedEntryId = null;
    public bool $showWebsiteForm = false;
    public bool $showEntryForm = false;
    public ?int $editingEntryId = null;
    public ?int $editingWebsiteId = null;
    public string $websiteName = '';
    public string $websiteUrl = '';
    public string $websiteDescription = '';
    public string $entryDate = '';
    public string $entryTitle = '';
    public string $entryEffectStatus = 'monitoring';
    public string $entryDescription = '';
    public string $entryEffectSummary = '';
    public $entryImage = null;
    public ?string $existingEntryImagePath = null;

    public function mount(): void
    {
        $this->entryDate = now()->toDateString();
        $this->selectedTrackerId = null;
    }

    public function selectTracker(int $id): void
    {
        $this->ownedTracker($id);
        $this->selectedTrackerId = $id;
        $this->expandedEntryId = null;
        $this->showEntryForm = false;
    }

    public function toggleEntry(int $id): void
    {
        $this->ownedEntry($id);
        $this->expandedEntryId = $this->expandedEntryId === $id ? null : $id;
    }

    public function openWebsiteCreate(): void
    {
        $this->resetWebsiteForm();
        $this->showWebsiteForm = true;
    }

    public function openWebsiteEdit(int $id): void
    {
        $website = $this->ownedTracker($id);
        $this->editingWebsiteId = $website->id;
        $this->websiteName = $website->name;
        $this->websiteUrl = $website->url;
        $this->websiteDescription = $website->description ?? '';
        $this->showWebsiteForm = true;
    }

    public function saveWebsite(): void
    {
        $data = $this->validate([
            'websiteName' => ['required', 'string', 'max:180'],
            'websiteUrl' => ['required', 'url', 'max:500'],
            'websiteDescription' => ['nullable', 'string', 'max:2000'],
        ]);

        $values = [
            'name' => trim($data['websiteName']),
            'url' => trim($data['websiteUrl']),
            'description' => trim($data['websiteDescription']) ?: null,
        ];

        if ($this->editingWebsiteId) {
            $this->ownedTracker($this->editingWebsiteId)->update($values);
            $this->selectedTrackerId = $this->editingWebsiteId;
        } else {
            $website = WebsiteTracker::query()->create($values + ['user_id' => auth()->id()]);
            $this->selectedTrackerId = $website->id;
        }

        $this->showWebsiteForm = false;
        $this->resetWebsiteForm();
    }

    public function deleteWebsite(int $id): void
    {
        $website = $this->ownedTracker($id);
        $website->load('entries');
        foreach ($website->entries as $entry) {
            if ($entry->image_path) {
                Storage::disk('local')->delete($entry->image_path);
            }
        }
        $website->delete();
        $this->selectedTrackerId = WebsiteTracker::query()->where('user_id', auth()->id())->latest('id')->value('id');
        $this->showEntryForm = false;
    }

    public function openEntryCreate(): void
    {
        if (! $this->selectedTrackerId) {
            return;
        }
        $this->ownedTracker($this->selectedTrackerId);
        $this->entryDate = now()->toDateString();
        $this->editingEntryId = null;
        $this->entryTitle = '';
        $this->entryEffectStatus = 'monitoring';
        $this->entryDescription = '';
        $this->entryEffectSummary = '';
        $this->entryImage = null;
        $this->existingEntryImagePath = null;
        $this->resetValidation();
        $this->showEntryForm = true;
    }

    public function openEntryEdit(int $id): void
    {
        $entry = $this->ownedEntry($id);
        $this->editingEntryId = $entry->id;
        $this->expandedEntryId = $entry->id;
        $this->selectedTrackerId = $entry->website_tracker_id;
        $this->entryDate = $entry->tracked_at->toDateString();
        $this->entryTitle = $entry->title;
        $this->entryEffectStatus = $entry->effect_status;
        $this->entryDescription = $entry->description ?? '';
        $this->entryEffectSummary = $entry->effect_summary ?? '';
        $this->entryImage = null;
        $this->existingEntryImagePath = $entry->image_path;
        $this->resetValidation();
        $this->showEntryForm = true;
    }

    public function saveEntry(): void
    {
        $this->ownedTracker($this->selectedTrackerId ?? 0);
        $data = $this->validate([
            'entryDate' => ['required', 'date'],
            'entryTitle' => ['required', 'string', 'max:180'],
            'entryEffectStatus' => ['required', 'in:improved,no_change,declined,monitoring'],
            'entryDescription' => ['nullable', 'string', 'max:10000'],
            'entryEffectSummary' => ['nullable', 'string', 'max:2000'],
            'entryImage' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:51200'],
        ]);

        try {
            $entry = $this->editingEntryId ? $this->ownedEntry($this->editingEntryId) : null;
            $oldImagePath = $entry?->image_path;
            $imagePath = $this->entryImage
                ? $this->entryImage->store('website-tracking/'.auth()->id(), 'local')
                : ($entry?->image_path);
            $values = [
                'website_tracker_id' => $this->selectedTrackerId,
                'tracked_at' => $data['entryDate'],
                'title' => trim($data['entryTitle']),
                'effect_status' => $data['entryEffectStatus'],
                'description' => trim($data['entryDescription']) ?: null,
                'effect_summary' => trim($data['entryEffectSummary']) ?: null,
                'image_path' => $imagePath,
                'image_processing_status' => $this->entryImage ? 'processing' : ($entry?->image_processing_status ?? 'ready'),
            ];
            if ($entry) {
                $entry->update($values);
            } else {
                $entry = WebsiteTrackingEntry::query()->create($values);
            }
            if ($this->entryImage) {
                OptimizeWebsiteTrackingImage::dispatch($entry->id, $imagePath, $oldImagePath);
            }
        } catch (\RuntimeException $exception) {
            $this->addError('entryImage', $exception->getMessage());

            return;
        } catch (\Throwable $exception) {
            report($exception);
            $this->addError('entryImage', 'Gambar belum dapat diproses. Coba gunakan gambar JPG/PNG/WebP dengan resolusi lebih kecil.');

            return;
        }

        $this->showEntryForm = false;
        $this->editingEntryId = null;
        $this->entryImage = null;
        $this->existingEntryImagePath = null;
    }

    public function deleteEntry(int $id): void
    {
        $entry = WebsiteTrackingEntry::query()
            ->whereHas('tracker', fn ($query) => $query->where('user_id', auth()->id()))
            ->findOrFail($id);
        if ($entry->image_path) {
            Storage::disk('local')->delete($entry->image_path);
        }
        $entry->delete();
    }

    private function ownedEntry(int $id): WebsiteTrackingEntry
    {
        return WebsiteTrackingEntry::query()
            ->whereHas('tracker', fn ($query) => $query->where('user_id', auth()->id()))
            ->findOrFail($id);
    }

    public function render()
    {
        $websites = WebsiteTracker::query()
            ->where('user_id', auth()->id())
            ->withCount('entries')
            ->with('latestEntry')
            ->latest('updated_at')
            ->get();
        $selectedWebsite = $this->selectedTrackerId
            ? WebsiteTracker::query()->where('user_id', auth()->id())->with('entries')->find($this->selectedTrackerId)
            : null;

        return view('livewire.website-tracker-manager', compact('websites', 'selectedWebsite'));
    }

    private function ownedTracker(int $id): WebsiteTracker
    {
        return WebsiteTracker::query()->where('user_id', auth()->id())->findOrFail($id);
    }

    private function resetWebsiteForm(): void
    {
        $this->editingWebsiteId = null;
        $this->websiteName = '';
        $this->websiteUrl = '';
        $this->websiteDescription = '';
        $this->resetValidation();
    }
}
