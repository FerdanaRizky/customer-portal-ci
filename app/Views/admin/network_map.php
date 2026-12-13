<?= $this->include('admin/partials/layout_start') ?>

<div class="network-map-page" id="networkMapApp">
<style>
.network-map-page{--nm-line:var(--border);--nm-muted:var(--muted);color:var(--text)}
.nm-toolbar{display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:12px}
.nm-actions,.nm-views{display:flex;align-items:center;gap:8px;flex-wrap:wrap}
.nm-btn{border:0;border-radius:9px;padding:9px 13px;font-size:12px;font-weight:700;cursor:pointer;color:#fff;display:inline-flex;align-items:center;gap:7px}
.nm-btn:disabled{opacity:.55;cursor:not-allowed}
.nm-search{width:min(480px,100%);padding:10px 12px;border:1px solid var(--nm-line);border-radius:9px;background:var(--surface);color:var(--text)}
.nm-view-btn{background:var(--surface);border:1px solid var(--nm-line);color:var(--muted);padding:9px 14px;border-radius:8px;cursor:pointer}
.nm-view-btn.active{background:#2563eb;border-color:#2563eb;color:white}
.nm-card{background:var(--surface);border:1px solid var(--nm-line);border-radius:12px;overflow:hidden;margin-bottom:14px}
.nm-map-wrap{position:relative;height:min(68vh,760px);min-height:420px;background:#dbeafe}
#nmMap{height:100%;width:100%;z-index:1}
.nm-map-controls{position:absolute;z-index:500;right:14px;top:14px;display:grid;gap:7px}
.nm-map-controls button{width:40px;height:40px;padding:0;border:0;background:#fff;color:#1e293b;border-radius:10px;display:flex;align-items:center;justify-content:center;box-shadow:0 2px 8px #0003;cursor:pointer;transition:transform .15s,background .15s}.nm-map-controls button svg{width:20px;height:20px;display:block;fill:none;stroke:currentColor;stroke-width:1.9;stroke-linecap:round;stroke-linejoin:round}.nm-map-controls button:hover{background:#e2e8f0;transform:translateY(-1px)}.nm-map-controls button:focus-visible{outline:2px solid #2563eb;outline-offset:2px}
.nm-filter{position:absolute;z-index:500;left:14px;bottom:14px;background:var(--surface);border:1px solid var(--nm-line);border-radius:10px;padding:12px;box-shadow:0 4px 15px #0003;min-width:180px}
.nm-filter label{display:flex;align-items:center;gap:8px;font-size:11px;margin:6px 0;color:var(--text)}
.nm-filter-toggle{display:flex;width:100%;align-items:center;justify-content:space-between;gap:18px;padding:0;border:0;background:transparent;color:var(--text);cursor:pointer}
.nm-filter-toggle span{font-size:16px;color:var(--muted)}
.nm-filter.collapsed #nmFilterContent{display:none}
.nm-filter.collapsed{min-width:0;padding:10px 12px}
.nm-fiber-tooltip{background:#0f172a!important;border:1px solid #fff!important;border-radius:7px!important;color:#fff!important;font-weight:800!important;padding:5px 8px!important;box-shadow:0 2px 10px #0008!important}
.nm-fiber-tooltip:before{border-top-color:#0f172a!important}
.nm-legend-dot{width:10px;height:10px;border-radius:50%;display:inline-block}
.nm-stats{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px;margin-top:12px}
.nm-stat{background:var(--surface);border:1px solid var(--nm-line);border-radius:11px;padding:14px;display:flex;justify-content:space-between;align-items:center;gap:8px;min-width:0}
.nm-stat small{display:block;color:var(--muted);font-size:10px;text-transform:uppercase}
.nm-stat strong{display:block;font-size:21px;margin-top:4px}
.nm-stat-icon{width:42px;height:42px;border-radius:10px;display:grid;place-items:center;font-size:20px;flex:none}.nm-stat-icon svg{width:24px;height:24px;display:block;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}
.nm-list-panel{padding:14px}
.nm-list-filters{display:grid;grid-template-columns:minmax(220px,1fr) 170px 170px auto;gap:9px;align-items:center;margin:0 0 12px}
.nm-list-search-wrap{position:relative;min-width:0}
.nm-list-search-wrap svg{position:absolute;left:12px;top:50%;transform:translateY(-50%);width:16px;height:16px;fill:none;stroke:var(--muted);stroke-width:2;stroke-linecap:round;stroke-linejoin:round;pointer-events:none}
.nm-list-search-wrap input,.nm-list-filters select{width:100%;height:40px;min-width:0;box-sizing:border-box;padding:9px 11px;border:1px solid var(--nm-line);border-radius:9px;background:var(--bg);color:var(--text);font:inherit;font-size:12px}
.nm-list-search-wrap input{padding-left:36px}
.nm-list-search-wrap input::placeholder{color:var(--muted)}
.nm-list-filters select{cursor:pointer}
.nm-list-filters input:focus,.nm-list-filters select:focus{outline:2px solid #2563eb55;border-color:#2563eb}
.nm-list-count{font-size:11px;color:var(--muted);padding-top:9px}
@media(max-width:900px){.nm-list-filters{grid-template-columns:minmax(180px,1fr) 1fr 1fr auto}}
@media(max-width:600px){.nm-list-filters{grid-template-columns:1fr 1fr}.nm-list-search-wrap{grid-column:1/-1}.nm-list-filters #nmListReset{grid-column:1/-1}}

.nm-table-wrap{overflow:auto}
.nm-table{width:100%;border-collapse:collapse;min-width:850px;font-size:12px}
.nm-table th,.nm-table td{padding:10px 11px;text-align:left;border-bottom:1px solid var(--nm-line);white-space:nowrap}
.nm-table th{color:var(--muted);font-size:10px;text-transform:uppercase}
.nm-pill{display:inline-block;padding:3px 8px;border-radius:20px;font-size:10px;font-weight:700;background:#dcfce7;color:#166534}
.nm-pill.inactive{background:#e2e8f0;color:#475569}.nm-pill.maintenance{background:#fef3c7;color:#92400e}
.nm-row-actions{display:flex;gap:6px}.nm-row-actions{display:flex;align-items:center;gap:7px}.nm-row-actions button{width:36px;height:34px;display:inline-flex;align-items:center;justify-content:center;padding:0;border:1px solid var(--nm-line);border-radius:8px;background:var(--surface);color:var(--text);font-size:17px;font-weight:700;cursor:pointer;transition:background .15s,border-color .15s}.nm-row-actions button:hover{background:var(--bg);border-color:var(--primary,#3b82f6)}.nm-row-actions button[data-delete]{color:#ef4444}.nm-row-actions button:focus-visible{outline:2px solid var(--primary,#3b82f6);outline-offset:2px}
.nm-settings{padding:18px;display:grid;gap:16px}
.nm-settings-section{background:var(--surface);border:1px solid var(--nm-line);border-radius:12px;padding:18px}
.nm-grid2,.nm-grid3{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px}
.nm-grid3{grid-template-columns:repeat(3,minmax(0,1fr))}
.nm-field label{display:block;font-size:11px;color:var(--muted);margin-bottom:6px}
.nm-field input,.nm-field select,.nm-field textarea{width:100%;box-sizing:border-box;padding:10px;border:1px solid var(--nm-line);border-radius:8px;background:var(--bg);color:var(--text);font:inherit}
.nm-field textarea{min-height:74px;resize:vertical}
.nm-form-actions{display:flex;justify-content:flex-end;gap:8px;margin-top:15px;flex-wrap:wrap}
.nm-modal{position:fixed;inset:0;z-index:20000;background:#020617bb;display:none;align-items:flex-start;justify-content:center;padding:16px;overflow-y:auto;overscroll-behavior:contain;box-sizing:border-box}
.nm-modal.open{display:flex}
.nm-dialog{width:min(100%,640px);max-height:calc(100dvh - 32px);overflow-y:auto;overflow-x:hidden;box-sizing:border-box;flex:0 0 auto;margin:0 auto;background:var(--surface);color:var(--text);border:1px solid var(--nm-line);border-radius:14px;padding:20px;box-shadow:0 22px 65px #0008}
.nm-dialog h2{font-size:17px;margin:0 0 16px}
.nm-modal{align-items:center}
.nm-node-dialog{padding:0;width:min(100%,560px);border-radius:13px;background:var(--surface);color:var(--text);border:1px solid var(--nm-line)}
.nm-node-dialog .nm-dialog-head,.nm-node-dialog .nm-dialog-foot{background:var(--surface);border-color:var(--nm-line)}
.nm-node-dialog .nm-dialog-body .nm-field label{color:var(--text)}
.nm-node-dialog .nm-dialog-body .nm-field input,.nm-node-dialog .nm-dialog-body .nm-field select,.nm-node-dialog .nm-dialog-body .nm-field textarea{background:var(--bg);color:var(--text);border-color:var(--nm-line)}
.nm-node-dialog .nm-coordinate-toggle label{color:var(--text)}
.nm-node-dialog .nm-close{color:var(--muted)}
.nm-node-dialog .nm-view-btn{background:var(--surface);color:var(--text);border-color:var(--nm-line)}
.nm-node-dialog .nm-help{color:var(--muted)}
.nm-dialog-head{display:flex;align-items:center;justify-content:space-between;padding:20px 24px;border-bottom:1px solid var(--nm-line)}
.nm-dialog-head h2{font-size:20px;margin:0;font-weight:800}
.nm-close{border:0;background:transparent;color:var(--muted);font-size:28px;line-height:1;cursor:pointer;padding:0 2px}
.nm-dialog-body{padding:22px 24px;display:grid;gap:16px}
.nm-dialog-foot{display:flex;justify-content:flex-end;gap:10px;padding:18px 24px;border-top:1px solid var(--nm-line);position:sticky;bottom:0;background:var(--surface)}
.nm-dialog-body .nm-field label{font-size:14px;color:var(--text);font-weight:600}
.nm-name-display{width:100%;box-sizing:border-box;min-height:48px;padding:13px 14px;border:1px solid var(--nm-line);border-radius:10px;background:var(--bg);color:var(--text);font-size:14px;line-height:20px;overflow-wrap:anywhere;cursor:default;user-select:text}
.nm-name-display.nm-hidden{display:none!important}
.nm-dialog-body .nm-field label b{color:#ef4444}
.nm-dialog-body .nm-field input,.nm-dialog-body .nm-field select,.nm-dialog-body .nm-field textarea{padding:13px 14px;border-radius:10px;background:var(--bg);font-size:14px;min-height:48px}
.nm-dialog-body .nm-field textarea{min-height:112px}
.nm-dialog-body .nm-field input[readonly]{background:var(--bg);opacity:.9}
.nm-coordinate-toggle label{display:flex;align-items:center;gap:9px;font-size:14px;font-weight:600;color:var(--text);cursor:pointer}
.nm-coordinate-toggle input{width:19px;height:19px;accent-color:#2563eb}
.nm-coordinate-grid{gap:14px}
.nm-info{display:flex;gap:10px;align-items:flex-start;padding:13px 14px;border:1px solid #bfdbfe;background:#eff6ff;color:#1d4ed8;border-radius:10px;font-size:13px;line-height:1.5}
.nm-segment{display:grid;grid-template-columns:1fr 1fr;border:1px solid var(--nm-line);border-radius:10px;padding:4px;gap:4px}
.nm-segment button{border:0;background:transparent;color:var(--text);padding:11px;border-radius:8px;font-weight:700;cursor:pointer}
.nm-segment button.active{background:#ea580c;color:#fff}
.nm-help{display:block;color:var(--muted);font-size:11px;margin-top:5px}
.nm-line-progress{display:grid;gap:7px;padding:12px;border:1px solid var(--nm-line);border-radius:9px;font-size:12px;color:var(--muted)}
.nm-draw-panel{position:absolute;z-index:800;left:14px;top:14px;background:var(--surface);border:1px solid var(--nm-line);border-radius:11px;padding:14px;min-width:210px;box-shadow:0 5px 20px #0004;display:grid;gap:8px;font-size:12px;color:var(--text)}
.nm-draw-panel>div{display:flex;gap:6px;margin-top:4px;flex-wrap:wrap}.nm-draw-panel .nm-draw-type-display{padding:9px 11px;border:1px solid var(--nm-line);border-radius:7px;background:var(--bg);color:var(--text);font-size:13px;font-weight:600;cursor:default;user-select:none}
.nm-draw-edit-fields{display:grid;grid-template-columns:1fr;gap:6px}.nm-draw-panel input,.nm-draw-panel select{width:100%;box-sizing:border-box;border:1px solid var(--nm-line);border-radius:7px;padding:7px 8px;background:var(--bg);color:var(--text);font-size:11px}.nm-draw-panel button{border:0;border-radius:7px;padding:7px 9px;color:#fff;background:#dc2626;font-size:11px;font-weight:700;cursor:pointer}.nm-draw-panel button:disabled{opacity:.4;cursor:not-allowed}.nm-draw-panel button.nm-draw-undo{background:#64748b}.nm-draw-panel button.nm-draw-save{background:#16a34a}.nm-waypoint-marker{width:20px;height:20px;border:2px solid #fff;border-radius:50%;background:#f97316;color:#fff;display:grid;place-items:center;font:800 10px Arial;box-shadow:0 1px 6px #0008}
.nm-draw-panel.nm-hidden{display:none!important}
.nm-location-edit{position:absolute;z-index:900;left:50%;bottom:16px;transform:translateX(-50%);display:flex;align-items:center;gap:10px;padding:10px 12px;background:#0f172a;border:1px solid #475569;border-radius:12px;box-shadow:0 8px 28px #0008;color:#fff;font-size:12px;max-width:calc(100% - 28px)}
.nm-location-edit.nm-hidden{display:none!important}
.nm-location-edit span{white-space:nowrap}
.nm-location-edit button{border:0;border-radius:8px;padding:9px 13px;font-weight:800;cursor:pointer;color:#fff}
.nm-location-save{background:#16a34a}.nm-location-cancel{background:#475569}
.nm-marker.nm-marker-dragging{outline:4px solid #facc15;outline-offset:2px;transform:scale(1.12)}
.nm-tab-icon{width:15px;height:15px;display:inline-block;vertical-align:-3px;fill:none;stroke:currentColor;stroke-width:1.9;stroke-linecap:round;stroke-linejoin:round}
.nm-marker svg{width:17px;height:17px;display:block;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}

.nm-fiber-casing{pointer-events:stroke}
.nm-fiber-line{pointer-events:stroke}
/* Animated light pulses show the direction/continuity of each fiber connection. */
.nm-fiber-flow{pointer-events:none;animation:nmFiberFlow 1.35s linear infinite;}
@keyframes nmFiberFlow{from{stroke-dashoffset:0}to{stroke-dashoffset:-40}}
@media(prefers-reduced-motion:reduce){.nm-fiber-flow{animation:none;stroke-dasharray:2 18;stroke-dashoffset:0}}
.nm-line-progress span:first-child{font-weight:800;color:var(--text)}

.nm-note{font-size:11px;color:var(--muted);line-height:1.55;margin:8px 0}
.nm-hidden{display:none!important}
.nm-toast{position:fixed;z-index:2147483000;right:20px;top:20px;background:#10251f;color:#d1fae5;border:1px solid #166534;border-radius:10px;padding:12px 16px;max-width:min(420px,calc(100vw - 40px));box-shadow:0 12px 35px #0005;opacity:0;transform:translateY(-8px);transition:.2s;pointer-events:none;font-size:12px}
.nm-toast.show{opacity:1;transform:translateY(0)}.nm-toast.error{background:#2a151b;color:#fee2e2;border-color:#7f1d1d}
.leaflet-popup-content{margin:0!important;width:auto!important;max-width:min(270px,calc(100vw - 52px))!important;min-width:0!important}.leaflet-popup-content-wrapper{padding:0!important;border-radius:13px!important;overflow:hidden;background:var(--surface)!important;color:var(--text)!important;border:1px solid var(--nm-line)!important;box-shadow:0 14px 38px #0005!important}.leaflet-popup-tip-container{filter:drop-shadow(0 1px 0 var(--nm-line))}.leaflet-popup-tip{background:var(--surface)!important;border:1px solid var(--nm-line)!important;box-shadow:none!important}.nm-pop-card{font:13px/1.4 Arial,sans-serif;color:var(--text);background:var(--surface);padding:13px 14px;min-width:245px;max-width:290px;box-sizing:border-box}.nm-pop-head{display:flex;justify-content:space-between;align-items:center;margin-bottom:7px}.nm-pop-head span{padding:4px 9px;border-radius:6px;background:#dcfce7;color:#166534;font-size:11px}.nm-pop-ont .nm-pop-head span{background:#ffedd5;color:#9a3412}.nm-pop-odc .nm-pop-head span{background:#dbeafe;color:#1e40af}.nm-pop-server .nm-pop-head span{background:#f3e8ff;color:#7e22ce}.nm-pop-head button{border:0;background:none;color:var(--muted);font-size:21px}.nm-pop-card h3{font-size:15px;margin:2px 0 10px;color:var(--text)}.nm-pop-kv{display:grid;grid-template-columns:94px 1fr;gap:8px;padding:3px 0;color:var(--muted)}.nm-pop-kv b{text-align:right;color:var(--text);font-weight:500;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.nm-pop-coord-row{padding:8px 0 5px;border-top:1px solid var(--nm-line);margin-top:7px}.nm-pop-coord{color:var(--primary,#0284c7);text-decoration:underline;font-size:12px}.nm-pop-copy{border:0;background:var(--bg);color:var(--text);border-radius:5px;padding:7px 9px;font-size:11px;margin:2px 0 8px}.nm-pop-section{background:var(--bg);border:1px solid var(--nm-line);border-radius:8px;padding:10px;margin:8px 0}.nm-pop-section>b{display:flex;justify-content:space-between;margin-bottom:8px}.nm-pop-section strong{color:#16a34a}.nm-pop-progress{height:8px;background:var(--nm-line);border-radius:9px;overflow:hidden;margin-bottom:7px}.nm-pop-progress i{display:block;height:100%;background:#16a34a}.nm-pop-section>div:last-child{display:flex;justify-content:space-between;color:var(--muted);font-size:11px}.nm-pop-card section:not(.nm-pop-section){padding:10px 0;border-bottom:1px solid var(--nm-line);font-size:12px;color:var(--text)}.nm-pop-card section:not(.nm-pop-section)>b{display:block;margin-bottom:7px}.nm-pop-list-item{display:flex;align-items:center;gap:7px;padding:4px 0;color:var(--text)}.nm-pop-list-item i{width:6px;height:6px;border-radius:50%;flex:none}.nm-pop-actions{display:flex;gap:8px;margin-top:8px}.nm-pop-actions-stack{display:block}.nm-pop-action{border:0;border-radius:7px;padding:10px 8px;color:white;font-size:12px;font-weight:700;text-align:center;cursor:pointer;flex:1;min-width:0;display:block;box-sizing:border-box}.nm-pop-actions-stack .nm-pop-action{width:100%}.nm-pop-card a.nm-pop-action,.nm-pop-card a.nm-pop-action:visited,.nm-pop-card a.nm-pop-action:hover,.nm-pop-card a.nm-pop-action:focus{color:#fff!important;text-decoration:none!important;display:flex;align-items:center;justify-content:center;min-height:46px;opacity:1!important;filter:none!important}.nm-pop-device-link{color:#fff!important}
/* Consistent compact popup layout: coordinate tools inline, PPPoE detail beside value, actions in one row. */
.nm-pop-coord-row{display:flex!important;align-items:center!important;gap:8px!important;flex-wrap:wrap!important;padding:8px 0 6px!important}
.nm-pop-coord-tools{display:flex;align-items:center;gap:8px;flex-wrap:wrap;min-width:0;width:100%}
.nm-pop-coord-tools .nm-pop-coord{flex:1 1 auto;min-width:0}
.nm-pop-inline-actions{display:inline-flex;align-items:center;gap:6px}
.nm-pop-pppoe-row{grid-template-columns:76px minmax(0,1fr) 38px!important;align-items:center!important;gap:7px!important}
.nm-pop-pppoe-row b{min-width:0;text-align:left!important;overflow-wrap:anywhere!important;word-break:break-word!important}
.nm-pop-actions,.nm-pop-actions-stack,.nm-pop-bottom-actions{display:flex!important;flex-direction:row!important;align-items:center!important;justify-content:flex-start!important;gap:8px!important;flex-wrap:wrap!important;width:100%!important;margin:9px 0 2px!important}
.nm-pop-bottom-actions .nm-pop-action{flex:0 0 38px!important}
.nm-pop-copy.nm-pop-icon-action{margin:0!important}
.nm-pop-device-link{margin:0!important}
/* Align map popup tools in intentional rows: coordinate tools, inline PPPoE detail, compact actions. */
.nm-pop-coord-tools{display:flex!important;align-items:center!important;gap:8px!important;flex-wrap:nowrap!important;width:100%;min-width:0}
.nm-pop-coord-tools .nm-pop-coord{flex:1 1 auto;min-width:0;white-space:normal;overflow-wrap:anywhere}
.nm-pop-inline-actions{display:inline-flex;align-items:center;flex:none}
.nm-pop-coord-tools .nm-pop-copy{flex:none;margin:0!important}
.nm-pop-pppoe-row{display:grid!important;grid-template-columns:72px minmax(0,1fr) 36px!important;align-items:center!important;gap:7px!important}
.nm-pop-pppoe-row b{text-align:left!important;min-width:0!important}
.nm-pop-inline-device{width:34px;height:34px;display:inline-flex;align-items:center;justify-content:center;border-radius:8px;background:#4f46e5;color:#fff!important;flex:none}
.nm-pop-inline-device svg{width:17px;height:17px;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}
.nm-pop-actions.nm-pop-bottom-actions{display:flex!important;flex-direction:row!important;align-items:center!important;justify-content:flex-start!important;flex-wrap:nowrap!important;gap:8px!important;margin-top:10px!important}
.nm-pop-actions.nm-pop-bottom-actions .nm-pop-icon-action{flex:0 0 38px!important}
.nm-pop-card .nm-pop-actions-stack{display:flex!important;flex-direction:row!important}
@media(max-width:390px){.nm-pop-pppoe-row{grid-template-columns:62px minmax(0,1fr) 34px!important;gap:5px!important}.nm-pop-coord-tools{gap:5px!important}}
/* Compact icon-only popup actions and a scrollable card that never clips its footer. */
.leaflet-popup-content-wrapper{overflow:visible!important;max-height:none!important}
.leaflet-popup-content{width:340px!important;max-width:calc(100vw - 48px)!important;min-width:0!important;max-height:calc(100dvh - 78px)!important;margin:8px!important;overflow:visible!important;box-sizing:border-box!important}
.nm-pop-card{max-height:calc(100dvh - 94px)!important;overflow-x:hidden!important;overflow-y:auto!important;padding:12px 13px 14px!important;box-sizing:border-box!important}
.nm-pop-actions,.nm-pop-actions-stack{display:flex!important;flex-direction:row!important;align-items:center!important;justify-content:flex-start!important;gap:7px!important;flex-wrap:wrap!important;width:100%!important;margin-top:7px!important}
.nm-pop-action.nm-pop-icon-action,.nm-pop-copy.nm-pop-icon-action{width:38px!important;height:38px!important;min-width:38px!important;min-height:38px!important;max-width:38px!important;padding:0!important;display:inline-flex!important;align-items:center!important;justify-content:center!important;flex:0 0 38px!important;border:0!important;border-radius:9px!important;box-sizing:border-box!important;color:#fff!important;cursor:pointer!important;text-decoration:none!important}
.nm-pop-icon-action svg{width:18px!important;height:18px!important;display:block!important;fill:none!important;stroke:currentColor!important;stroke-width:2!important;stroke-linecap:round!important;stroke-linejoin:round!important}
.nm-pop-copy.nm-pop-icon-action{background:var(--bg)!important;color:var(--text)!important;border:1px solid var(--nm-line)!important;margin:2px 0 5px!important}
.nm-pop-card a.nm-pop-device-link{min-height:38px!important}
.nm-pop-icon-action:hover{filter:brightness(1.12)!important;transform:translateY(-1px)}
@media(max-width:600px){.leaflet-popup-content{width:320px!important;max-width:calc(100vw - 40px)!important;max-height:calc(100dvh - 68px)!important;margin:6px!important}.nm-pop-card{max-height:calc(100dvh - 82px)!important}}
/* Proportional node popups: fixed readable width, wrap long values, and scroll vertically only. */
.leaflet-popup-content-wrapper{max-width:calc(100vw - 36px)!important;max-height:calc(100dvh - 36px)!important;overflow:hidden!important}
.leaflet-popup-content{width:340px!important;max-width:calc(100vw - 48px)!important;min-width:0!important;max-height:calc(100dvh - 58px)!important;margin:8px!important;overflow:hidden!important;box-sizing:border-box!important}
.nm-pop-card{display:block;width:100%!important;min-width:0!important;max-width:none!important;max-height:calc(100dvh - 74px)!important;box-sizing:border-box!important;overflow-x:hidden!important;overflow-y:auto!important;overscroll-behavior:contain;scrollbar-width:thin;scrollbar-color:var(--nm-line) transparent;padding:13px 14px}
.nm-pop-card::-webkit-scrollbar{width:5px}
.nm-pop-card::-webkit-scrollbar-thumb{background:var(--nm-line);border-radius:8px}
.nm-pop-head{margin-bottom:6px}
.nm-pop-card h3{font-size:15px;line-height:1.3;margin:2px 0 9px;overflow-wrap:anywhere;word-break:break-word}
.nm-pop-kv{display:grid;grid-template-columns:minmax(84px,112px) minmax(0,1fr);gap:8px;padding:3px 0;font-size:12px;min-width:0}
.nm-pop-kv span,.nm-pop-kv b{min-width:0;white-space:normal!important;overflow:visible!important;text-overflow:clip!important;overflow-wrap:anywhere!important;word-break:break-word!important}
.nm-pop-kv b{text-align:right;color:var(--text);font-weight:500}
.nm-pop-section{padding:9px;margin:7px 0}
.nm-pop-card section:not(.nm-pop-section){padding:8px 0;margin:0;font-size:12px;min-width:0}
.nm-pop-card section:not(.nm-pop-section)>b{margin-bottom:5px}
.nm-pop-list-item{padding:4px 0;font-size:12px;overflow-wrap:anywhere;word-break:break-word}
.nm-pop-coord-row{padding:7px 0 5px;margin-top:6px}
.nm-pop-coord{display:inline-block;max-width:100%;overflow-wrap:anywhere;word-break:break-word}
.nm-pop-copy{padding:7px 9px;margin:2px 0 6px}
.nm-pop-actions{display:flex;gap:7px;margin-top:7px;min-width:0}
.nm-pop-actions-stack{display:block}
.nm-pop-action{padding:9px 8px;font-size:12px;min-width:0;overflow-wrap:anywhere}
.nm-pop-actions-stack .nm-pop-action{width:100%;min-height:40px}
.nm-pop-card a.nm-pop-action,.nm-pop-card a.nm-pop-action:visited,.nm-pop-card a.nm-pop-action:hover,.nm-pop-card a.nm-pop-action:focus{min-height:42px;max-width:100%;box-sizing:border-box}
@media(max-width:600px){
 .leaflet-popup-content{width:330px!important;max-width:calc(100vw - 40px)!important;max-height:calc(100dvh - 52px)!important;margin:6px!important}
 .nm-pop-card{max-height:calc(100dvh - 64px)!important;padding:11px 12px}
 .nm-pop-kv{grid-template-columns:minmax(76px,100px) minmax(0,1fr);gap:6px}
}

.nm-line-popup-container .leaflet-popup-content{width:min(260px,calc(100vw - 48px))!important;min-width:0!important;max-width:100%!important;margin:0!important;box-sizing:border-box}
.nm-line-popup-container .leaflet-popup-content-wrapper{padding:0!important;border-radius:14px!important;overflow:hidden}
.nm-line-popup-container .leaflet-popup-tip{background:#fff!important}
.nm-line-pop-card{width:100%;min-width:0;box-sizing:border-box;padding:10px 12px;font:12px/1.4 Arial,sans-serif;color:#1e293b}
.nm-line-pop-head{display:flex;align-items:flex-start;justify-content:space-between;gap:10px;margin-bottom:10px}
.nm-line-pop-title{display:block;min-width:0;margin:0;color:#0f172a;font-size:13px;font-weight:800;line-height:1.3;overflow-wrap:anywhere;word-break:break-word}
.nm-line-pop-badge{flex:none;padding:4px 8px;border-radius:6px;background:#dcfce7;color:#166534;font-size:10px;font-weight:800;text-transform:uppercase;white-space:nowrap}
.nm-line-pop-details{display:grid;grid-template-columns:minmax(0,1fr) auto;gap:8px 12px;padding-top:10px;border-top:1px solid #e2e8f0}
.nm-line-pop-label{color:#64748b;font-size:11px}
.nm-line-pop-value{color:#1e293b;font-size:11px;font-weight:700;text-align:right;overflow-wrap:anywhere}
.nm-line-pop-distance{color:#0f766e;font-size:14px;font-weight:800;font-variant-numeric:tabular-nums}
.nm-line-pop-actions{display:flex;gap:7px;margin-top:11px}.nm-line-pop-actions button{flex:1;border:0;border-radius:7px;padding:8px 7px;color:#fff;font-size:11px;font-weight:800;cursor:pointer}.nm-line-pop-edit{background:#2563eb}.nm-line-pop-delete{background:#dc2626}
.leaflet-marker-draggable{cursor:move}
.nm-marker{width:30px;height:30px;border:2px solid #fff;border-radius:50%;display:grid;place-items:center;color:#fff;font-size:13px;font-weight:800;box-shadow:0 2px 8px #0006}
@media(max-width:760px){.nm-map-wrap{height:58vh;min-height:380px}.nm-stats{grid-template-columns:repeat(2,minmax(0,1fr))}.nm-grid2,.nm-grid3{grid-template-columns:1fr}.nm-toolbar{align-items:flex-start}}
</style>

<div class="nm-toolbar">
 <div class="nm-actions">
  <button class="nm-btn" style="background:#0d9488" id="nmSearchToggle">⌕ Search</button>
  <button class="nm-btn" style="background:#9810ed" data-add-type="server">＋ Server</button>
  <button class="nm-btn" style="background:#2563eb" data-add-type="odc">＋ ODC</button>
  <button class="nm-btn" style="background:#06b6d4" data-add-type="odp">＋ ODP</button>
  <button class="nm-btn" style="background:#16a34a" data-add-type="ont">＋ ONT</button>
  <button class="nm-btn" style="background:#0f766e" id="nmSyncGenieacs">↻ Sync GenieACS</button>
 </div>
 <div class="nm-views">
  <button type="button" class="nm-view-btn active" data-view="map"><svg class="nm-tab-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="m3 6 6-3 6 3 6-3v15l-6 3-6-3-6 3z"/><path d="M9 3v15M15 6v15"/></svg> Map</button>
  <button type="button" class="nm-view-btn" data-view="list">☰ List</button>
  <button type="button" class="nm-view-btn" data-view="settings">⚙ Settings</button>
 </div>
</div>
<div class="nm-toolbar nm-hidden" id="nmSearchRow">
 <input class="nm-search" id="nmSearch" placeholder="Cari nama, kode, alamat, atau pelanggan...">
 <select id="nmTypeFilter" class="nm-search" style="width:170px"><option value="">Semua Tipe</option><option value="server">Server/OLT</option><option value="odc">ODC</option><option value="odp">ODP</option><option value="ont">ONT</option></select>
 <button type="button" class="nm-view-btn" id="nmResetFilters">Reset Filter</button><button type="button" class="nm-view-btn" id="nmViewMap">Kembali ke Map</button>
</div>

<div id="nmMapView">
 <div class="nm-card nm-map-wrap">
  <div id="nmMap" aria-label="Peta jaringan fiber"></div>
  <div class="nm-location-edit nm-hidden" id="nmLocationEditBar">
   <span id="nmLocationEditText">Geser marker ke lokasi yang benar.</span>
   <button type="button" class="nm-location-cancel" id="nmLocationCancel">Batal</button>
   <button type="button" class="nm-location-save" id="nmLocationSave">Simpan Lokasi</button>
  </div>
  <div class="nm-draw-panel nm-hidden" id="nmDrawPanel"><strong>🎯 Gambar Fiber Line</strong><span id="nmDrawStep">Klik ODP sebagai titik awal</span><span>Titik belok: <b id="nmDrawWaypointCount">0</b></span><span>Jarak: <b id="nmDrawDistance">0,0 m</b></span><div class="nm-draw-edit-fields nm-hidden" id="nmDrawEditFields"><input id="nmDrawName" maxlength="160" placeholder="Nama Fiber Line"><input type="hidden" id="nmDrawType" value="feeder"><div class="nm-draw-type-display" id="nmDrawTypeDisplay">Feeder</div></div><div><button type="button" id="nmDrawCancel">Batal</button><button type="button" class="nm-draw-undo" id="nmDrawUndo" disabled>↶ Undo</button><button type="button" class="nm-draw-save" id="nmDrawFinish" disabled>Simpan</button></div></div>
  <div class="nm-map-controls" aria-label="Kontrol peta">
   <button type="button" id="nmSatellite" title="Tampilan Satelit" aria-label="Tampilan Satelit"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m4 7 6-3 10 4-6 3-10-4Z"/><path d="M4 7v10l10 4V11M14 11l6-3v10l-6 3"/><path d="m8 9 10 4"/></svg></button>
   <button type="button" id="nmStreet" title="Tampilan Jalan" aria-label="Tampilan Jalan"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 6 9 4l6 2 6-2v14l-6 2-6-2-6 2V6Z"/><path d="M9 4v14M15 6v14M12 8v2m0 3v2"/></svg></button>
   <button type="button" id="nmLocate" title="Kembali ke Tengah Peta" aria-label="Kembali ke Tengah Peta"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="7"/><circle cx="12" cy="12" r="2"/><path d="M12 2v3m0 14v3M2 12h3m14 0h3"/></svg></button>
  </div>
  <div class="nm-filter" id="nmFilterPanel">
   <button type="button" class="nm-filter-toggle" id="nmFilterToggle" aria-expanded="true" aria-controls="nmFilterContent"><strong style="font-size:11px">Filter Tampilan</strong><span id="nmFilterChevron">▾</span></button>
   <div id="nmFilterContent">
   <label><input type="checkbox" data-layer-filter="server" checked><span class="nm-legend-dot" style="background:#9333ea"></span> Server/OLT</label>
   <label><input type="checkbox" data-layer-filter="odc" checked><span class="nm-legend-dot" style="background:#2563eb"></span> ODC Cabinets</label>
   <label><input type="checkbox" data-layer-filter="odp" checked><span class="nm-legend-dot" style="background:#06b6d4"></span> ODP Boxes</label>
   <label><input type="checkbox" data-layer-filter="ont" checked><span class="nm-legend-dot" style="background:#16a34a"></span> ONT Devices</label>
   <label><input type="checkbox" data-layer-filter="lines" checked><span class="nm-legend-dot" style="background:#7c3aed"></span> Fiber Lines</label>
   <div style="border-top:1px solid var(--nm-line);margin-top:8px;padding-top:8px">
    <strong style="font-size:10px;color:var(--muted)">Kondisi RX Power ONT</strong>
    <div id="nmRxPowerLegend">
     <label><span class="nm-legend-dot" style="background:#16a34a"></span> Excellent: ≥ -25 dBm</label>
     <label><span class="nm-legend-dot" style="background:#eab308"></span> Fair: -26 s.d. &lt; -25 dBm</label>
     <label><span class="nm-legend-dot" style="background:#dc2626"></span> Poor: &lt; -26 dBm</label>
     <label><span class="nm-legend-dot" style="background:#64748b"></span> Data RX belum tersedia</label>
    </div>
   </div>
   </div>
  </div>
 </div>
 <div class="nm-stats" id="nmStats">
  <div class="nm-stat"><div><small>Servers/OLT</small><strong id="nmCountServer">0</strong><small>Active nodes</small></div><span class="nm-stat-icon" style="background:#f3e8ff;color:#9333ea"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="4" width="18" height="6" rx="1.5"/><rect x="3" y="14" width="18" height="6" rx="1.5"/><path d="M7 7h.01M7 17h.01M11 7h6M11 17h6"/></svg></span></div>
  <div class="nm-stat"><div><small>ODC Cabinets</small><strong id="nmCountOdc">0</strong><small>Distribution points</small></div><span class="nm-stat-icon" style="background:#dbeafe;color:#1e40af">▤</span></div>
  <div class="nm-stat"><div><small>ODP Boxes</small><strong id="nmCountOdp">0</strong><small>Drop points</small></div><span class="nm-stat-icon" style="background:#cffafe;color:#0891b2">▦</span></div>
  <div class="nm-stat"><div><small>ONT Devices</small><strong id="nmCountOnt">0</strong><small>Customer units</small></div><span class="nm-stat-icon" style="background:#dcfce7;color:#16a34a"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 9a10 10 0 0 1 14 0M8 12a6 6 0 0 1 8 0M11 15a2 2 0 0 1 2 0"/><path d="M12 18h.01"/></svg></span></div>
 </div>
</div>

<div id="nmListView" class="nm-card nm-list-panel nm-hidden">
 <div class="nm-toolbar"><strong>Daftar Infrastruktur</strong><button class="nm-view-btn" id="nmExport">⇩ Export Map</button></div>
 <div class="nm-list-filters">
  <div class="nm-list-search-wrap"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.8" cy="10.8" r="6.8"/><path d="m16 16 5 5"/></svg><input type="search" id="nmListSearch" placeholder="Cari nama, kode, alamat, PPPoE, atau parent..." autocomplete="off"></div>
  <select id="nmListTypeFilter" aria-label="Filter tipe"><option value="">Semua Tipe</option><option value="server">Server/OLT</option><option value="odc">ODC</option><option value="odp">ODP</option><option value="ont">ONT / Pelanggan</option></select>
  <select id="nmListStatusFilter" aria-label="Filter status"><option value="">Semua Status</option><option value="active">Active</option><option value="inactive">Inactive</option><option value="maintenance">Maintenance</option></select>
  <button type="button" class="nm-view-btn" id="nmListReset">Reset</button>
 </div>
 <div class="nm-table-wrap"><table class="nm-table"><thead><tr><th>Tipe</th><th>Nama</th><th>Kode</th><th>Lokasi</th><th>Parent</th><th>Kapasitas</th><th>Status</th><th>Aksi</th></tr></thead><tbody id="nmRows"><tr><td colspan="8">Memuat data...</td></tr></tbody></table></div>
 <div class="nm-list-count" id="nmListCount" aria-live="polite"></div>
</div>

<div id="nmSettingsView" class="nm-card nm-settings nm-hidden">
 <section class="nm-settings-section">
  <h3>Center Coordinates</h3><p class="nm-note">Titik tengah yang digunakan saat halaman peta pertama kali dibuka.</p>
  <div class="nm-grid2">
   <div class="nm-field"><label>Latitude</label><input type="number" step="0.0000001" id="nmCenterLat"></div>
   <div class="nm-field"><label>Longitude</label><input type="number" step="0.0000001" id="nmCenterLng"></div>
  </div>
 </section>
 <section class="nm-settings-section">
  <h3>Zoom Levels</h3>
  <div class="nm-grid3">
   <div class="nm-field"><label>Max Zoom In</label><input type="number" min="1" max="22" id="nmMaxIn"></div>
   <div class="nm-field"><label>Max Zoom Out</label><input type="number" min="1" max="21" id="nmMaxOut"></div>
   <div class="nm-field"><label>Default Zoom</label><input type="number" min="1" max="22" id="nmDefaultZoom"></div>
  </div>
  <div class="nm-form-actions"><button class="nm-btn" style="background:#2563eb" id="nmSaveSettings">▣ Save Settings</button></div>
 </section>
 <section class="nm-settings-section">
  <h3>Map Data Management</h3>
  <div class="nm-grid2" style="grid-template-columns:repeat(4,minmax(0,1fr))">
   <button class="nm-btn" style="background:#16a34a;justify-content:center" id="nmExportSettings">⇩ Export Map</button>
   <button class="nm-btn" style="background:#ea580c;justify-content:center" id="nmExportKml">⇧ Export KML</button>
   <button class="nm-btn" style="background:#2563eb;justify-content:center" id="nmImport">⇧ Import Map</button>
   <button class="nm-btn" style="background:#dc2626;justify-content:center" id="nmResetView">↻ Reset View</button>
   <input type="file" id="nmImportFile" accept="application/json,.json" hidden>
  </div>
  <p class="nm-note">Export/Import menyimpan node Server/OLT, ODC, ODP, ONT, jalur fiber, dan pengaturan peta. Import mempertahankan data lama dan memperbarui data yang memiliki ID sumber atau lokasi/jalur yang sama.</p>
 </section>
</div>

<div class="nm-modal" id="nmNodeModal" aria-hidden="true">
 <form class="nm-dialog nm-node-dialog" id="nmNodeForm">
  <div class="nm-dialog-head"><h2 id="nmNodeTitle">Add New Server</h2><button type="button" class="nm-close" id="nmCloseNode" aria-label="Tutup">×</button></div>
  <input type="hidden" id="nmNodeId"><input type="hidden" id="nmNodeType">
  <div class="nm-dialog-body">
   <div class="nm-field" id="nmNameField"><label id="nmNameLabel" for="nmNodeName">Server Name <b>*</b></label><input id="nmNodeName" maxlength="160" required placeholder="Contoh: OLT-MODONG-01"><div id="nmNodeNameDisplay" class="nm-name-display nm-hidden" aria-live="polite">—</div></div>
   <div class="nm-field nm-hidden" id="nmSplitterField"><label for="nmSplitter">Splitter Type <b>*</b></label><select id="nmSplitter"><option value="1:2">1:2</option><option value="1:4">1:4</option><option value="1:8" selected>1:8</option><option value="1:16">1:16</option><option value="1:32">1:32</option><option value="1:64">1:64</option></select></div>
   <div class="nm-field nm-hidden" id="nmOntIdentifierField">
    <label for="nmGenieacsDevice">Pilih Akun PPPoE <b>*</b></label>
    <select id="nmGenieacsDevice" required><option value="">-- Pilih Akun PPPoE --</option></select>
    <small class="nm-help" id="nmGenieacsDeviceHelp">Pilih akun PPPoE untuk menghubungkan ONT dengan GenieACS.</small>
   </div>
   <input type="hidden" id="nmDeviceId">
   <div class="nm-field">
    <label>Koordinat Lokasi</label>
    <button type="button" class="nm-view-btn" id="nmPickCoordinates" style="width:100%;padding:12px;text-align:center;font-weight:800">◎ Atur Koordinat Langsung di Map</button>
    <small class="nm-help">Klik tombol, geser marker ke titik yang tepat, lalu pilih Gunakan Lokasi Ini untuk kembali ke form.</small>
   </div>
   <div class="nm-grid2 nm-coordinate-grid">
    <div class="nm-field"><label for="nmNodeLat">Latitude</label><input id="nmNodeLat" type="number" step="0.0000001" min="-90" max="90" readonly required></div>
    <div class="nm-field"><label for="nmNodeLng">Longitude</label><input id="nmNodeLng" type="number" step="0.0000001" min="-180" max="180" readonly required></div>
   </div>
   <div class="nm-field"><label for="nmNotes">Notes</label><textarea id="nmNotes" placeholder="Additional notes..."></textarea></div>
   <div class="nm-info">ⓘ <span>Atur posisi marker melalui peta sebelum menyimpan. Koordinat akan otomatis diisi ke form.</span></div>
  </div>
  <div class="nm-dialog-foot"><button type="button" class="nm-view-btn" id="nmCancel">Cancel</button><button type="submit" class="nm-btn" style="background:#2563eb" id="nmSaveNode">＋ Add Node</button></div>
 </form>
</div>
<div class="nm-modal" id="nmLineModal" aria-hidden="true">
 <form class="nm-dialog nm-node-dialog" id="nmLineForm">
  <div class="nm-dialog-head"><h2>Draw Fiber Line</h2><button type="button" class="nm-close" id="nmCloseLine" aria-label="Tutup">×</button></div>
  <div class="nm-dialog-body">
   <div class="nm-field"><label for="nmLineName">Fiber Line Name <b>*</b></label><input id="nmLineName" required maxlength="160" placeholder="Contoh: Feeder OLT - ODC-01"></div>
   <input type="hidden" id="nmLineType" value="feeder">
   <div class="nm-field"><label for="nmLineTarget">Node Tujuan <b>*</b></label><select id="nmLineTarget" required><option value="">-- Pilih tujuan --</option></select></div>
   <div class="nm-info" id="nmLineInstruction">ⓘ <span>Titik sumber diambil otomatis dari marker yang dipilih. Tipe jalur mengikuti jenis marker sumber.</span></div>
   <div class="nm-line-progress"><span id="nmLineStep">Click source node</span><span>Waypoints: <b id="nmWaypointCount">0</b></span><span>Distance: <b id="nmDistance">0.0 m</b></span></div>
  </div>
  <div class="nm-dialog-foot"><button type="button" class="nm-view-btn" id="nmCancelLine">Cancel</button><button type="button" class="nm-btn" style="background:#4f46e5" id="nmStartLine">ϟ Start Drawing</button><button type="button" class="nm-btn nm-hidden" style="background:#16a34a" id="nmFinishLine">Save Fiber Line</button></div>
 </form>
</div>
<div class="nm-toast" id="nmToast" role="status"></div>

</div>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
<script>
(function(){
'use strict';
const root=document.getElementById('networkMapApp');if(!root||!window.L)return;
const apiBase="<?= site_url('api/admin/network-map') ?>";
const csrfToken="<?= esc(csrf_hash(), 'js') ?>";
const colors={server:'#9333ea',odc:'#2563eb',odp:'#06b6d4',ont:'#16a34a'};
const labels={server:'Server/OLT',odc:'ODC',odp:'ODP',ont:'ONT / Pelanggan'};
let data={nodes:[],lines:[],genieacs_devices:[],rx_power_ranges:{excellent:-25,fair:-26},settings:{center_latitude:-7.4572112,center_longitude:112.646278,max_zoom_in:22,max_zoom_out:15,default_zoom:18}};
let markers=[],lineLayers=[],drawnPoints=[],waypointMarkers=[],draftLine=null,drawMode=false,toastTimer=null,lineSource=null,lineTarget=null,drawStep='source',editingLineId=null;
const $=id=>root.querySelector('#'+id)||document.getElementById(id);
// Move modal outside admin layout stacking/overflow contexts so the full dialog stays visible.
const nodeModalElement=document.getElementById('nmNodeModal');
const lineModalElement=document.getElementById('nmLineModal');
if(nodeModalElement&&nodeModalElement.parentElement!==document.body)document.body.appendChild(nodeModalElement);
if(lineModalElement&&lineModalElement.parentElement!==document.body)document.body.appendChild(lineModalElement);
const esc=value=>String(value??'').replace(/[&<>"']/g,ch=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[ch]));
const toast=(message,error=false)=>{
 const el=$('nmToast');
 // Lepaskan toast dari stacking context halaman/map agar selalu berada di atas header global.
 if(el&&el.parentElement!==document.body)document.body.appendChild(el);
 if(!el)return;
 const header=document.querySelector('.admin-global-header, .admin-topbar');
 const headerBottom=header?Math.max(0,header.getBoundingClientRect().bottom):0;
 el.style.position='fixed';
 el.style.top=Math.ceil(headerBottom+14)+'px';
 el.style.right='20px';
 el.style.left='auto';
 el.style.zIndex='2147483000';
 el.style.maxWidth='min(420px, calc(100vw - 40px))';
 el.style.pointerEvents='none';
 el.textContent=message;
 el.classList.toggle('error',error);
 el.classList.add('show');
 clearTimeout(toastTimer);
 toastTimer=setTimeout(()=>el.classList.remove('show','error'),4000);
};
const map=L.map('nmMap',{zoomControl:true,preferCanvas:false}).setView([-7.4572112,112.646278],18);
// Use Leaflet's map-sized default SVG renderer. A custom pane renderer can
// initialize with a zero-width SVG on this layout, leaving every path invisible.
const fiberRenderer=L.svg({padding:0.5});
const street=L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',{maxZoom:22,attribution:'&copy; OpenStreetMap contributors'});
const satellite=L.tileLayer('https://mt1.google.com/vt/lyrs=s&x={x}&y={y}&z={z}',{maxZoom:22,attribution:'&copy; Google Maps'});
satellite.addTo(map);
const layers={server:L.layerGroup().addTo(map),odc:L.layerGroup().addTo(map),odp:L.layerGroup().addTo(map),ont:L.layerGroup().addTo(map),lines:L.layerGroup().addTo(map)};
let locationEdit=null;
let coordinatePicker=null;
const finishLocationEdit=()=>{
 if(!locationEdit)return;
 const {marker,node,original}=locationEdit;
 marker.setLatLng(original);
 marker.dragging.disable();
 const icon=marker.getElement()?.querySelector('.nm-marker');icon?.classList.remove('nm-marker-dragging');
 locationEdit=null;
 $('nmLocationEditBar').classList.add('nm-hidden');
};
$('nmLocationCancel').addEventListener('click',()=>{
 if(coordinatePicker){closeCoordinatePicker();toast('Kembali ke form. Koordinat belum diubah.');return;}
 finishLocationEdit();
 toast('Perubahan lokasi dibatalkan.');
});
$('nmLocationSave').addEventListener('click',async()=>{
 if(coordinatePicker){
  const point=coordinatePicker.getLatLng();
  $('nmNodeLat').value=point.lat.toFixed(7);$('nmNodeLng').value=point.lng.toFixed(7);
  closeCoordinatePicker();toast('Koordinat berhasil dimasukkan ke form. Lanjutkan pengisian lalu simpan.');return;
 }
 if(!locationEdit)return;
 const {marker,node}=locationEdit,point=marker.getLatLng(),button=$('nmLocationSave');
 button.disabled=true;button.textContent='Menyimpan...';
 try{
  await request('/nodes/'+node.id,'PUT',{...node,latitude:point.lat,longitude:point.lng});
  marker.dragging.disable();locationEdit=null;
  $('nmLocationEditBar').classList.add('nm-hidden');
  await load();toast('Lokasi dan jalur Fiber Line berhasil diperbarui.');
 }catch(e){
  marker.setLatLng([Number(node.latitude),Number(node.longitude)]);
  marker.dragging.disable();locationEdit=null;
  $('nmLocationEditBar').classList.add('nm-hidden');
  toast(e.message,true);
 }finally{button.disabled=false;button.textContent='Simpan Lokasi';}
});
const request=async(path,method='GET',body=null)=>{
 const options={method,credentials:'same-origin',headers:{'Accept':'application/json','X-CSRF-TOKEN':csrfToken}};
 if(body!==null){options.headers['Content-Type']='application/json';options.body=JSON.stringify(body);}
 if(method!=='GET'&&method!=='HEAD') options.headers['X-CSRF-TOKEN']=csrfToken;
 const response=await fetch(path.startsWith('http')?path:apiBase+path,options);
 const raw=await response.text();let result;try{result=JSON.parse(raw);}catch(e){throw new Error('Server tidak mengirim JSON (HTTP '+response.status+').');}
 if(!response.ok||!result.success)throw new Error(result.message||('HTTP '+response.status));return result;
};
const number=(v,d=5)=>Number(v||0).toFixed(d);
const getOntRxPower=node=>{
 const device=dev(node);
 // Nilai dari device overlay bisa berupa string kosong; jangan biarkan nilai
 // kosong menghentikan fallback ke GenieACS overlay atau data node tersimpan.
 const candidates=[device?.rx_power,node.genieacs_rx_power,node.rx_power];
 for(const raw of candidates){
  if(raw===null||raw===undefined||String(raw).trim()==='')continue;
  const match=String(raw).replace(',','.').match(/-?\d+(?:\.\d+)?/);
  if(!match)continue;
  let value=Number(match[0]);
  if(value>0&&value<=50)value=-value;
  if(Number.isFinite(value))return value;
 }
 return null;
};
const getRxPowerRanges=()=>{
 const excellent=Number(data.rx_power_ranges?.excellent??-25);
 const fair=Number(data.rx_power_ranges?.fair??-26);
 return {excellent:Number.isFinite(excellent)?excellent:-25,fair:Number.isFinite(fair)?fair:-26};
};
const getOntRxStatus=node=>{
 const rx=getOntRxPower(node),ranges=getRxPowerRanges();
 if(rx===null||!Number.isFinite(rx))return {label:'Tidak tersedia',color:'#64748b'};
 if(rx>=ranges.excellent)return {label:'Excellent',color:'#16a34a'};
 if(rx>=ranges.fair)return {label:'Fair',color:'#eab308'};
 return {label:'Poor',color:'#dc2626'};
};
const getOntMarkerStatus=node=>{
 const device=dev(node);
 const syncStatus=String(node.genieacs_sync_status||'').trim().toLowerCase();
 const deviceStatus=String(node.genieacs_status||device?.status||'').trim().toLowerCase();
 // Status koneksi harus menang atas RX Power. RX yang masih tersimpan tidak
 // boleh membuat perangkat offline/tidak ditemukan tampak hijau.
 if(syncStatus==='unavailable')return {label:'ACS tidak tersedia',color:'#64748b'};
 if(syncStatus==='unlinked')return {label:'Belum terhubung',color:'#64748b'};
 if(syncStatus==='not_found'||(!device&&syncStatus!=='linked'))return {label:'Tidak ditemukan',color:'#dc2626'};
 if(deviceStatus==='offline')return {label:'Offline',color:'#dc2626'};
 if(deviceStatus!=='online')return {label:'Status tidak diketahui',color:'#64748b'};
 const rxStatus=getOntRxStatus(node);
 return {label:'Online · '+rxStatus.label,color:rxStatus.color};
};
const getOntRxColor=node=>getOntRxStatus(node).color;
const renderRxPowerLegend=()=>{
 const el=$('nmRxPowerLegend');if(!el)return;
 const ranges=getRxPowerRanges(),fmt=v=>Number.isInteger(v)?String(v):String(v);
 el.innerHTML='<label><span class="nm-legend-dot" style="background:#16a34a"></span> Excellent: ≥ '+fmt(ranges.excellent)+' dBm</label>'+
 '<label><span class="nm-legend-dot" style="background:#eab308"></span> Fair: ≥ '+fmt(ranges.fair)+' s.d. &lt; '+fmt(ranges.excellent)+' dBm</label>'+
 '<label><span class="nm-legend-dot" style="background:#dc2626"></span> Poor: &lt; '+fmt(ranges.fair)+' dBm</label>'+
 '<label><span class="nm-legend-dot" style="background:#64748b"></span> Data RX belum tersedia</label>';
};
const children=n=>data.nodes.filter(x=>Number(x.parent_id)===Number(n.id));
const parent=n=>data.nodes.find(x=>Number(x.id)===Number(n.parent_id));
const dev=n=>{
 const devices=data.genieacs_devices||[];
 const id=String(n.genieacs_device_id||'').trim();
 if(id){return devices.find(x=>String(x.device_id||'').trim()===id)||null;}
 const pppoe=String(n.pppoe_username||'').trim().toLowerCase();
 if(pppoe){const matches=devices.filter(x=>String(x.pppoe_username||'').trim().toLowerCase()===pppoe);if(matches.length===1)return matches[0];}
 const serial=String(n.serial_number||'').trim().toLowerCase();
 if(serial){const matches=devices.filter(x=>String(x.serial_number||'').trim().toLowerCase()===serial);if(matches.length===1)return matches[0];}
 return null;
};
const action=(label,color,fn)=>{
 const key=/fiber/i.test(label)?'fiber':/delete|hapus/i.test(label)?'delete':/location|lokasi/i.test(label)?'pin':'edit';
 const icons={fiber:'<path d="m13 2-3 8h6l-5 12 1-9H6l7-11Z"/>',edit:'<path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L8 18l-4 1 1-4Z"/>',delete:'<path d="M3 6h18"/><path d="M8 6V4h8v2"/><path d="m19 6-1 14H6L5 6"/><path d="M10 11v5M14 11v5"/>',pin:'<path d="M20 10c0 5-8 12-8 12S4 15 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.5"/>'};
 return '<button type="button" class="nm-pop-action nm-pop-icon-action" data-action="'+key+'" style="background:'+color+'" onclick="'+fn+'" title="'+label+'" aria-label="'+label+'"><svg viewBox="0 0 24 24" aria-hidden="true">'+icons[key]+'</svg></button>';
};
const deviceDetailUrl=id=>{if(!id)return '';const encoded=btoa(unescape(encodeURIComponent(String(id)))).replace(/\+/g,'-').replace(/\//g,'_').replace(/=+$/,'');return '<?= site_url('admin/devices') ?>'+'/device-'+encoded;};
const coord=n=>'<div class="nm-pop-coord-tools"><a class="nm-pop-coord" href="#" onclick="window.nmCopyText(\''+number(n.latitude,7)+', '+number(n.longitude,7)+'\');return false">⚐ '+number(n.latitude,6)+', '+number(n.longitude,6)+'</a><span class="nm-pop-inline-actions">'+action('Edit Location','#2563eb','window.nmEditLocation('+n.id+')')+'</span><button type="button" class="nm-pop-copy nm-pop-icon-action" onclick="window.nmCopyNode('+n.id+')" title="Copy Info" aria-label="Copy Info"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="8" y="8" width="13" height="13" rx="2"/><path d="M16 8V5a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h3"/></svg></button></div>';
const timeAgo=value=>{if(!value)return '-';const seconds=Math.max(0,Math.floor((Date.now()-new Date(value).getTime())/1000));if(!Number.isFinite(seconds))return '-';if(seconds<60)return 'Baru saja';if(seconds<3600)return Math.floor(seconds/60)+' Minutes Ago';if(seconds<86400)return Math.floor(seconds/3600)+' Hours Ago';return Math.floor(seconds/86400)+' Days Ago';};
const nodePopup=n=>{
 const kids=children(n),up=parent(n),device=dev(n),cap=Number(n.capacity)||Number((n.splitter_type||'').split(':')[1])||0,used=kids.length||Number(n.used_ports)||0;
 const list=(arr)=>arr.length?arr.map(x=>'<div class="nm-pop-list-item"><i style="background:'+colors[x.node_type]+'"></i>'+esc(x.name)+'</div>').join(''):'<small>Belum ada perangkat terhubung</small>';
 const slot=cap?'<section class="nm-pop-section"><b>Slot Usage <strong>'+used+' / '+cap+'</strong></b><div class="nm-pop-progress"><i style="width:'+Math.min(100,used/cap*100)+'%"></i></div><div>Available: <strong>'+Math.max(0,cap-used)+' ports</strong></div></section>':'';
 const from=up?'<section><b>Connected from:</b>'+list([up])+'</section>':'';
 const coords='<div class="nm-pop-coord-row">'+coord(n)+'</div>';
 const fiberAction=['server','odc','odp'].includes(n.node_type)?'<div class="nm-pop-actions">'+action('ϟ Buat Fiber Line','#4f46e5','window.nmCreateFiberLine('+n.id+')')+'</div>':'';

 let body='',title=n.node_type==='ont'?(n.pppoe_username||n.name):n.name;
 if(n.node_type==='ont'){
  const last=device?.last_inform?new Date(device.last_inform):null;
  body='<div class="nm-pop-kv nm-pop-pppoe-row"><span>PPPoE</span><b>'+esc(n.pppoe_username||device?.pppoe_username||'-')+'</b>'+(device?.device_id?'<a class="nm-pop-inline-device" title="Open Device Detail" aria-label="Open Device Detail" href="'+deviceDetailUrl(device.device_id)+'"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M14 3h7v7M10 14 21 3"/><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/></svg></a>':'')+'</div><div class="nm-pop-kv"><span>Product Class</span><b>'+esc(device?.product_class||'-')+'</b></div><div class="nm-pop-kv"><span>Status</span><b style="color:'+(getOntMarkerStatus(n).color)+'">● '+esc(getOntMarkerStatus(n).label)+'</b></div><div class="nm-pop-kv"><span>RX Power</span><b>'+esc(getOntRxPower(n)===null?'-':getOntRxPower(n))+' dBm</b></div><div class="nm-pop-kv"><span>Kualitas Sinyal</span><b style="color:'+getOntRxStatus(n).color+';font-weight:700">● '+esc(getOntRxStatus(n).label)+'</b></div><div class="nm-pop-kv"><span>Temperature</span><b>'+esc(device?.temperature||'-')+'</b></div><div class="nm-pop-kv"><span>Last Inform</span><b>'+timeAgo(device?.last_inform)+'</b></div><div class="nm-pop-kv"><span>Connected from</span><b>'+esc(up?.name||'-')+'</b></div>'+coords+'<div class="nm-pop-actions nm-pop-bottom-actions">'+action('Delete','#dc2626','window.nmDeleteNode('+n.id+')')+'</div>';;
 }else if(n.node_type==='odp'||n.node_type==='odc'){
  const label=n.node_type==='odp'?'ONTs':'ODPs';
  body=slot+from+'<section><b>Connected to '+label+':</b>'+list(kids)+'</section>'+coords+'<div class="nm-pop-actions nm-pop-bottom-actions">'+action('Edit '+n.node_type.toUpperCase(),'#2563eb','window.nmEditNode('+n.id+')')+action('Buat Fiber Line','#4f46e5','window.nmCreateFiberLine('+n.id+')')+action('Delete','#dc2626','window.nmDeleteNode('+n.id+')')+'</div>';
 }else{
  body='<section><b>Connected to ODCs:</b>'+list(kids)+'</section>'+coords+'<div class="nm-pop-actions nm-pop-bottom-actions">'+action('Buat Fiber Line','#4f46e5','window.nmCreateFiberLine('+n.id+')')+action('Delete','#dc2626','window.nmDeleteNode('+n.id+')')+'</div>';
 }
 return '<div class="nm-pop-card nm-pop-'+n.node_type+'"><div class="nm-pop-head"><span>'+labels[n.node_type]+'</span></div><h3>'+esc(title)+'</h3>'+body+'</div>';
};
window.nmCopyText=t=>navigator.clipboard?.writeText(t).then(()=>toast('Koordinat disalin.'));
window.nmCopyNode=id=>{const n=data.nodes.find(x=>Number(x.id)===Number(id));if(!n)return;const p=parent(n);navigator.clipboard?.writeText([labels[n.node_type]+': '+n.name,'Koordinat: '+number(n.latitude,7)+', '+number(n.longitude,7),n.pppoe_username?'PPPoE: '+n.pppoe_username:'',p?'Connected from: '+p.name:''].filter(Boolean).join('\\n')).then(()=>toast('Informasi berhasil disalin.'));};
const updateStats=()=>{
 ['server','odc','odp','ont'].forEach(type=>$(type==='server'?'nmCountServer':type==='odc'?'nmCountOdc':type==='odp'?'nmCountOdp':'nmCountOnt').textContent=data.nodes.filter(n=>n.node_type===type).length);
};
const filteredNodes=()=>{
 const q=$('nmSearch').value.trim().toLowerCase(),type=$('nmTypeFilter').value;
 return data.nodes.filter(n=>(!type||n.node_type===type)&&(!q||[n.name,n.code,n.address,n.notes].some(v=>String(v||'').toLowerCase().includes(q))));
};
const parseFiberCoordinates=value=>{
 let parsed=value;
 for(let attempt=0;attempt<2&&typeof parsed==='string';attempt++){
  try{parsed=JSON.parse(parsed);}catch(e){return [];}
 }
 // Accept API/import wrappers, GeoJSON, and coordinate pairs in either order.
 let isGeoJson=false;
 if(parsed&&typeof parsed==='object'&&!Array.isArray(parsed)){
  if(parsed.type==='Feature'&&parsed.geometry)parsed=parsed.geometry;
  if(parsed.type==='LineString'&&Array.isArray(parsed.coordinates)){isGeoJson=true;parsed=parsed.coordinates;}
  else if(parsed.geometry&&Array.isArray(parsed.geometry.coordinates)){isGeoJson=true;parsed=parsed.geometry.coordinates;}
  else if(Array.isArray(parsed.coordinates))parsed=parsed.coordinates;
  else if(Array.isArray(parsed.points))parsed=parsed.points;
  else if(Array.isArray(parsed.path))parsed=parsed.path;
 }
 if(!Array.isArray(parsed))return [];
 const pairs=parsed.filter(point=>Array.isArray(point)&&point.length>=2);
 // In Indonesia, longitude is commonly > 90 while latitude remains within ±90.
 // Detect [longitude, latitude] even when imported data lacks a GeoJSON wrapper.
 const longitudeFirst=isGeoJson||(!isGeoJson&&pairs.length>0&&pairs.filter(point=>Math.abs(Number(point[0]))>90&&Math.abs(Number(point[1]))<=90).length>pairs.length/2);
 return parsed.map(point=>{
  let lat,lng;
  if(Array.isArray(point)&&point.length>=2){
   if(longitudeFirst){lng=point[0];lat=point[1];}
   else{lat=point[0];lng=point[1];}
  }else if(point&&typeof point==='object'){
   lat=point.lat??point.latitude??point.la??point.y;
   lng=point.lng??point.longitude??point.lon??point.lo??point.x;
  }
  lat=Number(lat);lng=Number(lng);
  return Number.isFinite(lat)&&Number.isFinite(lng)&&lat>=-90&&lat<=90&&lng>=-180&&lng<=180?[lat,lng]:null;
 }).filter(Boolean);
};
const renderMap=()=>{
 Object.values(layers).forEach(layer=>layer.clearLayers());markers=[];lineLayers=[];
 const visible=filteredNodes();
 visible.forEach(node=>{
  const layer=layers[node.node_type];if(!layer)return;
  const markerStatus=node.node_type==='ont'?getOntMarkerStatus(node):null;
  const markerColor=node.node_type==='ont'?markerStatus.color:colors[node.node_type];
  const markerRx=node.node_type==='ont'?getOntRxPower(node):null;
  const markerTitle=node.node_type==='ont'?(markerStatus.label+(markerRx===null?' · RX Power tidak tersedia':' · RX Power '+markerRx+' dBm')):labels[node.node_type];
  const icon=L.divIcon({className:'',html:'<div class="nm-marker" title="'+esc(markerTitle)+'" aria-label="'+esc(markerTitle)+'" style="background:'+markerColor+'">'+({server:'<svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="4" width="18" height="6" rx="1.5"/><rect x="3" y="14" width="18" height="6" rx="1.5"/><path d="M7 7h.01M7 17h.01M11 7h6M11 17h6"/></svg>',odc:'▤',odp:'▦',ont:'<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 9a10 10 0 0 1 14 0M8 12a6 6 0 0 1 8 0M11 15a2 2 0 0 1 2 0"/><path d="M12 18h.01"/></svg>'}[node.node_type])+'</div>',iconSize:[30,30],iconAnchor:[15,15]});
  const marker=L.marker([Number(node.latitude),Number(node.longitude)],{icon}).bindPopup(nodePopup(node),{maxWidth:360,minWidth:280,autoPan:true,autoPanPadding:[36,36],keepInView:true,autoPanPaddingTopLeft:[24,24],autoPanPaddingBottomRight:[24,24]});
  marker._nmNodeId=Number(node.id);
  marker.on('click',()=>{if(drawMode){selectLineNode(node);marker.closePopup();}});
  marker.on('dragend',()=>{
   if(!locationEdit||Number(locationEdit.node.id)!==Number(node.id))return;
   const point=marker.getLatLng();
   $('nmLocationEditText').textContent=node.name+' · '+point.lat.toFixed(7)+', '+point.lng.toFixed(7)+' — klik Simpan Lokasi untuk menerapkan.';
   toast('Posisi diperbarui sementara. Klik Simpan Lokasi jika sudah benar.');
  });
  marker.addTo(layer);markers.push(marker);
 });
 let renderedSavedLines=0;
 const nodeById=new Map(data.nodes.map(node=>[Number(node.id),node]));
 const renderedConnections=new Set();
 data.lines.forEach(line=>{
  let latlngs=parseFiberCoordinates(line.coordinates);
  const targetFromLine=nodeById.get(Number(line.target_node_id));
  const inferredSourceId=Number(line.source_node_id||targetFromLine?.parent_id||0);
  const inferredTargetId=Number(line.target_node_id||0);
  // Data jalur lama mungkin belum memiliki source_node_id, tetapi relasi parent
  // pada node tujuan masih dapat digunakan untuk memulihkan garis penghubung.
  if(latlngs.length<2){
   const source=nodeById.get(inferredSourceId);
   const target=targetFromLine||nodeById.get(inferredTargetId);
   if(source&&target){
    latlngs=[[Number(source.latitude),Number(source.longitude)],[Number(target.latitude),Number(target.longitude)]];
   }
  }
  if(latlngs.length<2){
   console.warn('[Network Map] Fiber Line tanpa geometri dan endpoint valid:',line.id,line.name);
   return;
  }
  renderedSavedLines++;
  const lineColor=line.color||({feeder:'#f97316',distribution:'#7c3aed',drop:'#16a34a'}[line.path_type]||'#7c3aed');
  const shadow=L.polyline(latlngs,{className:'nm-fiber-casing',color:'#0f172a',weight:14,opacity:.55,lineCap:'round',lineJoin:'round',interactive:false,renderer:fiberRenderer});
  const casing=L.polyline(latlngs,{className:'nm-fiber-casing',color:'#ffffff',weight:10,opacity:1,lineCap:'round',lineJoin:'round',interactive:false,renderer:fiberRenderer});
  const poly=L.polyline(latlngs,{className:'nm-fiber-line',color:lineColor,weight:6,opacity:1,lineCap:'round',lineJoin:'round',renderer:fiberRenderer});
  const flow=L.polyline(latlngs,{className:'nm-fiber-flow',color:'#ffffff',weight:3,opacity:.95,dashArray:'2 18',dashOffset:'0',lineCap:'round',lineJoin:'round',interactive:false,renderer:fiberRenderer});
  const pathTypeLabels={feeder:'Feeder',distribution:'Distribution',drop:'Drop',fiber:'Fiber'};
  const pathTypeLabel=pathTypeLabels[String(line.path_type||'').toLowerCase()]||String(line.path_type||'Fiber').replace(/_/g,' ');
  const rawDistance=Number(line.distance_m);
  const distanceLabel=Number.isFinite(rawDistance)&&rawDistance>0?rawDistance.toLocaleString('id-ID',{maximumFractionDigits:1})+' m':'Tidak tersedia';
  const lineInfo='<div class="nm-line-pop-card">'
   +'<div class="nm-line-pop-head"><h3 class="nm-line-pop-title">'+esc(line.name||'Fiber Line')+'</h3><span class="nm-line-pop-badge">'+esc(pathTypeLabel)+'</span></div>'
   +'<div class="nm-line-pop-details"><span class="nm-line-pop-label">Jenis jalur</span><span class="nm-line-pop-value">'+esc(pathTypeLabel)+'</span>'
   +'<span class="nm-line-pop-label">Panjang jalur</span><strong class="nm-line-pop-value nm-line-pop-distance">'+esc(distanceLabel)+'</strong></div>'
   +'<div class="nm-line-pop-actions"><button type="button" class="nm-line-pop-edit" onclick="window.nmEditFiberLine('+Number(line.id)+')">✎ Edit Jalur</button><button type="button" class="nm-line-pop-delete" onclick="window.nmDeleteFiberLine('+Number(line.id)+')">Hapus</button></div></div>';
  poly.bindPopup(lineInfo,{className:'nm-line-popup-container',maxWidth:340,minWidth:220,autoPan:true,autoPanPadding:[24,24],keepInView:true});
  poly.bindTooltip(esc(line.name||'Fiber Line'),{sticky:true,direction:'top',className:'nm-fiber-tooltip'});
  shadow.addTo(layers.lines);casing.addTo(layers.lines);poly.addTo(layers.lines);flow.addTo(layers.lines);poly.bringToFront();flow.bringToFront();lineLayers.push(shadow,casing,poly,flow);
  const pairKey=inferredSourceId+':'+inferredTargetId;
  if(inferredSourceId>0&&inferredTargetId>0)renderedConnections.add(pairKey);
 });
 // Selalu lengkapi jalur yang belum mempunyai record/geometri dengan relasi
 // parent-child. Jangan hanya menjalankan fallback ketika tabel kosong, karena
 // satu garis tersimpan tidak boleh menyembunyikan koneksi node lainnya.
 data.nodes.forEach(target=>{
  const parentId=Number(target.parent_id||0),targetId=Number(target.id||0);
  if(!parentId||!targetId)return;
  const source=nodeById.get(parentId);
  if(!source)return;
  const key=parentId+':'+targetId;
  if(renderedConnections.has(key))return;
  const points=[[Number(source.latitude),Number(source.longitude)],[Number(target.latitude),Number(target.longitude)]];
  if(points.some(point=>!Number.isFinite(point[0])||!Number.isFinite(point[1])||Math.abs(point[0])>90||Math.abs(point[1])>180))return;
  const color=target.node_type==='ont'?'#16a34a':target.node_type==='odp'?'#06b6d4':'#7c3aed';
  const line=L.polyline(points,{className:'nm-fiber-topology-line',color,weight:4,opacity:.95,dashArray:'9 7',lineCap:'round',lineJoin:'round',renderer:fiberRenderer});
  line.bindTooltip('Koneksi topologi: '+esc(source.name)+' → '+esc(target.name)+' (garis langsung)',{sticky:true,direction:'top',className:'nm-fiber-tooltip'});
  line.addTo(layers.lines);lineLayers.push(line);
 });
 const lineFilter=root.querySelector('[data-layer-filter="lines"]');
 if(lineFilter?.checked)layers.lines.addTo(map);

};
const filteredListNodes=()=>{
 const q=$('nmListSearch').value.trim().toLowerCase(),type=$('nmListTypeFilter').value,status=$('nmListStatusFilter').value;
 return data.nodes.filter(n=>{
  const parent=data.nodes.find(p=>Number(p.id)===Number(n.parent_id));
  const searchable=[n.name,n.code,n.address,n.notes,n.pppoe_username,n.serial_number,n.genieacs_device_id,parent?.name].map(v=>String(v||'').toLowerCase());
  return (!type||n.node_type===type)&&(!status||String(n.status||'active').toLowerCase()===status)&&(!q||searchable.some(v=>v.includes(q)));
 });
};
const renderList=()=>{
 const rows=$('nmRows');rows.replaceChildren();
 const nodes=filteredListNodes();
 $('nmListCount').textContent='Menampilkan '+nodes.length+' dari '+data.nodes.length+' infrastruktur';
 if(!nodes.length){rows.innerHTML='<tr><td colspan="8" style="text-align:center;color:var(--muted);padding:24px">Tidak ada data yang cocok dengan pencarian atau filter.</td></tr>';return;}
 nodes.forEach(n=>{
  const parent=data.nodes.find(p=>Number(p.id)===Number(n.parent_id));
  const tr=document.createElement('tr');
  const splitterCapacity=Number(String(n.splitter_type||'').match(/:(\d+)/)?.[1]||0);
  const capacity=Number(n.capacity)>0?Number(n.capacity):splitterCapacity;
  const used=Number(n.used_ports)||children(n).length||0;
  const capacityText=['odc','odp'].includes(n.node_type)&&capacity>0?(used+' / '+capacity):'-';
  const values=[labels[n.node_type],n.name||'-',n.code||'-',number(n.latitude,6)+', '+number(n.longitude,6),parent?.name||'-',capacityText,n.status||'active'];
  values.forEach((v,i)=>{const td=document.createElement('td');td.textContent=v;if(i===0){td.innerHTML='<span class="nm-pill">'+esc(v)+'</span>';}if(i===6){td.innerHTML='<span class="nm-pill '+(v==='active'?'':v==='maintenance'?'maintenance':'inactive')+'">'+esc(v)+'</span>';}tr.append(td);});
  const actions=document.createElement('td');actions.innerHTML='<div class="nm-row-actions ui-action-group"><button type="button" class="ui-action-icon" data-ui-action="edit" data-edit="'+n.id+'" title="Edit" aria-label="Edit"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L8 18l-4 1 1-4Z"/></svg></button><button type="button" class="ui-action-icon" data-ui-action="delete" data-delete="'+n.id+'" title="Hapus" aria-label="Hapus"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 6h18"/><path d="M8 6V4h8v2"/><path d="m19 6-1 14H6L5 6"/><path d="M10 11v5M14 11v5"/></svg></button><button type="button" class="ui-action-icon" data-ui-action="zoom" data-zoom="'+n.id+'" title="Zoom ke lokasi" aria-label="Zoom ke lokasi"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.8" cy="10.8" r="6.8"/><path d="m16 16 5 5M10.8 7.8v6M7.8 10.8h6"/></svg></button></div>';tr.append(actions);rows.append(tr);
 });
 rows.querySelectorAll('[data-edit]').forEach(b=>b.addEventListener('click',()=>openNodeForm(data.nodes.find(n=>Number(n.id)===Number(b.dataset.edit)))));
 rows.querySelectorAll('[data-delete]').forEach(b=>b.addEventListener('click',()=>deleteNode(Number(b.dataset.delete))));
 rows.querySelectorAll('[data-zoom]').forEach(b=>b.addEventListener('click',()=>{const n=data.nodes.find(x=>Number(x.id)===Number(b.dataset.zoom));map.setView([n.latitude,n.longitude],19);$('nmViewMap').click();}));
};
const renderAll=()=>{renderMap();renderList();updateStats();};
const setView=view=>{
 $('nmMapView').classList.toggle('nm-hidden',view!=='map');
 $('nmListView').classList.toggle('nm-hidden',view!=='list');
 $('nmSettingsView').classList.toggle('nm-hidden',view!=='settings');
 root.querySelectorAll('[data-view]').forEach(b=>b.classList.toggle('active',b.dataset.view===view));
 if(view==='map')setTimeout(()=>map.invalidateSize(),100);
 if(view==='list')renderList();
};
root.querySelectorAll('[data-view]').forEach(b=>b.addEventListener('click',()=>setView(b.dataset.view)));
$('nmViewMap')?.addEventListener('click',()=>setView('map'));
const openModal=el=>{el.classList.add('open');el.setAttribute('aria-hidden','false');};
const closeModal=el=>{el.classList.remove('open');el.setAttribute('aria-hidden','true');};
// Modal dipindahkan ke document.body, gunakan listener global agar backdrop dan Esc selalu terdeteksi.
document.addEventListener('click',event=>{
 const target=event.target;
 if(target instanceof Element && target.classList.contains('nm-modal') && target.classList.contains('open'))closeModal(target);
},true);
window.addEventListener('keydown',event=>{
 if(event.key!=='Escape')return;
 const activeModal=document.querySelector('.nm-modal.open');
 if(activeModal)closeModal(activeModal);
},true);
const openCoordinatePicker=()=>{
 const lat=Number($('nmNodeLat').value),lng=Number($('nmNodeLng').value);
 const initial=Number.isFinite(lat)&&Number.isFinite(lng)&&$('nmNodeLat').value!==''&&$('nmNodeLng').value!==''?L.latLng(lat,lng):map.getCenter();
 closeModal($('nmNodeModal'));
 if(coordinatePicker){map.removeLayer(coordinatePicker);coordinatePicker=null;}
 const pickerIcon=L.divIcon({className:'',html:'<div style="width:34px;height:34px;border:3px solid #fff;border-radius:50% 50% 50% 0;transform:rotate(-45deg);background:#f97316;box-shadow:0 2px 10px #0008;position:relative"><span style="position:absolute;inset:7px;border-radius:50%;background:#fff"></span></div>',iconSize:[34,34],iconAnchor:[17,34]});
 coordinatePicker=L.marker(initial,{icon:pickerIcon,draggable:true,zIndexOffset:2000}).addTo(map);
 map.setView(initial,Math.max(map.getZoom(),18));
 $('nmLocationEditText').textContent='Geser marker oranye ke lokasi yang tepat, lalu gunakan lokasi ini.';
 $('nmLocationCancel').textContent='Kembali ke Form';
 $('nmLocationSave').textContent='Gunakan Lokasi Ini';
 $('nmLocationEditBar').classList.remove('nm-hidden');
 setTimeout(()=>map.invalidateSize(),100);
};
const closeCoordinatePicker=()=>{
 if(coordinatePicker){map.removeLayer(coordinatePicker);coordinatePicker=null;}
 $('nmLocationEditBar').classList.add('nm-hidden');
 $('nmLocationCancel').textContent='Batal';
 $('nmLocationSave').textContent='Simpan Lokasi';
 openModal($('nmNodeModal'));
};
$('nmPickCoordinates').addEventListener('click',openCoordinatePicker);

const populateOntOptions=(currentNode=null)=>{
 const deviceSelect=$('nmGenieacsDevice');
 deviceSelect.replaceChildren();
 const placeholder=document.createElement('option');placeholder.value='';placeholder.textContent='-- Pilih Akun PPPoE --';deviceSelect.append(placeholder);
 const linkedIds=new Set(data.nodes.filter(n=>n.node_type==='ont'&&Number(n.id)!==Number(currentNode?.id||0)).map(n=>String(n.genieacs_device_id||'')).filter(Boolean));
 const available=data.genieacs_devices.filter(d=>d.device_id&&d.pppoe_username&&!linkedIds.has(String(d.device_id)));
 available.forEach(d=>{
  const option=document.createElement('option');option.value=d.device_id;
  option.textContent=d.pppoe_username;
  deviceSelect.append(option);
 });
 const currentId=String(currentNode?.genieacs_device_id||'');
 if(currentId&&!available.some(d=>String(d.device_id)===currentId)){
  const currentDevice=data.genieacs_devices.find(d=>String(d.device_id)===currentId);
  const missing=document.createElement('option');missing.value=currentId;missing.textContent=currentDevice?.pppoe_username||'Akun PPPoE perangkat ini tidak ditemukan';deviceSelect.append(missing);
 }
 deviceSelect.value=currentId;
 $('nmGenieacsDeviceHelp').textContent=available.length+' akun PPPoE tersedia untuk dihubungkan.';
};
const openNodeForm=(node=null,type='server')=>{
 $('nmNodeForm').reset();$('nmNodeId').value=node?.id||'';
 const nodeType=node?.node_type||type;
 $('nmNodeType').value=nodeType;
 const title={server:'Server',odc:'ODC',odp:'ODP',ont:'ONT'};
 $('nmNodeTitle').textContent=(node?'Edit ':'Add New ')+title[nodeType];
 $('nmNameLabel').innerHTML=title[nodeType]+' Name <b>*</b>';
 const ontNameDisplay=nodeType==='ont';
 $('nmNodeName').type=ontNameDisplay?'hidden':'text';
 $('nmNodeName').required=!ontNameDisplay;
 $('nmNodeName').placeholder=nodeType==='server'?'e.g., OLT-JAKARTA-01':nodeType.toUpperCase()+' Name';
 $('nmNodeName').value=node?.name||'';
 $('nmNodeNameDisplay').classList.toggle('nm-hidden',!ontNameDisplay);
 $('nmNodeNameDisplay').textContent=node?.name||'Pilih akun PPPoE untuk menampilkan nama ONT';
 $('nmNameLabel').removeAttribute('for');
 if(!ontNameDisplay)$('nmNameLabel').setAttribute('for','nmNodeName');
 $('nmSplitterField').classList.toggle('nm-hidden',!['odc','odp'].includes(nodeType));
 $('nmOntIdentifierField').classList.toggle('nm-hidden',nodeType!=='ont');
 $('nmGenieacsDevice').disabled=nodeType!=='ont';
 $('nmGenieacsDevice').required=nodeType==='ont';
 $('nmSplitter').value=node?.splitter_type||'1:8';
 populateOntOptions(node);
 $('nmDeviceId').value=node?.genieacs_device_id||'';
 $('nmNodeLat').value=node?.latitude??map.getCenter().lat.toFixed(7);
 $('nmNodeLng').value=node?.longitude??map.getCenter().lng.toFixed(7);
 $('nmNotes').value=node?.notes||'';
 $('nmSaveNode').textContent=node?'Save Changes':(nodeType==='ont'?'Save ONT':'＋ Add Node');
 openModal($('nmNodeModal'));
};
window.nmEditNode=id=>{const n=data.nodes.find(x=>Number(x.id)===Number(id));if(n)openNodeForm(n);};
window.nmDeleteNode=id=>deleteNode(Number(id));
window.nmEditLocation=id=>{
 if(locationEdit)finishLocationEdit();
 const marker=markers.find(x=>x._nmNodeId===Number(id)),node=data.nodes.find(x=>Number(x.id)===Number(id));
 if(!marker||!node)return;
 map.closePopup();
 const original=L.latLng(Number(node.latitude),Number(node.longitude));
 locationEdit={marker,node,original};
 marker.dragging.enable();
 marker.openPopup();
 const icon=marker.getElement()?.querySelector('.nm-marker');icon?.classList.add('nm-marker-dragging');
 $('nmLocationEditText').textContent='Geser marker '+node.name+' ke posisi yang benar, lalu klik Simpan Lokasi.';
 $('nmLocationEditBar').classList.remove('nm-hidden');
 toast('Mode edit lokasi aktif. Marker belum disimpan; geser lalu tekan Simpan Lokasi.');
};
root.querySelectorAll('[data-add-type]').forEach(b=>b.addEventListener('click',()=>openNodeForm(null,b.dataset.addType)));

$('nmGenieacsDevice').addEventListener('change',e=>{
 const selected=data.genieacs_devices.find(d=>String(d.device_id)===String(e.target.value));
 $('nmDeviceId').value=selected?.device_id||e.target.value||'';
 $('nmNodeName').value=selected?.pppoe_username||'';
 $('nmNodeNameDisplay').textContent=selected?.pppoe_username||'Pilih akun PPPoE untuk menampilkan nama ONT';
});
map.on('click',event=>{
 if(coordinatePicker){coordinatePicker.setLatLng(event.latlng);return;}
 if(drawMode){
  // Mode gambar baru cukup dua klik marker: sumber lalu tujuan.
  // Waypoint hanya dapat ditambah saat mengedit Fiber Line yang sudah ada.
  if(drawStep==='waypoints'&&lineSource&&lineTarget){
   drawnPoints.push({lat:event.latlng.lat,lng:event.latlng.lng});
   const pointNo=drawnPoints.length;
   const pointIcon=L.divIcon({className:'',html:'<span class="nm-waypoint-marker">'+pointNo+'</span>',iconSize:[20,20],iconAnchor:[10,10]});
   const waypoint=L.marker(event.latlng,{icon:pointIcon,keyboard:false,interactive:true,draggable:true}).addTo(map);
   const pointIndex=drawnPoints.length-1;
   waypoint.on('dragend',()=>{const p=waypoint.getLatLng();drawnPoints[pointIndex]={lat:p.lat,lng:p.lng};updateDrawPanel();});
   waypointMarkers.push(waypoint);
   updateDrawPanel();
  }
  return;
 }

});
$('nmCancel').addEventListener('click',()=>closeModal($('nmNodeModal')));
$('nmCloseNode').addEventListener('click',()=>closeModal($('nmNodeModal')));
$('nmNodeForm').addEventListener('submit',async e=>{
 e.preventDefault();const b=$('nmSaveNode');b.disabled=true;
 const id=Number($('nmNodeId').value)||0,type=$('nmNodeType').value;
 const selectedDevice=data.genieacs_devices.find(d=>d.device_id===$('nmDeviceId').value);
 const pppoe=type==='ont'?(selectedDevice?.pppoe_username||''):'';
 if(type==='ont'&&!pppoe){toast('Pilih akun PPPoE terlebih dahulu.',true);b.disabled=false;return;}
 const deviceId=String(selectedDevice?.device_id||$('nmDeviceId').value||'').trim();
 const nodeName=$('nmNodeName').value.trim()||(type==='ont'?pppoe:'');
 if(!nodeName){toast('Nama lokasi wajib diisi.',true);b.disabled=false;return;}
 const payload={node_type:type,name:nodeName,latitude:Number($('nmNodeLat').value),longitude:Number($('nmNodeLng').value),genieacs_device_id:type==='ont'?(deviceId||null):null,splitter_type:['odc','odp'].includes(type)?$('nmSplitter').value:null,pppoe_username:pppoe,serial_number:null,rx_power:type==='ont'?(selectedDevice?.rx_power||null):null,notes:$('nmNotes').value.trim()};
 try{await request(id?('/nodes/'+id):'/nodes',id?'PUT':'POST',payload);closeModal($('nmNodeModal'));await load();toast('Lokasi berhasil disimpan.');}catch(err){toast(err.message,true);}finally{b.disabled=false;}
});
const deleteNode=async id=>{
 if(!window.confirm('Hapus lokasi ini dari peta?'))return;
 try{await request('/nodes/'+id,'DELETE');await load();toast('Lokasi berhasil dihapus.');}catch(e){toast(e.message,true);}
};
const haversine=(a,b)=>{
 const rad=v=>v*Math.PI/180,R=6371000,dLat=rad(b.lat-a.lat),dLng=rad(b.lng-a.lng);
 const x=Math.sin(dLat/2)**2+Math.cos(rad(a.lat))*Math.cos(rad(b.lat))*Math.sin(dLng/2)**2;
 return 2*R*Math.asin(Math.sqrt(x));
};
const updateDrawPanel=()=>{
 const pts=lineSource?[{lat:Number(lineSource.latitude),lng:Number(lineSource.longitude)},...drawnPoints,...(lineTarget?[{lat:Number(lineTarget.latitude),lng:Number(lineTarget.longitude)}]:[])]:[];
 let distance=0;for(let i=1;i<pts.length;i++)distance+=haversine(pts[i-1],pts[i]);
 const type=editingLineId?$('nmDrawType').value:$('nmLineType').value;
 $('nmDrawStep').textContent=editingLineId?'Edit jalur: geser waypoint, klik peta untuk menambah titik, atau Undo untuk menghapus titik terakhir.':drawStep==='waypoints'&&lineSource&&lineTarget?'Sumber dan tujuan sudah dipilih. Klik peta untuk menambahkan waypoint, atau langsung simpan.':drawStep==='source'?'Pilih sumber dari popup marker':'Tujuan terkunci — jalur siap disimpan';
 $('nmDrawWaypointCount').textContent=drawnPoints.length;
 $('nmDrawDistance').textContent=distance.toLocaleString('id-ID',{minimumFractionDigits:1,maximumFractionDigits:1})+' m';
 $('nmDrawUndo').disabled=drawnPoints.length===0;
 $('nmDrawFinish').disabled=!(lineSource&&lineTarget);
 if(draftLine&&pts.length>1)draftLine.setLatLngs(pts.map(p=>[p.lat,p.lng]));
};
const finishDrawMode=async()=>{
 if(!lineSource||!lineTarget){toast('Pilih node sumber dan node tujuan.',true);return;}
 const coords=[{lat:Number(lineSource.latitude),lng:Number(lineSource.longitude)},...drawnPoints,{lat:Number(lineTarget.latitude),lng:Number(lineTarget.longitude)}];
 let distance=0;for(let i=1;i<coords.length;i++)distance+=haversine(coords[i-1],coords[i]);
 try{
  const lineName=editingLineId?$('nmDrawName').value.trim():$('nmLineName').value.trim();
  const lineType=editingLineId?$('nmDrawType').value:$('nmLineType').value;
  if(!lineName){toast('Nama Fiber Line wajib diisi.',true);return;}
  await request('/lines','POST',{id:editingLineId||undefined,name:lineName,path_type:lineType,source_node_id:lineSource.id,target_node_id:lineTarget.id,coordinates:coords,distance_m:distance});
  const wasEditing=!!editingLineId;closeLine();await load();toast(wasEditing?'Fiber Line berhasil diperbarui.':'Fiber Line berhasil disimpan.');
 }catch(e){toast(e.message,true);}
};
const closeLine=()=>{
 drawMode=false;drawnPoints=[];lineSource=null;lineTarget=null;drawStep='source';editingLineId=null;
 if(draftLine){map.removeLayer(draftLine);draftLine=null;}
 waypointMarkers.forEach(marker=>map.removeLayer(marker));waypointMarkers=[];
 $('nmDrawPanel').classList.add('nm-hidden');$('nmDrawEditFields').classList.add('nm-hidden');$('nmDrawFinish').textContent='Simpan';$('nmDrawCancel').textContent='Batal';
};
const selectLineNode=node=>{
 if(!drawMode)return;
 if(editingLineId){toast('Titik awal dan akhir dikunci saat edit. Geser atau tambahkan titik belok pada peta.');return;}
 let pathType=$('nmLineType').value;
 if(drawStep==='source'){
  const sourceTypes={server:'feeder',odc:'distribution',odp:'drop'};
  pathType=sourceTypes[node.node_type]||'';
  if(!pathType){toast('Fiber Line harus dimulai dari marker Server, ODC, atau ODP.',true);return;}
  $('nmLineType').value=pathType;
  lineSource=node;drawStep='waypoints';draftLine=L.polyline([[Number(node.latitude),Number(node.longitude)]],{color:'#f97316',weight:4,dashArray:'7 6',lineCap:'round',lineJoin:'round'}).addTo(map);
  const typeNames={feeder:'Feeder',distribution:'Distribution',drop:'Drop Core'};
  $('nmDrawStep').textContent=typeNames[pathType]+' · Klik marker tujuan '+(pathType==='feeder'?'ODC':pathType==='distribution'?'ODP':'ONT');
  toast('Sumber '+node.name+' dipilih. Tipe otomatis: '+typeNames[pathType]+'. Sekarang klik marker tujuan.');
 }else if(drawStep==='waypoints'){
  if(Number(node.id)===Number(lineSource.id)){toast('Node tujuan harus berbeda dari sumber.',true);return;}
  const validTarget=pathType==='drop'?node.node_type==='ont':pathType==='feeder'?node.node_type==='odc':pathType==='distribution'?node.node_type==='odp':['odc','odp','ont'].includes(node.node_type);
  if(!validTarget){toast(pathType==='drop'?'Jalur Drop harus berakhir pada ONT.':pathType==='feeder'?'Jalur Feeder harus berakhir pada ODC.':pathType==='distribution'?'Jalur Distribution harus berakhir pada ODP.':'Pilih node tujuan yang sesuai.',true);return;}
  lineTarget=node;drawStep='finish';
  toast('Titik tujuan '+node.name+' terkunci. Periksa jalur lalu simpan.');
 }
 updateDrawPanel();
};
window.nmEditFiberLine=id=>{
 const line=data.lines.find(item=>Number(item.id)===Number(id));if(!line)return;
 let coords=[];try{coords=JSON.parse(line.coordinates||'[]');}catch(e){}
 const source=data.nodes.find(node=>Number(node.id)===Number(line.source_node_id));
 const target=data.nodes.find(node=>Number(node.id)===Number(line.target_node_id));
 if(!source||!target||!Array.isArray(coords)||coords.length<2){toast('Jalur ini belum memiliki node sumber/tujuan yang valid, sehingga tidak dapat diedit.',true);return;}
 if(drawMode)closeLine();
 $('nmLineForm').reset();$('nmLineName').value=line.name||'';$('nmLineType').value=line.path_type||'fiber';$('nmDrawName').value=line.name||'';$('nmDrawType').value=line.path_type||'fiber';$('nmDrawEditFields').classList.remove('nm-hidden');
 editingLineId=Number(line.id);lineSource=source;lineTarget=target;
 drawnPoints=coords.slice(1,-1).map(point=>({lat:Number(point.lat??point.latitude??point.la),lng:Number(point.lng??point.longitude??point.lon??point.lo)})).filter(point=>Number.isFinite(point.lat)&&Number.isFinite(point.lng));
 drawMode=true;drawStep='waypoints';
 if(draftLine)map.removeLayer(draftLine);
 draftLine=L.polyline(coords.map(point=>[Number(point.lat??point.latitude??point.la),Number(point.lng??point.longitude??point.lon??point.lo)]),{color:'#f97316',weight:4,dashArray:'7 6',lineCap:'round',lineJoin:'round'}).addTo(map);
 waypointMarkers.forEach(marker=>map.removeLayer(marker));waypointMarkers=[];
 drawnPoints.forEach((point,index)=>{
  const pointIcon=L.divIcon({className:'',html:'<span class="nm-waypoint-marker">'+(index+1)+'</span>',iconSize:[20,20],iconAnchor:[10,10]});
  const marker=L.marker([point.lat,point.lng],{icon:pointIcon,keyboard:false,interactive:true,draggable:true}).addTo(map);
  marker.on('dragend',()=>{const p=marker.getLatLng();drawnPoints[index]={lat:p.lat,lng:p.lng};updateDrawPanel();});
  waypointMarkers.push(marker);
 });
 map.closePopup();map.fitBounds(draftLine.getBounds().pad(0.15));
 $('nmDrawPanel').classList.remove('nm-hidden');$('nmDrawEditFields').classList.remove('nm-hidden');
 $('nmDrawStep').textContent='Geser titik belok, klik peta untuk menambah titik, atau Undo untuk menghapus titik terakhir.';
 $('nmDrawCancel').textContent='Batal';$('nmDrawFinish').textContent='Simpan Perubahan';
 updateDrawPanel();toast('Mode edit aktif. Titik awal dan akhir tetap; waypoint dapat digeser atau ditambah.');
};
window.nmDeleteFiberLine=async id=>{
 const line=data.lines.find(item=>Number(item.id)===Number(id));if(!line)return;
 if(!window.confirm('Hapus Fiber Line "'+(line.name||'Fiber Line')+'"? Tindakan ini tidak dapat dibatalkan.'))return;
 try{await request('/lines/'+id,'DELETE');map.closePopup();await load();toast('Fiber Line berhasil dihapus.');}
 catch(error){toast(error.message,true);}
};
window.nmCreateFiberLine=sourceId=>{
 const source=data.nodes.find(n=>Number(n.id)===Number(sourceId));
 if(!source||!['server','odc','odp'].includes(source.node_type))return;
 const typeBySource={server:'feeder',odc:'distribution',odp:'drop'};
 const targetTypeBySource={server:'odc',odc:'odp',odp:'ont'};
 const typeNames={feeder:'Feeder',distribution:'Distribution','drop':'Drop Core'};
 const targetType=targetTypeBySource[source.node_type];
 // Satu node tujuan hanya boleh dipakai satu kali pada jalur Fiber Line.
 // Contoh: ODC yang sudah menjadi tujuan Feeder tidak muncul lagi di pilihan Server;
 // ODP yang sudah menjadi tujuan Distribution tidak muncul lagi di pilihan ODC.
 const alreadyConnectedTargetIds=new Set((data.lines||[])
  .map(line=>Number(line.target_node_id))
  .filter(id=>Number.isFinite(id)&&id>0));
 const targets=data.nodes.filter(n=>
  n.node_type===targetType&&
  Number(n.id)!==Number(source.id)&&
  !alreadyConnectedTargetIds.has(Number(n.id))
 );
 if(!targets.length){toast('Semua '+labels[targetType]+' sudah memiliki Fiber Line atau belum tersedia.',true);return;}
 closeLine();
 $('nmLineForm').reset();
 $('nmLineType').value=typeBySource[source.node_type];
 $('nmLineName').value=typeNames[typeBySource[source.node_type]]+' '+source.name;
 const select=$('nmLineTarget');select.replaceChildren();
 const placeholder=document.createElement('option');placeholder.value='';placeholder.textContent='-- Pilih '+labels[targetType]+' --';select.append(placeholder);
 targets.forEach(target=>{const option=document.createElement('option');option.value=target.id;option.textContent=target.name;select.append(option);});
 $('nmLineInstruction').innerHTML='ⓘ Sumber: <b>'+esc(source.name)+'</b> · Tipe: <b>'+typeNames[typeBySource[source.node_type]]+'</b>. Pilih tujuan, lalu atur waypoint bila diperlukan.';
 $('nmLineModal').dataset.sourceId=String(source.id);
 map.closePopup();
 $('nmStartLine').textContent='Atur Waypoint di Map';
 openModal($('nmLineModal'));
};
$('nmStartLine').textContent='Atur Waypoint di Map';
$('nmStartLine').addEventListener('click',()=>{
 const source=data.nodes.find(n=>Number(n.id)===Number($('nmLineModal').dataset.sourceId||0));
 const target=data.nodes.find(n=>Number(n.id)===Number($('nmLineTarget').value));
 const name=$('nmLineName').value.trim(),type=$('nmLineType').value;
 if(!source||!target){toast('Pilih node tujuan terlebih dahulu.',true);return;}
 if(!name){toast('Nama Fiber Line wajib diisi.',true);return;}
 lineSource=source;lineTarget=target;drawnPoints=[];drawStep='waypoints';editingLineId=null;drawMode=true;
 $('nmDrawName').value=name;$('nmDrawType').value=type;
 const displayNames={feeder:'Feeder',distribution:'Distribution',drop:'Drop Core',fiber:'Fiber'};
 $('nmDrawTypeDisplay').textContent=displayNames[type]||type;
 if(draftLine){map.removeLayer(draftLine);draftLine=null;}
 waypointMarkers.forEach(marker=>map.removeLayer(marker));waypointMarkers=[];
 draftLine=L.polyline([[Number(source.latitude),Number(source.longitude)],[Number(target.latitude),Number(target.longitude)]],{color:'#f97316',weight:4,dashArray:'7 6',lineCap:'round',lineJoin:'round'}).addTo(map);
 $('nmDrawEditFields').classList.remove('nm-hidden');
 $('nmDrawFinish').textContent='Simpan Fiber Line';
 $('nmDrawFinish').disabled=false;
 $('nmDrawStep').textContent='Klik peta untuk menambahkan waypoint. Sumber dan tujuan sudah ditentukan.';
 $('nmDrawPanel').classList.remove('nm-hidden');
 closeModal($('nmLineModal'));
 updateDrawPanel();
 map.fitBounds(draftLine.getBounds(),{padding:[50,50]});
 toast('Klik titik-titik pada peta untuk waypoint. Jika selesai, tekan Simpan Fiber Line.');
});
$('nmCancelLine').addEventListener('click',()=>{closeLine();closeModal($('nmLineModal'));});
$('nmCloseLine').addEventListener('click',()=>{closeLine();closeModal($('nmLineModal'));});
// Pembuatan jalur dimulai dari aksi pada popup marker; toolbar lama tidak lagi dipakai.
$('nmDrawCancel').addEventListener('click',closeLine);
$('nmDrawUndo').addEventListener('click',()=>{
 if(!drawnPoints.length)return;
 drawnPoints.pop();
 const marker=waypointMarkers.pop();if(marker)map.removeLayer(marker);
 updateDrawPanel();
});
$('nmDrawFinish').addEventListener('click',finishDrawMode);
root.querySelectorAll('[data-layer-filter]').forEach(cb=>cb.addEventListener('change',()=>{const name=cb.dataset.layerFilter;const layer=layers[name];if(cb.checked)map.addLayer(layer);else map.removeLayer(layer);}));
$('nmFilterToggle').addEventListener('click',()=>{
 const panel=$('nmFilterPanel'),collapsed=panel.classList.toggle('collapsed');
 $('nmFilterChevron').textContent=collapsed?'▸':'▾';
 $('nmFilterToggle').setAttribute('aria-expanded',collapsed?'false':'true');
});
$('nmSearchToggle').addEventListener('click',()=>$('nmSearchRow').classList.toggle('nm-hidden'));
$('nmSearch').addEventListener('input',renderAll);$('nmTypeFilter').addEventListener('change',renderAll);
$('nmResetFilters').addEventListener('click',()=>{$('nmSearch').value='';$('nmTypeFilter').value='';renderAll();});
$('nmSatellite').addEventListener('click',()=>{map.removeLayer(street);satellite.addTo(map);});
$('nmStreet').addEventListener('click',()=>{map.removeLayer(satellite);street.addTo(map);});
$('nmLocate').addEventListener('click',()=>map.setView([Number(data.settings.center_latitude),Number(data.settings.center_longitude)],Number(data.settings.default_zoom)));
$('nmSaveSettings').addEventListener('click',async()=>{
 const payload={center_latitude:Number($('nmCenterLat').value),center_longitude:Number($('nmCenterLng').value),max_zoom_in:Number($('nmMaxIn').value),max_zoom_out:Number($('nmMaxOut').value),default_zoom:Number($('nmDefaultZoom').value)};
 try{await request('/settings','PUT',payload);data.settings={...data.settings,...payload};map.setMaxZoom(payload.max_zoom_in);map.setMinZoom(payload.max_zoom_out);toast('Pengaturan peta berhasil disimpan.');}catch(e){toast(e.message,true);}
});
const download=(name,content,type)=>{const blob=new Blob([content],{type}),url=URL.createObjectURL(blob),a=document.createElement('a');a.href=url;a.download=name;a.click();URL.revokeObjectURL(url);};
const exportMap=()=>download('network-map-'+new Date().toISOString().slice(0,10)+'.json',JSON.stringify({version:1,nodes:data.nodes,lines:data.lines,settings:data.settings},null,2),'application/json');
$('nmListSearch').addEventListener('input',renderList);
$('nmListTypeFilter').addEventListener('change',renderList);
$('nmListStatusFilter').addEventListener('change',renderList);
$('nmListReset').addEventListener('click',()=>{$('nmListSearch').value='';$('nmListTypeFilter').value='';$('nmListStatusFilter').value='';renderList();});
$('nmExport').addEventListener('click',exportMap);$('nmExportSettings').addEventListener('click',exportMap);
$('nmExportKml').addEventListener('click',()=>{
 const placemarks=data.nodes.map(n=>'<Placemark><name>'+esc(n.name)+'</name><Point><coordinates>'+n.longitude+','+n.latitude+',0</coordinates></Point></Placemark>');
 const paths=data.lines.map(l=>{let pts=[];try{pts=JSON.parse(l.coordinates);}catch(e){}return '<Placemark><name>'+esc(l.name)+'</name><LineString><tessellate>1</tessellate><coordinates>'+pts.map(p=>p.lng+','+p.lat+',0').join(' ')+'</coordinates></LineString></Placemark>';});
 download('network-map.kml','<kml xmlns="http://www.opengis.net/kml/2.2"><Document>'+placemarks.join('')+paths.join('')+'</Document></kml>','application/vnd.google-earth.kml+xml');
});
$('nmImport').addEventListener('click',()=>$('nmImportFile').click());
$('nmImportFile').addEventListener('change',async e=>{
 const f=e.target.files?.[0];if(!f)return;
  try{
   const parsed=JSON.parse(await f.text());
   if(!parsed||!Array.isArray(parsed.nodes)||(!Array.isArray(parsed.edges)&&!Array.isArray(parsed.lines)))throw new Error('Format JSON tidak sesuai. File harus memiliki nodes dan edges/lines.');
   const edges=parsed.edges||parsed.lines||[];
   const counts=parsed.nodes.reduce((a,n)=>{const t=n.node_type||n.type||n.data?.type||'other';a[t]=(a[t]||0)+1;return a;},{});
   const summary=Object.entries(counts).map(([k,v])=>k.toUpperCase()+': '+v).join(' · ');
   if(!window.confirm('Pratinjau Import Map\n'+parsed.nodes.length+' lokasi ('+summary+')\n'+edges.length+' jalur fiber\n\nData dengan ID sumber yang sama akan diperbarui, bukan digandakan. Data lain yang sudah ada tetap dipertahankan. Lanjutkan?'))return;
   const result=await request('/import','POST',parsed);await load();toast(result.message||'Import selesai.');
  }catch(err){toast(err.message,true);}finally{e.target.value='';}
});
$('nmResetView').addEventListener('click',()=>{$('nmCenterLat').value=data.settings.center_latitude;$('nmCenterLng').value=data.settings.center_longitude;$('nmMaxIn').value=data.settings.max_zoom_in;$('nmMaxOut').value=data.settings.max_zoom_out;$('nmDefaultZoom').value=data.settings.default_zoom;toast('Form pengaturan dikembalikan ke nilai tersimpan.');});
async function load(){
 const r=await request('');data.nodes=Array.isArray(r.nodes)?r.nodes:[];data.lines=Array.isArray(r.lines)?r.lines:[];data.genieacs_devices=Array.isArray(r.genieacs_devices)?r.genieacs_devices:[];data.rx_power_ranges={...data.rx_power_ranges,...(r.rx_power_ranges||{})};data.settings={...data.settings,...(r.settings||{})};renderRxPowerLegend();
 $('nmCenterLat').value=data.settings.center_latitude;$('nmCenterLng').value=data.settings.center_longitude;$('nmMaxIn').value=data.settings.max_zoom_in;$('nmMaxOut').value=data.settings.max_zoom_out;$('nmDefaultZoom').value=data.settings.default_zoom;
 map.setView([Number(data.settings.center_latitude),Number(data.settings.center_longitude)],Number(data.settings.default_zoom));map.setMaxZoom(Number(data.settings.max_zoom_in));map.setMinZoom(Number(data.settings.max_zoom_out));
 renderAll();
}
$('nmSyncGenieacs')?.addEventListener('click',async()=>{
 const button=$('nmSyncGenieacs');button.disabled=true;button.textContent='↻ Menyinkronkan...';
 try{const result=await request('/sync-genieacs','POST',{});await load();toast(result.message||'Sinkronisasi GenieACS selesai.');}
 catch(error){toast(error.message,true);}
 finally{button.disabled=false;button.textContent='↻ Sync GenieACS';}
});
load().catch(e=>toast(e.message,true));
})();
</script>

<?= $this->include('admin/partials/layout_end') ?>
