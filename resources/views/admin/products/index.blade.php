@extends('layouts.admin')

@section('title', __('souq.admin.products'))

@section('content')
    <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
        <form method="GET" class="flex gap-2">
            <input type="search" name="q" value="{{ request('q') }}" placeholder="{{ __('souq.shop.search_placeholder') }}" class="field-input py-2 text-sm">
            <button class="btn-ghost py-2 text-xs">{{ __('souq.actions.search') }}</button>
        </form>
        <a href="{{ route('admin.products.create') }}" class="btn-primary py-2 text-xs">{{ __('souq.admin.new_product') }}</a>
    </div>

    <div class="overflow-x-auto rounded-2xl bg-white shadow-sm ring-1 ring-stone-200/70">
        <table class="min-w-full divide-y divide-stone-100 text-sm">
            <thead class="bg-stone-50 text-xs text-stone-500">
                <tr>
                    <th class="px-4 py-2.5 text-start font-medium">{{ __('souq.admin.products') }}</th>
                    <th class="px-4 py-2.5 text-start font-medium">{{ __('souq.shop.categories') }}</th>
                    <th class="px-4 py-2.5 text-start font-medium">{{ __('souq.shop.price') }}</th>
                    <th class="px-4 py-2.5 text-start font-medium">{{ __('souq.admin.stock') }}</th>
                    <th class="px-4 py-2.5 text-start font-medium">{{ __('souq.admin.variants') }}</th>
                    <th class="px-4 py-2.5"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-stone-100">
                @foreach ($products as $product)
                    <tr class="hover:bg-stone-50/70">
                        <td class="px-4 py-2.5">
                            <a href="{{ route('admin.products.edit', $product) }}" class="font-semibold text-stone-800 hover:text-brand-700">{{ $product->label() }}</a>
                            <span class="block text-xs text-stone-500">{{ $product->sku }}</span>
                        </td>
                        <td class="px-4 py-2.5 text-stone-600">{{ $product->category?->label() ?? '—' }}</td>
                        <td class="px-4 py-2.5"><x-money :amount="$product->price" :currency="$product->currency" /></td>
                        <td class="px-4 py-2.5">{{ $product->totalStock() }}</td>
                        <td class="px-4 py-2.5">{{ $product->variants->count() }}</td>
                        <td class="px-4 py-2.5 text-end">
                            <form method="POST" action="{{ route('admin.products.destroy', $product) }}" onsubmit="return confirm('{{ __('souq.actions.delete') }}?')">
                                @csrf @method('DELETE')
                                <button class="text-xs font-semibold text-red-600 hover:underline">{{ __('souq.actions.delete') }}</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $products->links() }}</div>
@endsection
