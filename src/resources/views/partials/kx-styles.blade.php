<style>
        .kx{max-width:1180px;margin:0 auto;padding:24px 20px 60px;font-family:inherit}
        .kx-head{display:flex;flex-wrap:wrap;gap:16px;align-items:flex-end;justify-content:space-between;margin-bottom:20px}
        .kx-head small{display:block;color:#6b7280;font-size:13px;margin-bottom:2px}
        .kx-head h1{margin:0;font-size:28px;font-weight:800;color:#111827}
        .kx-pills{display:flex;gap:10px;flex-wrap:wrap}
        .kx-pill{background:#fff;border:1px solid #e5e7eb;border-radius:14px;padding:10px 16px;font-size:13px;color:#6b7280;min-width:92px}
        .kx-pill b{display:block;font-size:26px;line-height:1.1;color:#111827}
        .kx-flash{display:block;background:#ecfdf5;border:1px solid #a7f3d0;color:#065f46;padding:12px 16px;border-radius:12px;margin-bottom:16px;font-weight:600}
        .kx-board{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:18px;align-items:start}
        @media (max-width:980px){.kx-board{grid-template-columns:1fr}}
        .kx-col{background:#f3f4f6;border-radius:18px;padding:14px}
        .kx-col h2{display:flex;justify-content:space-between;align-items:center;margin:2px 4px 12px;font-size:15px;font-weight:800;color:#374151;text-transform:uppercase;letter-spacing:.04em}
        .kx-col h2 span{background:#fff;border-radius:999px;padding:2px 12px;font-size:14px;color:#111827}
        .kx-card{background:#fff;border-radius:16px;border:2px solid transparent;box-shadow:0 1px 3px rgba(0,0,0,.08);padding:14px 14px 12px;margin-bottom:12px}
        .kx-card.is-new{border-color:#fbbf24}
        .kx-card.is-prep{border-color:#3b82f6}
        .kx-card.is-ready{border-color:#10b981}
        .kx-card.is-late{border-color:#ef4444;animation:kxPulse 1.6s infinite}
        @keyframes kxPulse{50%{box-shadow:0 0 0 5px rgba(239,68,68,.18)}}
        .kx-top{display:flex;justify-content:space-between;align-items:center;gap:8px}
        .kx-ticket{font-size:26px;font-weight:900;color:#111827}
        .kx-timer{font-variant-numeric:tabular-nums;font-weight:800;font-size:15px;background:#f3f4f6;border-radius:999px;padding:4px 12px;color:#374151}
        .kx-card.is-late .kx-timer{background:#fee2e2;color:#b91c1c}
        .kx-meta{margin:2px 0 8px;color:#6b7280;font-size:13px}
        .kx-card ul{list-style:none;margin:0 0 8px;padding:0}
        .kx-card li{padding:5px 0;border-top:1px dashed #e5e7eb;font-size:15px;color:#111827}
        .kx-card li small{display:block;color:#b45309}
        .kx-note{background:#fffbeb;border-radius:10px;padding:8px 10px;font-size:13px;color:#92400e;margin-bottom:8px}
        .kx-btn{width:100%;border:0;border-radius:12px;padding:14px;font-size:16px;font-weight:800;cursor:pointer;color:#fff;transition:transform .08s}
        .kx-btn:active{transform:scale(.97)}
        .kx-btn.recibir{background:#2563eb}
        .kx-btn.listo{background:#059669}
        .kx-empty{color:#9ca3af;text-align:center;padding:26px 8px;font-size:14px}
        .kx-ready-msg{font-size:13px;color:#047857;font-weight:700}
    
        .kx-btn.avisar{background:#f59e0b}
        .kx-btn.entregar{background:#059669;margin-top:8px}
        .kx-btn.avisar.hecho{background:#fff;color:#b45309;border:2px solid #f59e0b}
        .kx-info{font-size:13px;color:#047857;background:#ecfdf5;border-radius:10px;padding:8px 10px;margin-bottom:8px;font-weight:600}
</style>
