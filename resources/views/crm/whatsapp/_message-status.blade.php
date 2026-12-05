@php
    $receiptState = strtolower(trim((string) $status));
    if (! in_array($receiptState, ['uploading', 'sending', 'failed', 'deleted', 'read', 'delivered', 'sent'], true)) {
        $receiptState = 'unknown';
    }
    $receiptLabel = __('whatsapp_window.receipt_' . $receiptState);
@endphp
<span class="wb-status is-{{ $receiptState }}" title="{{ $receiptLabel }}">
    <span class="wb-status-icon" aria-hidden="true">
        @if ($receiptState === 'read')
            @if ($contactAvatar)
                <img src="{{ $contactAvatar }}" alt="">
            @else
                <svg viewBox="0 0 20 20" fill="none" aria-hidden="true">
                    <path d="M2 10s3-5 8-5 8 5 8 5-3 5-8 5-8-5-8-5Z" stroke="currentColor" stroke-width="1.5"/>
                    <circle cx="10" cy="10" r="2.5" stroke="currentColor" stroke-width="1.5"/>
                </svg>
            @endif
        @else
            <svg viewBox="0 0 16 16" fill="none" aria-hidden="true">
                <circle cx="8" cy="8" r="6.5" stroke="currentColor"/>
                @if (in_array($receiptState, ['sent', 'delivered'], true))
                    <path d="m4.5 8 2.2 2.2 4.8-4.6" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                @elseif ($receiptState === 'failed')
                    <path d="M8 4.5v4M8 11h.01" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
                @endif
            </svg>
        @endif
    </span>
    <span class="wb-status-label">{{ $receiptLabel }}</span>
</span>
