@props(['disabled' => false, 'bag' => 'default', 'as' => 'input', 'showErrors' => true])

@php
    $name = $attributes->get('name');
    $id = $attributes->get('id', $name);
    $messages = $showErrors ? $errors->getBag($bag)->get($name) : [];
    $control = $attributes->class('field')->merge(['id' => $id]);
    if ($messages) {
        $description = trim($attributes->get('aria-describedby', '').' '.$id.'-error');
        $control = $control->except('aria-describedby')->merge(['aria-invalid' => 'true', 'aria-describedby' => $description]);
    }
@endphp

@if ($as === 'textarea')
    <textarea @disabled($disabled) {{ $control }}>{{ $slot }}</textarea>
@elseif ($as === 'select')
    <select @disabled($disabled) {{ $control }}>{{ $slot }}</select>
@else
    <input @disabled($disabled) {{ $control }}>
@endif
<x-input-error :id="$id.'-error'" :messages="$messages" />
