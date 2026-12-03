<style>
    .db{max-width:1220px;margin:0 auto;padding:22px 20px 70px;color:#111827}
    .db *{box-sizing:border-box}
    .db-crumbs{font-size:13px;color:#6b7280;margin-bottom:6px;display:flex;flex-wrap:wrap;gap:6px}
    .db-crumbs a{color:#b45309;text-decoration:none;font-weight:600}
    .db-crumbs a:hover{text-decoration:underline}
    .db-head{display:flex;flex-wrap:wrap;gap:14px;justify-content:space-between;align-items:flex-end;margin-bottom:18px}
    .db-head h1{margin:0;font-size:30px;font-weight:800;line-height:1.15}
    .db-head p{margin:4px 0 0;color:#6b7280;font-size:14px}
    .db-periodo{display:flex;flex-wrap:wrap;align-items:center;gap:10px;justify-content:flex-end}
    .db-periodo-texto{width:100%;text-align:right;font-size:13px;color:#6b7280;font-weight:600}
    .db-fecha{display:flex;align-items:center;gap:6px;font-size:13px;color:#4b5563}
    .db-fecha input[type=date]{border:1px solid #e5e7eb;border-radius:10px;padding:6px 8px;font:inherit}
    .db-fecha button{background:#111827;color:#fff;border:0;border-radius:10px;padding:7px 12px;font-weight:700;cursor:pointer}
    .db-pills{display:flex;gap:6px;background:#f3f4f6;border-radius:999px;padding:4px}
    .db-pills a{padding:7px 16px;border-radius:999px;font-size:14px;font-weight:700;color:#4b5563;text-decoration:none}
    .db-pills a.on{background:#111827;color:#fff}
    .db-kpis{display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:14px;margin-bottom:18px}
    .db-kpi{background:#fff;border:1px solid #e5e7eb;border-radius:16px;padding:16px 18px;display:flex;gap:14px;align-items:center}
    .db-ico{width:44px;height:44px;border-radius:12px;display:grid;place-items:center;flex:none}
    .db-ico svg{width:22px;height:22px}
    .db-ico.o{background:#ffedd5;color:#c2410c}.db-ico.g{background:#d1fae5;color:#047857}.db-ico.b{background:#dbeafe;color:#1d4ed8}.db-ico.p{background:#ede9fe;color:#6d28d9}.db-ico.y{background:#fef3c7;color:#b45309}
    .db-kpi small{display:block;color:#6b7280;font-size:12px;font-weight:700;text-transform:uppercase;letter-spacing:.05em}
    .db-kpi strong{display:block;font-size:26px;font-weight:800;line-height:1.15}
    .db-kpi em{display:block;font-style:normal;font-size:12px;color:#6b7280}
    .db-grid{display:grid;grid-template-columns:repeat(12,1fr);gap:16px;margin-bottom:16px}
    .db-card{background:#fff;border:1px solid #e5e7eb;border-radius:16px;padding:18px 20px}
    .db-card h2{margin:0 0 4px;font-size:17px;font-weight:800}
    .db-card .sub{margin:0 0 14px;color:#6b7280;font-size:13px}
    .c12{grid-column:span 12}.c8{grid-column:span 8}.c7{grid-column:span 7}.c6{grid-column:span 6}.c5{grid-column:span 5}.c4{grid-column:span 4}
    @media (max-width:900px){.c8,.c7,.c6,.c5,.c4{grid-column:span 12}}
    /* barras horizontales */
    .hb{display:flex;flex-direction:column;gap:9px}
    .hb a,.hb div.row{display:grid;grid-template-columns:minmax(80px,170px) 1fr auto;gap:10px;align-items:center;text-decoration:none;color:inherit;font-size:14px}
    .hb a:hover .lab{text-decoration:underline}
    .hb .lab{white-space:nowrap;overflow:hidden;text-overflow:ellipsis;font-weight:600}
    .hb .track{background:#f3f4f6;border-radius:999px;height:14px;overflow:hidden}
    .hb .fill{height:100%;border-radius:999px;background:#94a3b8;min-width:3px;transition:width .6s}
    .hb .fill.best{background:#10b981}.hb .fill.worst{background:#ef4444}.hb .fill.mid{background:#f59e0b}.hb .fill.neu{background:#3b82f6}
    .hb .val{font-variant-numeric:tabular-nums;font-weight:800;min-width:78px;text-align:right}
    .hb .nodata{color:#9ca3af;font-weight:500}
    .legend-note{margin-top:10px;font-size:12px;color:#6b7280}
    /* tiempo apilado */
    .stack{display:flex;height:34px;border-radius:10px;overflow:hidden;background:#f3f4f6}
    .stack span{display:grid;place-items:center;color:#fff;font-size:12px;font-weight:800;min-width:2px;overflow:hidden}
    .s1{background:#f59e0b}.s2{background:#3b82f6}.s3{background:#10b981}
    .stack-legend{display:flex;flex-wrap:wrap;gap:14px;margin-top:10px;font-size:13px}
    .stack-legend i{display:inline-block;width:11px;height:11px;border-radius:3px;margin-right:6px}
    .stack-legend b{font-variant-numeric:tabular-nums}
    .stack-row{margin-bottom:14px}
    .stack-row .tag{font-size:12px;font-weight:700;color:#6b7280;margin-bottom:4px;display:block}
    /* columnas */
    .cols{display:flex;align-items:flex-end;gap:5px;height:190px;padding-top:16px}
    .cols .col{flex:1;display:flex;flex-direction:column;justify-content:flex-end;align-items:center;height:100%;min-width:0}
    .cols .bar{width:100%;max-width:34px;background:linear-gradient(#60a5fa,#2563eb);border-radius:6px 6px 2px 2px;min-height:3px;position:relative}
    .cols .bar.cero{background:#e5e7eb}
    .cols .n{font-size:11px;font-weight:800;margin-bottom:3px;color:#374151}
    .cols .x{font-size:11px;color:#6b7280;margin-top:5px}
    /* dona */
    .donut-wrap{display:flex;gap:20px;align-items:center;flex-wrap:wrap}
    .donut{width:150px;height:150px;border-radius:50%;position:relative;flex:none}
    .donut::after{content:attr(data-total);position:absolute;inset:26px;background:#fff;border-radius:50%;display:grid;place-items:center;font-size:26px;font-weight:800}
    .donut-leg{display:grid;gap:7px;font-size:14px}
    .donut-leg i{display:inline-block;width:11px;height:11px;border-radius:3px;margin-right:8px}
    /* tabla */
    .tbl{width:100%;border-collapse:collapse;font-size:14px}
    .tbl th{text-align:left;font-size:12px;text-transform:uppercase;letter-spacing:.04em;color:#6b7280;padding:8px 10px;border-bottom:2px solid #f3f4f6;white-space:nowrap}
    .tbl td{padding:11px 10px;border-bottom:1px solid #f3f4f6;font-variant-numeric:tabular-nums}
    .tbl td.num,.tbl th.num{text-align:right}
    .tbl a.go{color:#b45309;font-weight:700;text-decoration:none;white-space:nowrap}
    .tbl-scroll{overflow-x:auto}
    .best-cell{color:#047857;font-weight:800}.worst-cell{color:#b91c1c;font-weight:800}
    /* tarjetas de empresa */
    .emp-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(270px,1fr));gap:14px}
    .emp{display:block;background:#fff;border:1px solid #e5e7eb;border-radius:16px;padding:16px 18px;text-decoration:none;color:inherit;transition:transform .12s,box-shadow .12s,border-color .12s}
    .emp:hover{transform:translateY(-2px);box-shadow:0 8px 22px rgba(17,24,39,.09);border-color:#fdba74}
    .emp h3{margin:0 0 2px;font-size:18px;font-weight:800}
    .emp .meta{font-size:12px;color:#6b7280;margin-bottom:12px}
    .emp .nums{display:grid;grid-template-columns:repeat(3,1fr);gap:8px;margin-bottom:12px}
    .emp .nums b{display:block;font-size:17px;white-space:nowrap}
    .emp .nums span{font-size:11px;color:#6b7280;text-transform:uppercase;font-weight:700}
    .emp .go{font-size:13px;font-weight:800;color:#b45309}
    .plan{display:inline-block;padding:1px 9px;border-radius:999px;background:#f3f4f6;font-size:11px;font-weight:800;margin-left:6px;vertical-align:middle}
    .plan.PRO{background:#dbeafe;color:#1d4ed8}.plan.ENTERPRISE{background:#ede9fe;color:#6d28d9}
    .badge{display:inline-block;padding:2px 10px;border-radius:999px;font-size:12px;font-weight:800}
    .b-REGISTRADO{background:#e5e7eb;color:#374151}.b-PREPARANDO{background:#dbeafe;color:#1d4ed8}.b-LISTO{background:#d1fae5;color:#047857}.b-ENTREGADO{background:#ede9fe;color:#6d28d9}.b-CANCELADO{background:#fee2e2;color:#b91c1c}
    .delta{font-size:12px;font-weight:800;margin-left:6px}.delta.up{color:#b91c1c}.delta.down{color:#047857}
    .team{display:grid;grid-template-columns:repeat(auto-fit,minmax(110px,1fr));gap:10px;margin-bottom:12px}
    .team div{background:#f9fafb;border-radius:12px;padding:10px 12px}
    .team b{display:block;font-size:22px}.team span{font-size:12px;color:#6b7280;font-weight:700}
    .btn-db{display:inline-block;background:#111827;color:#fff;border-radius:12px;padding:10px 18px;font-weight:800;font-size:14px;text-decoration:none}
    .empty{color:#9ca3af;font-size:14px;padding:18px 4px}
</style>
