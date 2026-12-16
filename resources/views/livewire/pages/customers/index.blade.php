<?php

use App\Enums\CustomerStatus;
use App\Models\Customer;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Volt\Component;
use Livewire\WithPagination;

new #[Layout('layouts.app')] class extends Component {
    use WithPagination;

    #[Url]
    public string $search = '';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    /**
     * @return array{customers: LengthAwarePaginator<int, Customer>}
     */
    public function with(): array
    {
        $this->authorize('customers.view');

        $customers = Customer::query()
            ->visibleTo(auth()->user())
            ->where('status', CustomerStatus::Approved)
            ->with(['branch', 'registrar'])
            ->when($this->search !== '', fn ($query) => $query->where(fn ($query) => $query
                ->where('name', 'like', "%{$this->search}%")
                ->orWhere('id_number', 'like', "%{$this->search}%")
                ->orWhere('phone', 'like', "%{$this->search}%")))
            ->orderBy('name')
            ->paginate(25);

        return ['customers' => $customers];
    }
}; ?>

<x-slot name="header">
    <h2 class="text-2xl font-extrabold leading-tight text-gray-900">{{ __('Approved Customers') }}</h2>
    <p class="text-xs text-gray-600">{{ __('Customers within your scope who are cleared to borrow.') }}</p>
</x-slot>

<div class="flex flex-col gap-4 p-4 sm:p-6">
    <div class="flex items-center gap-3">
        <x-text-input wire:model.live.debounce.300ms="search" type="search" placeholder="{{ __('Search name, ID number or phone') }}" class="w-full max-w-sm text-sm" />
        <span class="rounded-full bg-brand-50 px-3 py-1 text-[10px] font-extrabold uppercase tracking-wide text-brand-700">{{ $customers->total() }} {{ __('customers') }}</span>
    </div>

    <div class="overflow-x-auto rounded-lg bg-white shadow-sm">
        <table class="min-w-full text-left text-xs">
            <thead class="bg-gray-50 text-[10px] font-extrabold uppercase tracking-wide text-gray-500">
                <tr>
                    <th class="px-4 py-2">{{ __('ID') }}</th>
                    <th class="px-4 py-2">{{ __('Name') }}</th>
                    <th class="px-4 py-2">{{ __('ID number') }}</th>
                    <th class="px-4 py-2">{{ __('Phone') }}</th>
                    <th class="px-4 py-2">{{ __('Residence') }}</th>
                    <th class="px-4 py-2">{{ __('Branch') }}</th>
                    <th class="px-4 py-2">{{ __('Registered by') }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse ($customers as $customer)
                    <tr wire:key="customer-{{ $customer->id }}">
                        <td class="px-4 py-2 text-gray-500">{{ $customer->id }}</td>
                        <td class="px-4 py-2 font-bold text-gray-900">{{ $customer->name }}</td>
                        <td class="px-4 py-2">{{ $customer->id_number }}</td>
                        <td class="px-4 py-2">{{ $customer->phone }}</td>
                        <td class="px-4 py-2">{{ $customer->residence ?? '—' }}</td>
                        <td class="px-4 py-2">{{ $customer->branch->name }}</td>
                        <td class="px-4 py-2">{{ $customer->registrar?->name ?? '—' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-4 py-8 text-center text-gray-500">{{ __('No approved customers found.') }}</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $customers->links() }}
</div>
