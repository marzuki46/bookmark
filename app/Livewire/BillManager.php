<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Models\Bill;
use Livewire\Component;

final class BillManager extends Component
{
    public bool $showForm = false;

    public ?int $editingId = null;

    public string $formDescription = '';

    public float $formAmount = 0;

    public string $formDueMonth = '';

    public string $formDueDay = '';

    public string $formCategory = 'Lainnya';

    public string $formStatus = 'unpaid';

    public const CATEGORIES = ['Server', 'Domain', 'Tools', 'Internet', 'Lainnya'];

    public function mount(): void
    {
        $this->formDueMonth = (string) now()->month;
        $this->formDueDay = (string) now()->day;
    }

    public function getBillsProperty()
    {
        return Bill::where('user_id', auth()->id())
            ->orderBy('due_month')
            ->orderBy('due_date')
            ->get();
    }

    public function openCreate(): void
    {
        $this->resetForm();
        $this->showForm = true;
    }

    public function openEdit(int $id): void
    {
        $bill = Bill::where('user_id', auth()->id())->findOrFail($id);

        $this->editingId = $bill->id;
        $this->formDescription = $bill->description;
        $this->formAmount = (float) $bill->amount;
        $this->formDueMonth = (string) ($bill->due_month ?: $bill->due_date->month);
        $this->formDueDay = (string) $bill->due_date->day;
        $this->formCategory = $bill->category;
        $this->formStatus = $bill->status;
        $this->showForm = true;
    }

    public function closeForm(): void
    {
        $this->showForm = false;
        $this->resetForm();
    }

    public function save(): void
    {
        $this->validate([
            'formDescription' => 'required|string|max:255',
            'formAmount' => 'required|numeric|min:0',
            'formDueMonth' => 'required|integer|min:1|max:12',
            'formDueDay' => 'required|integer|min:1|max:31',
            'formCategory' => 'required|in:Server,Domain,Tools,Internet,Lainnya',
            'formStatus' => 'required|in:unpaid,paid',
        ]);

        $month = (int) $this->formDueMonth;
        $day = (int) $this->formDueDay;
        $monthStart = now()->startOfYear()->addMonths($month - 1)->startOfMonth();
        if ($day > $monthStart->daysInMonth) {
            $this->addError('formDueDay', 'Tanggal tersebut tidak tersedia pada bulan yang dipilih.');

            return;
        }

        $data = [
            'description' => $this->formDescription,
            'amount' => $this->formAmount,
            'due_date' => $monthStart->addDays($day - 1)->toDateString(),
            'due_month' => $month,
            'category' => $this->formCategory,
            'status' => $this->formStatus,
        ];

        if ($this->editingId) {
            Bill::where('user_id', auth()->id())->findOrFail($this->editingId)->update($data);
        } else {
            Bill::create(array_merge($data, ['user_id' => auth()->id()]));
        }

        $this->closeForm();
    }

    public function payBill(int $id): void
    {
        Bill::where('user_id', auth()->id())->findOrFail($id)->update(['status' => 'paid']);
    }

    public function deleteBill(int $id): void
    {
        Bill::where('user_id', auth()->id())->findOrFail($id)->delete();
    }

    public function render()
    {
        return view('livewire.bill-manager');
    }

    private function resetForm(): void
    {
        $this->editingId = null;
        $this->formDescription = '';
        $this->formAmount = 0;
        $this->formDueMonth = (string) now()->month;
        $this->formDueDay = (string) now()->day;
        $this->formCategory = 'Lainnya';
        $this->formStatus = 'unpaid';
    }
}
