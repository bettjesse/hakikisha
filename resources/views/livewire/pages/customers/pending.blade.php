<?php

use App\Enums\CustomerStatus;
use App\Models\Customer;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;
use Livewire\WithPagination;

new #[Layout('layouts.app')] class extends Component {
    use WithPagination;

    public ?int $rejectingId = null;

    public string $rejectionReason = '';

    public function approve(int $customerId): void
    {
        $customer = $this->reviewable($customerId);

        $customer->update([
            'status' => CustomerStatus::Approved,
            'reviewed_by' => auth()->id(),
            'reviewed_at' => now(),
            'rejection_reason' => null,
        ]);

        $this->dispatch('review-saved');
    }

    public function startRejecting(int $customerId): void
    {
        $this->rejectingId = $this->reviewable($customerId)->id;
        $this->reset('rejectionReason');
        $this->resetValidation();
        $this->dispatch('open-modal', 'reject-customer');
    }

    public function reject(): void
    {
        $customer = $this->reviewable((int) $this->rejectingId);

        $validated = $this->validate(['rejectionReason' => ['required', 'string', 'max:255']], attributes: ['rejectionReason' => 'reason']);

        $customer->update([
            'status' => CustomerStatus::Rejected,
            'reviewed_by' => auth()->id(),
            'reviewed_at' => now(),
            'rejection_reason' => $validated['rejectionReason'],
        ]);

        $this->reset('rejectingId', 'rejectionReason');
        $this->dispatch('close-modal', 'reject-customer');
        $this->dispatch('review-saved');
    }

    /**
     * A pending customer in the reviewer's scope, never one they registered themselves.
     */
    private function reviewable(int $customerId): Customer
    {
        $this->authorize('customers.approve');

        $customer = $this->pending()->findOrFail($customerId);

        abort_if($customer->assigned_user_id === auth()->id(), 403);

        return $customer;
    }

    /**
     * @return Builder<Customer>
     */
    private function pending(): Builder
    {
        return Customer::query()
            ->visibleTo(auth()->user())
            ->where('status', CustomerStatus::Pending);
    }

    /**
     * @return array{customers: LengthAwarePaginator<int, Customer>}
     */
    public function with(): array
    {
        $this->authorize('customers.approve');

        return [
            'customers' => $this->pending()->with(['branch', 'registrar'])->orderBy('id')->paginate(25),
        ];
    }
}; ?>

<x-slot name="header">
    <h2 class="text-2xl font-extrabold leading-tight text-gray-900">{{ __('Awaiting Approval') }}</h2>
    <p class="text-xs text-gray-600">{{ __('Registrations in your scope waiting for a decision.') }}</p>
</x-slot>

<div class="flex flex-col gap-4 p-4 sm:p-6">
    <div class="flex items-center gap-3">
        <span class="rounded-full bg-brand-50 px-3 py-1 text-[10px] font-extrabold uppercase tracking-wide text-brand-700">{{ $customers->total() }} {{ __('pending') }}</span>
        <x-action-message on="review-saved" class="text-sm font-bold text-green-700">{{ __('Decision saved.') }}</x-action-message>
    </div>

    <div class="overflow-x-auto rounded-lg bg-white shadow-sm">
        <table class="min-w-full text-left text-xs">
            <thead class="bg-gray-50 text-[10px] font-extrabold uppercase tracking-wide text-gray-500">
                <tr>
                    <th class="px-4 py-2">{{ __('ID') }}</th>
                    <th class="px-4 py-2">{{ __('Name') }}</th>
                    <th class="px-4 py-2">{{ __('ID number') }}</th>
                    <th class="px-4 py-2">{{ __('Phone') }}</th>
                    <th class="px-4 py-2">{{ __('Branch') }}</th>
                    <th class="px-4 py-2">{{ __('Registered by') }}</th>
                    <th class="px-4 py-2">{{ __('Registered') }}</th>
                    <th class="px-4 py-2"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse ($customers as $customer)
                    <tr wire:key="customer-{{ $customer->id }}">
                        <td class="px-4 py-2 text-gray-500">{{ $customer->id }}</td>
                        <td class="px-4 py-2 font-bold text-gray-900">{{ $customer->name }}</td>
                        <td class="px-4 py-2">{{ $customer->id_number }}</td>
                        <td class="px-4 py-2">{{ $customer->phone }}</td>
                        <td class="px-4 py-2">{{ $customer->branch->name }}</td>
                        <td class="px-4 py-2">{{ $customer->registrar?->name ?? '—' }}</td>
                        <td class="px-4 py-2">{{ $customer->created_at->format('d M Y') }}</td>
                        <td class="px-4 py-2 text-right">
                            @if ($customer->assigned_user_id !== auth()->id())
                                <div class="flex justify-end gap-3 text-xs font-bold uppercase tracking-wide">
                                    <button type="button" wire:click="approve({{ $customer->id }})" class="text-brand-700 hover:text-brand-900">{{ __('Approve') }}</button>
                                    <button type="button" wire:click="startRejecting({{ $customer->id }})" class="text-red-600 hover:text-red-800">{{ __('Reject') }}</button>
                                </div>
                            @else
                                <span class="text-gray-400">{{ __('Your registration') }}</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="px-4 py-8 text-center text-gray-500">{{ __('Nothing is waiting for approval.') }}</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $customers->links() }}

    <x-modal name="reject-customer" maxWidth="md" focusable>
        <form wire:submit="reject" class="flex flex-col gap-4 p-6">
            <h3 class="text-lg font-bold text-gray-900">{{ __('Reject registration') }}</h3>

            <div>
                <x-input-label for="rejection_reason" :value="__('Reason')" />
                <x-text-input wire:model="rejectionReason" id="rejection_reason" type="text" class="mt-1 block w-full" />
                <x-input-error :messages="$errors->get('rejectionReason')" class="mt-2" />
            </div>

            <div class="flex justify-end gap-3">
                <x-secondary-button x-on:click="$dispatch('close')">{{ __('Cancel') }}</x-secondary-button>
                <x-danger-button>{{ __('Reject') }}</x-danger-button>
            </div>
        </form>
    </x-modal>
</div>
