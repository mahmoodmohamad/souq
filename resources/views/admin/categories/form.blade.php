@extends('layouts.admin')

@section('title', __('souq.admin.new_category'))

@section('content')
    <form method="POST" action="{{ $category->exists ? route('admin.categories.update', $category) : route('admin.categories.store') }}" class="card max-w-2xl space-y-3">
        @csrf
        @if ($category->exists) @method('PUT') @endif

        <x-field name="name" label="الاسم"><x-input name="name" :value="$category->name" required /></x-field>
        <x-field name="name_en" label="Name (EN)"><x-input name="name_en" :value="$category->name_en" /></x-field>
        <x-field name="slug" label="Slug"><x-input name="slug" :value="$category->slug" /></x-field>
        <x-field name="parent_id" label="التصنيف الأب">
            <x-select name="parent_id" :options="$parents->mapWithKeys(fn ($p) => [$p->id => $p->label()])->all()" :selected="$category->parent_id" placeholder="—" />
        </x-field>
        <x-field name="position" label="الترتيب"><x-input name="position" type="number" :value="$category->position ?? 0" /></x-field>
        <label class="flex items-center gap-2 text-sm text-stone-600">
            <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $category->is_active)) class="h-4 w-4 rounded border-stone-300 text-brand-700"> ظاهر
        </label>

        <div class="flex gap-2">
            <button class="btn-primary">{{ __('souq.actions.save') }}</button>
            <a href="{{ route('admin.categories.index') }}" class="btn-ghost">{{ __('souq.actions.back') }}</a>
        </div>
    </form>
@endsection
