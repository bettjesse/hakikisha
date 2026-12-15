<?php

use App\Models\Branch;
use App\Models\Region;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('layouts.app')] class extends Component {
    public ?int $editingRegionId = null;

    public string $regionName = '';

    public ?int $editingBranchId = null;

    public string $branchName = '';

    public ?int $branchRegionId = null;

    public function createRegion(): void
    {
        $this->authorize('setup.manage-branches');

        $this->reset('editingRegionId', 'regionName');
        $this->resetValidation();
        $this->dispatch('open-modal', 'region-form');
    }

    public function editRegion(int $regionId): void
    {
        $this->authorize('setup.manage-branches');

        $region = $this->regions()->findOrFail($regionId);

        $this->editingRegionId = $region->id;
        $this->regionName = $region->name;
        $this->resetValidation();
        $this->dispatch('open-modal', 'region-form');
    }

    public function saveRegion(): void
    {
        $this->authorize('setup.manage-branches');

        $companyId = $this->companyId();

        $validated = $this->validate([
            'regionName' => ['required', 'string', 'max:255', Rule::unique('regions', 'name')
                ->where('company_id', $companyId)
                ->ignore($this->editingRegionId)],
        ]);

        if ($this->editingRegionId) {
            $this->regions()->findOrFail($this->editingRegionId)->update(['name' => $validated['regionName']]);
        } else {
            Region::create(['company_id' => $companyId, 'name' => $validated['regionName']]);
        }

        $this->dispatch('close-modal', 'region-form');
        $this->dispatch('setup-saved');
    }

    public function deleteRegion(int $regionId): void
    {
        $this->authorize('setup.manage-branches');

        $region = $this->regions()->withCount('branches')->findOrFail($regionId);

        if ($region->branches_count > 0) {
            $this->addError('delete', __('Remove or move the branches in :region before deleting it.', ['region' => $region->name]));

            return;
        }

        $region->delete();
        $this->dispatch('setup-saved');
    }

    public function createBranch(?int $regionId = null): void
    {
        $this->authorize('setup.manage-branches');

        $this->reset('editingBranchId', 'branchName');
        $this->branchRegionId = $regionId;
        $this->resetValidation();
        $this->dispatch('open-modal', 'branch-form');
    }

    public function editBranch(int $branchId): void
    {
        $this->authorize('setup.manage-branches');

        $branch = $this->branches()->findOrFail($branchId);

        $this->editingBranchId = $branch->id;
        $this->branchName = $branch->name;
        $this->branchRegionId = $branch->region_id;
        $this->resetValidation();
        $this->dispatch('open-modal', 'branch-form');
    }

    public function saveBranch(): void
    {
        $this->authorize('setup.manage-branches');

        $companyId = $this->companyId();

        $validated = $this->validate([
            'branchRegionId' => ['required', Rule::exists('regions', 'id')->where('company_id', $companyId)],
            'branchName' => ['required', 'string', 'max:255', Rule::unique('branches', 'name')
                ->where('region_id', $this->branchRegionId)
                ->ignore($this->editingBranchId)],
        ]);

        if ($this->editingBranchId) {
            $this->branches()->findOrFail($this->editingBranchId)
                ->update(['region_id' => $validated['branchRegionId'], 'name' => $validated['branchName']]);
        } else {
            Branch::create([
                'company_id' => $companyId,
                'region_id' => $validated['branchRegionId'],
                'name' => $validated['branchName'],
            ]);
        }

        $this->dispatch('close-modal', 'branch-form');
        $this->dispatch('setup-saved');
    }

    public function deleteBranch(int $branchId): void
    {
        $this->authorize('setup.manage-branches');

        $branch = $this->branches()->withCount('users')->findOrFail($branchId);

        if ($branch->users_count > 0) {
            $this->addError('delete', __('Reassign the staff in :branch before deleting it.', ['branch' => $branch->name]));

            return;
        }

        $branch->delete();
        $this->dispatch('setup-saved');
    }

    private function companyId(): int
    {
        return auth()->user()->company_id ?? abort(403);
    }

    /**
     * @return Builder<Region>
     */
    private function regions(): Builder
    {
        return Region::query()->where('company_id', $this->companyId());
    }

    /**
     * @return Builder<Branch>
     */
    private function branches(): Builder
    {
        return Branch::query()->where('company_id', $this->companyId());
    }

    /**
     * @return array{regions: Collection<int, Region>}
     */
    public function with(): array
    {
        $this->authorize('setup.branches');

        return [
            'regions' => $this->regions()
                ->with(['branches' => fn ($query) => $query->withCount('users')->orderBy('name')])
                ->orderBy('name')
                ->get(),
        ];
    }
}; ?>

<x-slot name="header">
    <h2 class="text-2xl font-extrabold leading-tight text-gray-900">{{ __('Regions & Branches') }}</h2>
    <p class="text-xs text-gray-600">{{ __('Your company\'s regions and the branches inside them.') }}</p>
</x-slot>

<div class="flex flex-col gap-4 p-4 sm:p-6">
    <div class="flex items-center justify-between gap-3">
        <div class="flex items-center gap-3">
            <span class="rounded-full bg-brand-50 px-3 py-1 text-[10px] font-extrabold uppercase tracking-wide text-brand-700">{{ $regions->count() }} {{ __('regions') }}</span>
            <span class="rounded-full bg-brand-50 px-3 py-1 text-[10px] font-extrabold uppercase tracking-wide text-brand-700">{{ $regions->sum(fn ($region) => $region->branches->count()) }} {{ __('branches') }}</span>
            <x-action-message on="setup-saved" class="text-sm font-bold text-green-700">{{ __('Saved.') }}</x-action-message>
        </div>

        @can('setup.manage-branches')
            <div class="flex gap-2">
                <x-secondary-button wire:click="createRegion">{{ __('Add region') }}</x-secondary-button>
                <x-primary-button wire:click="createBranch" :disabled="$regions->isEmpty()">{{ __('Add branch') }}</x-primary-button>
            </div>
        @endcan
    </div>

    <x-input-error :messages="$errors->get('delete')" />

    @forelse ($regions as $region)
        <section wire:key="region-{{ $region->id }}" class="overflow-hidden rounded-lg bg-white shadow-sm">
            <header class="flex items-center justify-between bg-gray-50 px-4 py-2">
                <h3 class="text-sm font-extrabold text-gray-900">{{ $region->name }}</h3>

                @can('setup.manage-branches')
                    <div class="flex gap-3 text-xs font-bold uppercase tracking-wide">
                        <button type="button" wire:click="createBranch({{ $region->id }})" class="text-brand-700 hover:text-brand-900">{{ __('Add branch') }}</button>
                        <button type="button" wire:click="editRegion({{ $region->id }})" class="text-brand-700 hover:text-brand-900">{{ __('Rename') }}</button>
                        <button type="button" wire:click="deleteRegion({{ $region->id }})" wire:confirm="{{ __('Delete this region?') }}" class="text-red-600 hover:text-red-800">{{ __('Delete') }}</button>
                    </div>
                @endcan
            </header>

            <table class="min-w-full text-left text-xs">
                <thead class="text-[10px] font-extrabold uppercase tracking-wide text-gray-500">
                    <tr>
                        <th class="px-4 py-2">{{ __('ID') }}</th>
                        <th class="px-4 py-2">{{ __('Branch') }}</th>
                        <th class="px-4 py-2">{{ __('Staff') }}</th>
                        <th class="px-4 py-2"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($region->branches as $branch)
                        <tr wire:key="branch-{{ $branch->id }}">
                            <td class="px-4 py-2 text-gray-500">{{ $branch->id }}</td>
                            <td class="px-4 py-2 font-bold text-gray-900">{{ $branch->name }}</td>
                            <td class="px-4 py-2">{{ $branch->users_count }}</td>
                            <td class="px-4 py-2 text-right">
                                @can('setup.manage-branches')
                                    <div class="flex justify-end gap-3 text-xs font-bold uppercase tracking-wide">
                                        <button type="button" wire:click="editBranch({{ $branch->id }})" class="text-brand-700 hover:text-brand-900">{{ __('Edit') }}</button>
                                        <button type="button" wire:click="deleteBranch({{ $branch->id }})" wire:confirm="{{ __('Delete this branch?') }}" class="text-red-600 hover:text-red-800">{{ __('Delete') }}</button>
                                    </div>
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-4 py-4 text-center text-gray-500">{{ __('No branches yet.') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </section>
    @empty
        <div class="rounded-lg bg-white px-4 py-8 text-center text-xs text-gray-500 shadow-sm">{{ __('No regions yet.') }}</div>
    @endforelse

    <x-modal name="region-form" maxWidth="md" focusable>
        <form wire:submit="saveRegion" class="flex flex-col gap-4 p-6">
            <h3 class="text-lg font-bold text-gray-900">{{ $editingRegionId ? __('Rename region') : __('Add region') }}</h3>

            <div>
                <x-input-label for="region_name" :value="__('Region name')" />
                <x-text-input wire:model="regionName" id="region_name" type="text" class="mt-1 block w-full" />
                <x-input-error :messages="$errors->get('regionName')" class="mt-2" />
            </div>

            <div class="flex justify-end gap-3">
                <x-secondary-button x-on:click="$dispatch('close')">{{ __('Cancel') }}</x-secondary-button>
                <x-primary-button>{{ __('Save') }}</x-primary-button>
            </div>
        </form>
    </x-modal>

    <x-modal name="branch-form" maxWidth="md" focusable>
        <form wire:submit="saveBranch" class="flex flex-col gap-4 p-6">
            <h3 class="text-lg font-bold text-gray-900">{{ $editingBranchId ? __('Edit branch') : __('Add branch') }}</h3>

            <div>
                <x-input-label for="branch_region" :value="__('Region')" />
                <select wire:model="branchRegionId" id="branch_region" class="mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                    <option value="">{{ __('Select a region') }}</option>
                    @foreach ($regions as $region)
                        <option value="{{ $region->id }}">{{ $region->name }}</option>
                    @endforeach
                </select>
                <x-input-error :messages="$errors->get('branchRegionId')" class="mt-2" />
            </div>

            <div>
                <x-input-label for="branch_name" :value="__('Branch name')" />
                <x-text-input wire:model="branchName" id="branch_name" type="text" class="mt-1 block w-full" />
                <x-input-error :messages="$errors->get('branchName')" class="mt-2" />
            </div>

            <div class="flex justify-end gap-3">
                <x-secondary-button x-on:click="$dispatch('close')">{{ __('Cancel') }}</x-secondary-button>
                <x-primary-button>{{ __('Save') }}</x-primary-button>
            </div>
        </form>
    </x-modal>
</div>
