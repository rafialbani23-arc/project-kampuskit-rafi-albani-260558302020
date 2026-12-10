@props(['fields', 'form'])
<div class="campus-fields">
@foreach($fields as $name => $field)
<x-editor.field :name="'form.'.$name" :label="$field[0]" :type="$field[1] ?? 'text'" :value="$form[$name] ?? ''" :old-input="false" :wire:model="'form.'.$name" :required="$field[3] ?? false">
@if(($field[1] ?? '') === 'select')@foreach($field[2] as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach @endif
</x-editor.field>
@endforeach
</div>
