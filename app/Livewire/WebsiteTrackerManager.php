<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Models\WebsiteTracker;
use App\Models\WebsiteTrackingEntry;
use App\Models\WebsiteTrackingImage;
use App\Jobs\OptimizeWebsiteTrackingImage;
use Illuminate\Support\Facades\Storage;
use Livewire\Component;
use Livewire\WithFileUploads;

final class WebsiteTrackerManager extends Component
{
    use WithFileUploads;

    public ?int $selectedTrackerId = null;
    public ?int $expandedEntryId = null;
    public string $activeTab = 'timeline';
    public int $imageDisplayScale = 60;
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
    public array $entryImages = [];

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
        $this->activeTab = 'timeline';
        $this->imageDisplayScale = (int) ($this->ownedTracker($id)->image_display_scale ?? 60);
        $this->showEntryForm = false;
    }

    public function selectTab(string $tab): void
    {
        if (in_array($tab, ['timeline', 'settings'], true)) {
            $this->activeTab = $tab;
        }
    }

    public function saveDisplaySettings(): void
    {
        $this->validate(['imageDisplayScale' => ['required', 'integer', 'in:25,40,60,80,100']]);
        $this->ownedTracker($this->selectedTrackerId ?? 0)->update([
            'image_display_scale' => $this->imageDisplayScale,
        ]);
        $this->activeTab = 'timeline';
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
        $this->imageDisplayScale = (int) ($website->image_display_scale ?? 60);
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
            foreach ($entry->images as $image) {
                Storage::disk('local')->delete($image->path);
            }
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
        $this->entryImages = [];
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
        $this->entryImages = [];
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
            'entryImages' => ['nullable', 'array', 'max:20'],
            'entryImages.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:51200'],
        ]);

        try {
            $entry = $this->editingEntryId ? $this->ownedEntry($this->editingEntryId) : null;
            $values = [
                'website_tracker_id' => $this->selectedTrackerId,
                'tracked_at' => $data['entryDate'],
                'title' => trim($data['entryTitle']),
                'effect_status' => $data['entryEffectStatus'],
                'description' => trim($data['entryDescription']) ?: null,
                'effect_summary' => trim($data['entryEffectSummary']) ?: null,
            ];
            if ($entry) {
                $entry->update($values);
            } else {
                $entry = WebsiteTrackingEntry::query()->create($values);
            }
            foreach ($this->entryImages as $index => $uploadedImage) {
                $temporaryPath = $uploadedImage->getRealPath();
                $dimensions = $temporaryPath && is_file($temporaryPath) ? @getimagesize($temporaryPath) : false;
                $fileSize = $temporaryPath && is_file($temporaryPath) ? @filesize($temporaryPath) : null;
                $mimeType = $temporaryPath && is_file($temporaryPath) ? @mime_content_type($temporaryPath) : null;
                $path = $uploadedImage->store('website-tracking/'.auth()->id(), 'local');
                $image = $entry->images()->create([
                    'path' => $path,
                    'original_name' => $uploadedImage->getClientOriginalName(),
                    'mime_type' => $mimeType ?: 'application/octet-stream',
                    'width' => $dimensions[0] ?? null,
                    'height' => $dimensions[1] ?? null,
                    'file_size' => $fileSize,
                    'processing_status' => 'processing',
                    'sort_order' => $index,
                ]);
                OptimizeWebsiteTrackingImage::dispatch($image->id);
            }
        } catch (\RuntimeException $exception) {
            $this->addError('entryImages', $exception->getMessage());

            return;
        } catch (\Throwable $exception) {
            report($exception);
            $this->addError('entryImages', 'Gambar belum dapat disimpan. Coba lagi dengan JPG/PNG/WebP.');

            return;
        }

        $this->showEntryForm = false;
        $this->editingEntryId = null;
        $this->entryImages = [];
    }

    public function deleteEntry(int $id): void
    {
        $entry = WebsiteTrackingEntry::query()
            ->whereHas('tracker', fn ($query) => $query->where('user_id', auth()->id()))
            ->findOrFail($id);
        foreach ($entry->images as $image) {
            Storage::disk('local')->delete($image->path);
        }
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
            ? WebsiteTracker::query()->where('user_id', auth()->id())->with('entries.images')->find($this->selectedTrackerId)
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
