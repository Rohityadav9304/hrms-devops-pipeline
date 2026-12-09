<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'HR Dashboard')</title>

    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

    @yield('styles')

    <style>
        /* ─── CSS Variables & Base ─────────────────────────────── */
        :root {
            --sidebar-width: 260px;
            --sidebar-collapsed: 70px;
            --header-height: 64px;

            /* Blue-Orange gradient theme */
            --blue:        #4f46e5;
            --blue-light:  #6366f1;
            --blue-dark:   #3730a3;
            --orange:      #f97316;
            --orange-light:#fb923c;
            --orange-dark: #ea580c;

            --grad-primary: linear-gradient(135deg, var(--blue) 0%, var(--orange) 100%);
            --grad-sidebar: linear-gradient(180deg, #1e1b4b 0%, #0f172a 60%, #1c0a00 100%);
            --grad-btn:     linear-gradient(135deg, var(--blue) 0%, var(--orange) 100%);

            --sidebar-bg:     #0f172a;
            --sidebar-accent: var(--blue-light);

            --glass-bg:     rgba(255,255,255,0.72);
            --glass-border: rgba(255,255,255,0.45);
            --glass-shadow: 0 8px 32px rgba(79,70,229,0.10), 0 1.5px 6px rgba(249,115,22,0.07);

            --radius-card: 20px;
            --radius-btn:  12px;
        }

        *, *::before, *::after { box-sizing: border-box; }

        body {
            font-family: 'Inter', sans-serif;
            background: #eef0f8;
            color: #1e293b;
            overflow-x: hidden;
            /* Animated gradient background */
            background: linear-gradient(135deg, #e8eaf6 0%, #fce8d8 50%, #e8eaf6 100%);
            background-size: 400% 400%;
            animation: bgShift 18s ease infinite;
        }

        @keyframes bgShift {
            0%   { background-position: 0% 50%; }
            50%  { background-position: 100% 50%; }
            100% { background-position: 0% 50%; }
        }

        /* Page load fade-in — opacity only, NO transform (transform creates stacking context that breaks fixed modals) */
        #main-wrapper { animation: fadeInPage 0.45s ease both; }
        @keyframes fadeInPage {
            from { opacity: 0; }
            to   { opacity: 1; }
        }

        /* ─── Sidebar ───────────────────────────────────────────── */
        #sidebar {
            position: fixed;
            top: 0; left: 0;
            width: var(--sidebar-width);
            height: 100vh;
            background: var(--grad-sidebar);
            display: flex;
            flex-direction: column;
            transition: width 0.3s cubic-bezier(.4,0,.2,1);
            z-index: 1035;
            overflow: hidden;
            box-shadow: 4px 0 24px rgba(79,70,229,0.18);
        }

        #sidebar.collapsed { width: var(--sidebar-collapsed); }

        /* Brand */
        .sidebar-brand {
            display: flex; align-items: center; gap: 12px;
            padding: 0 20px;
            height: var(--header-height);
            border-bottom: 1px solid rgba(255,255,255,0.08);
            text-decoration: none;
            white-space: nowrap; overflow: hidden;
        }
        .sidebar-brand .brand-icon {
            width: 38px; height: 38px;
            background: var(--grad-primary);
            border-radius: 12px;
            display: flex; align-items: center; justify-content: center;
            flex-shrink: 0; font-size: 18px; color: #fff;
            box-shadow: 0 4px 14px rgba(249,115,22,0.35);
        }
        .sidebar-brand .brand-text {
            font-size: 16px; font-weight: 700; color: #fff;
            letter-spacing: 0.3px; transition: opacity 0.2s;
        }
        #sidebar.collapsed .brand-text { opacity: 0; pointer-events: none; }

        /* Nav */
        .sidebar-nav { flex: 1; padding: 16px 0; overflow-y: auto; overflow-x: hidden; }
        .sidebar-nav::-webkit-scrollbar { width: 3px; }
        .sidebar-nav::-webkit-scrollbar-thumb { background: rgba(255,255,255,0.12); border-radius: 4px; }

        .nav-section-label {
            font-size: 10px; font-weight: 600; letter-spacing: 1.4px;
            color: rgba(255,255,255,0.28); text-transform: uppercase;
            padding: 14px 20px 5px;
            white-space: nowrap; overflow: hidden; transition: opacity 0.2s;
        }
        #sidebar.collapsed .nav-section-label { opacity: 0; }

        .sidebar-link {
            display: flex; align-items: center; gap: 14px;
            padding: 11px 18px;
            color: rgba(255,255,255,0.58);
            text-decoration: none;
            transition: all 0.22s cubic-bezier(.4,0,.2,1);
            white-space: nowrap; overflow: hidden;
            position: relative; margin: 2px 10px;
            border-radius: 12px;
        }
        .sidebar-link i {
            font-size: 18px; flex-shrink: 0;
            width: 28px; text-align: center;
            transition: transform 0.2s;
        }
        .sidebar-link .link-text { font-size: 14px; font-weight: 500; transition: opacity 0.2s; }
        #sidebar.collapsed .link-text { opacity: 0; pointer-events: none; }
        #sidebar.collapsed .sidebar-link { margin: 2px 6px; justify-content: center; padding: 11px; }

        .sidebar-link:hover {
            color: #fff;
            background: rgba(255,255,255,0.09);
        }
        .sidebar-link:hover i { transform: scale(1.15); }

        .sidebar-link.active {
            color: #fff;
            background: var(--grad-primary);
            box-shadow: 0 4px 18px rgba(79,70,229,0.35), 0 2px 8px rgba(249,115,22,0.2);
        }
        .sidebar-link.active i { transform: scale(1.1); }

        /* Tooltip on collapsed */
        #sidebar.collapsed .sidebar-link:hover::after {
            content: attr(data-tooltip);
            position: absolute; left: calc(var(--sidebar-collapsed) - 4px); top: 50%;
            transform: translateY(-50%);
            background: #1e1b4b; color: #fff;
            padding: 6px 12px; border-radius: 8px;
            font-size: 13px; white-space: nowrap;
            box-shadow: 0 4px 16px rgba(0,0,0,0.3);
            z-index: 9999; pointer-events: none;
        }

        /* Sidebar footer */
        .sidebar-footer {
            padding: 14px 18px;
            border-top: 1px solid rgba(255,255,255,0.08);
            display: flex; align-items: center; gap: 12px;
            overflow: hidden; white-space: nowrap;
        }
        .sidebar-footer .avatar {
            width: 36px; height: 36px; border-radius: 50%;
            background: var(--grad-primary);
            display: flex; align-items: center; justify-content: center;
            color: #fff; font-weight: 700; font-size: 14px; flex-shrink: 0;
            box-shadow: 0 2px 10px rgba(249,115,22,0.3);
        }
        .sidebar-footer .user-info { transition: opacity 0.2s; }
        .sidebar-footer .user-name { font-size: 13px; font-weight: 600; color: #fff; }
        .sidebar-footer .user-role {
            font-size: 11px;
            background: var(--grad-primary);
            -webkit-background-clip: text; -webkit-text-fill-color: transparent;
            font-weight: 600;
        }
        #sidebar.collapsed .sidebar-footer .user-info { opacity: 0; }

        /* ─── Main wrapper ──────────────────────────────────────── */
        #main-wrapper {
            margin-left: var(--sidebar-width);
            transition: margin-left 0.3s cubic-bezier(.4,0,.2,1);
            min-height: 100vh;
            display: flex; flex-direction: column;
        }
        #main-wrapper.expanded { margin-left: var(--sidebar-collapsed); }

        /* ─── Top Header ────────────────────────────────────────── */
        #top-header {
            position: sticky; top: 0; z-index: 1030;
            height: var(--header-height);
            background: rgba(255,255,255,0.78);
            backdrop-filter: blur(18px);
            -webkit-backdrop-filter: blur(18px);
            border-bottom: 1px solid rgba(255,255,255,0.5);
            display: flex; align-items: center;
            padding: 0 24px; gap: 16px;
            box-shadow: 0 2px 16px rgba(79,70,229,0.08);
        }

        #sidebar-toggle {
            background: none; border: none; cursor: pointer;
            width: 38px; height: 38px; border-radius: 10px;
            display: flex; align-items: center; justify-content: center;
            color: #64748b; font-size: 20px;
            transition: background 0.2s, color 0.2s, transform 0.2s;
        }
        #sidebar-toggle:hover { background: rgba(79,70,229,0.08); color: #4f46e5; transform: scale(1.08); }

        .header-breadcrumb { font-size: 15px; color: #64748b; flex: 1; }
        .header-breadcrumb strong { color: #1e293b; font-weight: 700; }

        .header-actions { display: flex; align-items: center; gap: 10px; }

        .header-icon-btn {
            width: 38px; height: 38px; border-radius: 10px;
            background: none; border: none; cursor: pointer;
            display: flex; align-items: center; justify-content: center;
            color: #64748b; font-size: 18px;
            transition: background 0.2s, color 0.2s, transform 0.2s;
        }
        .header-icon-btn:hover { background: rgba(249,115,22,0.08); color: #f97316; transform: scale(1.08); }

        .header-avatar {
            width: 38px; height: 38px; border-radius: 50%;
            background: linear-gradient(135deg,#4f46e5,#f97316);
            display: flex; align-items: center; justify-content: center;
            color: #fff; font-weight: 700; font-size: 14px; cursor: pointer;
            box-shadow: 0 2px 10px rgba(79,70,229,0.3);
            transition: transform 0.2s, box-shadow 0.2s;
        }
        .header-avatar:hover { transform: scale(1.08); box-shadow: 0 4px 18px rgba(249,115,22,0.35); }

        /* ─── Page Content ──────────────────────────────────────── */
        #page-content { flex: 1; padding: 28px; }

        /* ─── Glass Stat Cards ──────────────────────────────────── */
        .stat-card {
            background: rgba(255,255,255,0.72);
            backdrop-filter: blur(14px); -webkit-backdrop-filter: blur(14px);
            border: 1px solid rgba(255,255,255,0.5);
            border-radius: 20px; padding: 24px;
            box-shadow: 0 8px 32px rgba(79,70,229,0.10), 0 1.5px 6px rgba(249,115,22,0.07);
            display: flex; align-items: center; gap: 18px;
            transition: transform 0.25s cubic-bezier(.4,0,.2,1), box-shadow 0.25s;
            position: relative; overflow: hidden;
        }
        .stat-card::before {
            content: ''; position: absolute; top: 0; left: 0; right: 0; height: 3px;
            background: linear-gradient(135deg,#4f46e5,#f97316);
            opacity: 0; transition: opacity 0.25s;
        }
        .stat-card:hover { transform: translateY(-5px) scale(1.01); box-shadow: 0 16px 40px rgba(79,70,229,0.16), 0 4px 12px rgba(249,115,22,0.1); }
        .stat-card:hover::before { opacity: 1; }
        .stat-card:hover .stat-icon { transform: scale(1.12) rotate(-4deg); }

        .stat-icon {
            width: 58px; height: 58px; border-radius: 16px;
            display: flex; align-items: center; justify-content: center;
            font-size: 26px; flex-shrink: 0; transition: transform 0.25s;
        }
        .stat-icon.indigo  { background: linear-gradient(135deg,#eef2ff,#c7d2fe); color: #4f46e5; }
        .stat-icon.emerald { background: linear-gradient(135deg,#ecfdf5,#a7f3d0); color: #059669; }
        .stat-icon.amber   { background: linear-gradient(135deg,#fffbeb,#fde68a); color: #d97706; }
        .stat-icon.rose    { background: linear-gradient(135deg,#fff1f2,#fecdd3); color: #e11d48; }
        .stat-icon.orange  { background: linear-gradient(135deg,#fff7ed,#fed7aa); color: #ea580c; }

        .stat-value { font-size: 30px; font-weight: 800; color: #1e293b; line-height: 1; }
        .stat-label { font-size: 13px; color: #64748b; margin-top: 5px; font-weight: 500; }

        /* Skeleton shimmer */
        .stat-card.skeleton .stat-value,
        .stat-card.skeleton .stat-label,
        .stat-card.skeleton .stat-icon {
            background: linear-gradient(90deg,#e2e8f0 25%,#f1f5f9 50%,#e2e8f0 75%);
            background-size: 200% 100%; animation: shimmer 1.4s infinite;
            border-radius: 8px; color: transparent !important;
        }
        @keyframes shimmer { 0%{background-position:200% 0} 100%{background-position:-200% 0} }

        /* ─── Glass Content Card ────────────────────────────────── */
        .content-card {
            background: rgba(255,255,255,0.72);
            backdrop-filter: blur(14px); -webkit-backdrop-filter: blur(14px);
            border: 1px solid rgba(255,255,255,0.5);
            border-radius: 20px;
            box-shadow: 0 8px 32px rgba(79,70,229,0.10), 0 1.5px 6px rgba(249,115,22,0.07);
            overflow: hidden;
        }
        .content-card-header {
            padding: 20px 24px;
            border-bottom: 1px solid rgba(79,70,229,0.08);
            display: flex; align-items: center; justify-content: space-between;
            flex-wrap: wrap; gap: 12px;
            background: rgba(255,255,255,0.4);
        }
        .content-card-title { font-size: 16px; font-weight: 700; color: #1e293b; display: flex; align-items: center; gap: 8px; }
        .content-card-body { padding: 24px; }

        /* ─── Chart cards ───────────────────────────────────────── */
        .chart-card {
            background: rgba(255,255,255,0.72);
            backdrop-filter: blur(14px); -webkit-backdrop-filter: blur(14px);
            border: 1px solid rgba(255,255,255,0.5);
            border-radius: 20px;
            box-shadow: 0 8px 32px rgba(79,70,229,0.10);
            padding: 24px;
        }
        .chart-title { font-size: 15px; font-weight: 700; color: #1e293b; margin-bottom: 16px; display: flex; align-items: center; gap: 8px; }

        /* ─── Table ─────────────────────────────────────────────── */
        .hr-table { width: 100%; border-collapse: separate; border-spacing: 0; }
        .hr-table thead th {
            background: rgba(79,70,229,0.05); padding: 13px 16px;
            font-size: 11px; font-weight: 700; letter-spacing: 0.7px;
            text-transform: uppercase; color: #4f46e5;
            border-bottom: 2px solid rgba(79,70,229,0.1); white-space: nowrap;
        }
        .hr-table tbody tr { transition: background 0.15s; }
        .hr-table tbody tr:hover { background: rgba(79,70,229,0.04); }
        .hr-table tbody td { padding: 14px 16px; font-size: 14px; color: #374151; border-bottom: 1px solid rgba(0,0,0,0.05); vertical-align: middle; }
        .hr-table tbody tr:last-child td { border-bottom: none; }

        .badge-dept { display: inline-block; padding: 4px 12px; border-radius: 20px; font-size: 12px; font-weight: 600; background: linear-gradient(135deg,#eef2ff,#c7d2fe); color: #4f46e5; }
        .badge-leave { display: inline-block; padding: 4px 12px; border-radius: 20px; font-size: 12px; font-weight: 600; background: linear-gradient(135deg,#fff7ed,#fed7aa); color: #ea580c; }
        .emp-id-badge { font-family: monospace; font-size: 12px; font-weight: 700; background: linear-gradient(135deg,#f1f5f9,#e2e8f0); color: #475569; padding: 4px 10px; border-radius: 8px; }

        .status-badge { display: inline-block; padding: 4px 12px; border-radius: 20px; font-size: 12px; font-weight: 600; }
        .status-pending  { background: linear-gradient(135deg,#fffbeb,#fde68a); color: #b45309; }
        .status-approved { background: linear-gradient(135deg,#ecfdf5,#a7f3d0); color: #065f46; }
        .status-rejected { background: linear-gradient(135deg,#fff1f2,#fecdd3); color: #9f1239; }

        /* ─── Gradient Buttons ──────────────────────────────────── */
        .btn-primary-custom {
            background: linear-gradient(135deg,#4f46e5,#f97316);
            color: #fff; border: none;
            padding: 10px 20px; border-radius: 12px;
            font-size: 14px; font-weight: 600;
            display: inline-flex; align-items: center; gap: 7px;
            text-decoration: none; cursor: pointer;
            transition: transform 0.18s, box-shadow 0.18s, filter 0.18s;
            box-shadow: 0 4px 14px rgba(79,70,229,0.3), 0 2px 6px rgba(249,115,22,0.2);
            position: relative; overflow: hidden;
        }
        .btn-primary-custom:hover { color: #fff; filter: brightness(1.08); transform: translateY(-2px); box-shadow: 0 8px 24px rgba(79,70,229,0.35), 0 4px 10px rgba(249,115,22,0.25); }
        .btn-primary-custom:active { transform: scale(0.97); }
        .btn-primary-custom .ripple { position: absolute; border-radius: 50%; background: rgba(255,255,255,0.35); transform: scale(0); animation: ripple 0.55s linear; pointer-events: none; }
        @keyframes ripple { to { transform: scale(4); opacity: 0; } }

        .btn-edit { background: rgba(251,191,36,0.12); color: #d97706; border: 1px solid rgba(251,191,36,0.25); padding: 6px 14px; border-radius: 10px; font-size: 13px; font-weight: 600; display: inline-flex; align-items: center; gap: 5px; text-decoration: none; cursor: pointer; transition: background 0.18s, transform 0.18s; }
        .btn-edit:hover { background: rgba(251,191,36,0.22); color: #b45309; transform: translateY(-1px); }

        .btn-delete { background: rgba(239,68,68,0.1); color: #dc2626; border: 1px solid rgba(239,68,68,0.2); padding: 6px 14px; border-radius: 10px; font-size: 13px; font-weight: 600; display: inline-flex; align-items: center; gap: 5px; cursor: pointer; transition: background 0.18s, transform 0.18s; }
        .btn-delete:hover { background: rgba(239,68,68,0.18); color: #b91c1c; transform: translateY(-1px); }

        /* ─── Forms ─────────────────────────────────────────────── */
        .form-label { font-size: 13px; font-weight: 600; color: #374151; margin-bottom: 6px; }
        .form-control, .form-select { border: 1.5px solid rgba(79,70,229,0.15); border-radius: 12px; padding: 11px 14px; font-size: 14px; color: #1e293b; transition: border-color 0.2s, box-shadow 0.2s; background: rgba(255,255,255,0.8); backdrop-filter: blur(8px); }
        .form-control:focus, .form-select:focus { border-color: #4f46e5; box-shadow: 0 0 0 3px rgba(79,70,229,0.12); outline: none; background: #fff; }
        .form-control.is-invalid { border-color: #f43f5e; }
        .form-control.is-invalid:focus { box-shadow: 0 0 0 3px rgba(244,63,94,0.12); }
        .invalid-feedback { font-size: 12px; color: #f43f5e; margin-top: 4px; }

        /* ─── Page header ───────────────────────────────────────── */
        .page-header { display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 12px; margin-bottom: 24px; }
        .page-title { font-size: 24px; font-weight: 800; color: #1e293b; margin: 0; }
        .page-subtitle { font-size: 13px; color: #64748b; margin: 3px 0 0; }

        /* ─── Alerts ────────────────────────────────────────────── */
        .alert-custom { border: none; border-radius: 14px; padding: 14px 18px; font-size: 14px; display: flex; align-items: center; gap: 10px; margin-bottom: 20px; backdrop-filter: blur(8px); }
        .alert-success-custom { background: rgba(236,253,245,0.9); border: 1px solid rgba(16,185,129,0.2); color: #065f46; }
        .alert-error-custom   { background: rgba(255,241,242,0.9); border: 1px solid rgba(244,63,94,0.2); color: #9f1239; }

        /* ─── Search bar ────────────────────────────────────────── */
        .search-bar { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }
        .search-input-wrap { position: relative; flex: 1; min-width: 200px; }
        .search-input-wrap i { position: absolute; left: 13px; top: 50%; transform: translateY(-50%); color: #94a3b8; font-size: 15px; }
        .search-input-wrap .form-control { padding-left: 38px; }

        /* ─── Dark mode ─────────────────────────────────────────── */
        body.dark-mode { background: linear-gradient(135deg,#0f0e1a 0%,#1a0a00 50%,#0f0e1a 100%) !important; color: #e2e8f0; }
        body.dark-mode .content-card, body.dark-mode .stat-card, body.dark-mode .chart-card { background: rgba(30,27,75,0.7); border-color: rgba(99,102,241,0.2); }
        body.dark-mode .content-card-header { background: rgba(30,27,75,0.5); }
        body.dark-mode #top-header { background: rgba(15,14,26,0.85); border-color: rgba(99,102,241,0.15); }
        body.dark-mode .hr-table tbody td { color: #cbd5e1; }
        body.dark-mode .hr-table tbody tr:hover { background: rgba(99,102,241,0.08); }
        body.dark-mode .form-control, body.dark-mode .form-select { background: rgba(30,27,75,0.6); color: #e2e8f0; border-color: rgba(99,102,241,0.2); }
        body.dark-mode .page-title, body.dark-mode .stat-value, body.dark-mode .content-card-title { color: #f1f5f9; }
        body.dark-mode .header-breadcrumb strong { color: #e2e8f0; }

        /* ─── Overlay (mobile) ──────────────────────────────────── */
        #sidebar-overlay { display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.55); z-index: 1039; }

        /* ─── Responsive ────────────────────────────────────────── */
        @media (max-width: 991.98px) {
            #sidebar { left: calc(-1 * var(--sidebar-width)); width: var(--sidebar-width) !important; }
            #sidebar.mobile-open { left: 0; }
            #sidebar-overlay { display: block; opacity: 0; pointer-events: none; transition: opacity 0.3s; }
            body.sidebar-open #sidebar-overlay { opacity: 1; pointer-events: all; }
            #main-wrapper { margin-left: 0 !important; }
        }
        @media (max-width: 575.98px) { #page-content { padding: 16px; } .stat-card { padding: 16px; } }

        /* ─── Bootstrap Modal Global Fix ───────────────────────── */
        /* Ensure modals always render above sidebar, header, and overlays.
           The sidebar is z-index:1035, header is z-index:1030.
           Bootstrap defaults: backdrop=1050, modal=1055 — we enforce them. */
        .modal-backdrop {
            z-index: 1050 !important;
            background-color: rgba(0, 0, 0, 0.5) !important;
            opacity: 1 !important;
        }
        .modal {
            z-index: 1055 !important;
        }
        /* Glass effect on modal-content ONLY — never on .modal or .modal-backdrop */
        .modal-content {
            backdrop-filter: blur(10px) !important;
            -webkit-backdrop-filter: blur(10px) !important;
            background: rgba(255, 255, 255, 0.92) !important;
            border: 1px solid rgba(255, 255, 255, 0.5) !important;
            border-radius: 20px !important;
            box-shadow: 0 20px 60px rgba(79, 70, 229, 0.18), 0 4px 16px rgba(249, 115, 22, 0.1) !important;
        }
        /* Ensure modal dialog is centered — override any inherited transforms */
        .modal-dialog {
            transform: none !important;
        }
        .modal.show .modal-dialog {
            transform: none !important;
        }
        /* Remove any overflow:hidden that could clip the modal */
        body.modal-open {
            overflow: hidden;
            padding-right: 0 !important;
        }
        .date-cell {
            white-space: nowrap;
        }
    </style>
</head>
<body>

<!-- ═══ SIDEBAR ═══════════════════════════════════════════════════ -->
<aside id="sidebar">

    <!-- Brand -->
    <a href="{{ route('dashboard') }}" class="sidebar-brand">
        <div class="brand-icon"><i class="bi bi-people-fill"></i></div>
        <span class="brand-text">HR Dashboard</span>
    </a>

    <!-- Navigation -->
    <nav class="sidebar-nav">
        @php
            $authUserId = session('auth_user.id');
            $userPermissions = $authUserId
                ? cache()->remember("user_permissions_{$authUserId}", 60, fn() =>
                    \App\Models\User::find($authUserId)?->roles()
                        ->with('permissions')->get()
                        ->flatMap(fn($r) => $r->permissions->pluck('name'))
                        ->unique()->values()->all() ?? []
                  )
                : [];
        @endphp

        <!-- <div class="nav-section-label">Main Menu</div> -->

        <a href="{{ route('dashboard') }}"
           class="sidebar-link {{ request()->routeIs('dashboard') ? 'active' : '' }}"
           data-tooltip="Dashboard">
            <i class="bi bi-speedometer2"></i>
            <span class="link-text">Dashboard</span>
        </a>

        @if(in_array('manage_employees', $userPermissions))
        <!-- <div class="nav-section-label">Employees</div> -->

        <a href="{{ route('employees.index') }}"
           class="sidebar-link {{ request()->routeIs('employees.index') ? 'active' : '' }}"
           data-tooltip="All Employees">
            <i class="bi bi-person-lines-fill"></i>
            <span class="link-text">All Employees</span>
        </a>

        <!-- <a href="{{ route('employees.create') }}"
           class="sidebar-link {{ request()->routeIs('employees.create') || request()->routeIs('employees.edit') ? 'active' : '' }}"
           data-tooltip="Add Employee">
            <i class="bi bi-person-plus-fill"></i>
            <span class="link-text">Add Employee</span>
        </a> -->
        @endif

        @if(in_array('manage_leaves', $userPermissions))
        <!-- <div class="nav-section-label">Leave</div> -->

        <a href="{{ route('leaves.index') }}"
           class="sidebar-link {{ request()->routeIs('leaves.*') ? 'active' : '' }}"
           data-tooltip="Leave Management">
            <i class="bi bi-calendar2-check-fill"></i>
            <span class="link-text">Leave Management</span>
        </a>
        @else
        <!-- <div class="nav-section-label">Leave</div> -->

        <a href="{{ route('leaves.index') }}"
           class="sidebar-link {{ request()->routeIs('leaves.*') ? 'active' : '' }}"
           data-tooltip="My Leaves">
            <i class="bi bi-calendar2-check-fill"></i>
            <span class="link-text">My Leaves</span>
        </a>
        @endif

        @if(in_array('manage_projects', $userPermissions) || in_array('manage_tasks', $userPermissions))
        <!-- <div class="nav-section-label">Projects & Tasks</div> -->

        <a href="{{ route('projects.index') }}"
           class="sidebar-link {{ request()->routeIs('projects.*') || request()->routeIs('tasks.*') ? 'active' : '' }}"
           data-tooltip="Projects">
            <i class="bi bi-folder2-open"></i>
            <span class="link-text">Projects & Tasks</span>
        </a>
        @endif

        @if(in_array('manage_announcements', $userPermissions))
        <!-- <div class="nav-section-label">Announcements</div> -->

        <a href="{{ route('announcements.index') }}"
           class="sidebar-link {{ request()->routeIs('announcements.*') ? 'active' : '' }}"
           data-tooltip="Announcements">
            <i class="bi bi-megaphone-fill"></i>
            <span class="link-text">Announcements</span>
        </a>
        @endif

        <div class="nav-section-label">Communication</div>

        @if(in_array('chat_access', $userPermissions))
        <a href="{{ route('chat.index') }}"
           class="sidebar-link {{ request()->routeIs('chat.*') || request()->routeIs('messages.*') || request()->routeIs('conversations.*') ? 'active' : '' }}"
           data-tooltip="Chat">
            <i class="bi bi-chat-dots-fill"></i>
            <span class="link-text">
                Chat
                @php $totalUnread = session('total_unread_messages', 0); @endphp
                <span id="chat-unread-badge" style="background:var(--orange); color:#fff; border-radius:99px; font-size:10px; font-weight:700; padding:1px 6px; margin-left:4px;{{ $totalUnread > 0 ? '' : ' display:none;' }}">{{ $totalUnread > 99 ? '99+' : $totalUnread }}</span>
            </span>
        </a>
        @endif

        @if(in_array('forum_access', $userPermissions))
        <a href="{{ route('forums.index') }}"
           class="sidebar-link {{ request()->routeIs('forums.*') || request()->routeIs('posts.*') || request()->routeIs('comments.*') || request()->routeIs('votes.*') ? 'active' : '' }}"
           data-tooltip="Forums">
            <i class="bi bi-chat-square-text-fill"></i>
            <span class="link-text">Forums</span>
        </a>
        @endif

        {{-- Assets --}}
        @if(in_array('manage_assets', $userPermissions))
        <a href="{{ route('assets.index') }}"
           class="sidebar-link {{ request()->routeIs('assets.*') ? 'active' : '' }}"
           data-tooltip="Assets">
            <i class="bi bi-box-seam-fill"></i>
            <span class="link-text">Assets</span>
        </a>
        @else
        <a href="{{ route('assets.my') }}"
           class="sidebar-link {{ request()->routeIs('assets.*') ? 'active' : '' }}"
           data-tooltip="My Assets">
            <i class="bi bi-box-seam-fill"></i>
            <span class="link-text">My Assets</span>
        </a>
        @endif

        @if(in_array('manage_roles', $userPermissions))
        <div class="nav-section-label">Administration</div>

        <a href="{{ route('admin.roles.index') }}"
           class="sidebar-link {{ request()->routeIs('admin.roles.*') ? 'active' : '' }}"
           data-tooltip="Roles & Permissions">
            <i class="bi bi-shield-lock-fill"></i>
            <span class="link-text">Roles & Permissions</span>
        </a>

        <a href="{{ route('admin.users.roles.index') }}"
           class="sidebar-link {{ request()->routeIs('admin.users.roles.*') ? 'active' : '' }}"
           data-tooltip="User Roles">
            <i class="bi bi-person-badge-fill"></i>
            <span class="link-text">User Roles</span>
        </a>
        @endif

    </nav>

    <!-- Footer / User -->
    <div class="sidebar-footer">
        <div class="avatar">{{ strtoupper(substr(session('auth_user.name', 'U'), 0, 1)) }}</div>
        <div class="user-info">
            <div class="user-name">{{ session('auth_user.name', 'User') }}</div>
            <div class="user-role">{{ ucfirst(session('auth_user.role', '')) }}</div>
        </div>
    </div>
</aside>

<!-- Overlay for mobile -->
<div id="sidebar-overlay" onclick="closeSidebar()"></div>

<!-- ═══ MAIN WRAPPER ═══════════════════════════════════════════════ -->
<div id="main-wrapper">

    <!-- Top Header -->
    <header id="top-header">
        <button id="sidebar-toggle" onclick="toggleSidebar()" title="Toggle Sidebar">
            <i class="bi bi-list"></i>
        </button>

        <div class="header-breadcrumb">
            <strong>@yield('page-title', 'Dashboard')</strong>
        </div>

        <div class="header-actions">
            <!-- Dark mode toggle -->
            <button class="header-icon-btn" id="dark-toggle" title="Toggle Dark Mode">
                <i class="bi bi-moon-stars-fill" id="dark-icon"></i>
            </button>

            <!-- Notification Bell -->
            <div style="position:relative;">
                <button id="notification-bell" class="header-icon-btn" title="Notifications" onclick="toggleNotificationDropdown(event)" style="position:relative;">
                    <i class="bi bi-bell-fill"></i>
                    <span id="notification-badge"
                          style="display:none; position:absolute; top:4px; right:4px;
                                 background:#f97316; color:#fff; border-radius:99px;
                                 font-size:10px; font-weight:700; padding:1px 5px;
                                 min-width:16px; text-align:center; line-height:16px;
                                 pointer-events:none;">0</span>
                </button>

                <!-- Notification Dropdown -->
                <div id="notification-dropdown"
                     style="display:none; position:absolute; top:calc(100% + 8px); right:0;
                            width:340px; max-height:480px;
                            background:rgba(255,255,255,0.96); backdrop-filter:blur(18px);
                            -webkit-backdrop-filter:blur(18px);
                            border:1px solid rgba(255,255,255,0.5);
                            border-radius:16px;
                            box-shadow:0 8px 32px rgba(79,70,229,0.15), 0 2px 8px rgba(249,115,22,0.08);
                            z-index:1040; overflow:hidden;">

                    <!-- Dropdown Header -->
                    <div style="display:flex; align-items:center; justify-content:space-between;
                                padding:14px 16px; border-bottom:1px solid rgba(79,70,229,0.08);
                                background:rgba(255,255,255,0.5);">
                        <span style="font-size:14px; font-weight:700; color:#1e293b;">Notifications</span>
                        <button id="mark-all-read-btn"
                                style="background:none; border:none; cursor:pointer;
                                       font-size:12px; font-weight:600; color:#4f46e5;
                                       padding:4px 8px; border-radius:8px;
                                       transition:background 0.2s;"
                                onmouseover="this.style.background='rgba(79,70,229,0.08)'"
                                onmouseout="this.style.background='none'">
                            Mark all as read
                        </button>
                    </div>

                    <!-- Notifications List -->
                    <div style="overflow-y:auto; max-height:380px;">
                        <div id="notifications-list">
                            <!-- Populated by JS poller -->
                            <div id="notifications-empty"
                                 style="padding:32px 16px; text-align:center; color:#94a3b8; font-size:14px;">
                                <i class="bi bi-bell-slash" style="font-size:28px; display:block; margin-bottom:8px; opacity:0.5;"></i>
                                No notifications
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Profile dropdown -->
            <div class="dropdown">
                <div class="header-avatar" data-bs-toggle="dropdown" aria-expanded="false" title="Profile">
                    {{ strtoupper(substr(session('auth_user.name', 'U'), 0, 1)) }}
                </div>
                <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0" style="border-radius:12px; min-width:200px; margin-top:8px;">
                    <li>
                        <div class="px-3 py-2 border-bottom">
                            <div style="font-size:14px; font-weight:600;">{{ session('auth_user.name') }}</div>
                            <div style="font-size:12px; color:#64748b;">{{ session('auth_user.email') }}</div>
                            <div style="font-size:11px; color:#6366f1; font-weight:500; margin-top:2px;">
                                {{ ucfirst(session('auth_user.role')) }}
                            </div>
                        </div>
                    </li>
                    <li>
                        <a class="dropdown-item py-2" href="{{ route('password.change') }}">
                            <i class="bi bi-shield-lock me-2"></i>Change Password
                        </a>
                    </li>
                    <li><hr class="dropdown-divider"></li>
                    <li>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="dropdown-item py-2 text-danger" style="background:none; border:none; width:100%; text-align:left; cursor:pointer;">
                                <i class="bi bi-box-arrow-right me-2"></i>Logout
                            </button>
                        </form>
                    </li>
                </ul>
            </div>
        </div>
    </header>

    <!-- Page Content -->
    <main id="page-content">

        <!-- Flash Messages -->
        @if(session('success'))
            <div class="alert-custom alert-success-custom">
                <i class="bi bi-check-circle-fill fs-5"></i>
                <span>{{ session('success') }}</span>
                <button type="button" onclick="this.parentElement.remove()"
                        style="margin-left:auto; background:none; border:none; cursor:pointer; color:inherit; font-size:18px; line-height:1;">&times;</button>
            </div>
        @endif

        @if(session('error'))
            <div class="alert-custom alert-error-custom">
                <i class="bi bi-exclamation-circle-fill fs-5"></i>
                <span>{{ session('error') }}</span>
                <button type="button" onclick="this.parentElement.remove()"
                        style="margin-left:auto; background:none; border:none; cursor:pointer; color:inherit; font-size:18px; line-height:1;">&times;</button>
            </div>
        @endif

        @php
            $authEmpId = session('auth_user.employee_id');
            $taskNotif = $authEmpId ? session('task_assigned_' . $authEmpId) : null;
        @endphp
        @if($taskNotif)
            <div class="alert-custom alert-success-custom" style="background:rgba(239,246,255,0.9); border-color:rgba(99,102,241,0.2); color:#3730a3;">
                <i class="bi bi-bell-fill fs-5" style="color:#6366f1;"></i>
                <span>{{ $taskNotif }}</span>
                <button type="button" onclick="this.parentElement.remove()"
                        style="margin-left:auto; background:none; border:none; cursor:pointer; color:inherit; font-size:18px; line-height:1;">&times;</button>
            </div>
        @endif

        @yield('content')
    </main>
</div>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script>
    // ── Sidebar toggle (desktop: collapse/expand | mobile: slide in/out) ──
    const sidebar     = document.getElementById('sidebar');
    const mainWrapper = document.getElementById('main-wrapper');
    const overlay     = document.getElementById('sidebar-overlay');
    const isDesktop   = () => window.innerWidth >= 992;

    function toggleSidebar() {
        if (isDesktop()) {
            sidebar.classList.toggle('collapsed');
            mainWrapper.classList.toggle('expanded');
        } else {
            sidebar.classList.toggle('mobile-open');
            document.body.classList.toggle('sidebar-open');
        }
    }

    function closeSidebar() {
        sidebar.classList.remove('mobile-open');
        document.body.classList.remove('sidebar-open');
    }

    window.addEventListener('resize', () => {
        if (isDesktop()) {
            sidebar.classList.remove('mobile-open');
            document.body.classList.remove('sidebar-open');
        }
    });

    // ── Dark mode ──────────────────────────────────────────────────
    const darkToggle = document.getElementById('dark-toggle');
    const darkIcon   = document.getElementById('dark-icon');
    if (localStorage.getItem('darkMode') === '1') {
        document.body.classList.add('dark-mode');
        if (darkIcon) darkIcon.className = 'bi bi-sun-fill';
    }
    darkToggle?.addEventListener('click', () => {
        document.body.classList.toggle('dark-mode');
        const on = document.body.classList.contains('dark-mode');
        if (darkIcon) darkIcon.className = on ? 'bi bi-sun-fill' : 'bi bi-moon-stars-fill';
        localStorage.setItem('darkMode', on ? '1' : '0');
    });

    // ── Ripple effect on gradient buttons ─────────────────────────
    document.addEventListener('click', function(e) {
        const btn = e.target.closest('.btn-primary-custom');
        if (!btn) return;
        const r = document.createElement('span');
        r.className = 'ripple';
        const rect = btn.getBoundingClientRect();
        const size = Math.max(rect.width, rect.height);
        r.style.cssText = `width:${size}px;height:${size}px;left:${e.clientX-rect.left-size/2}px;top:${e.clientY-rect.top-size/2}px`;
        btn.appendChild(r);
        setTimeout(() => r.remove(), 600);
    });

    // ── Page load skeleton → real content ─────────────────────────
    document.addEventListener('DOMContentLoaded', () => {
        document.querySelectorAll('.stat-card').forEach((card, i) => {
            card.classList.add('skeleton');
            setTimeout(() => card.classList.remove('skeleton'), 400 + i * 80);
        });
    });
</script>

{{--
    GLOBAL RULE FOR ALL PAGE SCRIPTS (@yield('scripts')):
    ─────────────────────────────────────────────────────
    Bootstrap JS is loaded ABOVE this point, so `bootstrap.*` is always available.
    Use window.HR.csrf for CSRF token in all fetch() calls.
    Wrap DOM queries in DOMContentLoaded if needed.
--}}
<script>
    /**
     * window.HR — global namespace for shared utilities.
     * Bootstrap is guaranteed loaded before this runs.
     */
    window.HR = {
        // CSRF token for all fetch() calls across all pages
        csrf: document.querySelector('meta[name="csrf-token"]')?.content || '',
    };
</script>

@yield('scripts')
@stack('scripts')
@stack('modals')

<script>
    // ── Notification dropdown toggle ───────────────────────────────
    function toggleNotificationDropdown(e) {
        e.stopPropagation();
        const dropdown = document.getElementById('notification-dropdown');
        const isVisible = dropdown.style.display !== 'none';
        dropdown.style.display = isVisible ? 'none' : 'block';
    }

    // Close dropdown when clicking outside
    document.addEventListener('click', function(e) {
        const bell = document.getElementById('notification-bell');
        const dropdown = document.getElementById('notification-dropdown');
        if (dropdown && bell && !bell.contains(e.target) && !dropdown.contains(e.target)) {
            dropdown.style.display = 'none';
        }
    });
</script>

<script src="/js/notifications.js"></script>
</body>
</html>
