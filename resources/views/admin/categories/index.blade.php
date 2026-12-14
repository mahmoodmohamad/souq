@extends('layouts.admin')

@section('title', __('souq.admin.categories'))

@section('content')
    <div class="mb-4 flex justify-end">
        <a href="{{ route('admin.categories.create') }}" class="btn-primary py-2 text-xs">{{ __('souq.admin.new_category') }}</a>
    </div>

    <div class="space-y-2">
        @foreach ($categories as $category)
            <div class="card py-3">
                <div class="flex items-center justify-between gap-2">
                    <div>
                        <p class="text-sm font-semibold text-stone-800">{{ $category->label() }}</p>
                        <p class="text-xs text-stone-500">{{ $category->slug }} · {{ $category->products_count }} {{ __('souq.admin.products') }}</p>
                    </div>
                    <div class="flex items-center gap-2 text-xs">
                        <a href="{{ route('admin.categories.edit', $category) }}" class="font-semibold text-brand-700 hover:underline">{{ __('souq.actions.edit') }}</a>
                        <form method="POST" action="{{ route('admin.categories.destroy', $category) }}" onsubmit="return confirm('{{ __('souq.actions.delete') }}?')">
                            @csrf @method('DELETE')
                            <button class="font-semibold text-red-600 hover:underline">{{ __('souq.actions.delete') }}</button>
                        </form>
                    </div>
                </div>
                @if ($category->children->isNotEmpty())
                    <ul class="ms-4 mt-2 space-y-1 border-s border-stone-100 ps-3 text-xs text-stone-600">
                        @foreach ($category->children as $child)
                            <li class="flex items-center justify-between">
                                <a href="{{ route('admin.categories.edit', $child) }}" class="hover:text-brand-700">{{ $child->label() }}</a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        @endforeach
    </div>
@endsection
