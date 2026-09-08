<!-- analytics-grid and dashboard-specific styles -->
<style>
    .analytics-grid{display:grid;grid-template-columns:repeat(12,1fr);gap:16px;margin-top:16px}
    .panel-8{grid-column:span 8}.panel-4{grid-column:span 4}
    .analytics-grid .card{height:100%;padding:16px;margin:0}
    .chart-box{position:relative;margin-top:8px;min-height:260px}
    .empty-chart{display:flex;flex-direction:column;align-items:center;justify-content:center;height:100%;min-height:200px;color:var(--text-muted);text-align:center;gap:8px}
    .empty-chart i{font-size:34px;opacity:.6}
    .empty-chart p{font-size:13px}.empty-chart span{font-size:12px;opacity:.7}
    .legend-inline{display:flex;align-items:center;gap:6px;font-size:12px;color:var(--text-muted)}
    .legend-inline .leg{width:12px;height:12px;border-radius:3px}
    .legend-inline .leg.current,.leg-inline .leg:first-child{background:#3b82f6}
    .legend-inline .leg.prev{background:#8b5cf6}
    .range-switch{display:flex;align-items:center;gap:4px;padding:3px;background:var(--input-bg);border:1px solid var(--input-border);border-radius:999px}
    .range-btn{padding:5px 12px;border-radius:999px;font-size:12px;color:var(--text-secondary);background:transparent}
    .range-btn.active{background:var(--brand-primary);color:#fff}
    .live-strip{display:flex;align-items:center;gap:8px;flex-wrap:wrap;margin-top:6px}
    .live-item{display:flex;align-items:center;gap:6px;font-size:13px;color:var(--text-muted)}
    .live-item strong{color:var(--text-primary)}
    .live-dot{width:8px;height:8px;border-radius:50%;background:var(--green);animation:livePulse 1.4s ease-in-out infinite}
    .recent-mini{flex:1;min-width:180px;justify-content:flex-start;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
    @keyframes livePulse{0%,100%{opacity:1;transform:scale(1)}50%{opacity:.45;transform:scale(.75)}}
    .expiry-list{display:flex;flex-direction:column;gap:8px;margin-top:12px}
    .expiry-row{display:flex;align-items:center;justify-content:space-between;padding:10px 12px;border-radius:var(--r-sm);background:var(--input-bg);border:1px solid var(--input-border)}
    .expiry-label{display:flex;align-items:center;gap:8px;font-size:13px;color:var(--text-secondary)}
    .badge-orange{background:rgba(249,115,22,.15);color:#fb923c}
    @media(max-width:1100px){.panel-8,.panel-4{grid-column:span 12}}
</style>