@auth
@php
    $notifUser = auth()->user();
    $unreadNotifCount = $notifUser->unreadNotifications()->count();
    $latestNotifs = $notifUser->notifications()->latest()->limit(8)->get();
@endphp
<div class="dropdown th-notif-dropdown" data-notif-widget data-feed-url="{{ route('notifikasi.feed') }}" data-read-all-url="{{ route('notifikasi.readAll') }}">
    <button class="btn position-relative d-inline-flex align-items-center justify-content-center"
            type="button"
            data-bs-toggle="dropdown"
            aria-expanded="false"
            aria-label="Notifikasi"
            style="width: 40px; height: 40px; border-radius: 999px; background: #f3f5f2; border: 1px solid #e3e8e2; color: #1e293b;">
        <i class="fas fa-bell"></i>
        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger {{ $unreadNotifCount > 0 ? '' : 'd-none' }}"
              data-notif-badge
              style="font-size: 0.68rem;">
            {{ $unreadNotifCount > 99 ? '99+' : $unreadNotifCount }}
        </span>
    </button>

    <div class="dropdown-menu dropdown-menu-end shadow-lg border-0 p-0 mt-2"
         style="width: 340px; max-width: 90vw; border-radius: 16px; overflow: hidden;">
        <div class="d-flex align-items-center justify-content-between px-3 py-2 border-bottom bg-light">
            <span class="fw-bold" style="font-size: 0.92rem; color: #14201a;">
                <i class="fas fa-bell me-1 text-success"></i> Notifikasi
            </span>
            <button type="button"
                    class="btn btn-link btn-sm text-decoration-none p-0 fw-semibold"
                    data-notif-read-all
                    style="font-size: 0.78rem; color: #166534;">
                Tandai semua dibaca
            </button>
        </div>

        <div data-notif-list style="max-height: 340px; overflow-y: auto;">
            @forelse($latestNotifs as $notif)
                @php
                    $data = $notif->data ?? [];
                    $isUnread = $notif->read_at === null;
                    $icon = $data['icon'] ?? 'fa-bell';
                    $color = $data['color'] ?? 'success';
                    $badgeBg = match($color) {
                        'danger' => '#fee2e2',
                        'warning' => '#fef3c7',
                        'info' => '#e0f2fe',
                        'primary' => '#ede9fe',
                        default => '#dcfce7',
                    };
                    $badgeFg = match($color) {
                        'danger' => '#991b1b',
                        'warning' => '#92400e',
                        'info' => '#075985',
                        'primary' => '#5b21b6',
                        default => '#166534',
                    };
                @endphp
                <a href="{{ route('notifikasi.open', $notif->id) }}"
                   class="dropdown-item d-flex align-items-start gap-2 px-3 py-2 border-bottom text-wrap {{ $isUnread ? 'bg-success-subtle bg-opacity-25' : '' }}"
                   style="white-space: normal;">
                    <span class="d-inline-flex align-items-center justify-content-center flex-shrink-0 rounded-circle mt-1"
                          style="width: 34px; height: 34px; background: {{ $badgeBg }}; color: {{ $badgeFg }};">
                        <i class="fas {{ $icon }}" style="font-size: 0.85rem;"></i>
                    </span>
                    <div class="flex-grow-1" style="min-width: 0;">
                        <div class="d-flex align-items-center justify-content-between gap-1">
                            <span class="fw-bold text-dark" style="font-size: 0.84rem;">{{ $data['title'] ?? 'Notifikasi' }}</span>
                            @if($isUnread)
                                <span class="rounded-circle bg-success flex-shrink-0" style="width: 8px; height: 8px;"></span>
                            @endif
                        </div>
                        <div class="text-muted" style="font-size: 0.78rem; line-height: 1.35;">
                            {{ $data['message'] ?? '' }}
                        </div>
                        <div class="text-secondary mt-1" style="font-size: 0.7rem;">
                            {{ $notif->created_at?->diffForHumans() }}
                        </div>
                    </div>
                </a>
            @empty
                <div class="text-center text-muted py-4 px-3" style="font-size: 0.84rem;">
                    Belum ada notifikasi.
                </div>
            @endforelse
        </div>

        <a href="{{ route('notifikasi.index') }}"
           class="d-block text-center py-2 fw-semibold text-decoration-none bg-light"
           style="font-size: 0.82rem; color: #166534;">
            Lihat semua notifikasi
        </a>
    </div>
</div>

@once
@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('[data-notif-widget]').forEach(function (widget) {
        const feedUrl = widget.getAttribute('data-feed-url');
        const readAllUrl = widget.getAttribute('data-read-all-url');
        const badge = widget.querySelector('[data-notif-badge]');
        const list = widget.querySelector('[data-notif-list]');
        const readAllBtn = widget.querySelector('[data-notif-read-all]');
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';

        const colorStyles = {
            danger: { bg: '#fee2e2', fg: '#991b1b' },
            warning: { bg: '#fef3c7', fg: '#92400e' },
            info: { bg: '#e0f2fe', fg: '#075985' },
            primary: { bg: '#ede9fe', fg: '#5b21b6' },
            success: { bg: '#dcfce7', fg: '#166534' }
        };

        function escapeHtml(str) {
            return String(str ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;');
        }

        function renderFeed(data) {
            if (badge) {
                const count = Number(data.unread_count || 0);
                badge.textContent = count > 99 ? '99+' : String(count);
                badge.classList.toggle('d-none', count <= 0);
            }
            if (!list || !Array.isArray(data.notifications)) return;
            if (data.notifications.length === 0) {
                list.innerHTML = '<div class="text-center text-muted py-4 px-3" style="font-size: 0.84rem;">Belum ada notifikasi.</div>';
                return;
            }
            list.innerHTML = data.notifications.map(function (item) {
                const st = colorStyles[item.color] || colorStyles.success;
                const unreadClass = item.read ? '' : 'bg-success-subtle bg-opacity-25';
                const dot = item.read ? '' : '<span class="rounded-circle bg-success flex-shrink-0" style="width: 8px; height: 8px;"></span>';
                return `
                    <a href="${escapeHtml(item.url)}" class="dropdown-item d-flex align-items-start gap-2 px-3 py-2 border-bottom text-wrap ${unreadClass}" style="white-space: normal;">
                        <span class="d-inline-flex align-items-center justify-content-center flex-shrink-0 rounded-circle mt-1" style="width: 34px; height: 34px; background: ${st.bg}; color: ${st.fg};">
                            <i class="fas ${escapeHtml(item.icon)}" style="font-size: 0.85rem;"></i>
                        </span>
                        <div class="flex-grow-1" style="min-width: 0;">
                            <div class="d-flex align-items-center justify-content-between gap-1">
                                <span class="fw-bold text-dark" style="font-size: 0.84rem;">${escapeHtml(item.title)}</span>
                                ${dot}
                            </div>
                            <div class="text-muted" style="font-size: 0.78rem; line-height: 1.35;">${escapeHtml(item.message)}</div>
                            <div class="text-secondary mt-1" style="font-size: 0.7rem;">${escapeHtml(item.time_ago)}</div>
                        </div>
                    </a>
                `;
            }).join('');
        }

        function refreshFeed() {
            if (!feedUrl) return;
            fetch(feedUrl, { headers: { 'Accept': 'application/json' } })
                .then(function (res) { return res.ok ? res.json() : null; })
                .then(function (data) { if (data) renderFeed(data); })
                .catch(function () {});
        }

        if (readAllBtn && readAllUrl) {
            readAllBtn.addEventListener('click', function (e) {
                e.preventDefault();
                e.stopPropagation();
                fetch(readAllUrl, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json'
                    }
                }).then(function () { refreshFeed(); }).catch(function () {});
            });
        }

        setInterval(refreshFeed, 20000);
    });
});
</script>
@endpush
@endonce
@endauth
