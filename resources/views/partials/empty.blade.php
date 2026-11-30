<div class="empty-state">
    <i class="bi {{ $icon ?? 'bi-inbox' }}" aria-hidden="true"></i>
    <div class="empty-title">{{ $title }}</div>
    @isset($text)
        <p class="empty-text">{{ $text }}</p>
    @endisset
</div>
