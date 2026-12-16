<?php

use App\Enums\CustomerStatus;
use App\Models\Customer;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('layouts.app')] class extends Component {
    public string $name = '';

    public string $idNumber = '';

    public string $phone = '';

    public string $gender = '';

    public string $dateOfBirth = '';

    public string $residence = '';

    public string $occupation = '';

    public function mount(): void
    {
        $this->authorize('customers.register');
    }

    public function register(): void
    {
        $this->authorize('customers.register');

        $user = auth()->user();

        abort_unless($user->branch_id, 403);

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'idNumber' => ['required', 'string', 'regex:/^[A-Za-z0-9]{6,20}$/', Rule::unique('customers', 'id_number')->where('company_id', $user->company_id)],
            'phone' => ['required', 'string', 'regex:/^(?:\+?254|0)[17]\d{8}$/'],
            'gender' => ['required', Rule::in(['Female', 'Male'])],
            'dateOfBirth' => ['required', 'date', 'before_or_equal:'.now()->subYears(18)->toDateString()],
            'residence' => ['nullable', 'string', 'max:255'],
            'occupation' => ['nullable', 'string', 'max:255'],
        ], attributes: [
            'idNumber' => 'ID number',
            'dateOfBirth' => 'date of birth',
        ]);

        Customer::create([
            'company_id' => $user->company_id,
            'region_id' => $user->region_id,
            'branch_id' => $user->branch_id,
            'assigned_user_id' => $user->id,
            'name' => $validated['name'],
            'id_number' => $validated['idNumber'],
            'phone' => $validated['phone'],
            'gender' => $validated['gender'],
            'date_of_birth' => $validated['dateOfBirth'],
            'residence' => $validated['residence'] ?: null,
            'occupation' => $validated['occupation'] ?: null,
            'status' => CustomerStatus::Pending,
        ]);

        $this->reset();
        $this->dispatch('customer-registered');
    }
}; ?>

<x-slot name="header">
    <h2 class="text-2xl font-extrabold leading-tight text-gray-900">{{ __('Register Customer') }}</h2>
    <p class="text-xs text-gray-600">{{ __('New customers wait for approval before they can borrow.') }}</p>
</x-slot>

<div class="p-4 sm:p-6">
    <form wire:submit="register" class="flex max-w-2xl flex-col gap-4 rounded-lg bg-white p-6 shadow-sm">
        <x-action-message on="customer-registered" class="text-sm font-bold text-green-700">{{ __('Customer registered and sent for approval.') }}</x-action-message>

        <div class="grid gap-4 sm:grid-cols-2">
            <div class="sm:col-span-2">
                <x-input-label for="name" :value="__('Full name')" />
                <x-text-input wire:model="name" id="name" type="text" class="mt-1 block w-full" />
                <x-input-error :messages="$errors->get('name')" class="mt-2" />
            </div>

            <div>
                <x-input-label for="id_number" :value="__('National ID number')" />
                <x-text-input wire:model="idNumber" id="id_number" type="text" class="mt-1 block w-full" />
                <x-input-error :messages="$errors->get('idNumber')" class="mt-2" />
            </div>

            <div>
                <x-input-label for="phone" :value="__('Phone')" />
                <x-text-input wire:model="phone" id="phone" type="tel" placeholder="0712345678" class="mt-1 block w-full" />
                <x-input-error :messages="$errors->get('phone')" class="mt-2" />
            </div>

            <div>
                <x-input-label for="gender" :value="__('Gender')" />
                <select wire:model="gender" id="gender" class="mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                    <option value="">{{ __('Select gender') }}</option>
                    <option value="Female">{{ __('Female') }}</option>
                    <option value="Male">{{ __('Male') }}</option>
                </select>
                <x-input-error :messages="$errors->get('gender')" class="mt-2" />
            </div>

            <div>
                <x-input-label for="date_of_birth" :value="__('Date of birth')" />
                <x-text-input wire:model="dateOfBirth" id="date_of_birth" type="date" class="mt-1 block w-full" />
                <x-input-error :messages="$errors->get('dateOfBirth')" class="mt-2" />
            </div>

            <div>
                <x-input-label for="residence" :value="__('Residence')" />
                <x-text-input wire:model="residence" id="residence" type="text" class="mt-1 block w-full" />
                <x-input-error :messages="$errors->get('residence')" class="mt-2" />
            </div>

            <div>
                <x-input-label for="occupation" :value="__('Occupation')" />
                <x-text-input wire:model="occupation" id="occupation" type="text" class="mt-1 block w-full" />
                <x-input-error :messages="$errors->get('occupation')" class="mt-2" />
            </div>
        </div>

        <div class="flex justify-end">
            <x-primary-button>{{ __('Register') }}</x-primary-button>
        </div>
    </form>
</div>
