<?php

use App\Models\LoanProduct;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Volt\Component;
use Livewire\WithPagination;

new #[Layout('layouts.app')] class extends Component {
    use WithPagination;

    #[Url]
    public string $search = '';

    public ?int $editingId = null;

    public string $name = '';

    public string $description = '';

    public string $installments = '';

    public string $interestRate = '';

    public bool $isGroup = false;

    public string $minAmount = '';

    public string $maxAmount = '';

    public bool $isActive = true;

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function create(): void
    {
        $this->authorize('setup.manage-products');

        $this->reset('editingId', 'name', 'description', 'installments', 'interestRate', 'isGroup', 'minAmount', 'maxAmount');
        $this->isActive = true;
        $this->resetValidation();
        $this->dispatch('open-modal', 'product-form');
    }

    public function edit(int $productId): void
    {
        $this->authorize('setup.manage-products');

        $product = $this->products()->findOrFail($productId);

        $this->editingId = $product->id;
        $this->name = $product->name;
        $this->description = (string) $product->description;
        $this->installments = (string) $product->installments;
        $this->interestRate = (string) $product->interest_rate;
        $this->isGroup = $product->is_group;
        $this->minAmount = (string) $product->min_amount;
        $this->maxAmount = (string) $product->max_amount;
        $this->isActive = $product->is_active;
        $this->resetValidation();
        $this->dispatch('open-modal', 'product-form');
    }

    public function save(): void
    {
        $this->authorize('setup.manage-products');

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:255'],
            'installments' => ['required', 'integer', 'min:1', 'max:104'],
            'interestRate' => ['required', 'numeric', 'min:0', 'max:100'],
            'isGroup' => ['boolean'],
            'minAmount' => ['required', 'integer', 'min:0'],
            'maxAmount' => ['required', 'integer', 'min:1', 'gte:minAmount'],
            'isActive' => ['boolean'],
        ], attributes: [
            'interestRate' => 'interest rate',
            'minAmount' => 'minimum amount',
            'maxAmount' => 'maximum amount',
        ]);

        $attributes = [
            'name' => $validated['name'],
            'description' => $validated['description'] ?: null,
            'installments' => $validated['installments'],
            'interest_rate' => $validated['interestRate'],
            'is_group' => $validated['isGroup'],
            'min_amount' => $validated['minAmount'],
            'max_amount' => $validated['maxAmount'],
            'is_active' => $validated['isActive'],
        ];

        if ($this->editingId) {
            $this->products()->findOrFail($this->editingId)->update($attributes);
        } else {
            LoanProduct::create(['company_id' => $this->companyId(), ...$attributes]);
        }

        $this->dispatch('close-modal', 'product-form');
        $this->dispatch('product-saved');
    }

    public function toggleActive(int $productId): void
    {
        $this->authorize('setup.manage-products');

        $product = $this->products()->findOrFail($productId);

        $product->update(['is_active' => ! $product->is_active]);

        $this->dispatch('product-saved');
    }

    private function companyId(): int
    {
        return auth()->user()->company_id ?? abort(403);
    }

    /**
     * @return Builder<LoanProduct>
     */
    private function products(): Builder
    {
        return LoanProduct::query()->where('company_id', $this->companyId());
    }

    /**
     * @return array{products: LengthAwarePaginator<int, LoanProduct>}
     */
    public function with(): array
    {
        $this->authorize('setup.products');

        $products = $this->products()
            ->when($this->search !== '', fn ($query) => $query->where(fn ($query) => $query
                ->where('name', 'like', "%{$this->search}%")
                ->orWhere('description', 'like', "%{$this->search}%")))
            ->orderBy('id')
            ->paginate(25);

        return ['products' => $products];
    }
}; ?>

<x-slot name="header">
    <h2 class="text-2xl font-extrabold leading-tight text-gray-900">{{ __('Loan Products') }}</h2>
    <p class="text-xs text-gray-600">{{ __('Terms, interest and amount limits for each loan product.') }}</p>
</x-slot>

<div class="flex flex-col gap-4 p-4 sm:p-6">
    <div class="flex items-center justify-between gap-3">
        <div class="flex flex-1 items-center gap-3">
            <x-text-input wire:model.live.debounce.300ms="search" type="search" placeholder="{{ __('Search products') }}" class="w-full max-w-sm text-sm" />
            <span class="rounded-full bg-brand-50 px-3 py-1 text-[10px] font-extrabold uppercase tracking-wide text-brand-700">{{ $products->total() }} {{ __('products') }}</span>
            <x-action-message on="product-saved" class="text-sm font-bold text-green-700">{{ __('Saved.') }}</x-action-message>
        </div>

        @can('setup.manage-products')
            <x-primary-button wire:click="create">{{ __('Add product') }}</x-primary-button>
        @endcan
    </div>

    <div class="overflow-x-auto rounded-lg bg-white shadow-sm">
        <table class="min-w-full text-left text-xs">
            <thead class="bg-gray-50 text-[10px] font-extrabold uppercase tracking-wide text-gray-500">
                <tr>
                    <th class="px-4 py-2">{{ __('ID') }}</th>
                    <th class="px-4 py-2">{{ __('Name') }}</th>
                    <th class="px-4 py-2">{{ __('Description') }}</th>
                    <th class="px-4 py-2">{{ __('Installments') }}</th>
                    <th class="px-4 py-2">{{ __('Interest %') }}</th>
                    <th class="px-4 py-2">{{ __('Group') }}</th>
                    <th class="px-4 py-2">{{ __('Min amount') }}</th>
                    <th class="px-4 py-2">{{ __('Max amount') }}</th>
                    <th class="px-4 py-2">{{ __('Status') }}</th>
                    <th class="px-4 py-2"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse ($products as $product)
                    <tr wire:key="product-{{ $product->id }}">
                        <td class="px-4 py-2 text-gray-500">{{ $product->id }}</td>
                        <td class="px-4 py-2 font-bold text-gray-900">{{ $product->name }}</td>
                        <td class="px-4 py-2">{{ $product->description ?? '—' }}</td>
                        <td class="px-4 py-2">{{ $product->installments }}</td>
                        <td class="px-4 py-2">{{ rtrim(rtrim($product->interest_rate, '0'), '.') }}</td>
                        <td class="px-4 py-2">{{ $product->is_group ? __('Yes') : __('No') }}</td>
                        <td class="px-4 py-2">{{ number_format($product->min_amount) }}</td>
                        <td class="px-4 py-2">{{ number_format($product->max_amount) }}</td>
                        <td class="px-4 py-2">
                            <span @class(['rounded-full px-2 py-0.5 text-[10px] font-extrabold uppercase tracking-wide', 'bg-green-100 text-green-800' => $product->is_active, 'bg-gray-100 text-gray-600' => ! $product->is_active])>
                                {{ $product->is_active ? __('Active') : __('Inactive') }}
                            </span>
                        </td>
                        <td class="px-4 py-2 text-right">
                            @can('setup.manage-products')
                                <div class="flex justify-end gap-3 text-xs font-bold uppercase tracking-wide">
                                    <button type="button" wire:click="edit({{ $product->id }})" class="text-brand-700 hover:text-brand-900">{{ __('Edit') }}</button>
                                    <button type="button" wire:click="toggleActive({{ $product->id }})" class="text-gray-600 hover:text-gray-900">{{ $product->is_active ? __('Deactivate') : __('Activate') }}</button>
                                </div>
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="10" class="px-4 py-8 text-center text-gray-500">{{ __('No loan products found.') }}</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $products->links() }}

    <x-modal name="product-form" maxWidth="2xl" focusable>
        <form wire:submit="save" class="flex flex-col gap-4 p-6">
            <h3 class="text-lg font-bold text-gray-900">{{ $editingId ? __('Edit product') : __('Add product') }}</h3>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <x-input-label for="product_name" :value="__('Name')" />
                    <x-text-input wire:model="name" id="product_name" type="text" class="mt-1 block w-full" />
                    <x-input-error :messages="$errors->get('name')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="product_description" :value="__('Description')" />
                    <x-text-input wire:model="description" id="product_description" type="text" class="mt-1 block w-full" />
                    <x-input-error :messages="$errors->get('description')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="product_installments" :value="__('Number of installments')" />
                    <x-text-input wire:model="installments" id="product_installments" type="number" min="1" class="mt-1 block w-full" />
                    <x-input-error :messages="$errors->get('installments')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="product_interest" :value="__('Interest rate (%)')" />
                    <x-text-input wire:model="interestRate" id="product_interest" type="number" step="0.01" min="0" class="mt-1 block w-full" />
                    <x-input-error :messages="$errors->get('interestRate')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="product_min" :value="__('Minimum amount')" />
                    <x-text-input wire:model="minAmount" id="product_min" type="number" min="0" class="mt-1 block w-full" />
                    <x-input-error :messages="$errors->get('minAmount')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="product_max" :value="__('Maximum amount')" />
                    <x-text-input wire:model="maxAmount" id="product_max" type="number" min="1" class="mt-1 block w-full" />
                    <x-input-error :messages="$errors->get('maxAmount')" class="mt-2" />
                </div>

                <label class="flex items-center gap-2 text-sm text-gray-700">
                    <input type="checkbox" wire:model="isGroup" class="rounded border-gray-300 text-brand-600 focus:ring-brand-500">
                    {{ __('Group loan product') }}
                </label>

                <label class="flex items-center gap-2 text-sm text-gray-700">
                    <input type="checkbox" wire:model="isActive" class="rounded border-gray-300 text-brand-600 focus:ring-brand-500">
                    {{ __('Active') }}
                </label>
            </div>

            <div class="flex justify-end gap-3">
                <x-secondary-button x-on:click="$dispatch('close')">{{ __('Cancel') }}</x-secondary-button>
                <x-primary-button>{{ __('Save') }}</x-primary-button>
            </div>
        </form>
    </x-modal>
</div>
