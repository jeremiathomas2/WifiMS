@props(['label' => 'Row actions'])

<div class="table-actions">
    <button type="button"
            class="table-actions-toggle"
            data-table-actions-toggle
            aria-haspopup="true"
            aria-expanded="false"
            aria-label="{{ $label }}"
            title="{{ $label }}">
        <i class="fas fa-ellipsis-vertical" aria-hidden="true"></i>
    </button>
    <div class="table-actions-menu" data-table-actions-menu role="menu" aria-label="{{ $label }}">
        {{ $slot }}
    </div>
</div>
