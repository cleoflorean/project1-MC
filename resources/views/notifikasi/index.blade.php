@extends($layout)

@section('title', 'Notifikasi - Tani Harvest')
@section('page-title', 'Notifikasi')

@section('content')
<div class="container py-4" style="max-width: 900px;">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
        <div>
            <h4 class="fw-bold mb-1" style="color: #14201a;">Notifikasi Saya</h4>
            <p class="text-muted mb-0" style="font-size: 0.9rem;">
                @if($unreadCount > 0)
                    Anda memiliki <strong>{{ $unreadCount }}</strong> notifikasi belum dibaca.
                @else
                    Semua notifikasi sudah dibaca.
                @endif
            </p>
        </div>

        @if($unreadCount > 0)
            <form action="{{ route('notifikasi.readAll') }}" method="POST" class="m-0">
                @csrf
                <button type="submit" class="btn btn-sm btn-success rounded-pill px-3">
                    <i class="fas fa-check-double me-1"></i> Tandai Semua Dibaca
                </button>
            </form>
        @endif
    </div>

    <div class="card border-0 shadow-sm" style="border-radius: 18px; overflow: hidden;">
        <div class="list-group list-group-flush">
            @forelse($notifications as $notif)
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
                <div class="list-group-item d-flex align-items-start gap-3 p-3 {{ $isUnread ? 'bg-success-subtle bg-opacity-25' : '' }}">
                    <span class="d-inline-flex align-items-center justify-content-center flex-shrink-0 rounded-circle mt-1"
                          style="width: 42px; height: 42px; background: {{ $badgeBg }}; color: {{ $badgeFg }};">
                        <i class="fas {{ $icon }}"></i>
                    </span>

                    <div class="flex-grow-1" style="min-width: 0;">
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                            <a href="{{ route('notifikasi.open', $notif->id) }}" class="fw-bold text-dark text-decoration-none">
                                {{ $data['title'] ?? 'Notifikasi' }}
                                @if($isUnread)
                                    <span class="badge bg-success ms-1" style="font-size: 0.68rem;">Baru</span>
                                @endif
                            </a>
                            <small class="text-muted">{{ $notif->created_at?->diffForHumans() }}</small>
                        </div>
                        <p class="mb-2 text-secondary" style="font-size: 0.9rem;">
                            {{ $data['message'] ?? '' }}
                        </p>
                        <div class="d-flex align-items-center gap-2">
                            <a href="{{ route('notifikasi.open', $notif->id) }}" class="btn btn-sm btn-outline-success rounded-pill px-3">
                                Lihat Detail
                            </a>
                            @if($isUnread)
                                <form action="{{ route('notifikasi.read', $notif->id) }}" method="POST" class="m-0">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-link text-muted text-decoration-none">
                                        Tandai dibaca
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>
                </div>
            @empty
                <div class="text-center py-5 text-muted">
                    <i class="fas fa-bell-slash fa-2x mb-2 opacity-50"></i>
                    <p class="mb-0">Belum ada notifikasi untuk Anda.</p>
                </div>
            @endforelse
        </div>
    </div>

    @if($notifications->hasPages())
        <div class="mt-3">
            {{ $notifications->links() }}
        </div>
    @endif
</div>
@endsection
