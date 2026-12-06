<?php

namespace App\Livewire\Cashier;

use App\Models\Bill;
use App\Models\Order;
use App\Models\User;
use App\Services\BillService;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use RuntimeException;

#[Layout('layouts.livewire')]
#[Title('Bills')]
class Bills extends Component
{
    public string $status = '';

    public string $method = '';

    public string $q = '';

    public string $from = '';

    public string $to = '';

    public string $notice = '';

    public ?int $payBillId = null;

    public string $payment_method = 'cash';

    public string $amount_received = '';

    public ?int $voidBillId = null;

    public string $admin_password = '';

    public string $void_reason = '';

    public function generate(int $orderId, BillService $bills): void
    {
        $order = Order::findOrFail($orderId);

        try {
            $bill = $bills->generate($order, auth()->user());
        } catch (RuntimeException $exception) {
            $this->addError('bill', $exception->getMessage());

            return;
        }

        $this->notice = __('app.billing.generated', ['number' => $bill->bill_number]);
        $this->redirectRoute('cashier.bills.receipt', $bill->id, navigate: true);
    }

    public function openPay(int $id): void
    {
        $bill = Bill::findOrFail($id);
        $this->resetValidation();
        $this->payBillId = $bill->id;
        $this->payment_method = 'cash';
        $this->amount_received = number_format((float) $bill->grand_total, 2, '.', '');
    }

    public function closePay(): void
    {
        $this->payBillId = null;
        $this->resetValidation();
    }

    public function pay(BillService $bills): void
    {
        $bill = Bill::findOrFail($this->payBillId);

        $data = $this->validate([
            'payment_method' => ['required', Rule::in(Bill::PAYMENT_METHODS)],
            'amount_received' => ['nullable', 'numeric', 'min:0'],
        ]);

        if ($bill->status === 'paid') {
            $this->addError('bill', __('app.billing.already_paid'));

            return;
        }

        if ($data['payment_method'] === 'cash' && (float) $data['amount_received'] + 0.001 < (float) $bill->grand_total) {
            $this->addError('amount_received', __('app.billing.change_short'));

            return;
        }

        try {
            $bills->pay($bill, $data['payment_method'], $data['amount_received'] !== '' ? (float) $data['amount_received'] : null);
        } catch (RuntimeException $exception) {
            $this->addError('bill', $exception->getMessage());

            return;
        }

        $this->payBillId = null;
        $this->notice = __('app.billing.paid');
        $this->redirectRoute('cashier.bills.receipt', $bill->id, navigate: true);
    }

    public function openVoid(int $id): void
    {
        $this->resetValidation();
        $this->voidBillId = $id;
        $this->admin_password = '';
        $this->void_reason = '';
    }

    public function closeVoid(): void
    {
        $this->voidBillId = null;
        $this->admin_password = '';
        $this->void_reason = '';
        $this->resetValidation();
    }

    public function void(BillService $bills): void
    {
        $bill = Bill::findOrFail($this->voidBillId);

        $data = $this->validate([
            'admin_password' => ['required', 'string'],
            'void_reason' => ['required', 'string', 'max:255'],
        ]);

        $authorised = User::where('role', User::ROLE_ADMIN)->get()
            ->contains(fn (User $admin) => Hash::check($data['admin_password'], $admin->password));

        if (! $authorised) {
            $this->addError('admin_password', __('app.billing.void_wrong_password'));

            return;
        }

        $bills->void($bill, auth()->user(), $data['void_reason']);

        $this->closeVoid();
        $this->notice = __('app.billing.voided');
    }

    public function clearFilters(): void
    {
        $this->status = '';
        $this->method = '';
        $this->q = '';
        $this->from = '';
        $this->to = '';
    }

    public function render()
    {
        $bills = Bill::query()
            ->with(['order.table', 'order.waiter', 'cashier'])
            ->when($this->status !== '', fn ($q) => $q->where('status', $this->status))
            ->when($this->method !== '', fn ($q) => $q->where('payment_method', $this->method))
            ->when($this->from !== '', fn ($q) => $q->whereDate('created_at', '>=', $this->from))
            ->when($this->to !== '', fn ($q) => $q->whereDate('created_at', '<=', $this->to))
            ->when($this->q !== '', fn ($q) => $q->where(function ($query) {
                $term = '%'.$this->q.'%';
                $query->where('bill_number', 'like', $term)
                    ->orWhereHas('order', fn ($o) => $o->where('order_number', 'like', $term)->orWhere('customer_name', 'like', $term));
            }))
            ->latest()
            ->limit(100)
            ->get();

        $awaiting = Order::query()
            ->with(['table', 'waiter'])
            ->whereIn('status', Order::BILLABLE_STATUSES)
            ->whereDoesntHave('bill', fn ($q) => $q->where('status', '!=', 'void'))
            ->latest()
            ->limit(50)
            ->get();

        return view('livewire.cashier.bills', [
            'bills' => $bills,
            'awaiting' => $awaiting,
            'statuses' => Bill::STATUSES,
            'methods' => Bill::PAYMENT_METHODS,
            'payBill' => $this->payBillId ? Bill::with('order')->find($this->payBillId) : null,
            'voidBill' => $this->voidBillId ? Bill::find($this->voidBillId) : null,
        ]);
    }
}
