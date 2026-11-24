<?php

$root = __DIR__;

function mkdirp(string $path): void
{
    if (!is_dir($path)) {
        mkdir($path, 0777, true);
    }
}

function put(string $path, string $content): void
{
    mkdirp(dirname($path));
    file_put_contents($path, $content);
}

function appPage(string $title, string $breadcrumb, string $content): string
{
    return "@extends('layouts.app')\n\n@section('title', '{$title}')\n@section('breadcrumb', '{$breadcrumb}')\n\n@section('content')\n{$content}\n@endsection\n";
}

function authPage(string $title, string $content): string
{
    return "@extends('layouts.auth')\n\n@section('title', '{$title}')\n\n@section('content')\n{$content}\n@endsection\n";
}

function pageHeader(string $title, string $subtitle, string $actions = ''): string
{
    $actionsHtml = $actions !== '' ? "<div class=\"page-actions\">{$actions}</div>" : '';

    return <<<HTML
<div class="page-header">
    <div>
        <div class="page-title">{$title}</div>
        <div class="page-subtitle">{$subtitle}</div>
    </div>
    {$actionsHtml}
</div>
HTML;
}

function statCards(array $cards): string
{
    $html = '<div class="stats-grid">';
    foreach ($cards as [$tone, $label, $value, $icon, $change]) {
        $html .= <<<HTML
<div class="stat-card {$tone}">
    <div class="stat-icon {$tone}"><i class="fas {$icon}"></i></div>
    <div class="stat-label">{$label}</div>
    <div class="stat-value">{$value}</div>
    <div class="stat-change">{$change}</div>
</div>
HTML;
    }
    return $html . '</div>';
}

function tableBlock(array $headers, array $rows): string
{
    $thead = '<tr>';
    foreach ($headers as $header) {
        $thead .= "<th>{$header}</th>";
    }
    $thead .= '</tr>';

    $tbody = '';
    foreach ($rows as $row) {
        $tbody .= '<tr>';
        foreach ($row as $cell) {
            $tbody .= "<td>{$cell}</td>";
        }
        $tbody .= '</tr>';
    }

    return <<<HTML
<div class="card" style="padding:0;overflow:hidden;">
    <div class="table-wrapper" style="border:none;">
        <table>
            <thead>{$thead}</thead>
            <tbody>{$tbody}</tbody>
        </table>
    </div>
</div>
HTML;
}

$css = <<<'CSS'
:root{--brand-primary:#3b82f6;--brand-secondary:#06b6d4;--brand-accent:#8b5cf6;--sidebar-bg:#0f172a;--sidebar-text:#94a3b8;--sidebar-active-bg:rgba(59,130,246,.15);--sidebar-active-text:#3b82f6;--sidebar-hover-bg:rgba(255,255,255,.05);--sidebar-border:rgba(255,255,255,.07);--sidebar-width:260px;--header-bg:#0f172a;--header-text:#f1f5f9;--header-border:rgba(255,255,255,.08);--header-h:64px;--footer-bg:#0f172a;--footer-text:#64748b;--footer-border:rgba(255,255,255,.07);--page-bg:#0d1117;--card-bg:#161b27;--card-border:rgba(255,255,255,.07);--text-primary:#f1f5f9;--text-secondary:#94a3b8;--text-muted:#64748b;--input-bg:#1e2535;--input-border:rgba(255,255,255,.1);--divider:rgba(255,255,255,.07);--green:#22c55e;--yellow:#f59e0b;--red:#ef4444;--blue:#3b82f6;--r-sm:6px;--r-md:10px;--r-lg:14px;--r-xl:20px}
[data-theme=light]{--sidebar-bg:#1e3a5f;--sidebar-text:#bfdbfe;--sidebar-active-bg:rgba(255,255,255,.15);--sidebar-active-text:#fff;--sidebar-hover-bg:rgba(255,255,255,.08);--sidebar-border:rgba(255,255,255,.1);--header-bg:#fff;--header-text:#0f172a;--header-border:#e2e8f0;--footer-bg:#f8fafc;--footer-text:#94a3b8;--footer-border:#e2e8f0;--page-bg:#f1f5f9;--card-bg:#fff;--card-border:#e2e8f0;--text-primary:#0f172a;--text-secondary:#475569;--text-muted:#94a3b8;--input-bg:#f8fafc;--input-border:#cbd5e1;--divider:#e2e8f0}
*,*:before,*:after{box-sizing:border-box;margin:0;padding:0}body{font-family:Inter,sans-serif;background:var(--page-bg);color:var(--text-primary);font-size:14px;line-height:1.6;min-height:100vh;overflow-x:hidden}a{text-decoration:none;color:inherit}button,input,select,textarea{font-family:inherit}button{cursor:pointer;border:none;background:none}
.sidebar{position:fixed;top:0;left:0;height:100vh;width:var(--sidebar-width);background:var(--sidebar-bg);border-right:1px solid var(--sidebar-border);display:flex;flex-direction:column;overflow:hidden;z-index:900}.sidebar.collapsed{width:68px}.sidebar-logo{display:flex;align-items:center;gap:12px;height:var(--header-h);padding:0 18px;border-bottom:1px solid var(--sidebar-border)}.logo-icon,.user-avatar,.avatar-sm{display:flex;align-items:center;justify-content:center;color:#fff;background:linear-gradient(135deg,var(--brand-primary),var(--brand-accent));border-radius:999px}.logo-icon{width:36px;height:36px;border-radius:var(--r-md);background:linear-gradient(135deg,var(--brand-primary),var(--brand-secondary))}.logo-name{font-weight:700}.logo-tagline{font-size:10px;color:var(--text-muted);text-transform:uppercase}.sidebar-nav{flex:1;overflow-y:auto;padding:12px 0}.nav-section-label{font-size:10px;font-weight:600;color:var(--text-muted);padding:12px 20px 4px;text-transform:uppercase;letter-spacing:1px}.nav-link{display:flex;align-items:center;gap:12px;padding:9px 14px 9px 18px;margin:1px 8px;border-radius:var(--r-sm);color:var(--sidebar-text);position:relative}.nav-link.active{background:var(--sidebar-active-bg);color:var(--sidebar-active-text);font-weight:500}.nav-link.active:after{content:'';position:absolute;left:0;top:20%;bottom:20%;width:3px;background:var(--sidebar-active-text)}.nav-icon{width:20px;text-align:center}.nav-label{flex:1}.nav-badge{background:var(--brand-primary);color:#fff;font-size:10px;padding:1px 6px;border-radius:999px}.nav-arrow{font-size:10px}.submenu{overflow:hidden;max-height:0}.nav-item.open>.submenu{max-height:520px}.submenu-item{display:flex;align-items:center;padding:7px 14px 7px 50px;margin:1px 8px;border-radius:var(--r-sm);color:var(--sidebar-text);font-size:13px;position:relative}.submenu-item:before{content:'';position:absolute;left:30px;top:50%;width:5px;height:5px;border-radius:50%;transform:translateY(-50%);background:var(--sidebar-text)}.submenu-item.active{color:var(--sidebar-active-text);font-weight:500}.submenu-item.active:before{background:var(--sidebar-active-text)}.sidebar-footer{padding:12px;border-top:1px solid var(--sidebar-border)}.sidebar-user{display:flex;align-items:center;gap:10px;padding:8px;border-radius:var(--r-md)}.user-avatar,.avatar-sm{width:34px;height:34px;font-size:13px;font-weight:600}.avatar-sm{width:30px;height:30px;font-size:11px}.user-role,.text-muted{color:var(--text-muted)}
.main-content{margin-left:var(--sidebar-width);min-height:100vh;padding-top:var(--header-h);display:flex;flex-direction:column}.sidebar.collapsed~.main-content{margin-left:68px}.header{position:fixed;top:0;right:0;left:var(--sidebar-width);height:var(--header-h);background:var(--header-bg);border-bottom:1px solid var(--header-border);display:flex;align-items:center;gap:16px;padding:0 24px;z-index:800}.sidebar.collapsed~.main-content .header{left:68px}.header-toggle,.h-btn,.modal-close{width:36px;height:36px;display:flex;align-items:center;justify-content:center;border-radius:var(--r-sm);color:var(--header-text)}.header-breadcrumb{display:flex;align-items:center;gap:6px;color:var(--text-muted);flex:1}.header-breadcrumb .current{color:var(--text-primary);font-weight:500}.header-search{position:relative;flex:1;max-width:320px}.header-search i{position:absolute;left:12px;top:50%;transform:translateY(-50%);color:var(--text-muted)}.header-search input,.form-control{width:100%;padding:9px 13px;background:var(--input-bg);border:1px solid var(--input-border);border-radius:var(--r-sm);color:var(--text-primary);outline:none}.header-search input{padding-left:36px;border-radius:999px}.header-actions{display:flex;align-items:center;gap:6px}.theme-toggle{width:56px;height:28px;background:var(--input-bg);border:1px solid var(--input-border);border-radius:999px;position:relative}.theme-toggle:after{content:'';position:absolute;top:3px;left:3px;width:20px;height:20px;border-radius:50%;background:var(--brand-primary)}[data-theme=light] .theme-toggle:after{transform:translateX(28px)}.theme-toggle-icon{position:absolute;top:50%;transform:translateY(-50%);font-size:11px;color:var(--text-muted)}.theme-toggle-icon.moon{left:6px}.theme-toggle-icon.sun{right:6px}
.page-content{flex:1;padding:28px 28px 0}.page-header{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;margin-bottom:24px}.page-title{font-size:22px;font-weight:700}.page-subtitle{font-size:13px;color:var(--text-muted)}.page-actions{display:flex;gap:8px;flex-wrap:wrap}
.card,.stat-card,.auth-card,.auth-brand{background:var(--card-bg);border:1px solid var(--card-border);border-radius:var(--r-lg)}.card,.auth-card,.auth-brand{padding:20px}.card-title{font-size:14px;font-weight:600}.card-subtitle{font-size:12px;color:var(--text-muted)}.card-header{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:16px}.stats-grid,.summary-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:16px;margin-bottom:24px}.stat-card{padding:20px;position:relative;overflow:hidden}.stat-card:before{content:'';position:absolute;top:0;right:0;width:80px;height:80px;border-radius:0 var(--r-lg) 0 80px;opacity:.08}.stat-card.blue:before{background:var(--blue)}.stat-card.green:before{background:var(--green)}.stat-card.yellow:before{background:var(--yellow)}.stat-card.purple:before{background:var(--brand-accent)}.stat-icon{position:absolute;top:18px;right:18px;width:36px;height:36px;border-radius:var(--r-md);display:flex;align-items:center;justify-content:center}.stat-icon.blue{color:var(--blue);background:rgba(59,130,246,.15)}.stat-icon.green{color:var(--green);background:rgba(34,197,94,.15)}.stat-icon.yellow{color:var(--yellow);background:rgba(245,158,11,.15)}.stat-icon.purple{color:var(--brand-accent);background:rgba(139,92,246,.15)}.stat-label{font-size:12px;color:var(--text-muted);margin-bottom:8px}.stat-value,.summary-value{font-size:28px;font-weight:700;line-height:1}.summary-card{background:var(--input-bg);border:1px solid var(--input-border);border-radius:var(--r-md);padding:16px}.summary-label{font-size:12px;color:var(--text-muted);margin-bottom:8px}.stat-change{font-size:12px;margin-top:8px}
.grid-2{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:16px}.table-wrapper{overflow-x:auto;border-radius:var(--r-lg);border:1px solid var(--card-border)}table{width:100%;border-collapse:collapse}thead tr{background:var(--input-bg)}th,td{padding:12px 16px;text-align:left;border-bottom:1px solid var(--divider)}th{font-size:11px;text-transform:uppercase;color:var(--text-muted);letter-spacing:.6px}.badge{display:inline-flex;align-items:center;gap:4px;padding:3px 9px;border-radius:999px;font-size:11px;font-weight:600}.badge-green{background:rgba(34,197,94,.15);color:var(--green)}.badge-red{background:rgba(239,68,68,.15);color:var(--red)}.badge-yellow{background:rgba(245,158,11,.15);color:var(--yellow)}.badge-blue{background:rgba(59,130,246,.15);color:var(--blue)}.badge-purple{background:rgba(139,92,246,.15);color:var(--brand-accent)}.badge-gray{background:rgba(148,163,184,.15);color:#94a3b8}.btn{display:inline-flex;align-items:center;justify-content:center;gap:7px;padding:8px 16px;border-radius:var(--r-sm);font-size:13px;border:1px solid transparent}.btn-primary{background:var(--brand-primary);color:#fff}.btn-secondary{background:var(--input-bg);color:var(--text-primary);border-color:var(--input-border)}.btn-danger{background:rgba(239,68,68,.15);color:var(--red);border-color:rgba(239,68,68,.25)}.btn-sm{padding:5px 12px;font-size:12px}.flex{display:flex}.justify-between{justify-content:space-between}.gap-8{gap:8px}.gap-12{gap:12px}.mb-4{margin-bottom:4px}.mb-12{margin-bottom:12px}.mb-16{margin-bottom:16px}.mb-24{margin-bottom:24px}.fw-600{font-weight:600}.text-green{color:var(--green)}.text-yellow{color:var(--yellow)}.text-red{color:var(--red)}.text-blue{color:var(--blue)}.w-full{width:100%}.progress-bar{height:6px;background:var(--input-bg);border-radius:999px;overflow:hidden}.progress-fill{height:100%;border-radius:999px}.progress-blue{background:linear-gradient(90deg,var(--brand-primary),var(--brand-secondary))}.progress-green{background:linear-gradient(90deg,#22c55e,#4ade80)}.progress-yellow{background:linear-gradient(90deg,#f59e0b,#fbbf24)}.progress-red{background:linear-gradient(90deg,#ef4444,#f87171)}.chart-area{width:100%;min-height:180px;background:var(--input-bg);border-radius:var(--r-md);overflow:hidden}.chart-bars{display:flex;align-items:flex-end;gap:8px;padding:16px;width:100%;height:100%}.chart-bar{flex:1;min-width:16px;border-radius:3px 3px 0 0;background:linear-gradient(180deg,var(--brand-primary),var(--brand-secondary));opacity:.75}
.device-grid,.plan-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:16px}.device-card,.plan-card{background:var(--card-bg);border:1px solid var(--card-border);border-radius:var(--r-lg);padding:18px}.device-header{display:flex;align-items:flex-start;justify-content:space-between;gap:12px;margin-bottom:14px}.device-name{font-size:14px;font-weight:600}.device-ip{font-size:12px;color:var(--text-muted);font-family:'JetBrains Mono',monospace}.device-status-dot{width:8px;height:8px;border-radius:50%;display:inline-block;margin-right:6px}.device-status-dot.online{background:var(--green)}.device-status-dot.warning{background:var(--yellow)}.device-metrics{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px;margin-top:14px}.device-metric-item{background:var(--input-bg);border-radius:var(--r-sm);padding:10px}.device-metric-label{font-size:10px;color:var(--text-muted);margin-bottom:4px}.device-metric-val{font-size:16px;font-weight:700}.device-actions{display:flex;gap:6px;margin-top:14px}.plan-card.featured{border-color:var(--brand-primary);background:linear-gradient(135deg,rgba(59,130,246,.08),rgba(6,182,212,.05))}.plan-badge-top{position:absolute;top:12px;right:12px;background:var(--brand-primary);color:#fff;font-size:10px;padding:2px 8px;border-radius:999px}.plan-name{font-size:13px;font-weight:600;color:var(--text-muted);margin-bottom:8px;text-transform:uppercase}.plan-price{font-size:30px;font-weight:800}.plan-currency{font-size:14px;color:var(--text-muted);vertical-align:super}.plan-duration{font-size:13px;color:var(--text-muted);margin-bottom:16px}.plan-features{text-align:left;margin-bottom:16px}.plan-feature{display:flex;align-items:center;gap:8px;padding:5px 0;color:var(--text-secondary)}
.dropdown{position:relative;display:inline-block}.dropdown-menu{position:absolute;top:calc(100% + 8px);right:0;min-width:180px;padding:6px;background:var(--card-bg);border:1px solid var(--card-border);border-radius:var(--r-lg);opacity:0;pointer-events:none;transform:translateY(-6px);z-index:200}.dropdown.open .dropdown-menu{opacity:1;pointer-events:all;transform:translateY(0)}.dropdown-item{display:flex;align-items:center;gap:8px;padding:8px 12px;border-radius:var(--r-sm);color:var(--text-secondary)}.dropdown-divider{height:1px;background:var(--divider);margin:4px 0}.notif-panel,.settings-panel{position:fixed;right:0;background:var(--card-bg);border-left:1px solid var(--card-border);transform:translateX(100%)}.notif-panel{top:var(--header-h);width:340px;height:calc(100vh - var(--header-h));display:flex;flex-direction:column;z-index:750}.settings-panel{top:0;width:320px;height:100vh;overflow-y:auto;z-index:960}.notif-panel.open,.settings-panel.open{transform:translateX(0)}.notif-header,.settings-panel-header{display:flex;align-items:center;justify-content:space-between;padding:16px 20px;border-bottom:1px solid var(--divider)}.notif-list{flex:1;overflow-y:auto;padding:8px}.notif-item{display:flex;gap:12px;padding:12px;border-radius:var(--r-md);margin-bottom:2px}.notif-item.unread{background:rgba(59,130,246,.06)}.notif-dot{width:8px;height:8px;border-radius:50%;margin-top:5px;flex-shrink:0}.notif-text{font-size:13px;color:var(--text-secondary)}.notif-time{font-size:11px;color:var(--text-muted);margin-top:3px}.settings-overlay{position:fixed;inset:0;background:rgba(0,0,0,.4);display:none;z-index:959}.settings-overlay.open{display:block}.settings-section{padding:16px 20px;border-bottom:1px solid var(--divider)}.settings-row{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:8px 0}.color-swatches{display:flex;gap:8px;flex-wrap:wrap}.swatch{width:28px;height:28px;border-radius:50%;border:2px solid transparent}.swatch.active{border-color:var(--text-primary)}.toggle-switch{width:42px;height:22px;background:var(--input-bg);border:1px solid var(--input-border);border-radius:999px;position:relative}.toggle-switch:after{content:'';position:absolute;top:2px;left:2px;width:16px;height:16px;border-radius:50%;background:#fff}.toggle-switch.on{background:var(--brand-primary);border-color:var(--brand-primary)}.toggle-switch.on:after{transform:translateX(20px)}.modal-overlay{position:fixed;inset:0;display:none;align-items:center;justify-content:center;padding:20px;background:rgba(0,0,0,.6);z-index:1000}.modal-overlay.open{display:flex}.modal{width:100%;max-width:560px;max-height:90vh;overflow-y:auto;background:var(--card-bg);border:1px solid var(--card-border);border-radius:var(--r-xl)}.modal-header,.modal-footer{display:flex;align-items:center;justify-content:space-between;gap:8px;padding:16px 24px}.modal-header{border-bottom:1px solid var(--divider)}.modal-footer{border-top:1px solid var(--divider);justify-content:flex-end}.modal-title{font-size:16px;font-weight:600}.modal-body{padding:24px}.footer{background:var(--footer-bg);border-top:1px solid var(--footer-border);padding:14px 28px;display:flex;align-items:center;justify-content:space-between;gap:12px;margin-top:28px}.footer-text,.footer-links a{font-size:12px;color:var(--footer-text)}.footer-links{display:flex;gap:16px;flex-wrap:wrap}.mobile-overlay{position:fixed;inset:0;background:rgba(0,0,0,.5);display:none;z-index:899}.mobile-overlay.active{display:block}
.auth-shell{min-height:100vh;display:grid;grid-template-columns:minmax(280px,1.1fr) minmax(320px,.9fr);gap:24px;padding:24px}.auth-brand{display:flex;flex-direction:column;justify-content:space-between;background:linear-gradient(135deg,rgba(59,130,246,.2),rgba(6,182,212,.1))}.auth-kicker{font-size:12px;color:var(--brand-secondary);text-transform:uppercase;letter-spacing:1px;font-weight:600}.auth-brand h1{font-size:42px;line-height:1.1;margin:16px 0}.auth-brand p{color:var(--text-secondary)}.auth-highlights{display:grid;gap:12px;margin-top:24px}.auth-highlight{padding:14px 16px;border-radius:var(--r-md);background:rgba(255,255,255,.04);border:1px solid rgba(255,255,255,.06)}.auth-panel{display:flex;align-items:center}.auth-card{width:100%;max-width:520px;margin:0 auto;padding:28px}.auth-card h2{font-size:24px;margin-bottom:8px}.auth-card p{margin-bottom:24px;color:var(--text-muted)}.auth-meta{display:flex;justify-content:space-between;align-items:center;gap:12px;margin-top:16px;font-size:12px;color:var(--text-muted)}.auth-links{display:flex;gap:12px;flex-wrap:wrap}
@media(max-width:1100px){.grid-2,.auth-shell{grid-template-columns:1fr}}@media(max-width:900px){.sidebar{transform:translateX(-100%)}.sidebar.mobile-open{transform:translateX(0)}.main-content,.sidebar.collapsed~.main-content{margin-left:0}.header,.sidebar.collapsed~.main-content .header{left:0}.page-content{padding:16px 16px 0}.footer{padding:12px 16px}}@media(max-width:600px){.stats-grid,.summary-grid,.device-metrics{grid-template-columns:1fr}.header-search{display:none}.notif-panel,.settings-panel{width:100%}.page-actions,.device-actions,.footer{flex-direction:column;align-items:stretch}}
/* Collapsed sidebar: hide text from layout so icons stay centered. */
.sidebar.collapsed .logo-text,.sidebar.collapsed .user-info,.sidebar.collapsed .nav-label,.sidebar.collapsed .nav-badge,.sidebar.collapsed .nav-arrow{display:none}
.sidebar.collapsed .nav-section-label{height:1px;padding:0;margin:8px 12px;font-size:0;line-height:0;overflow:hidden;background:var(--sidebar-border);opacity:1}
.sidebar.collapsed .sidebar-logo{padding:0;justify-content:center}.sidebar.collapsed .sidebar-user{justify-content:center;padding:12px 0}
.sidebar.collapsed .nav-link{justify-content:center;gap:0;padding:10px 0;margin:2px 8px;min-height:42px}.sidebar.collapsed .nav-link-button{width:calc(100% - 16px)}
.sidebar.collapsed .nav-icon{width:24px;flex:0 0 24px;text-align:center;font-size:16px}
.sidebar.collapsed .nav-link.active:after{content:none}.sidebar.collapsed .nav-link.active{box-shadow:inset 3px 0 0 var(--sidebar-active-text)}
.sidebar.collapsed .nav-link[data-tooltip]{position:relative}.sidebar.collapsed .nav-link[data-tooltip]:hover::after{content:attr(data-tooltip);position:absolute;left:calc(100% + 12px);top:50%;transform:translateY(-50%);background:#1e293b;color:#f1f5f9;font-size:12px;font-weight:500;padding:5px 10px;border-radius:var(--r-sm);white-space:nowrap;box-shadow:0 4px 16px rgba(0,0,0,.4);z-index:1000;pointer-events:none}
.sidebar.collapsed .nav-item.has-submenu>.nav-link[data-tooltip]:hover::after{content:none}
/* Final collapsed icon grid: one uniform centered slot per menu item. */
.sidebar.collapsed{overflow:visible}.sidebar.collapsed .sidebar-nav{display:flex;flex-direction:column;align-items:center;overflow:visible;padding:12px 0}
.sidebar.collapsed .nav-section{width:100%;display:flex;flex-direction:column;align-items:center}
.sidebar.collapsed .nav-section-label{box-sizing:border-box;width:calc(100% - 24px);height:1px;padding:0;margin:8px 12px;font-size:0;line-height:0;overflow:hidden;background:var(--sidebar-border);opacity:1}
.sidebar.collapsed .nav-item{position:relative;width:52px;display:flex;justify-content:center}
.sidebar.collapsed .nav-link,.sidebar.collapsed .nav-link-button,.sidebar.collapsed form>.nav-link-button{box-sizing:border-box;width:44px!important;height:44px!important;min-height:44px!important;flex:0 0 44px!important;margin:3px auto!important;padding:0!important;display:flex!important;align-items:center!important;justify-content:center!important;gap:0!important;border-radius:12px}
.sidebar.collapsed .nav-icon{width:auto!important;flex:0 0 auto!important;margin:0!important;font-size:17px!important;line-height:1}
.sidebar.collapsed .nav-label,.sidebar.collapsed .nav-badge,.sidebar.collapsed .nav-arrow,.sidebar.collapsed .logo-text,.sidebar.collapsed .user-info{display:none!important}
/* Sidebar text must stay light on the dark/blue sidebar in both themes. */
.sidebar .logo-name,.sidebar .user-info{color:var(--sidebar-text)}.sidebar .logo-tagline,.sidebar .user-role{color:var(--sidebar-text);opacity:.75}.sidebar .user-avatar{color:#fff}
/* Keep the selected menu item pinned while the sidebar list scrolls. */
.sidebar-nav .nav-item.is-active{position:sticky;top:0;z-index:6}.sidebar-nav .nav-item.is-active>.nav-link.active{background:linear-gradient(var(--sidebar-active-bg),var(--sidebar-active-bg)),var(--sidebar-bg);box-shadow:0 4px 12px rgba(0,0,0,.18)}.sidebar.collapsed .nav-item.is-active>.nav-link.active{background:linear-gradient(var(--sidebar-active-bg),var(--sidebar-active-bg)),var(--sidebar-bg);box-shadow:inset 3px 0 0 var(--sidebar-active-text),0 4px 12px rgba(0,0,0,.18)}
CSS;

$js = <<<'JS'
let sidebarCollapsed = false;
const sidebarStorageKey = 'wifi-manage-sidebar-collapsed';
const isMobile = () => window.innerWidth <= 900;
const byId = (id) => document.getElementById(id);
try {
  sidebarCollapsed = localStorage.getItem(sidebarStorageKey) === '1' || !!document.getElementById('sidebar')?.classList.contains('collapsed');
} catch (error) {}
function persistSidebarState(){try{localStorage.setItem(sidebarStorageKey,sidebarCollapsed?'1':'0')}catch(error){}}
function syncSidebarControls(){byId('compactToggle')?.classList.toggle('on',sidebarCollapsed);const icon=byId('sidebarIcon');if(!icon)return;icon.classList.toggle('fa-bars',!sidebarCollapsed);icon.classList.toggle('fa-indent',sidebarCollapsed);}
function toggleSidebar(){const sidebar=byId('sidebar');if(!sidebar)return;if(isMobile()){toggleMobileSidebar();return;}sidebarCollapsed=!sidebarCollapsed;sidebar.classList.toggle('collapsed',sidebarCollapsed);persistSidebarState();syncSidebarControls();}
function toggleMobileSidebar(){byId('sidebar')?.classList.toggle('mobile-open');byId('mobileOverlay')?.classList.toggle('active');}
function toggleSubmenu(id,e){if(e)e.stopPropagation();const item=byId(id);if(!item)return;const open=item.classList.contains('open');document.querySelectorAll('.nav-item.open').forEach((el)=>{if(el.id!==id)el.classList.remove('open')});item.classList.toggle('open',!open);}
function openModal(id){byId(id)?.classList.add('open')} function closeModal(id){byId(id)?.classList.remove('open')}
function toggleDropdown(id){const d=byId(id);if(!d)return;const open=d.classList.contains('open');document.querySelectorAll('.dropdown.open').forEach((el)=>el.classList.remove('open'));if(!open)d.classList.add('open')}
function toggleNotifications(){byId('notifPanel')?.classList.toggle('open');closeSettings()}
function openSettings(){byId('settingsPanel')?.classList.add('open');byId('settingsOverlay')?.classList.add('open');byId('notifPanel')?.classList.remove('open')}
function closeSettings(){byId('settingsPanel')?.classList.remove('open');byId('settingsOverlay')?.classList.remove('open')}
function toggleTheme(){const root=document.documentElement;const dark=root.getAttribute('data-theme')==='dark';root.setAttribute('data-theme',dark?'light':'dark');byId('themeTogglePanel')?.classList.toggle('on',!dark)}
function setColor(btn){if(!btn)return;document.documentElement.style.setProperty(btn.dataset.var,btn.dataset.val);btn.closest('.color-swatches')?.querySelectorAll('.swatch').forEach((s)=>s.classList.remove('active'));btn.classList.add('active')}
function setAccent(btn){if(!btn)return;document.documentElement.style.setProperty('--brand-primary',btn.dataset.val);document.documentElement.style.setProperty('--sidebar-active-text',btn.dataset.val);btn.closest('.color-swatches')?.querySelectorAll('.swatch').forEach((s)=>s.classList.remove('active'));btn.classList.add('active')}
function toggleCompactSidebar(){const sidebar=byId('sidebar');const btn=byId('compactToggle');if(!sidebar||!btn)return;sidebarCollapsed=!sidebarCollapsed;sidebar.classList.toggle('collapsed',sidebarCollapsed);persistSidebarState();syncSidebarControls()}
function toggleAnimations(){byId('animToggle')?.classList.toggle('on')} function toggleHover(){byId('hoverToggle')?.classList.toggle('on')}
function resetSettings(){document.documentElement.removeAttribute('style');document.documentElement.setAttribute('data-theme','dark');byId('themeTogglePanel')?.classList.remove('on');byId('animToggle')?.classList.add('on');byId('hoverToggle')?.classList.add('on');byId('sidebar')?.classList.remove('collapsed');sidebarCollapsed=false;persistSidebarState();syncSidebarControls();document.querySelectorAll('.swatch').forEach((s,i)=>s.classList.toggle('active',i===0))}
function renderCharts(){document.querySelectorAll('[data-chart-values]').forEach((el)=>{const vals=(el.dataset.chartValues||'').split(',').map((v)=>Number(v.trim())).filter((v)=>!Number.isNaN(v));el.innerHTML='';vals.forEach((v)=>{const bar=document.createElement('div');bar.className='chart-bar';bar.style.height=`${v}%`;el.appendChild(bar)})})}
window.toggleSidebar=toggleSidebar;window.toggleMobileSidebar=toggleMobileSidebar;window.toggleSubmenu=toggleSubmenu;window.openModal=openModal;window.closeModal=closeModal;window.toggleDropdown=toggleDropdown;window.toggleNotifications=toggleNotifications;window.openSettings=openSettings;window.closeSettings=closeSettings;window.toggleTheme=toggleTheme;window.setColor=setColor;window.setAccent=setAccent;window.toggleCompactSidebar=toggleCompactSidebar;window.toggleAnimations=toggleAnimations;window.toggleHover=toggleHover;window.resetSettings=resetSettings;
document.addEventListener('DOMContentLoaded',()=>{syncSidebarControls();document.querySelectorAll('.nav-link.active,.submenu-item.active').forEach((el)=>{const item=el.closest('.nav-item');if(item)item.classList.add('is-active')});renderCharts();document.querySelectorAll('.modal-overlay').forEach((overlay)=>overlay.addEventListener('click',(e)=>{if(e.target===overlay)overlay.classList.remove('open')}));document.addEventListener('click',(e)=>{if(!e.target.closest('.dropdown'))document.querySelectorAll('.dropdown.open').forEach((el)=>el.classList.remove('open'))});document.addEventListener('keydown',(e)=>{if(e.key==='Escape'){document.querySelectorAll('.modal-overlay.open').forEach((el)=>el.classList.remove('open'));document.querySelectorAll('.dropdown.open').forEach((el)=>el.classList.remove('open'));byId('notifPanel')?.classList.remove('open');closeSettings()}})});
JS;

$routes = <<<'PHP'
<?php

use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');
Route::view('/dashboard', 'dashboard.index')->name('dashboard');
Route::view('/analytics', 'analytics.index')->name('analytics.index');
Route::prefix('subscribers')->name('subscribers.')->group(function (): void { Route::view('/', 'subscribers.index')->name('index'); Route::view('/active', 'subscribers.active')->name('active'); Route::view('/expired', 'subscribers.expired')->name('expired'); });
Route::prefix('subscriptions')->name('subscriptions.')->group(function (): void { Route::view('/', 'subscriptions.index')->name('index'); Route::view('/packages', 'subscriptions.packages')->name('packages'); });
Route::prefix('billing')->name('billing.')->group(function (): void { Route::view('/payments', 'billing.payments')->name('payments'); Route::view('/mobile-money', 'billing.mobile-money')->name('mobile-money'); Route::view('/vouchers', 'billing.vouchers')->name('vouchers'); Route::view('/refunds', 'billing.refunds')->name('refunds'); Route::view('/revenue', 'billing.revenue')->name('revenue'); });
Route::prefix('network')->name('network.')->group(function (): void { Route::view('/devices', 'network.devices')->name('devices'); Route::view('/hotspot-servers', 'network.hotspot-servers')->name('hotspot-servers'); Route::view('/hotspot-profiles', 'network.hotspot-profiles')->name('hotspot-profiles'); Route::view('/walled-garden', 'network.walled-garden')->name('walled-garden'); Route::view('/login-page', 'network.login-page')->name('login-page'); Route::view('/interfaces', 'network.interfaces')->name('interfaces'); Route::view('/dhcp', 'network.dhcp')->name('dhcp'); Route::view('/firewall', 'network.firewall')->name('firewall'); Route::view('/queues', 'network.queues')->name('queues'); Route::view('/pppoe', 'network.pppoe')->name('pppoe'); });
Route::prefix('wireless')->name('wireless.')->group(function (): void { Route::view('/access-points', 'wireless.access-points')->name('access-points'); Route::view('/ssid-management', 'wireless.ssid-management')->name('ssid-management'); Route::view('/signal-monitor', 'wireless.signal-monitor')->name('signal-monitor'); });
Route::prefix('sites')->name('sites.')->group(function (): void { Route::view('/branches', 'sites.branches')->name('branches'); });
Route::view('/reports', 'reports.index')->name('reports.index');
Route::prefix('settings')->name('settings.')->group(function (): void { Route::view('/general', 'settings.general')->name('general'); Route::view('/integrations', 'settings.integrations')->name('integrations'); Route::view('/sms-gateway', 'settings.sms-gateway')->name('sms-gateway'); Route::view('/email-notifications', 'settings.email-notifications')->name('email-notifications'); Route::view('/backup-restore', 'settings.backup-restore')->name('backup-restore'); });
Route::prefix('auth')->name('auth.')->group(function (): void { Route::view('/login', 'auth.login')->name('login'); Route::view('/register', 'auth.register')->name('register'); Route::view('/forgot-password', 'auth.forgot-password')->name('forgot-password'); Route::view('/reset-password', 'auth.reset-password')->name('reset-password'); });
PHP;

$layoutsApp = <<<'BLADE'
<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Dashboard') | OnLink Net</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('assets/css/wifi-manage.css') }}">
</head>
<body>
    <div class="mobile-overlay" id="mobileOverlay" onclick="toggleMobileSidebar()"></div>
    <div class="settings-overlay" id="settingsOverlay" onclick="closeSettings()"></div>
    @include('partials.app.sidebar')
    <div class="main-content">
        @include('partials.app.header')
        <div class="page-content">@yield('content')</div>
        @include('partials.app.footer')
    </div>
    @include('partials.app.overlays')
    <script src="{{ asset('assets/js/wifi-manage.js') }}"></script>
</body>
</html>
BLADE;

$layoutsAuth = <<<'BLADE'
<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Authentication') | OnLink Net</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('assets/css/wifi-manage.css') }}">
</head>
<body>
    <div class="auth-shell">
        <section class="auth-brand">
            <div>
                <span class="auth-kicker">WiFi Subscription Management</span>
                <h1>Operate subscribers, payments, and network access from one control center.</h1>
                <p>The authentication pages inherit the same visual language as the operations console so the entry experience stays aligned with the admin modules.</p>
                <div class="auth-highlights">
                    <div class="auth-highlight"><strong>Subscriber lifecycle</strong><p>Provision users, renew plans, and manage hotspot credentials from one interface.</p></div>
                    <div class="auth-highlight"><strong>Billing visibility</strong><p>Track mobile money collections, voucher usage, and revenue reporting in real time.</p></div>
                    <div class="auth-highlight"><strong>Network operations</strong><p>Monitor MikroTik infrastructure, wireless signal health, and queue performance.</p></div>
                </div>
            </div>
            <div class="summary-grid">
                <div class="summary-card"><div class="summary-label">Connected branches</div><div class="summary-value">4</div></div>
                <div class="summary-card"><div class="summary-label">Managed devices</div><div class="summary-value">10</div></div>
                <div class="summary-card"><div class="summary-label">Monthly revenue</div><div class="summary-value">TZS 2.4M</div></div>
            </div>
        </section>
        <section class="auth-panel">@yield('content')</section>
    </div>
</body>
</html>
BLADE;

$header = <<<'BLADE'
@php $title = trim($__env->yieldContent('title', 'Dashboard')); $breadcrumb = trim($__env->yieldContent('breadcrumb', $title)); $isRoot = $breadcrumb === 'Dashboard'; @endphp
<header class="header">
    <button type="button" class="header-toggle" onclick="toggleSidebar()"><i class="fas fa-bars" id="sidebarIcon"></i></button>
    <div class="header-breadcrumb"><span>Dashboard</span><span style="{{ $isRoot ? 'display:none' : '' }}"><i class="fas fa-chevron-right"></i></span><span class="current">{{ $isRoot ? '' : $breadcrumb }}</span></div>
    <div class="header-search"><i class="fas fa-search"></i><input type="text" placeholder="Search users, devices, transactions..."></div>
    <div class="header-actions">
        <button type="button" class="h-btn" onclick="toggleNotifications()"><i class="fas fa-bell"></i></button>
        <button type="button" class="h-btn" onclick="openSettings()"><i class="fas fa-palette"></i></button>
        <button type="button" class="theme-toggle" onclick="toggleTheme()"><span class="theme-toggle-icon moon"><i class="fas fa-moon"></i></span><span class="theme-toggle-icon sun"><i class="fas fa-sun"></i></span></button>
        <div class="dropdown" id="userDropdown"><button type="button" class="user-avatar" onclick="toggleDropdown('userDropdown')">SA</button><div class="dropdown-menu"><a href="{{ route('settings.general') }}" class="dropdown-item"><i class="fas fa-user"></i> Profile</a><a href="{{ route('auth.reset-password') }}" class="dropdown-item"><i class="fas fa-key"></i> Change Password</a><div class="dropdown-divider"></div><a href="{{ route('auth.login') }}" class="dropdown-item"><i class="fas fa-sign-out-alt"></i> Logout</a></div></div>
    </div>
</header>
BLADE;

$sidebar = <<<'BLADE'
<aside class="sidebar" id="sidebar">
    <script>
        (function () {
            try {
                if (localStorage.getItem('wifi-manage-sidebar-collapsed') === '1') {
                    document.getElementById('sidebar').classList.add('collapsed');
                }
            } catch (error) {}
        }());
    </script>
    <div class="sidebar-logo">
        <div class="logo-icon"><i class="fas fa-wifi"></i></div>
        <div>
            <div class="logo-name">OnLink Net</div>
            <div class="logo-tagline">ISP Management</div>
        </div>
    </div>
    <nav class="sidebar-nav">
        <div class="nav-section">
            <div class="nav-section-label">Overview</div>
            <div class="nav-item"><a href="{{ route('dashboard') }}" class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}"><span class="nav-icon"><i class="fas fa-chart-pie"></i></span><span class="nav-label">Dashboard</span></a></div>
            <div class="nav-item"><a href="{{ route('analytics.index') }}" class="nav-link {{ request()->routeIs('analytics.index') ? 'active' : '' }}"><span class="nav-icon"><i class="fas fa-chart-line"></i></span><span class="nav-label">Analytics</span></a></div>
        </div>
        <div class="nav-section">
            <div class="nav-section-label">Subscribers</div>
            <div class="nav-item {{ request()->routeIs('subscribers.*') ? 'open' : '' }}" id="ni-users">
                <button type="button" class="nav-link" onclick="toggleSubmenu('ni-users', event)"><span class="nav-icon"><i class="fas fa-users"></i></span><span class="nav-label">Users</span><span class="nav-badge">247</span><span class="nav-arrow"><i class="fas fa-chevron-right"></i></span></button>
                <ul class="submenu">
                    <li><a href="{{ route('subscribers.index') }}" class="submenu-item {{ request()->routeIs('subscribers.index') ? 'active' : '' }}">All Users</a></li>
                    <li><a href="{{ route('subscribers.active') }}" class="submenu-item {{ request()->routeIs('subscribers.active') ? 'active' : '' }}">Active</a></li>
                    <li><a href="{{ route('subscribers.expired') }}" class="submenu-item {{ request()->routeIs('subscribers.expired') ? 'active' : '' }}">Expired</a></li>
                    <li><button type="button" class="submenu-item" onclick="openModal('addUserModal')">Add New User</button></li>
                </ul>
            </div>
            <div class="nav-item {{ request()->routeIs('subscriptions.*') ? 'open' : '' }}" id="ni-subs">
                <button type="button" class="nav-link" onclick="toggleSubmenu('ni-subs', event)"><span class="nav-icon"><i class="fas fa-id-card"></i></span><span class="nav-label">Subscriptions</span><span class="nav-arrow"><i class="fas fa-chevron-right"></i></span></button>
                <ul class="submenu">
                    <li><a href="{{ route('subscriptions.index') }}" class="submenu-item {{ request()->routeIs('subscriptions.index') ? 'active' : '' }}">All Plans</a></li>
                    <li><a href="{{ route('subscriptions.packages') }}" class="submenu-item {{ request()->routeIs('subscriptions.packages') ? 'active' : '' }}">Manage Packages</a></li>
                    <li><button type="button" class="submenu-item" onclick="openModal('addPlanModal')">Create Package</button></li>
                </ul>
            </div>
        </div>
        <div class="nav-section">
            <div class="nav-section-label">Billing</div>
            <div class="nav-item"><a href="{{ route('billing.payments') }}" class="nav-link {{ request()->routeIs('billing.payments') ? 'active' : '' }}"><span class="nav-icon"><i class="fas fa-money-bill-wave"></i></span><span class="nav-label">Payments</span></a></div>
            <div class="nav-item"><a href="{{ route('billing.revenue') }}" class="nav-link {{ request()->routeIs('billing.revenue') ? 'active' : '' }}"><span class="nav-icon"><i class="fas fa-hand-holding-usd"></i></span><span class="nav-label">Revenue</span></a></div>
        </div>
        <div class="nav-section">
            <div class="nav-section-label">Network</div>
            <div class="nav-item"><a href="{{ route('network.devices') }}" class="nav-link {{ request()->routeIs('network.devices') ? 'active' : '' }}"><span class="nav-icon"><i class="fas fa-router"></i></span><span class="nav-label">MikroTik Devices</span></a></div>
            <div class="nav-item {{ request()->routeIs('wireless.*') ? 'open' : '' }}" id="ni-wireless">
                <button type="button" class="nav-link" onclick="toggleSubmenu('ni-wireless', event)"><span class="nav-icon"><i class="fas fa-wifi"></i></span><span class="nav-label">Wireless</span><span class="nav-arrow"><i class="fas fa-chevron-right"></i></span></button>
                <ul class="submenu">
                    <li><a href="{{ route('wireless.access-points') }}" class="submenu-item {{ request()->routeIs('wireless.access-points') ? 'active' : '' }}">Access Points</a></li>
                    <li><a href="{{ route('wireless.ssid-management') }}" class="submenu-item {{ request()->routeIs('wireless.ssid-management') ? 'active' : '' }}">SSID Management</a></li>
                    <li><a href="{{ route('wireless.signal-monitor') }}" class="submenu-item {{ request()->routeIs('wireless.signal-monitor') ? 'active' : '' }}">Signal Monitor</a></li>
                </ul>
            </div>
        </div>
        <div class="nav-section">
            <div class="nav-section-label">Sites</div>
            <div class="nav-item"><a href="{{ route('sites.branches') }}" class="nav-link {{ request()->routeIs('sites.branches') ? 'active' : '' }}"><span class="nav-icon"><i class="fas fa-building"></i></span><span class="nav-label">Branches</span></a></div>
        </div>
        <div class="nav-section">
            <div class="nav-section-label">System</div>
            <div class="nav-item"><a href="{{ route('reports.index') }}" class="nav-link {{ request()->routeIs('reports.index') ? 'active' : '' }}"><span class="nav-icon"><i class="fas fa-file-chart-line"></i></span><span class="nav-label">Reports</span></a></div>
            <div class="nav-item"><a href="{{ route('settings.general') }}" class="nav-link {{ request()->routeIs('settings.*') ? 'active' : '' }}"><span class="nav-icon"><i class="fas fa-cog"></i></span><span class="nav-label">Settings</span></a></div>
            <div class="nav-item"><a href="{{ route('auth.login') }}" class="nav-link"><span class="nav-icon"><i class="fas fa-sign-out-alt"></i></span><span class="nav-label">Logout</span></a></div>
        </div>
    </nav>
    <div class="sidebar-footer"><div class="sidebar-user"><div class="user-avatar">SA</div><div><div class="logo-name">Super Admin</div><div class="user-role">System Administrator</div></div></div></div>
</aside>
BLADE;

$footer = <<<'BLADE'
<footer class="footer">
    <div class="footer-text">© 2026 OnLink Net - WiFi Subscription Management System · Mwanza, Tanzania</div>
    <div class="footer-links">
        <a href="{{ route('reports.index') }}">Reports</a>
        <a href="{{ route('settings.general') }}">Settings</a>
        <a href="{{ route('auth.login') }}">Authentication</a>
    </div>
</footer>
BLADE;

$overlays = <<<'BLADE'
<div class="notif-panel" id="notifPanel"><div class="notif-header"><h3>Notifications</h3><button type="button" class="btn btn-secondary btn-sm">Mark all read</button></div><div class="notif-list"><div class="notif-item unread"><div class="notif-dot" style="background:var(--red)"></div><div><div class="notif-text"><strong>Hostel-B-AP</strong> CPU usage is critically high at 87%.</div><div class="notif-time">2 minutes ago</div></div></div><div class="notif-item unread"><div class="notif-dot" style="background:var(--yellow)"></div><div><div class="notif-text"><strong>Peter Baraka</strong> expires in 30 minutes.</div><div class="notif-time">5 minutes ago</div></div></div></div></div>
<div class="settings-panel" id="settingsPanel"><div class="settings-panel-header"><h3>UI Customization</h3><button type="button" class="modal-close" onclick="closeSettings()"><i class="fas fa-times"></i></button></div><div class="settings-section"><div class="settings-row"><label>Dark / Light Mode</label><button type="button" class="toggle-switch" id="themeTogglePanel" onclick="toggleTheme()"></button></div></div><div class="settings-section"><div class="color-swatches"><button type="button" class="swatch active" style="background:#0f172a;" data-var="--sidebar-bg" data-val="#0f172a" onclick="setColor(this)"></button><button type="button" class="swatch" style="background:#1e3a5f;" data-var="--sidebar-bg" data-val="#1e3a5f" onclick="setColor(this)"></button><button type="button" class="swatch" style="background:#06b6d4;" data-val="#06b6d4" onclick="setAccent(this)"></button></div></div><div class="settings-section"><div class="settings-row"><label>Compact Sidebar</label><button type="button" class="toggle-switch" id="compactToggle" onclick="toggleCompactSidebar()"></button></div><div class="settings-row"><label>Transitions</label><button type="button" class="toggle-switch on" id="animToggle" onclick="toggleAnimations()"></button></div><div class="settings-row"><label>Hover Effects</label><button type="button" class="toggle-switch on" id="hoverToggle" onclick="toggleHover()"></button></div></div><div class="settings-section"><button type="button" class="btn btn-secondary w-full" onclick="resetSettings()">Reset to Defaults</button></div></div>
<div class="modal-overlay" id="addUserModal"><div class="modal"><div class="modal-header"><div class="modal-title">Add New Subscriber</div><button type="button" class="modal-close" onclick="closeModal('addUserModal')"><i class="fas fa-times"></i></button></div><div class="modal-body"><div class="mb-12"><label class="form-label">Full Name</label><input class="form-control" type="text" placeholder="e.g. John Mwenda"></div><div class="mb-12"><label class="form-label">Phone Number</label><input class="form-control" type="text" placeholder="+255 7XX XXX XXX"></div><div class="mb-12"><label class="form-label">Subscription Package</label><select class="form-control"><option>Daily</option><option>Weekly</option><option>Monthly</option></select></div></div><div class="modal-footer"><button type="button" class="btn btn-secondary" onclick="closeModal('addUserModal')">Cancel</button><button type="button" class="btn btn-primary">Create User</button></div></div></div>
<div class="modal-overlay" id="addPlanModal"><div class="modal"><div class="modal-header"><div class="modal-title">Create Subscription Package</div><button type="button" class="modal-close" onclick="closeModal('addPlanModal')"><i class="fas fa-times"></i></button></div><div class="modal-body"><div class="mb-12"><label class="form-label">Package Name</label><input class="form-control" type="text" placeholder="Daily Plan"></div><div class="mb-12"><label class="form-label">Price</label><input class="form-control" type="number" placeholder="2000"></div></div><div class="modal-footer"><button type="button" class="btn btn-secondary" onclick="closeModal('addPlanModal')">Cancel</button><button type="button" class="btn btn-primary">Create Package</button></div></div></div>
BLADE;

function genericModule(string $title, string $subtitle, array $cards, array $headers, array $rows, string $actions = ''): string
{
    return pageHeader($title, $subtitle, $actions) . "\n" . statCards($cards) . "\n" . tableBlock($headers, $rows);
}

$pages = [
    'dashboard/index.blade.php' => appPage('Dashboard', 'Dashboard', genericModule('Dashboard', "Welcome back, Super Admin - here's what is happening today.", [['blue','Total Subscribers','1,284','fa-users','12.4% from last month'],['green','Active Sessions','347','fa-wifi','8.1% today'],['yellow','Revenue This Month','TZS 2.4M','fa-money-bill-wave','18.7% vs last month'],['purple','MikroTik Devices','10','fa-router','All systems operational']], ['User','Amount','Package','Status'], [['John Mwenda','TZS 2,000','<span class="badge badge-blue">1 Day</span>','<span class="badge badge-green">Success</span>'],['Amina Khalid','TZS 8,000','<span class="badge badge-purple">1 Week</span>','<span class="badge badge-green">Success</span>'],['Peter Baraka','TZS 500','<span class="badge badge-gray">1 Hour</span>','<span class="badge badge-yellow">Pending</span>']], '<button type="button" class="btn btn-secondary btn-sm"><i class="fas fa-download"></i> Export</button><button type="button" class="btn btn-primary btn-sm" onclick="openModal(\'addUserModal\')"><i class="fas fa-plus"></i> New User</button>')),
    'analytics/index.blade.php' => appPage('Analytics', 'Analytics', genericModule('Analytics', 'Deep insights into network and subscription performance.', [['blue','Avg Session Duration','3.4h','fa-clock','5% this week'],['green','Renewal Rate','74%','fa-redo','2.1% vs last month'],['yellow','Avg Bandwidth','6.2 Mbps','fa-tachometer-alt','Within target'],['purple','New Users / Day','18','fa-user-plus','3 more than avg']], ['Metric','Today','Trend','Note'], [['Peak hour users','412','<span class="badge badge-green">Up</span>','19:00 - 22:00'],['Renewals','96','<span class="badge badge-blue">Stable</span>','Daily users convert best'],['Failures','4','<span class="badge badge-yellow">Watch</span>','Mostly payment retries']])),
    'subscribers/index.blade.php' => appPage('All Subscribers', 'All Subscribers', genericModule('All Subscribers', 'Manage all registered users and their access.', [['green','Active Accounts','1,108','fa-user-check','86% of subscribers'],['yellow','Expiring Today','42','fa-clock','Send reminders'],['purple','Average Devices','1.8','fa-mobile-screen','Per account'],['blue','New Signups','18','fa-user-plus','Since morning']], ['User','Plan','Expiry','Branch','Status'], [['John Mwenda','1 Day','Jun 16 09:14','Main Campus','<span class="badge badge-green">Active</span>'],['Amina Khalid','1 Week','Jun 22 08:45','Hostel A','<span class="badge badge-green">Active</span>'],['Rehema Hassan','-','Expired','Hostel B','<span class="badge badge-red">Expired</span>']], '<button type="button" class="btn btn-primary btn-sm" onclick="openModal(\'addUserModal\')"><i class="fas fa-user-plus"></i> Add User</button>')),
    'subscribers/active.blade.php' => appPage('Active Subscribers', 'Active Subscribers', genericModule('Active Subscribers', 'Monitor currently valid plans and connected devices.', [['green','Active Accounts','1,108','fa-user-check','Valid today'],['blue','Connected Now','347','fa-broadcast-tower','Live sessions'],['purple','Average Devices','1.8','fa-mobile-screen','Per account'],['yellow','Expiring Today','42','fa-clock','Near renewal']], ['User','Branch','Plan','Devices','Status'], [['John Mwenda','Main Campus','1 Day','2 / 3','<span class="badge badge-green">Connected</span>'],['Amina Khalid','Hostel A','1 Week','1 / 3','<span class="badge badge-green">Connected</span>'],['Grace Nkosi','Main Campus','1 Month','3 / 5','<span class="badge badge-blue">Valid</span>']])),
    'subscribers/expired.blade.php' => appPage('Expired Subscribers', 'Expired Subscribers', genericModule('Expired Subscribers', 'Review renewals, churn risk, and reactivation queue.', [['yellow','Expired Today','18','fa-calendar-xmark','Newly expired'],['blue','Under Follow-up','12','fa-comments','Waiting response'],['green','Recovered','9','fa-rotate-left','Renewed today'],['purple','Value at Risk','TZS 31K','fa-wallet','Potential renewals']], ['User','Expired','Branch','Last Plan','Action'], [['Rehema Hassan','Today 07:20','Hostel B','1 Hour','<button class="btn btn-primary btn-sm">Renew</button>'],['Issa Malima','Yesterday 22:30','Main Campus','1 Day','<button class="btn btn-secondary btn-sm">Send SMS</button>'],['Fatma Yusuf','Yesterday 11:05','Hostel A','1 Week','<button class="btn btn-primary btn-sm">Renew</button>']])) ,
    'subscriptions/index.blade.php' => appPage('Subscription Overview', 'Subscription Overview', genericModule('Subscription Overview', 'Track package performance and renewal distribution.', [['blue','Active Packages','4','fa-layer-group','Current catalog'],['green','Daily Users','426','fa-sun','Most popular'],['purple','Weekly Users','318','fa-calendar-week','Stable uptake'],['yellow','Monthly Users','164','fa-calendar-days','High retention']], ['Package','Subscribers','Avg Revenue','Renewal Rate'], [['Daily Plan','426','TZS 852K','<span class="badge badge-green">78%</span>'],['Weekly Plan','318','TZS 2.5M','<span class="badge badge-blue">71%</span>'],['Monthly Plan','164','TZS 3.2M','<span class="badge badge-purple">81%</span>']])) ,
    'subscriptions/packages.blade.php' => appPage('Subscription Packages', 'Packages', '<div class="page-header"><div><div class="page-title">Subscription Packages</div><div class="page-subtitle">Configure pricing plans and access levels.</div></div><div class="page-actions"><button type="button" class="btn btn-primary btn-sm" onclick="openModal(\'addPlanModal\')"><i class="fas fa-plus"></i> Create Package</button></div></div><div class="plan-grid"><div class="plan-card"><div class="plan-name">Hourly</div><div class="plan-price"><span class="plan-currency">TZS</span> 500</div><div class="plan-duration">per 1 hour</div><div class="plan-features"><div class="plan-feature"><i class="fas fa-check-circle"></i> 2 Mbps Speed</div><div class="plan-feature"><i class="fas fa-check-circle"></i> 1 Device</div></div></div><div class="plan-card featured"><div class="plan-badge-top">Popular</div><div class="plan-name">Daily</div><div class="plan-price"><span class="plan-currency">TZS</span> 2,000</div><div class="plan-duration">per 1 day</div><div class="plan-features"><div class="plan-feature"><i class="fas fa-check-circle"></i> 5 Mbps Speed</div><div class="plan-feature"><i class="fas fa-check-circle"></i> 2 Devices</div></div></div><div class="plan-card"><div class="plan-name">Weekly</div><div class="plan-price"><span class="plan-currency">TZS</span> 8,000</div><div class="plan-duration">per 7 days</div><div class="plan-features"><div class="plan-feature"><i class="fas fa-check-circle"></i> 10 Mbps Speed</div><div class="plan-feature"><i class="fas fa-check-circle"></i> 3 Devices</div></div></div><div class="plan-card"><div class="plan-name">Monthly</div><div class="plan-price"><span class="plan-currency">TZS</span> 20,000</div><div class="plan-duration">per 30 days</div><div class="plan-features"><div class="plan-feature"><i class="fas fa-check-circle"></i> 20 Mbps Speed</div><div class="plan-feature"><i class="fas fa-check-circle"></i> 5 Devices</div></div></div></div>'),
    'billing/payments.blade.php' => appPage('Payment Transactions', 'Payment Transactions', genericModule('Payment Transactions', 'All mobile money and voucher payments.', [['green',"Today's Revenue",'TZS 124K','fa-sack-dollar','62 transactions'],['blue','Transactions Today','62','fa-receipt','Live'],['yellow','Pending','3','fa-hourglass-half','Awaiting callback'],['purple','Failed','1','fa-circle-xmark','Retry queued']], ['Tx ID','User','Amount','Method','Status'], [['TXN-2026-08741','John Mwenda','TZS 2,000','M-Pesa','<span class="badge badge-green">Success</span>'],['TXN-2026-08740','Amina Khalid','TZS 8,000','Airtel','<span class="badge badge-green">Success</span>'],['TXN-2026-08739','Peter Baraka','TZS 500','Tigo Pesa','<span class="badge badge-yellow">Pending</span>']])) ,
];

$genericPages = [
    'billing/mobile-money.blade.php' => ['Mobile Money','Mobile Money','Monitor collection channels, settlements, and provider health.'],
    'billing/vouchers.blade.php' => ['Vouchers','Vouchers','Manage voucher generation, redemption, and inventory readiness.'],
    'billing/refunds.blade.php' => ['Refunds','Refunds','Track refund requests, approvals, and reconciliation outcomes.'],
    'billing/revenue.blade.php' => ['Revenue','Revenue','Review income by branch, product mix, and collection channel.'],
    'network/devices.blade.php' => ['MikroTik Devices','MikroTik Devices','Manage and monitor all network infrastructure.'],
    'network/hotspot-servers.blade.php' => ['Hotspot Servers','Hotspot Servers','Configure hotspots, captive portals, and access boundaries.'],
    'network/hotspot-profiles.blade.php' => ['User Profiles','User Profiles','Map packages to hotspot policies and rate limits.'],
    'network/walled-garden.blade.php' => ['Walled Garden','Walled Garden','Allow selected pre-login resources and payment domains.'],
    'network/login-page.blade.php' => ['Login Page','Login Page','Manage hotspot branding, login copy, and payment prompts.'],
    'network/interfaces.blade.php' => ['Interfaces','Interfaces','Track WAN, LAN, VLAN, and backhaul interfaces.'],
    'network/dhcp.blade.php' => ['DHCP Server','DHCP Server','Manage pools, leases, and relay configuration.'],
    'network/firewall.blade.php' => ['Firewall Rules','Firewall Rules','Review policy order, drop counts, and network protections.'],
    'network/queues.blade.php' => ['Bandwidth Queues','Bandwidth Queues','Apply shaping policies and per-plan queue limits.'],
    'network/pppoe.blade.php' => ['PPPoE','PPPoE','Track PPPoE concentrators, profiles, and sessions.'],
    'wireless/access-points.blade.php' => ['Access Points','Access Points','Monitor AP uptime, client count, and channel usage.'],
    'wireless/ssid-management.blade.php' => ['SSID Management','SSID Management','Organize SSIDs, VLAN tags, and branch assignments.'],
    'wireless/signal-monitor.blade.php' => ['Signal Monitor','Signal Monitor','Track RSSI, noise floor, and roaming quality.'],
    'sites/branches.blade.php' => ['Branches','Branches','Manage branch rollout, managers, and router distribution.'],
    'reports/index.blade.php' => ['Reports','Reports','Revenue, usage statistics, and operational exports.'],
    'settings/general.blade.php' => ['General Settings','General','Control company profile, timezone, and defaults.'],
    'settings/integrations.blade.php' => ['Integrations','Integrations','Manage billing, SMS, and device service integrations.'],
    'settings/sms-gateway.blade.php' => ['SMS Gateway','SMS Gateway','Configure provider credentials and delivery behavior.'],
    'settings/email-notifications.blade.php' => ['Email Notifications','Email Notifications','Set templates, sender identity, and triggers.'],
    'settings/backup-restore.blade.php' => ['Backup & Restore','Backup & Restore','Schedule exports and validate recovery readiness.'],
];

foreach ($genericPages as $path => [$title, $breadcrumb, $subtitle]) {
    $pages[$path] = appPage($title, $breadcrumb, genericModule($title, $subtitle, [['blue','Status','Healthy','fa-circle-check','Operational'],['green','Records','128','fa-database','Current scope'],['yellow','Alerts','3','fa-triangle-exclamation','Needs attention'],['purple','Last Sync','09:14','fa-rotate','Recent update']], ['Item','Owner','Updated','Status'], [['Primary queue','NOC Team','09:14','<span class="badge badge-green">Good</span>'],['Fallback policy','Ops Team','08:42','<span class="badge badge-blue">Review</span>'],['Automation hook','System','07:55','<span class="badge badge-yellow">Pending</span>']])) ;
}

$authPages = [
    'auth/login.blade.php' => authPage('Login', '<div class="auth-card"><h2>Sign In</h2><p>Access the OnLink Net control console.</p><div class="mb-12"><label class="form-label">Email</label><input class="form-control" type="email" placeholder="admin@onlink.test"></div><div class="mb-12"><label class="form-label">Password</label><input class="form-control" type="password" placeholder="Enter password"></div><button type="button" class="btn btn-primary w-full">Login</button><div class="auth-meta"><a href="{{ route(\'auth.forgot-password\') }}">Forgot password?</a><a href="{{ route(\'auth.register\') }}">Create account</a></div></div>'),
    'auth/register.blade.php' => authPage('Register', '<div class="auth-card"><h2>Create Account</h2><p>Set up a new operator or administrator profile.</p><div class="mb-12"><label class="form-label">Full Name</label><input class="form-control" type="text" placeholder="Jane Admin"></div><div class="mb-12"><label class="form-label">Email</label><input class="form-control" type="email" placeholder="jane@onlink.test"></div><div class="mb-12"><label class="form-label">Password</label><input class="form-control" type="password" placeholder="Create password"></div><button type="button" class="btn btn-primary w-full">Register</button><div class="auth-meta"><a href="{{ route(\'auth.login\') }}">Already have an account?</a></div></div>'),
    'auth/forgot-password.blade.php' => authPage('Forgot Password', '<div class="auth-card"><h2>Forgot Password</h2><p>Send a password reset link to the registered email address.</p><div class="mb-12"><label class="form-label">Email</label><input class="form-control" type="email" placeholder="admin@onlink.test"></div><button type="button" class="btn btn-primary w-full">Send Reset Link</button><div class="auth-meta"><a href="{{ route(\'auth.login\') }}">Back to login</a></div></div>'),
    'auth/reset-password.blade.php' => authPage('Reset Password', '<div class="auth-card"><h2>Reset Password</h2><p>Choose a strong new password for the operator account.</p><div class="mb-12"><label class="form-label">New Password</label><input class="form-control" type="password" placeholder="New password"></div><div class="mb-12"><label class="form-label">Confirm Password</label><input class="form-control" type="password" placeholder="Confirm password"></div><button type="button" class="btn btn-primary w-full">Save Password</button><div class="auth-meta"><a href="{{ route(\'auth.login\') }}">Return to login</a></div></div>'),
];

put($root . '/public/assets/css/wifi-manage.css', $css);
put($root . '/public/assets/js/wifi-manage.js', $js);
put($root . '/routes/web.php', $routes);
put($root . '/resources/views/layouts/app.blade.php', $layoutsApp);
put($root . '/resources/views/layouts/auth.blade.php', $layoutsAuth);
put($root . '/resources/views/partials/app/header.blade.php', $header);
put($root . '/resources/views/partials/app/sidebar.blade.php', $sidebar);
put($root . '/resources/views/partials/app/footer.blade.php', $footer);
put($root . '/resources/views/partials/app/overlays.blade.php', $overlays);

foreach ($pages as $path => $content) {
    put($root . '/resources/views/' . $path, $content);
}

foreach ($authPages as $path => $content) {
    put($root . '/resources/views/' . $path, $content);
}

echo "UI templates generated.\n";
