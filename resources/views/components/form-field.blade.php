@props(['name', 'label', 'type' => 'text', 'value' => '', 'required' => false, 'autocomplete' => null])
@php($fieldValue = old($name, $value))
<div>
    <label for="{{ $name }}" class="block text-sm font-semibold mb-2">{{ $label }}</label>
    <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}"
           @if ($type !== 'password') value="{{ is_scalar($fieldValue) ? $fieldValue : '' }}" @endif
           @required($required) @if ($autocomplete) autocomplete="{{ $autocomplete }}" @endif
           @error($name) aria-invalid="true" aria-describedby="{{ $name }}-error" @enderror
           {{ $attributes->class(['w-full min-h-11 rounded-lg px-3 py-2 border border-[#bfdbf7] dark:border-[#315169] bg-white dark:bg-[#132838] text-[#022b3a] dark:text-white']) }}>
    @error($name)<p id="{{ $name }}-error" class="mt-2 text-sm text-[#ba1a1a] dark:text-[#ffb4ab]">{{ $message }}</p>@enderror
</div>
