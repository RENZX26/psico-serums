@props(['field', 'bag' => 'default'])

@error($field, $bag)
    <p {{ $attributes->merge(['class' => 'mt-1.5 text-xs font-medium text-rose-600']) }}>{{ $message }}</p>
@enderror
