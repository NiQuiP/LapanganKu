@props(['name', 'label', 'autocomplete'])

<div class="password-field" data-password-field>
    <label for="{{ $name }}">{{ $label }}</label>
    <div class="password-input">
        <input id="{{ $name }}" name="{{ $name }}" type="password" autocomplete="{{ $autocomplete }}" {{ $attributes }}>
        <button type="button" class="password-toggle" data-password-toggle hidden
            aria-controls="{{ $name }}" aria-label="Tampilkan isi kolom {{ $label }}" aria-pressed="false">
            <i data-lucide="eye" aria-hidden="true"></i>
            <i data-lucide="eye-off" aria-hidden="true"></i>
        </button>
    </div>
</div>
