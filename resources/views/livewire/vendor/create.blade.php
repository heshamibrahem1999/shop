<div class="mx-auto max-w-3xl px-4 py-10 sm:px-6 lg:px-8">
    <a href="{{ route('vendor.index') }}" class="text-sm font-medium text-slate-500 transition hover:text-slate-900">
        ← Back to my stores
    </a>

    <div class="mt-6">
        <p class="text-sm font-semibold text-orange-600">Seller onboarding</p>
        <h1 class="mt-2 text-3xl font-bold tracking-tight text-slate-950">Create your store</h1>
        <p class="mt-2 text-sm leading-6 text-slate-600">
            Enter your store details. Your application will be created with pending status until it is reviewed.
        </p>
    </div>

    <form wire:submit="create" class="mt-8 space-y-6 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
        <div class="grid gap-5 sm:grid-cols-2">
            <div class="sm:col-span-2">
                <label for="name" class="mb-1.5 block text-sm font-medium text-slate-700">Store name</label>
                <input
                    id="name"
                    type="text"
                    wire:model.live.debounce.300ms="name"
                    maxlength="150"
                    required
                    class="w-full rounded-xl border border-slate-300 px-3.5 py-3 text-sm outline-none transition focus:border-orange-500 focus:ring-4 focus:ring-orange-100"
                    placeholder="North Star Store"
                >
                @error('name')
                    <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="sm:col-span-2">
                <label for="slug" class="mb-1.5 block text-sm font-medium text-slate-700">Store URL identifier</label>
                <div class="flex overflow-hidden rounded-xl border border-slate-300 focus-within:border-orange-500 focus-within:ring-4 focus-within:ring-orange-100">
                    <span class="flex items-center border-r border-slate-200 bg-slate-50 px-3 text-sm text-slate-500">shop/</span>
                    <input
                        id="slug"
                        type="text"
                        wire:model="slug"
                        maxlength="160"
                        required
                        class="min-w-0 flex-1 border-0 px-3.5 py-3 text-sm outline-none focus:ring-0"
                        placeholder="north-star-store"
                    >
                </div>
                <p class="mt-1.5 text-xs text-slate-500">Use lowercase letters, numbers and hyphens.</p>
                @error('slug')
                    <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="sm:col-span-2">
                <label for="legal_name" class="mb-1.5 block text-sm font-medium text-slate-700">Legal business name <span class="font-normal text-slate-400">(optional)</span></label>
                <input
                    id="legal_name"
                    type="text"
                    wire:model="legal_name"
                    maxlength="190"
                    class="w-full rounded-xl border border-slate-300 px-3.5 py-3 text-sm outline-none transition focus:border-orange-500 focus:ring-4 focus:ring-orange-100"
                    placeholder="Registered business name"
                >
                @error('legal_name')
                    <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="email" class="mb-1.5 block text-sm font-medium text-slate-700">Store contact email <span class="font-normal text-slate-400">(optional)</span></label>
                <input
                    id="email"
                    type="email"
                    wire:model="email"
                    maxlength="254"
                    class="w-full rounded-xl border border-slate-300 px-3.5 py-3 text-sm outline-none transition focus:border-orange-500 focus:ring-4 focus:ring-orange-100"
                    placeholder="store@example.com"
                >
                @error('email')
                    <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="phone" class="mb-1.5 block text-sm font-medium text-slate-700">Store phone <span class="font-normal text-slate-400">(optional)</span></label>
                <input
                    id="phone"
                    type="tel"
                    wire:model="phone"
                    maxlength="32"
                    class="w-full rounded-xl border border-slate-300 px-3.5 py-3 text-sm outline-none transition focus:border-orange-500 focus:ring-4 focus:ring-orange-100"
                    placeholder="+20 100 000 0000"
                >
                @error('phone')
                    <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="sm:col-span-2">
                <label for="default_currency" class="mb-1.5 block text-sm font-medium text-slate-700">Default store currency</label>
                <select
                    id="default_currency"
                    wire:model="default_currency"
                    class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-3 text-sm outline-none transition focus:border-orange-500 focus:ring-4 focus:ring-orange-100"
                >
                    <option value="EGP">EGP — Egyptian Pound</option>
                    <option value="USD">USD — US Dollar</option>
                    <option value="SAR">SAR — Saudi Riyal</option>
                    <option value="AED">AED — UAE Dirham</option>
                </select>
                @error('default_currency')
                    <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <div class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm leading-6 text-amber-900">
            <strong>Review process:</strong> Your store will be created as pending. You can access its seller workspace, but public selling and listing approval will be controlled by the Shop administration workflow added in a later phase.
        </div>

        <div class="flex flex-col-reverse gap-3 border-t border-slate-100 pt-5 sm:flex-row sm:justify-end">
            <a href="{{ route('vendor.index') }}" class="inline-flex items-center justify-center rounded-xl border border-slate-200 px-4 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
                Cancel
            </a>
            <button
                type="submit"
                wire:loading.attr="disabled"
                class="inline-flex items-center justify-center rounded-xl bg-orange-500 px-5 py-3 text-sm font-semibold text-white transition hover:bg-orange-600 disabled:cursor-wait disabled:opacity-60"
            >
                <span wire:loading.remove wire:target="create">Submit store application</span>
                <span wire:loading wire:target="create">Creating store…</span>
            </button>
        </div>
    </form>
</div>
