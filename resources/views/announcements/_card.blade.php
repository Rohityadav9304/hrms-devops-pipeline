<style>
@keyframes fadeIn {
    from { opacity: 0; transform: translateY(12px); }
    to   { opacity: 1; transform: translateY(0); }
}
.announcement-card {
    animation: fadeIn 0.4s ease both;
}
.announcement-card.is-pinned {
    border: 2px solid #4f46e5 !important;
    box-shadow: 0 8px 32px rgba(79,70,229,0.18), 0 1.5px 6px rgba(249,115,22,0.10) !important;
}
.announcement-type-badge {
    display: inline-block;
    padding: 3px 12px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 700;
    letter-spacing: 0.4px;
    text-transform: uppercase;
}
.badge-announcement { background: rgba(79,70,229,0.12); color: #4f46e5; }
.badge-event        { background: rgba(249,115,22,0.12); color: #f97316; }
.badge-notice       { background: rgba(225,29,72,0.12);  color: #e11d48; }
</style>

@php
    $badgeClass = match($announcement->type) {
        'Event'  => 'badge-event',
        'Notice' => 'badge-notice',
        default  => 'badge-announcement',
    };
    $preview = \Illuminate\Support\Str::limit($announcement->content, 150);
@endphp

<div class="content-card announcement-card {{ $announcement->is_pinned ? 'is-pinned' : '' }}">
    <div class="content-card-header">
        <div style="display:flex; align-items:center; gap:8px; flex:1; min-width:0;">
            @if($announcement->is_pinned)
                <span title="Pinned" style="font-size:16px; flex-shrink:0;">📌</span>
            @endif
            <span class="content-card-title" style="font-size:15px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;">
                {{ $announcement->title }}
            </span>
        </div>
        <span class="announcement-type-badge {{ $badgeClass }}" style="flex-shrink:0;">
            {{ $announcement->type }}
        </span>
    </div>

    <div class="content-card-body" style="display:flex; flex-direction:column; gap:10px;">
        <p style="font-size:14px; color:#475569; margin:0; line-height:1.6;">
            {{ $preview }}
        </p>

        <div style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:8px; padding-top:10px; border-top:1px solid rgba(0,0,0,0.06);">
            <span style="font-size:12px; color:#94a3b8;">
                <i class="bi bi-clock" style="margin-right:4px;"></i>
                {{ $announcement->created_at->format('M d, Y') }}
            </span>
            <a href="{{ route('announcements.show', $announcement->id) }}"
               class="btn-edit"
               style="font-size:12px; padding:5px 12px;">
                <i class="bi bi-arrow-right-circle"></i> Read More
            </a>
        </div>
    </div>
</div>
