@props(['label', 'pending'])
<div>
    <button type="submit" class="auth-submit" :disabled="submitting" :aria-disabled="submitting.toString()">
        <span x-text="submitting ? @js($pending) : @js($label)">{{ $label }}</span>
        <span class="auth-submit-spinner" x-cloak x-show="submitting" aria-hidden="true"></span>
        <span x-show="!submitting" aria-hidden="true"><x-icon name="arrow" size="17" /></span>
    </button>
    <span class="sr-only" role="status" aria-live="polite" aria-atomic="true" x-text="submitting ? @js($pending) : ''"></span>
</div>
