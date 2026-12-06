<?php

namespace App\Livewire\Admin;

use App\Models\RestaurantTable;
use App\Services\QrCodeService;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.livewire')]
#[Title('Tables')]
class TableBoard extends Component
{
    public string $typeFilter = '';

    public string $statusFilter = '';

    public bool $showForm = false;

    public ?int $editingId = null;

    public ?int $qrTableId = null;

    public string $notice = '';

    public string $table_number = '';

    public string $type = 'public';

    public int $min_members = 1;

    public int $max_members = 4;

    public string $location = '';

    public string $status = 'available';

    public string $notes = '';

    public function openCreate(): void
    {
        $this->resetValidation();
        $this->editingId = null;
        $this->table_number = '';
        $this->type = 'public';
        $this->min_members = 1;
        $this->max_members = 4;
        $this->location = '';
        $this->status = 'available';
        $this->notes = '';
        $this->showForm = true;
    }

    public function openEdit(int $id): void
    {
        $table = RestaurantTable::findOrFail($id);
        $this->resetValidation();
        $this->editingId = $table->id;
        $this->table_number = $table->table_number;
        $this->type = $table->type;
        $this->min_members = $table->min_members;
        $this->max_members = $table->max_members;
        $this->location = (string) $table->location;
        $this->status = $table->status;
        $this->notes = (string) $table->notes;
        $this->showForm = true;
    }

    public function closeForm(): void
    {
        $this->showForm = false;
        $this->resetValidation();
    }

    public function save(): void
    {
        $data = $this->validate([
            'table_number' => [
                'required', 'string', 'max:20', 'regex:/^[A-Za-z0-9\-]+$/',
                Rule::unique('tables', 'table_number')->ignore($this->editingId),
            ],
            'type' => ['required', Rule::in(RestaurantTable::TYPES)],
            'min_members' => ['required', 'integer', 'min:1', 'max:50'],
            'max_members' => ['required', 'integer', 'min:1', 'max:50', 'gte:min_members'],
            'location' => ['nullable', 'string', 'max:100'],
            'status' => ['required', Rule::in(RestaurantTable::STATUSES)],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        if ($this->editingId) {
            $table = RestaurantTable::findOrFail($this->editingId);
            $table->update($data);
            $this->notice = __('app.common.updated_success');
        } else {
            $table = RestaurantTable::create($data);
            $table->ensureQrToken();
            $this->notice = __('app.common.created_success');
        }

        $this->showForm = false;
    }

    public function delete(int $id): void
    {
        $table = RestaurantTable::findOrFail($id);

        if ($table->orders()->exists() || $table->reservations()->exists()) {
            $this->addError('table', __('app.tables.cannot_delete_active'));

            return;
        }

        $table->delete();
        $this->notice = __('app.common.deleted_success');
    }

    public function showQr(int $id): void
    {
        $this->qrTableId = $id;
    }

    public function closeQr(): void
    {
        $this->qrTableId = null;
    }

    public function regenerateQr(int $id): void
    {
        $table = RestaurantTable::findOrFail($id);
        $table->forceFill(['qr_token' => Str::random(32)])->save();
        $this->notice = __('app.tables.qr_regenerated');
    }

    public function generateMissing(): void
    {
        $count = 0;

        foreach (RestaurantTable::whereNull('qr_token')->get() as $table) {
            $table->ensureQrToken();
            $count++;
        }

        $this->notice = __('app.tables.qr_bulk_done', ['count' => $count]);
    }

    public function render(QrCodeService $qr)
    {
        $tables = RestaurantTable::query()
            ->when($this->typeFilter !== '', fn ($q) => $q->where('type', $this->typeFilter))
            ->when($this->statusFilter !== '', fn ($q) => $q->where('status', $this->statusFilter))
            ->orderBy('table_number')
            ->get();

        $qrTable = $this->qrTableId ? RestaurantTable::find($this->qrTableId) : null;

        if ($qrTable) {
            $qrTable->ensureQrToken();
            $qrTable->refresh();
        }

        return view('livewire.admin.tables', [
            'tables' => $tables,
            'qrTable' => $qrTable,
            'qrSvg' => $qrTable ? $qr->svg($qrTable, 220) : null,
            'statuses' => RestaurantTable::STATUSES,
            'types' => RestaurantTable::TYPES,
        ]);
    }
}
