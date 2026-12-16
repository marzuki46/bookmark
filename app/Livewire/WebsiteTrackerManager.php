<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Models\WebsiteTracker;
use App\Models\WebsiteTrackingEntry;
use App\Services\ImageOptimizationService;
use Illuminate\Support\Facades\Storage;
use Livewire\Component;
use Livewire\WithFileUploads;

final class WebsiteTrackerManager extends Component
{
    use WithFileUploads;

    public ?int $selectedTrackerId = null;
    public bool $showWebsiteForm = false;
    public bool $showEntryForm = false;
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

    public function mount(): void
    {
        $this->entryDate = now()->toDateString();
        $this->selectedTrackerId = null;
    }

    public function selectTracker(int $id): void
    {
        $this->ownedTracker($id);
        $this->selectedTrackerId = $id;
        $this->showEntryForm = false;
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
                Storage::disk('public')->delete($entry->image_path);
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
        $this->entryTitle = '';
        $this->entryEffectStatus = 'monitoring';
        $this->entryDescription = '';
        $this->entryEffectSummary = '';
        $this->entryImage = null;
        $this->resetValidation();
        $this->showEntryForm = true;
    }

    public function saveEntry(ImageOptimizationService $images): void
    {
        $this->ownedTracker($this->selectedTrackerId ?? 0);
        $data = $this->validate([
            'entryDate' => ['required', 'date'],
            'entryTitle' => ['required', 'string', 'max:180'],
            'entryEffectStatus' => ['required', 'in:improved,no_change,declined,monitoring'],
            'entryDescription' => ['nullable', 'string', 'max:10000'],
            'entryEffectSummary' => ['nullable', 'string', 'max:2000'],
            'entryImage' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
        ]);

        $imagePath = $this->entryImage
            ? $images->storeAsWebp($this->entryImage, 'website-tracking/'.auth()->id())
            : null;
        WebsiteTrackingEntry::query()->create([
            'website_tracker_id' => $this->selectedTrackerId,
            'tracked_at' => $data['entryDate'],
            'title' => trim($data['entryTitle']),
            'effect_status' => $data['entryEffectStatus'],
            'description' => trim($data['entryDescription']) ?: null,
            'effect_summary' => trim($data['entryEffectSummary']) ?: null,
            'image_path' => $imagePath,
        ]);

        $this->showEntryForm = false;
        $this->entryImage = null;
    }

    public function deleteEntry(int $id): void
    {
        $entry = WebsiteTrackingEntry::query()
            ->whereHas('tracker', fn ($query) => $query->where('user_id', auth()->id()))
            ->findOrFail($id);
        if ($entry->image_path) {
            Storage::disk('public')->delete($entry->image_path);
        }
        $entry->delete();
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
