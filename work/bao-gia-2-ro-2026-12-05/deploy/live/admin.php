<?php
header("Cache-Control: no-store, private");
header("X-Robots-Tag: noindex, nofollow");
$adminViews = ['inventory'=>'Bảng hàng', 'bookings'=>'Lịch sử giữ chỗ', 'formulas'=>'Quản lý công thức giá', 'promotions'=>'Quản lý ưu đãi', 'zalo'=>'Quản lý Zalo Bot', 'users'=>'Người dùng'];
$requestedView = $_GET['view'] ?? '';
$adminView = is_string($requestedView) && isset($adminViews[$requestedView]) ? $requestedView : 'inventory';
?>
<!doctype html>
<html lang="vi">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title><?= $adminViews[$adminView] ?> - Palm River</title>
<meta name="description" content="Rổ hàng Palm River, trạng thái căn cập nhật ngày 12/11/2026.">
<link rel="icon" href="https://palm-city.com.vn/palm-river/wp-content/uploads/2026/08/cropped-logo-short-1-32x32.png" sizes="32x32">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700&display=swap" rel="stylesheet">
<style>
:root{
  --bg:#ebebdf; --panel:#f6f6ef; --line:#d4d6ca; --text:#3d4c3c; --muted:#68725f;
  --head:#3d4c3c; --head-line:rgba(255,255,255,.22);
  --sold:#D7372B; --booked:#EDBE3A; --avail:#FFFFFF; --cell-ink:#3d4c3c;
}
*{box-sizing:border-box}
html,body{margin:0;height:100%}
body{background:var(--bg);color:var(--text);font-family:"Be Vietnam Pro",system-ui,sans-serif;display:flex;flex-direction:column;height:100vh}
header{display:flex;flex-wrap:wrap;align-items:center;gap:.8rem 1.6rem;padding:.9rem 1.4rem;border-bottom:1px solid var(--line)}
h1{display:flex;align-items:center;gap:1rem;margin:0;font-family:"Cormorant Garamond",Georgia,serif;font-weight:600;font-size:1.7rem;letter-spacing:.04em}
h1 img{height:1.6rem;width:auto;display:block}
h1 span{padding-left:1rem;border-left:1px solid var(--line)}
.stats{display:flex;gap:.6rem;flex-wrap:wrap}
.stat{display:flex;align-items:center;gap:.5rem;background:var(--panel);border:1px solid var(--line);border-radius:8px;padding:.35rem .75rem;font-size:.9rem}
.stat b{font-size:1.15rem}
.stat b{display:inline-block}
.dot{width:.9rem;height:.9rem;border-radius:3px;display:inline-block}
.dot.s{background:var(--sold)}.dot.b{background:var(--booked)}.dot.a{background:var(--avail)}
.right{margin-left:auto;display:flex;align-items:center;gap:.8rem;font-size:.8rem;color:var(--muted)}
.live{display:inline-flex;align-items:center;gap:.4rem}
.live i{width:.55rem;height:.55rem;border-radius:50%;background:#3DDC84;box-shadow:0 0 0 0 rgba(61,220,132,.7);animation:pulse 2s infinite}
.live.paused i{background:#c3b383;animation:none;box-shadow:none}
.live.off i{background:var(--sold);animation:none}
@keyframes pulse{70%{box-shadow:0 0 0 .5rem rgba(61,220,132,0)}100%{box-shadow:0 0 0 0 rgba(61,220,132,0)}}
.tabs{display:flex;gap:.4rem}
.tabs button.on{background:var(--text);color:var(--bg);border-color:var(--text);font-weight:600}
button{font:inherit;font-size:.8rem;color:var(--text);background:var(--panel);border:1px solid var(--line);border-radius:6px;padding:.35rem .7rem;cursor:pointer}
main{flex:1;display:flex;gap:1.6rem;padding:1.2rem 1.6rem 1.6rem;overflow:auto;align-items:stretch;min-height:0}
.tower{flex:1 1 0;min-width:340px;display:flex;flex-direction:column;background:var(--panel);border:1px solid var(--line);border-radius:12px;padding:1rem 1.1rem 1.1rem}
.tower h2{margin:0 0 .9rem;font-size:1.2rem;font-weight:600;display:flex;justify-content:space-between;gap:.5rem}
.tower h2 small{font-weight:400;color:var(--muted);font-size:.78rem}
.gwrap{flex:1;min-height:0;display:flex;flex-direction:column}
.grid{flex:1;min-height:0;display:grid;column-gap:clamp(4px,.45vw,8px);row-gap:clamp(3px,.55vh,6px)}
.fl,.hd{font-size:clamp(.78rem,.85vw,1rem);font-weight:500;color:var(--muted);display:flex;align-items:center;justify-content:center;font-variant-numeric:tabular-nums}
.c{background:var(--avail);color:var(--cell-ink);border-radius:5px;font-size:clamp(.8rem,.95vw,1.1rem);font-weight:600;display:flex;align-items:center;justify-content:center;min-height:0;font-variant-numeric:tabular-nums;transition:background .4s}
.c.s{background:var(--sold);color:#fff}
.c.b{background:var(--booked)}
.c.x{background:transparent}
.c.flash{position:relative;z-index:2}
.c.flash::after{content:"";position:absolute;inset:0;border-radius:inherit;background:rgba(255,255,255,.42);pointer-events:none;opacity:0;animation:statusPulse .9s ease-in-out 3;animation-delay:var(--flash-delay,0ms)}
.c.a.flash::after{background:rgba(128,151,107,.22)}
@keyframes statusPulse{0%,100%{opacity:0}50%{opacity:1}}
header{background:var(--head);color:#fff;border-bottom:0}
header .stat,header button{background:rgba(255,255,255,.07);border-color:var(--head-line);color:#fff}
header .tabs button.on{background:var(--bg);color:var(--head);border-color:var(--bg)}
header .right{color:rgba(255,255,255,.75)}
h1 span{border-left-color:var(--head-line)!important}
.dot.a{box-shadow:inset 0 0 0 1px rgba(0,0,0,.15)}
.c.a,.c:not(.s):not(.b):not(.x){box-shadow:inset 0 0 0 1px var(--line)}
.tower{box-shadow:0 1px 2px rgba(61,76,60,.06)}
.tower h2{color:var(--text)}
.msg{margin:auto;color:var(--muted);text-align:center;padding:2rem}
.demo{background:var(--booked);color:var(--cell-ink);text-align:center;font-size:.8rem;font-weight:600;padding:.3rem}
.tip{position:fixed;left:50%;bottom:1.2rem;transform:translate(-50%,1rem);background:var(--head);color:#fff;font-size:.9rem;font-weight:500;padding:.6rem 1rem;border-radius:999px;box-shadow:0 6px 20px rgba(0,0,0,.2);opacity:0;pointer-events:none;transition:opacity .2s,transform .2s;white-space:normal;max-width:calc(100vw - 2rem);width:max-content;line-height:1.5;z-index:9}
.tip.on{opacity:1;transform:translate(-50%,0)}
.tip i{display:inline-block;width:.7rem;height:.7rem;border-radius:2px;margin-right:.45rem;vertical-align:-.05rem}
@media (max-width:700px){
  body{height:auto;min-height:100vh}
  header{display:grid;grid-template-columns:1fr;gap:.7rem;padding:.8rem 1rem .9rem}
  h1{font-size:1.35rem;gap:.7rem}
  h1 img{height:1.15rem}
  h1 span{padding-left:.7rem}
  .stats{display:grid;grid-template-columns:repeat(3,1fr);gap:.45rem}
  .stat{flex-direction:column;align-items:flex-start;gap:.15rem;padding:.45rem .6rem;font-size:.72rem;line-height:1.2}
  .stat b{font-size:1.25rem}
  .stat .dot{position:absolute;opacity:0}
  .stat{position:relative;border-left-width:4px}
  .stat:has(.dot.b){border-left-color:var(--booked)}
  .stat:has(.dot.a){border-left-color:#fff}
  .tabs{display:grid;grid-auto-flow:column;grid-auto-columns:1fr}
  .tabs button{padding:.5rem .4rem;font-size:.85rem}
  .right{margin-left:0;justify-content:space-between;font-size:.72rem}
  #fs{display:none}
  main{flex-direction:column;gap:1rem;padding:.9rem .75rem 1.5rem}
  .tower{width:100%;min-width:0;padding:.8rem .7rem;flex:none}
  .tower h2{flex-direction:column;gap:.15rem;font-size:1.1rem;margin-bottom:.7rem}
  .tower h2 small{font-size:.72rem}
  .gwrap{display:block;overflow-x:auto;margin:0 -.2rem;padding:0 .2rem}
  .grid{column-gap:4px;row-gap:4px}
  .c{min-height:2rem;font-size:.82rem;border-radius:4px}
  .fl,.hd{font-size:.72rem}
}
.adm{background:var(--booked);color:var(--head);font-weight:600;font-size:.72rem;padding:.15rem .55rem;border-radius:999px}
body.admin .c[data-id]{cursor:pointer}
body.admin .c.a[data-id]:hover{outline:1px solid rgba(61,76,60,.3);outline-offset:1px}
.c:disabled{cursor:default!important;opacity:1}
body.lock{overflow:hidden}
.ov{position:fixed;inset:0;background:rgba(30,38,30,.4);opacity:0;pointer-events:none;transition:opacity .25s;z-index:20}
.ov.on{opacity:1;pointer-events:auto}
.dp{position:fixed;top:0;right:0;bottom:0;width:min(460px,100%);background:var(--bg);z-index:21;display:flex;flex-direction:column;transform:translateX(105%);transition:transform .3s cubic-bezier(.2,.8,.2,1);box-shadow:-12px 0 32px rgba(0,0,0,.18)}
.dp.on{transform:none}
.dph{background:var(--head);color:#fff;display:grid;grid-template-columns:2.4rem 1fr auto;align-items:center;gap:.8rem;padding:.9rem 1rem;padding-top:calc(.9rem + env(safe-area-inset-top,0px))}
.dph button{width:2.4rem;height:2.4rem;border-radius:50%;background:#fff;color:var(--head);border:0;font-size:1.25rem;display:flex;align-items:center;justify-content:center;padding:0}
.dph b{font-size:1.35rem;font-weight:700;letter-spacing:.02em;font-variant-numeric:tabular-nums}
.chip{font-size:.78rem;font-weight:600;padding:.3rem .7rem;border-radius:999px;white-space:nowrap}
.chip.s{background:var(--sold);color:#fff}.chip.b{background:var(--booked);color:var(--head)}.chip.a{background:#fff;color:var(--head)}
.dpb{flex:1;overflow-y:auto;padding:1rem;display:flex;flex-direction:column;gap:.85rem;padding-bottom:calc(1.5rem + env(safe-area-inset-bottom,0px))}
.card{background:#fff;border:1px solid var(--line);border-radius:12px;padding:.95rem 1rem}
.card h3{margin:0 0 .7rem;padding-bottom:.6rem;border-bottom:1px solid var(--line);font-size:1rem;font-weight:600;display:flex;justify-content:space-between;align-items:baseline;gap:.5rem}
.card h3 small{font-weight:400;color:var(--muted);font-size:.72rem}
.info{display:grid;grid-template-columns:1fr 1fr;gap:.65rem 1rem;font-size:.9rem}
.info div{min-width:0}.info .w{grid-column:1/-1}
.info span{display:block;color:var(--muted);font-size:.74rem;margin-bottom:.1rem}
.info b{font-weight:600;overflow-wrap:anywhere}
.pr{display:flex;justify-content:space-between;align-items:baseline;gap:1rem;padding:.5rem 0;font-size:.88rem;border-top:1px dashed var(--line)}
.card h3+.pr{border-top:0;padding-top:0}
.pr span{color:var(--muted)}
.pr b{font-variant-numeric:tabular-nums;text-align:right;font-weight:600}
.pr b small{display:block;font-weight:400;color:var(--muted);font-size:.72rem}
.pr.hi span{color:var(--text);font-weight:600}.pr.hi b{font-size:1.08rem}
.pay{display:flex;flex-direction:column;gap:.15rem;padding:.65rem .8rem;background:var(--panel);border-radius:8px;font-size:.88rem}
.pay+.pay{margin-top:.5rem}
.pay span{color:var(--muted);font-size:.8rem}
.plan{min-height:9rem;border-radius:8px;background:var(--panel);display:flex;align-items:center;justify-content:center;color:var(--muted);font-size:.82rem;text-align:center;overflow:hidden}
.plan img{width:100%;display:block}
.plan a{color:var(--head);font-weight:600}
.dnote{font-size:.85rem;color:var(--muted);text-align:center;margin:0;padding:.4rem}
.seg{display:grid;grid-template-columns:1fr 1fr;gap:3px;background:var(--panel);border-radius:8px;padding:3px;margin-bottom:.35rem}
.seg button{border:0;background:transparent;color:var(--muted);font-size:.82rem;font-weight:500;padding:.42rem .3rem;border-radius:6px}
.seg button.on{background:#fff;color:var(--text);font-weight:600;box-shadow:0 1px 3px rgba(61,76,60,.15)}
.pv .pr:first-child{border-top:0}
.info{grid-template-columns:repeat(3,1fr)}
@media (max-width:700px){
  .dp{width:100%}.dph{padding:.65rem .8rem;padding-top:calc(.65rem + env(safe-area-inset-top,0px))}.dph b{font-size:1.15rem}.dph button{width:2.2rem;height:2.2rem}
  .dpb{padding:.65rem;gap:.55rem}
  .card{padding:.7rem .8rem}.card h3{margin-bottom:.45rem;padding-bottom:.4rem;font-size:.92rem}
  .info{gap:.45rem .7rem;font-size:.84rem}.info span{font-size:.68rem}
  .pr{padding:.32rem 0;font-size:.82rem}.pr b small{font-size:.66rem}.pr.hi b{font-size:.98rem}
  .pay{padding:.5rem .65rem;font-size:.82rem}.pay span{font-size:.74rem}
  .dnote{font-size:.78rem;padding:.2rem}
  /* Trang chính: chỉ 1 tòa thì gom cả bảng vào 1 màn hình, không phải cuộn */
  header{grid-template-columns:1fr auto;gap:.5rem .6rem;padding:.6rem .75rem .65rem}
  header h1{font-size:1.15rem;gap:.55rem}header h1 img{height:.95rem}header h1 span{padding-left:.55rem}
  header .right{grid-column:2;grid-row:1;justify-content:flex-end;gap:.45rem;font-size:.68rem}
  .stats,.tabs{grid-column:1/-1}
  .stat{padding:.32rem .55rem}.stat b{font-size:1.1rem}
  body.one{height:100vh;height:100dvh;min-height:0}
  body.one main{flex:1;min-height:0;padding:.5rem .5rem calc(.5rem + env(safe-area-inset-bottom,0px))}
  body.one .tower{flex:1 1 auto;min-height:0;padding:.55rem .5rem .5rem}
  body.one .tower h2{flex-direction:row;flex-wrap:wrap;align-items:baseline;justify-content:space-between;font-size:1rem;margin-bottom:.35rem}
  body.one .gwrap{display:flex;overflow:auto;margin:0;padding:0}
  body.one .grid{column-gap:3px;row-gap:2px;min-height:15rem}
  body.one .c{min-height:0;border-radius:3px}
  body.one .fl,body.one .hd{font-size:.68rem}
}
.grid{justify-content:center}
.grid.wide{column-gap:clamp(6px,.75vw,16px)}
.fl.f5{color:var(--text);font-weight:700}
.c{border-radius:4px}
.c.a,.c:not(.s):not(.b):not(.x){box-shadow:inset 0 0 0 1px #cdd0c2}
.fl.on,.hd.on{color:var(--text);font-weight:700}
.hd.on{box-shadow:inset 0 -2px 0 var(--text)}
.fl.on{box-shadow:inset -2px 0 0 var(--text)}
.gh{font-size:clamp(.78rem,.85vw,1rem);font-weight:700;color:var(--text);text-align:center;padding-bottom:.25rem;border-bottom:2px solid var(--text);margin:0 2px .15rem}
.corr{background:#c9cbc0;border-radius:3px}
.band{background:#dcded3;color:var(--muted);border-radius:4px;display:flex;align-items:center;justify-content:center;font-size:clamp(.7rem,.8vw,.95rem);font-weight:600;letter-spacing:.12em;z-index:1}
.c span{font-size:clamp(.62rem,.72vw,.92rem);font-weight:500;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;padding:0 .3rem;letter-spacing:.01em}
.c.a span,.c.b span{color:var(--text)}
.c .ls{display:none}
@media (max-width:700px){.c .lf{display:none}.c .ls{display:block;font-size:.5rem;font-weight:600;padding:0 1px;letter-spacing:0}.gh{font-size:.68rem;padding-bottom:.1rem}.band{font-size:.6rem;letter-spacing:.06em}}
.hd[data-ci]{background:#e3e6da;border-radius:4px;color:var(--text);font-weight:600}
.tower h2{justify-content:center;position:relative;padding-left:calc(2rem + clamp(4px,.45vw,8px))}
.tower h2 small{position:absolute;right:0;bottom:.15rem}
@media (max-width:700px){.tower h2 small,body.one .tower h2 small{position:static}body.one .tower h2{justify-content:space-between}}
/* UX refinement: scoped counts, explicit simulation controls and accessible unit selection. */
button,input{touch-action:manipulation}
button:focus-visible,input:focus-visible{outline:3px solid #698459;outline-offset:3px}
.demo{background:#e1d9bd;color:var(--head);font-weight:500;font-size:.75rem;padding:.4rem .8rem}
.stats{gap:.65rem}.stat{gap:.6rem}.stat b{min-width:3ch;text-align:right;font-variant-numeric:tabular-nums}
.board-tools{display:flex;align-items:center;gap:1rem;padding:.7rem 1.6rem 0}
.board-tools p{font-size:.8rem;color:var(--muted);margin:0;flex:1;line-height:1.5}
.board-tools p b{color:var(--text);font-weight:600}
.find-unit{display:flex;gap:.4rem;align-items:center}
.find-unit input{font:inherit;font-size:.8rem;width:12rem;min-width:0;height:38px;padding:.5rem .7rem;border:1px solid var(--line);border-radius:6px;background:var(--panel);color:var(--text)}
.find-unit button,#pauseDemo{min-height:38px;white-space:nowrap}
#pauseDemo[aria-pressed="true"]{background:var(--head);color:#fff;border-color:var(--head)}
.sr-only{position:absolute;width:1px;height:1px;padding:0;margin:-1px;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap;border:0}
.c{border:0;padding:0;appearance:none;text-align:center;cursor:pointer;line-height:1.2}
.c:focus-visible{outline:2px solid #6e7850;outline-offset:1px;z-index:7}
.dp .pr{display:grid;grid-template-columns:minmax(0,1fr) auto;align-items:start;gap:.7rem}
.dp .pr b{white-space:nowrap}.dp .pr span{line-height:1.45}
.dph button{min-width:44px;min-height:44px}
.seg button{min-height:40px}
@media(max-width:700px){
  .board-tools{display:grid;grid-template-columns:minmax(0,1fr) auto;gap:.4rem .5rem;padding:.6rem .75rem .1rem}
  .board-tools p{grid-column:1/-1;font-size:.7rem}
  .find-unit{min-width:0;gap:.35rem}.find-unit input{flex:1;width:0;min-height:42px;font-size:16px;padding:.45rem .55rem}
  .find-unit button,#pauseDemo{min-height:42px;padding:.4rem .55rem;font-size:.73rem}
  body.one .gwrap{overflow:auto;overscroll-behavior:contain;scrollbar-width:thin}
  body.one .grid{flex:0 0 auto;min-height:0;--unit-row:44px;row-gap:4px}
  body.one .c{min-height:44px;font-size:.78rem}
  .c .ls{font-size:.6rem!important}
  .gh{position:sticky;top:0;height:26px;z-index:5;background:var(--panel);margin:0;padding:.3rem 0}
  .hd{position:sticky;top:26px;height:26px;z-index:5;background:#e3e6da}
  body.one .tower h2{font-size:1rem}.tower h2 small{font-size:.65rem}
  .seg button{min-height:44px}
}
@media(prefers-reduced-motion:reduce){
  *,*::before,*::after{scroll-behavior:auto!important;animation:none!important;transition:none!important}
}
.c.l{background:#a5a8a1;color:#fff;box-shadow:none}
.c.l span{color:#fff}
.dot.l{background:#a5a8a1}

.shop-hint{display:none}
.shoplots{overflow:hidden}
.shoplots>.gwrap{display:block;overflow:auto}
.shop-group{margin:1.5rem 0 2rem}
.shop-group h3{font-size:1rem;margin:0 0 .8rem;color:var(--head)}
.shop-scroll{overflow-x:auto;padding:2px 0 6px}
.shop-grid{display:grid;grid-template-columns:repeat(var(--shop-cols),minmax(88px,1fr));grid-template-rows:repeat(var(--shop-rows),52px);gap:5px;min-width:calc(var(--shop-cols)*93px)}
.shop-grid .c{font-size:.82rem;padding:5px;min-height:0;white-space:nowrap}
.shop-gap{background:#d9dbd2;border-radius:4px}
@media(max-width:699px){.shop-hint{display:block;font-size:.75rem;color:var(--muted);margin:.2rem 0 .6rem}.shop-grid{grid-template-columns:repeat(var(--shop-cols),minmax(84px,1fr));min-width:calc(var(--shop-cols)*89px)}.shop-group{margin:1rem 0 1.7rem}.shop-grid .c{font-size:.75rem}.shoplots h2{align-items:center}}

/* Place tower/floor labels beside their shoplot rows, matching the source layout. */
.shop-group{display:grid;grid-template-columns:112px minmax(0,1fr);gap:14px;align-items:stretch}
.shop-group h3.shop-side-label{display:flex;flex-direction:column;align-items:center;justify-content:center;text-align:center;margin:2px 0 6px;padding:12px 8px;background:#d9dbd2;border-radius:4px;font-size:.9rem;line-height:1.6}
.shop-scroll{min-width:0}
@media(max-width:699px){.shop-group{grid-template-columns:72px minmax(0,1fr);gap:8px}.shop-group h3.shop-side-label{font-size:.75rem;padding:8px 4px}}
</style>
<link rel="stylesheet" href="booking.css?v=20261113-r1">
<style>
#bk-login .bk-save-password { display:flex; align-items:center; gap:.55rem; font-weight:400; cursor:pointer; }
#bk-login .bk-save-password input { flex:none; width:1rem; height:1rem; margin:0; accent-color:var(--text); }
.promo-program-row { display:flex; align-items:flex-start; gap:8px; margin-bottom:12px; }
.promo-program-row > .promo-program { flex:1; min-width:0; margin:0; }
.promo-program-row > .promo-toggle { flex:0 0 4rem; width:4rem; min-width:0; min-height:38px; padding-inline:0; margin-top:5px; }
.promo-program-row > .promo-toggle[aria-checked="true"] { background:#e0e6d8; border-color:#86977e; }
.formula-vars { display:block; color:#4f604f; overflow-wrap:anywhere; }
.formula-glossary { margin-block:14px; }
.formula-glossary dl,.formula-result { display:grid; grid-template-columns:minmax(0,1fr) max-content; gap:8px 16px; }
.formula-glossary dt,.formula-result dt { overflow-wrap:anywhere; }
.formula-glossary dd,.formula-result dd { margin:0; }
.formula-result { border-block:1px solid #c8cec0; padding-block:10px; }
.formula-result[hidden] { display:none; }
.formula-result dd { text-align:right; font-variant-numeric:tabular-nums; font-weight:600; }
#quote-formula-form #formula-preview { margin-top:14px; }
@media(max-width:900px){
  #promo-programs .promo-program-row > .promo-toggle { position:absolute; top:4px; right:6px; margin:0; }
}
@media(max-width:480px){.formula-glossary dl { grid-template-columns:1fr; }.formula-glossary dd { margin-bottom:6px; }}
#bk-header-search[hidden] { display:none; }
#bk-header-search { min-width:0; }
#bk-header-search .find-unit input { width:clamp(7rem,13vw,12rem); height:34px; }
#bk-header-search .find-unit button { min-height:34px; }
body.bk-workspace > header .tabs button { font-weight:600; }
body.bk-workspace > header #tabs button[data-t] { flex:0 0 5.5rem; width:5.5rem; }
body.bk-workspace > header .stat b { inline-size:3ch; min-inline-size:3ch; font-variant-numeric:tabular-nums; }
@media(max-width:700px){
  #bk-header-search .find-unit input { min-height:42px; }
  #bk-header-search .find-unit button { min-height:42px; }
}
</style>
<script src="booking-admin-money-r1.js"></script>
<script src="booking-quote-promotions-r9.js"></script>
<script src="booking-quote-formulas-r1.js"></script>
<link rel="stylesheet" href="zalo-ops-r16.css">
<script src="zalo-ops-r20.js"></script>
<script src="booking-admin-r23.js"></script>



<link rel="stylesheet" href="inventory-ui-r8.css">
<link rel="stylesheet" href="palm-admin-ux-r4.css">
<style>
.bk-area-control{display:block;position:relative;margin-top:6px}
#bk-edit-unit .bk-area-control input{width:100%;margin:0;padding-right:52px}
.bk-area-unit{position:absolute;right:14px;top:50%;transform:translateY(-50%);color:var(--muted,#677462);font-size:13px;line-height:1;pointer-events:none}
</style>
<style>
#promo-form{max-width:1100px}
#promo-form .promo-group+.promo-group{border-top:1px solid var(--ui-line,#cbd0c2);margin-top:20px;padding-top:16px}
#promo-form .promo-group h2{margin:0;font-size:15px}
#promo-form .promo-group>.bk-meta{margin:4px 0 12px}
#promo-form .promo-full-row{grid-column:1/-1}
#promo-form .promo-fields{grid-template-columns:repeat(2,minmax(0,1fr))}
#promo-form .promo-discount{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1.35fr);gap:12px}
#promo-form .promo-discount label{min-width:0}
#promo-form .promo-rules{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px;margin-top:12px}
#promo-form .promo-rule{grid-column:auto;border:1px solid var(--ui-line,#cbd0c2);border-radius:10px;padding:14px;min-width:0}
@media(max-width:900px){#promo-form .promo-fields,#promo-form .promo-rules{grid-template-columns:minmax(0,1fr)}}
</style>
<style>
.promo-program{margin:0 0 12px;border:1px solid var(--ui-line,#cbd0c2);border-radius:10px}
.promo-program summary{padding:12px 14px;cursor:pointer}
.promo-program summary span{float:right;margin-left:8px}
.promo-program-content{padding:0 14px 14px}
.promo-program-content .promo-rule{margin:12px 0 0}
.promo-program-content button[data-discard-draft]{margin-top:12px}
</style>
<style>
body[data-booking=admin]:not([data-admin-view=inventory]) > :is(#board,.board-tools,.bk-inventory-toolbar),
body[data-booking=admin]:not([data-admin-view=inventory]) > header :is(.stats,#tabs,#bk-header-search) { display:none; }
#bk-boot-route { max-width:1280px; width:100%; margin:0 auto; padding:24px; box-sizing:border-box; color:var(--text); }
#bk-boot-route h2 { margin:0 0 8px; font-size:1.35rem; }
body.bk-workspace #bk-boot-route { display:none; }
</style>
</head>
<body data-booking="admin" data-admin-view="<?= $adminView ?>">
<header>
  <h1><img src="data:image/png;base64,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" alt="Palm River"></h1>
  <div class="stats">
    <span class="stat"><span class="dot b"></span>Đang giữ chỗ <b id="nB">-</b></span>
    <span class="stat"><span class="dot a"></span>Còn trống <b id="nA">-</b></span>
  </div>
  <div class="tabs" id="tabs"></div>
  <div id="bk-header-search" hidden></div>
  <div class="right">
    <span class="adm" id="adm" hidden>Admin</span>
    <span class="live" id="live"><i></i><span id="at">Đang tải...</span></span>
    <button type="button" id="fs">Toàn màn hình</button>
    <button type="button" id="bk-mobile-menu" aria-label="Menu quản lý" aria-controls="bk-sidebar" aria-expanded="false"><span aria-hidden="true">☰</span> Menu</button>
  </div>
</header>
<div class="board-tools">
  <p><b id="statScope">Rổ hàng</b> - Chọn căn còn trống để xem thông tin và giá</p>
  <form class="find-unit" id="findUnit" role="search">
    <label class="sr-only" for="unitQuery">Tìm mã căn</label>
    <input id="unitQuery" type="search" placeholder="Tìm mã căn" title="Ví dụ: T3-33-02" autocomplete="off" spellcheck="false">
    <button type="submit">Tìm</button>
  </form>
  <button id="pauseDemo" type="button" aria-pressed="false" title="Tạm dừng mô phỏng trạng thái">Tạm dừng</button>
  <span class="sr-only" id="findStatus" role="status"></span>
</div>
<div class="tip" id="tip" role="status"></div>
<div class="ov" id="ov"></div>
<aside class="dp" id="dp" aria-hidden="true" role="dialog" aria-modal="true" aria-labelledby="dpT" inert>
  <div class="dph"><button type="button" id="dpX" aria-label="Đóng">&#8249;</button><b id="dpT"></b><span class="chip" id="dpS"></span></div>
  <div class="dpb" id="dpB"></div>
</aside>
<main id="board"><p class="msg">Đang tải rổ hàng...</p></main>
<?php if ($adminView !== 'inventory'): ?>
<section id="bk-boot-route" aria-label="<?= $adminViews[$adminView] ?>"><h2><?= $adminViews[$adminView] ?></h2><p role="status">Đang tải trang quản trị…</p></section>
<?php endif; ?>

<script>
(function(){
  // Trạng thái cập nhật thủ công từ 261111_RHC_Up page.xlsx, cột A4:A64.
  var AVAILABLE_UNITS = ["T4-34-04", "T4-30-01", "T4-28-03", "T4-28-02", "T4-24-03", "T4-22-01", "T4-21-06", "T4-17-03", "T4-17-02", "T4-12S-04", "T4-12S-02", "T4-12A-03", "T4-12A-01", "T4-12A-06", "T4-12A-02", "T3-28-02", "T3-27-04", "T3-27-05", "T3-27-01", "T3-21-04", "T3-21-02", "T3-17-04", "T3-17-05", "T3-17-02", "T3-12S-04", "T3-12S-06", "T3-12S-02", "T3-12A-04", "T3-12A-05", "T3-12A-01", "T3-12A-02", "T3-07-02", "T3-05-01", "T3-05-06", "T3-05-02"];
  var LOCKED = new Set(["T3-27-02", "T3-29-02", "T3-31-02", "T3-33-02", "T3-3A-01", "T3-3A-02", "T3-3A-03", "T3-3A-04", "T3-3A-05", "T3-3A-06", "T4-05-01", "T4-05-02", "T4-05-03", "T4-05-04", "T4-05-05", "T4-05-06", "T4-23-05", "T4-25-04", "T4-29-04", "T4-33-04", "T4-21-02", "T4-23-02", "T4-25-02", "T4-27-02", "T4-29-02", "T4-31-02", "T4-33-02", "T4-21-04", "T4-27-05", "T4-31-05"]);
  var AVAILABLE = new Set(AVAILABLE_UNITS);
  var DEMO = false, isAdmin = true;
  var UPDATED_AT = "12/11/2026", syncSnapshot = null;
  var $ = function(id){ return document.getElementById(id); };
  var picked = false, demoPaused = false, loading = false, panelOpener = null, adminManaged = false, adminRefresh = null;
  var prev = {}, units = {}, timer = null, fails = 0, last = null;
  var det = null, detCols = [], detErr = "", openId = null;
  // Đuôi link chọn tháp: #toa-thap-3 (vẫn hiểu kiểu cũ #toa=Tháp 3)
  function slug(t){ return t === "*" ? "tat-ca" : String(t).toLowerCase().normalize("NFD").replace(/[\u0300-\u036f]/g, "").replace(/đ/g, "d").replace(/[^a-z0-9]+/g, "-").replace(/^-+|-+$/g, ""); }
  var only = decodeURIComponent((location.hash.match(/toa=([^&]*)/) || [])[1] || "");
  var onlySlug = (location.hash.match(/^#toa-(.+)$/) || [])[1] || "";
  function esc(s){ return String(s).replace(/[&<>"]/g, function(c){ return {"&":"&amp;","<":"&lt;",">":"&gt;",'"':"&quot;"}[c]; }); }
  function num(a, b){ var x = parseFloat(a), y = parseFloat(b); return (isNaN(x) || isNaN(y)) ? String(a).localeCompare(String(b), "vi", {numeric:true}) : x - y; }
  function norm(x){ return String(x).trim().toLowerCase().normalize("NFD").replace(/[\u0300-\u036f]/g, "").replace(/đ/g, "d"); }
  function pad(x){ return ("0" + x).slice(-2); }
  // Tầng: so số trước, cùng số thì so chữ (12 < 12A < 12S)
  function fcmp(a, b){ var x = parseFloat(a), y = parseFloat(b); return (isNaN(x) || isNaN(y) || x === y) ? String(a).localeCompare(String(b), "vi", {numeric:true}) : x - y; }
  function tname(t){ if(t === "Shoplots") return t; return !t ? "Rổ hàng" : /^(tòa|toà|tháp|block|khu)\b/i.test(t) ? t : "Tòa " + t; }

  /* Thứ tự cột (vị trí căn) + nhóm view, đúng như bản vẽ mặt bằng. Giữa 2 nhóm có lối đi.
     Khoá "*" áp cho mọi tòa; muốn riêng từng tòa thì thêm khoá đúng tên tòa trong Sheet, vd "Tháp 5": [...] */
  var LAYOUT = {
    "*": [["River view", ["5", "4", "3"]], ["City view", ["2", "1", "6"]]]
  };
  var SHOW_CODE = true; // hiện chữ trong ô
  var ALL_TAB = false;   // true = máy tính có thêm nút "Cả 2 tháp" và mở mặc định cả 2 tháp cạnh nhau
  // Chữ trong ô: cột "Tên căn" nếu có, không thì Mã căn. Điện thoại hiện bản ngắn (bỏ tiền tố tháp: T3-12A-05 -> 12A-05)
  function label(u){ if(u[8]) return "";
    var full = u[7] || u[3] || ""; if (!SHOW_CODE || !full) return "";
    var short = u[7] ? u[7] : full.replace(/^[A-Za-z]+\d*[-.]/, "");
    return '<span class="lf">' + esc(full) + '</span><span class="ls">' + esc(short) + '</span>';
  }

  /* Bố cục nền và chi tiết minh họa; trạng thái lấy từ AVAILABLE_UNITS. */
  var DETAIL_COLS = ["Loại căn", "View", "DT tim tường", "DT thông thủy", "Giá trị thuần VN (không gồm VAT, PBT)", "Thuế VAT VN", "Giá trị bao gồm VAT VN", "Giá trị thuần NN (không gồm VAT, PBT)", "Thuế VAT NN", "Giá trị bao gồm VAT NN"];
  var UNIT_DETAILS = {};
  /* units: [Tòa, Tầng, Căn (vị trí cột), Mã căn, Số tầng] · bands: [Tòa, Tầng, Nhãn] */
  function inventoryLayout(){
    var P = function(x){ return ("0" + x).slice(-2); }, units = [], bands = [], POS = ["5", "4", "3", "2", "1", "6"];
    var mk = function(pre){ return function(f, s){ return pre + "-" + (/^\d+$/.test(String(f)) ? P(f) : f) + "-" + P(s); }; };
    var low = function(T, code, first){ // tầng thường: đuôi mã = vị trí cột
      [first].concat([5,6,7,8,9,10,11,12,"12A","12S",15,16,17,18,19]).forEach(function(f){ POS.forEach(function(p){ units.push([T, String(f), p, code(f, p), 1]); }); });
    };
    // ---- Tháp 3: tầng 3A-19 thường, 21-26 thường, 27-34 vị trí 2 là duplex, 35 PENT
    var T = "Tháp 3", c3 = mk("T3");
    low(T, c3, "3A");
    for (var f = 21; f <= 26; f++) POS.forEach(function(p){ units.push([T, String(f), p, c3(f, p), 1]); });
    for (f = 27; f <= 34; f++) {
      var F = String(f);
      if (f % 2) { ["5","4","3"].forEach(function(p){ units.push([T, F, p, c3(f, p), 1]); }); units.push([T, F, "2", c3(f, 2), 2]); units.push([T, F, "1", c3(f, 1), 1]); units.push([T, F, "6", c3(f, 6), 1]); }
      else { units.push([T, F, "5", c3(f, 4), 1]); units.push([T, F, "4", c3(f, 3), 1]); units.push([T, F, "3", c3(f, 2), 1]); units.push([T, F, "1", c3(f, 1), 1]); units.push([T, F, "6", c3(f, 5), 1]); }
    }
    ["1", "2", "3"].forEach(function(x){ bands.push([T, x, ""]); });
    bands.push([T, "20", ""]); bands.push([T, "35", "PENT"]);
    // ---- Tháp 4: tầng 5-19 thường, 21-34 xen kẽ duplex
    T = "Tháp 4"; var c4 = mk("T4");
    [5,6,7,8,9,10,11,12,"12A","12S",15,16,17,18,19].forEach(function(f){ POS.forEach(function(p){ units.push([T, String(f), p, c4(f, p), 1]); }); });
    for (f = 21; f <= 34; f++) {
      var odd = f % 2 === 1, k = ((odd ? f : f - 1) - 21) / 2; F = String(f);
      if (k % 2 === 1) { if (odd) units.push([T, F, "5", c4(f, 5), 2]); } else units.push([T, F, "5", c4(f, odd ? 5 : 3), 1]);
      if (k % 2 === 0) { if (odd) units.push([T, F, "4", c4(f, 4), 2]); } else units.push([T, F, "4", c4(f, odd ? 4 : 3), 1]);
      units.push([T, F, "3", c4(f, odd ? 3 : 2), 1]);
      if (odd) units.push([T, F, "2", c4(f, 2), 2]);
      units.push([T, F, "1", c4(f, 1), 1]);
      units.push([T, F, "6", c4(f, odd ? 6 : 4), 1]);
    }
    ["1", "2", "3", "4"].forEach(function(x){ bands.push([T, x, ""]); });
    bands.push([T, "20", ""]); bands.push([T, "35", ""]);
    return {units: units, bands: bands};
  }
  var SHOP_ITEMS = [{"id": "T3-03-15", "group": 0, "col": 1, "row": 1, "span": 1, "status": "s", "hide": false, "floor": "03"}, {"id": "T3-03-14", "group": 0, "col": 2, "row": 1, "span": 1, "status": "a", "hide": false, "floor": "03"}, {"id": "T3-03-01", "group": 0, "col": 4, "row": 1, "span": 1, "status": "s", "hide": false, "floor": "03"}, {"id": "T3-03-02", "group": 0, "col": 5, "row": 1, "span": 1, "status": "s", "hide": false, "floor": "03"}, {"id": "T3-03-03", "group": 0, "col": 6, "row": 1, "span": 1, "status": "s", "hide": false, "floor": "03"}, {"id": "T3-03-04", "group": 0, "col": 7, "row": 1, "span": 1, "status": "a", "hide": false, "floor": "03"}, {"id": "T3-03-05", "group": 0, "col": 8, "row": 1, "span": 1, "status": "a", "hide": false, "floor": "03"}, {"id": "T3-03-13", "group": 0, "col": 1, "row": 2, "span": 1, "status": "s", "hide": false, "floor": "03"}, {"id": "T3-03-12", "group": 0, "col": 2, "row": 2, "span": 1, "status": "a", "hide": false, "floor": "03"}, {"id": "T3-03-11", "group": 0, "col": 3, "row": 2, "span": 1, "status": "s", "hide": false, "floor": "03"}, {"id": "T3-03-10", "group": 0, "col": 4, "row": 2, "span": 1, "status": "a", "hide": false, "floor": "03"}, {"id": "T3-03-09", "group": 0, "col": 5, "row": 2, "span": 1, "status": "s", "hide": false, "floor": "03"}, {"id": "T3-03-08", "group": 0, "col": 6, "row": 2, "span": 1, "status": "a", "hide": false, "floor": "03"}, {"id": "T3-03-07", "group": 0, "col": 7, "row": 2, "span": 1, "status": "a", "hide": false, "floor": "03"}, {"id": "T3-03-06", "group": 0, "col": 8, "row": 2, "span": 1, "status": "s", "hide": false, "floor": "03"}, {"id": "T4-03-14", "group": 1, "col": 1, "row": 1, "span": 1, "status": "s", "hide": true, "floor": "03"}, {"id": "T4-03-01", "group": 1, "col": 3, "row": 1, "span": 1, "status": "a", "hide": false, "floor": "03"}, {"id": "T4-03-02", "group": 1, "col": 4, "row": 1, "span": 1, "status": "a", "hide": false, "floor": "03"}, {"id": "T4-03-03", "group": 1, "col": 5, "row": 1, "span": 1, "status": "a", "hide": false, "floor": "03"}, {"id": "T4-03-04", "group": 1, "col": 6, "row": 1, "span": 1, "status": "a", "hide": false, "floor": "03"}, {"id": "T4-03-05", "group": 1, "col": 7, "row": 1, "span": 1, "status": "a", "hide": false, "floor": "03"}, {"id": "T4-03-13", "group": 1, "col": 1, "row": 2, "span": 1, "status": "a", "hide": false, "floor": "03"}, {"id": "T4-03-11", "group": 1, "col": 2, "row": 2, "span": 2, "status": "a", "hide": false, "floor": "03"}, {"id": "T4-03-10", "group": 1, "col": 3, "row": 2, "span": 2, "status": "a", "hide": false, "floor": "03"}, {"id": "T4-03-09", "group": 1, "col": 4, "row": 2, "span": 2, "status": "a", "hide": false, "floor": "03"}, {"id": "T4-03-08", "group": 1, "col": 5, "row": 2, "span": 2, "status": "a", "hide": false, "floor": "03"}, {"id": "T4-03-07", "group": 1, "col": 6, "row": 2, "span": 2, "status": "s", "hide": true, "floor": "03"}, {"id": "T4-03-06", "group": 1, "col": 7, "row": 2, "span": 2, "status": "s", "hide": true, "floor": "03"}, {"id": "T4-03-12", "group": 1, "col": 1, "row": 3, "span": 1, "status": "s", "hide": true, "floor": "03"}, {"id": "T4-3A-14", "group": 2, "col": 1, "row": 1, "span": 1, "status": "s", "hide": true, "floor": "3A"}, {"id": "T4-3A-01", "group": 2, "col": 3, "row": 1, "span": 1, "status": "a", "hide": false, "floor": "3A"}, {"id": "T4-3A-02", "group": 2, "col": 4, "row": 1, "span": 1, "status": "a", "hide": false, "floor": "3A"}, {"id": "T4-3A-03", "group": 2, "col": 5, "row": 1, "span": 1, "status": "a", "hide": false, "floor": "3A"}, {"id": "T4-3A-04", "group": 2, "col": 6, "row": 1, "span": 1, "status": "a", "hide": false, "floor": "3A"}, {"id": "T4-3A-05", "group": 2, "col": 7, "row": 1, "span": 1, "status": "a", "hide": false, "floor": "3A"}, {"id": "T4-3A-13", "group": 2, "col": 1, "row": 2, "span": 1, "status": "a", "hide": false, "floor": "3A"}, {"id": "T4-3A-11", "group": 2, "col": 2, "row": 2, "span": 2, "status": "a", "hide": false, "floor": "3A"}, {"id": "T4-3A-10", "group": 2, "col": 3, "row": 2, "span": 2, "status": "s", "hide": false, "floor": "3A"}, {"id": "T4-3A-09", "group": 2, "col": 4, "row": 2, "span": 2, "status": "s", "hide": false, "floor": "3A"}, {"id": "T4-3A-08", "group": 2, "col": 5, "row": 2, "span": 2, "status": "s", "hide": false, "floor": "3A"}, {"id": "T4-3A-07", "group": 2, "col": 6, "row": 2, "span": 2, "status": "s", "hide": true, "floor": "3A"}, {"id": "T4-3A-06", "group": 2, "col": 7, "row": 2, "span": 2, "status": "s", "hide": true, "floor": "3A"}, {"id": "T4-3A-12", "group": 2, "col": 1, "row": 3, "span": 1, "status": "s", "hide": true, "floor": "3A"}];
  function inventoryData(){
    var layout = inventoryLayout();
    return Promise.resolve({ok:true, units:layout.units.map(function(u){
      return [u[0], u[1], u[2], u[3], LOCKED.has(u[3]) ? "l" : AVAILABLE.has(u[3]) ? "a" : "s", "", u[4] > 1 ? String(u[4]) : "", ""];
    }).concat(SHOP_ITEMS.map(function(x){ return ["Shoplots",x.floor,String(x.col),x.id,x.status,"","1",""]; })), bands:layout.bands, at:UPDATED_AT});
  }
  function inventoryDetails(){ return {ok:true, cols:DETAIL_COLS, rows:UNIT_DETAILS}; }

  function load(){
    var controller = new AbortController(), timeout = setTimeout(function(){controller.abort();}, 12000);
    return fetch("data.php?t=" + Date.now(), {cache:"no-store",signal:controller.signal}).then(function(r){
      if(!r.ok) throw new Error("HTTP " + r.status); return r.json();
    }).then(function(j){
      if(!j.ok || !Array.isArray(j.units) || j.units.length===0 || !Array.isArray(j.shopItems)) throw new Error("Dữ liệu đồng bộ chưa hợp lệ");
      syncSnapshot=j;SHOP_ITEMS=j.shopItems;det=j.rows;detCols=j.cols;detErr="";
      return j;
    }).finally(function(){clearTimeout(timeout);});
  }
  function loadDetails(){
    if (!isAdmin) return;
    Promise.resolve(syncSnapshot ? {ok:true,rows:syncSnapshot.rows,cols:syncSnapshot.cols} : inventoryDetails()).then(function(j){
      if (!j.ok) throw new Error(j.error || "Lỗi máy chủ");
      if (!j.rows) throw new Error("Thiếu dữ liệu chi tiết căn");
      det = j.rows; detCols = j.cols || []; detErr = "";
    }).catch(function(e){ detErr = e.message; }).then(function(){ if (openId) fill(); });
  }


  function renderShoplots(){
    var groups = [{title:"Tháp 3 · Tầng 3",rows:2,cols:8},{title:"Tháp 4 · Tầng 3",rows:3,cols:7},{title:"Tháp 4 · Tầng 3A",rows:3,cols:7}];
    var html = groups.map(function(g,i){
      var cells = SHOP_ITEMS.filter(function(x){return x.group===i;});
      var buttons = cells.map(function(x){
        var name=x.hide ? LBL[x.status][0] : (x.label || x.id) + " - " + LBL[x.status][0];
        return '<button type="button" class="c '+x.status+'" data-id="'+esc(x.id)+'" aria-label="'+esc(name)+'" title="'+esc(x.hide ? LBL[x.status][0] : (x.label || x.id))+'" style="grid-column:'+x.col+';grid-row:'+x.row+'/span '+x.span+'"'+(x.status!=="a" ? ' disabled aria-disabled="true"' : '')+'>'+(x.hide ? '' : '<span>'+esc(x.label || x.id)+'</span>')+'</button>';
      }).join('');
      var gap = '<div class="shop-gap" style="grid-column:'+(i===0 ? 3 : 2)+';grid-row:1"></div>';
      return '<section class="shop-group"><h3 class="shop-side-label">'+g.title.replace(' · ', '<br>')+'</h3><div class="shop-scroll"><div class="shop-grid" style="--shop-cols:'+g.cols+';--shop-rows:'+g.rows+'">'+gap+buttons+'</div></div></section>';
    }).join('');
    return '<section class="tower shoplots" data-tower="Shoplots"><h2>Shoplots <small>'+SHOP_ITEMS.length+' căn · Còn trống '+SHOP_ITEMS.filter(function(x){return x.status==="a";}).length+'</small></h2><p class="shop-hint">Vuốt ngang để xem đầy đủ các căn</p><div class="gwrap">'+html+'</div></section>';
  }


  function geometrySignature(j){
    return JSON.stringify([j.units.map(function(u){return [u[0],u[1],u[2],u[3],u[6]];}),j.bands||[],only]);
  }
  function updateFixedCells(j){
    var changed = {};
    j.units.forEach(function(u){if(prev[u[3]]!==u[4])changed[u[3]]=true;prev[u[3]]=u[4];units[u[3]]=u;});
    var shops = {};SHOP_ITEMS.forEach(function(x){shops[x.id]=x;});
    document.querySelectorAll('#board .c[data-id]').forEach(function(cell){
      var id=cell.getAttribute('data-id'),u=units[id];if(!u)return;
      ['a','b','s','l'].forEach(function(status){cell.classList.toggle(status,status===u[4]);});
      cell.disabled=u[4]!=='a';if(cell.disabled)cell.setAttribute('aria-disabled','true');else cell.removeAttribute('aria-disabled');
      var shop=shops[id],display=u[7]||id,content=shop?(shop.hide?'':'<span>'+esc(shop.label||shop.id)+'</span>'):label(u);
      if(cell.innerHTML!==content)cell.innerHTML=content;
      var hidden=shop&&shop.hide;
      var name=hidden?LBL[u[4]][0]:display+' - '+LBL[u[4]][0];
      if(cell.getAttribute('aria-label')!==name)cell.setAttribute('aria-label',name);
      var title=hidden?LBL[u[4]][0]:display+(u[5]?' - '+u[5]:'');if(cell.title!==title)cell.title=title;
      cell.setAttribute('data-n',u[5]||'');
      if(changed[id]){cell.classList.remove('flash');cell.style.setProperty('--flash-delay','0ms');void cell.offsetWidth;cell.classList.add('flash');}
    });
    var total={a:0,b:0};
    document.querySelectorAll('#board .tower[data-tower]').forEach(function(section){
      var tower=section.getAttribute('data-tower'),list=j.units.filter(function(u){return u[0]===tower;}),counts={a:0,b:0};
      list.forEach(function(u){if(u[4]in counts)counts[u[4]]++;});total.a+=counts.a;total.b+=counts.b;
      var text=list.length+' căn · '+(tower==='Shoplots'?'':'Đang giữ chỗ '+counts.b+' · ')+'Còn trống '+counts.a;
      var el=section.querySelector('h2 small');if(el && el.textContent!==text)el.textContent=text;
    });
    [['nA','a'],['nB','b']].forEach(function(p){var el=$(p[0]),text=total[p[1]].toLocaleString('vi-VN');if(el.textContent!==text)el.textContent=text;el.setAttribute('data-v',String(total[p[1]]));});
    if(openId && !canViewDetails(openId)){closePanel();notify('Căn vừa đổi trạng thái. Chi tiết chỉ hiển thị khi còn trống.');}
  }

  var lastSig = "", lastGeometry = "", flashAt = {}, FLASH_MS = 2700; // nháy 3 lần x 0,9 giây
  function render(j){
    var sig = JSON.stringify([j.units, j.bands || [], only]);
    if (sig === lastSig) return; // dữ liệu không đổi thì không vẽ lại (tránh cắt ngang hiệu ứng nháy)
    lastSig = sig;
    if(lastGeometry === geometrySignature(j) && document.querySelector('#board .c[data-id]')) { updateFixedCells(j); return; }
    var savedScroll = {}, focusedUnit = document.activeElement && document.activeElement.matches('.c[data-id]') ? document.activeElement.getAttribute('data-id') : null;
    $("board").querySelectorAll('.tower[data-tower]').forEach(function(section){
      var wrap = section.querySelector('.gwrap'); savedScroll[section.getAttribute('data-tower')] = [wrap.scrollTop, wrap.scrollLeft];
    });
    var towers = {}, n = {s:0, b:0, a:0, l:0}, first = !Object.keys(prev).length, changed = {};
    j.units.forEach(function(u){
      var t = u[0] || "", id = u[3] || (t + "-" + u[1] + "." + u[2]);
      (towers[t] = towers[t] || []).push(u);
      if (!first && prev[id] && prev[id] !== u[4]) changed[id] = 1;
      prev[id] = u[4]; units[id] = u;
    });


    var bands = {};
    (j.bands || []).forEach(function(b){ (bands[b[0] || ""] = bands[b[0] || ""] || []).push(b); });
    var names = Object.keys(towers).sort(function(a,b){return a === "Shoplots" ? 1 : b === "Shoplots" ? -1 : num(a,b);});
    if (onlySlug) { // đổi #toa-thap-3 thành đúng tên tháp trong Sheet
      only = onlySlug === "tat-ca" ? "*" : (names.filter(function(n){ return slug(n) === onlySlug; })[0] || "");
      if (only === "*") picked = true;
      onlySlug = "";
    }
    // Điện thoại + nhiều tòa: lần đầu mở tự chọn tòa đầu tiên để vừa 1 màn hình
    // Mỗi tháp xem riêng 1 màn hình (giống bản vẽ): chưa chọn thì lấy tháp đầu tiên
    var allOk = ALL_TAB && names.length > 1 && innerWidth >= 700;
    if (allOk && !picked) { picked = true; if (!only) only = "*"; }
    if (names.length > 1 && names.indexOf(only) < 0 && !(allOk && only === "*")) only = names[0];
    if (names.length > 1) {
      if (only && names.indexOf(only) < 0) only = "";
      var tb = (allOk ? '<button type="button" data-t="*"' + (only === "*" ? ' class="on"' : '') + '>Cả ' + names.length + ' tháp</button>' : '') +
        names.map(function(t){ return '<button type="button" data-t="' + esc(t) + '"' + (only === t ? ' class="on"' : '') + '>' + esc(tname(t)) + '</button>'; }).join("");
      var tabStrip = $("tabs"), tabKeys = allOk ? ["*"].concat(names) : names;
      if (tabStrip.children.length !== tabKeys.length || !tabKeys.every(function(key, i){ return tabStrip.children[i].dataset.t === key; })) {
        tabStrip.innerHTML = tb;
      }
      Array.from(tabStrip.children).forEach(function(button){
        var selected = button.dataset.t === only, pressed = String(selected);
        button.classList.toggle("on", selected);
        if (button.getAttribute("aria-pressed") !== pressed) button.setAttribute("aria-pressed", pressed);
      });
    }
    var show = names.filter(function(t){ return !only || only === "*" || t === only || names.indexOf(only) < 0; }), shown = show.length;
    show.forEach(function(t){ towers[t].forEach(function(u){ if (u[4] in n) n[u[4]]++; }); });
    $("statScope").textContent = show.length === 1 ? tname(show[0]) : "Tất cả tháp";
    [["nB","b"],["nA","a"]].forEach(function(p){
      var el = $(p[0]), v = n[p[1]];
      el.textContent = v.toLocaleString("vi-VN");
      el.setAttribute("data-v", String(v));
    });
    document.body.classList.toggle("one", shown === 1);
    var cmax = "1fr"; // ô dàn đều hết chiều ngang khung tòa
    var html = show.map(function(t){
      if (t === "Shoplots") return renderShoplots();
      var list = towers[t], bl = bands[t] || [], fset = {}, cols = {};
      list.forEach(function(u){ fset[u[1]] = 1; cols[u[2]] = 1; });
      bl.forEach(function(b){ fset[b[1]] = 1; });
      var fl = Object.keys(fset).sort(fcmp).reverse();
      var c = {s:0,b:0,a:0,l:0}; list.forEach(function(u){ c[u[4]]++; });

      // Nhóm cột theo LAYOUT; cột nào không khai báo thì xếp cuối theo số
      var lay = LAYOUT[t] || LAYOUT["*"], used = {}, groups = [];
      (lay || []).forEach(function(gp){ var xs = gp[1].filter(function(x){ return cols[x]; }); xs.forEach(function(x){ used[x] = 1; }); if (xs.length) groups.push([gp[0], xs]); });
      var rest = Object.keys(cols).filter(function(x){ return !used[x]; }).sort(num);
      if (rest.length) groups.push(["", rest]);
      var hasG = groups.some(function(gp){ return gp[0]; }), H = hasG ? 2 : 1;
      var tracks = ["2.6rem"], colIdx = {}, corr = [], gi = 2;
      groups.forEach(function(gp, k){
        if (k) { corr.push(gi); tracks.push("minmax(.6rem,.4fr)") /* dãy xám giữa: chỉnh số .4fr để rộng/hẹp hơn */; gi++; }
        gp.push(gi);
        gp[1].forEach(function(x){ colIdx[x] = gi++; tracks.push("minmax(1.5rem," + cmax + ")"); });
      });
      var end = gi, rowIdx = {};
      fl.forEach(function(f, i){ rowIdx[f] = i + 1 + H; });
      var R = function(a, b){ return 'grid-row:' + a + '/' + b + ';'; };

      var g = '';
      if (hasG) groups.forEach(function(gp){ if (gp[0]) g += '<div class="gh" style="' + R(1, 2) + 'grid-column:' + gp[2] + '/span ' + gp[1].length + '">' + esc(gp[0]) + '</div>'; });
      g += '<div class="hd" style="' + R(H, H + 1) + 'grid-column:1">Tầng</div>';
      Object.keys(colIdx).forEach(function(x){ g += '<div class="hd" data-ci="' + colIdx[x] + '" style="' + R(H, H + 1) + 'grid-column:' + colIdx[x] + '">' + esc(x) + '</div>'; });
      corr.forEach(function(ci){ g += '<div class="corr" style="' + R(H, H + 1 + fl.length) + 'grid-column:' + ci + '"></div>'; });
      fl.forEach(function(f){ g += '<div class="fl" data-fi="' + rowIdx[f] + '" style="' + R(rowIdx[f], rowIdx[f] + 1) + 'grid-column:1">' + esc(f) + '</div>'; });
      // Dải ngang (thương mại, tầng kỹ thuật...): các tầng liền nhau cùng nhãn gộp thành 1 khối
      var bmap = {}; bl.forEach(function(b){ bmap[b[1]] = b[2] || ""; });
      // Căn nằm trên tầng dải (vd. Pent): trải hết các cột của bên đó, thay cho dải nhãn
      var gpOf = function(x){ return groups.filter(function(gp){ return gp[1].indexOf(x) >= 0; })[0]; }, bandOcc = {};
      list.forEach(function(u){ var gp = (u[1] in bmap) && gpOf(u[2]); if (gp) bandOcc[u[1] + "|" + gp[2]] = 1; });
      var wideCol = function(u, ci){ var gp = (u[1] in bmap) && gpOf(u[2]); return gp ? gp[2] + '/span ' + gp[1].length : ci; };
      for (var i = 0; i < fl.length; i++) {
        if (!(fl[i] in bmap)) continue;
        var k2 = i; while (k2 + 1 < fl.length && (fl[k2 + 1] in bmap) && bmap[fl[k2 + 1]] === bmap[fl[i]]) k2++;
        groups.forEach(function(gp){ // mỗi bên 1 dải riêng, dãy xám ở giữa chạy suốt
          for (var q = i; q <= k2; q++) if (bandOcc[fl[q] + "|" + gp[2]]) return;
          g += '<div class="band" style="' + R(rowIdx[fl[i]], rowIdx[fl[k2]] + 1) + 'grid-column:' + gp[2] + '/span ' + gp[1].length + '">' + esc(bmap[fl[i]]) + '</div>';
        });
        i = k2;
      }
      // Sheet chưa có cột "Số tầng": tự gộp căn có ô ngay tầng trên bị trống (duplex)
      var occ = {}; list.forEach(function(u){ occ[u[1] + "|" + u[2]] = 1; });
      var auto = !list.some(function(u){ return (parseInt(u[6], 10) || 1) > 1; });
      list.forEach(function(u){
        var ci = colIdx[u[2]], r = rowIdx[u[1]]; if (!ci || !r) return;
        var span = Math.max(1, parseInt(u[6], 10) || 1);
        if (auto) { var up = fl[fl.indexOf(u[1]) - 1]; if (up && !(up in bmap) && !occ[up + "|" + u[2]]) span = 2; }
        var top = Math.max(H + 1, r - span + 1); // căn thông tầng (duplex) chiếm nhiều tầng, tính lên trên
        var id = u[3] || (t + "-" + u[1] + "." + u[2]);
        // Căn vừa đổi trạng thái nháy 3 lần; nếu bảng phải vẽ lại giữa chừng thì nháy tiếp đúng nhịp, không bắt đầu lại
        if (changed[id]) flashAt[id] = Date.now();
        var el = flashAt[id] ? Date.now() - flashAt[id] : 1e9, fl2 = el < FLASH_MS ? ' flash' : '', fd = fl2 ? '--flash-delay:-' + el + 'ms' : '';
        if (!fl2) delete flashAt[id];
        g += '<button type="button" class="c ' + u[4] + (span > 1 ? ' dx' : '') + fl2 + '" data-fi="' + r + '" data-ci="' + ci + '" style="' + R(top, r + 1) + 'grid-column:' + wideCol(u, ci) + ';' + fd + '" data-id="' + esc(id) + '" data-n="' + esc(u[5] || '') + '" title="' + esc(id + (u[5] ? " - " + u[5] : "")) + '" aria-label="' + esc(id + ' - ' + LBL[u[4]][0]) + '"' + (u[4] !== 'a' ? ' disabled aria-disabled="true"' : '') + '>' + label(u) + '</button>';
      });
      return '<section class="tower" data-tower="' + esc(t) + '"><h2>' + esc(tname(t)) +
        ' <small>' + list.length + ' căn · Đang giữ chỗ ' + c.b + ' · Còn trống ' + c.a + '</small></h2>' +
        '<div class="gwrap"><div class="grid' + (shown > 1 ? '' : ' wide') + '" style="grid-template-columns:' + tracks.join(" ") + ';grid-template-rows:' + (hasG ? 'auto ' : '') + 'auto repeat(' + fl.length + ',var(--unit-row,minmax(0,1fr)))">' + g + '</div></div></section>';
    }).join("");
    $("board").innerHTML = html || '<p class="msg">Chưa có căn nào trong Sheet.</p>';
    $("board").querySelectorAll('.tower[data-tower]').forEach(function(section){
      var position = savedScroll[section.getAttribute('data-tower')], wrap = section.querySelector('.gwrap');
      if (position) { wrap.scrollTop = position[0]; wrap.scrollLeft = position[1]; }
    });
    if (focusedUnit) { var focusedCell = $("board").querySelector('.c[data-id="' + CSS.escape(focusedUnit) + '"]'); if (focusedCell) (focusedCell.disabled ? $("unitQuery") : focusedCell).focus({preventScroll:true}); }
    lastGeometry = geometrySignature(j);
    if (openId) { if (canViewDetails(openId)) chip(); else { closePanel(); notify("Căn vừa đổi trạng thái. Chi tiết chỉ hiển thị khi còn trống."); } }
  }

  /* ---- Bảng chi tiết căn (chỉ link admin) ---- */
  var ptab = "vn";
  var LBL = {l:["Chưa mở","#a5a8a1"], s:["Đã bán","var(--sold)"], b:["Đang giữ chỗ","var(--booked)"], a:["Còn trống","#fff"]};
  function money(v){
    var s = String(v).trim(), d = s.replace(/[^\d]/g, "");
    if (!/^[\d.,\s]+$/.test(s) || d.length < 5) return esc(s);
    var n = +d, sub = n >= 1e9 ? (n / 1e9).toLocaleString("vi-VN", {maximumFractionDigits:2}) + " tỷ" : n >= 1e6 ? Math.round(n / 1e6).toLocaleString("vi-VN") + " triệu" : "";
    return n.toLocaleString("vi-VN") + (sub ? "<small>≈ " + sub + "</small>" : "");
  }
  function clean(l){ return String(l).replace(/\s*\((?:VN|NN|người việt|người nước ngoài)\)/gi, "").replace(/\s+(?:VN|NN)(?=\s|$)/g, ""); }
  function priceKind(l){
    var n = norm(l);
    if (/\b(thuan|net)\b|\b(chua|khong)\b.*\bvat\b/.test(n)) return "net";
    if (/\b(co|gom|including)\s+vat\b/.test(n)) return "vat";
    return "other";
  }
  function canViewDetails(id){ return !!(units[id] && units[id][4] === "a"); }
  function chip(){ var u = units[openId]; if (!u) return; $("dpS").className = "chip " + u[4]; $("dpS").textContent = LBL[u[4]][0]; }
  function fill(){
    var bookingDraft = document.querySelector(".bk-seller-form"), draft = bookingDraft ? {values:Object.fromEntries(new FormData(bookingDraft)),key:bookingDraft.dataset.requestKey,token:bookingDraft.dataset.token} : null;
    if (!canViewDetails(openId)) { if (openId) closePanel(); return; }
    var u = units[openId];
    $("dpT").textContent = u[7] || openId; chip();
    var row = det && det[openId], g = {info:[], vn:[], nn:[], pay:[], plan:[]};
    if (u[0]) g.info.push(["Block / Tòa", u[0] === "Shoplots" ? "Tháp " + openId.charAt(1) : u[0]]);
    g.info.push(["Tầng", u[1]]);
    if (u[7]) g.info.push(["Tên căn", u[7]]);
    if (row) detCols.forEach(function(h, i){
      var v = row[i]; if (v === "" || v == null) return;
      var n = norm(h); if (/^(vi tri|so tang|huong ban cong|huong cua chinh)(?:$|\s*\()/.test(n)) return; // bốn trường được bỏ theo feedback
      var price = /(\bgia\b|quy bao tri|\bvat\b|price)/.test(n);
      var k = price ? (/\b(nn|nuoc ngoai|foreign)\b/.test(n) ? "nn" : "vn") : /(thanh toan|payment)/.test(n) ? "pay" : /(mat bang|so do|layout|plan)/.test(n) ? "plan" : "info";
      g[k].push([h, String(v)]);
    });
    if (u[5]) g.info.push(["Ghi chú", u[5]]);

    var h = '<section class="card"><h3>Thông tin sản phẩm</h3><div class="info">' + g.info.map(function(x){
      return '<div' + (String(x[1]).length > 20 ? ' class="w"' : '') + '><span>' + esc(x[0]) + '</span><b>' + esc(x[1]) + '</b></div>';
    }).join("") + '</div></section>';
    if (!row) h += '<p class="dnote">' + (detErr ? 'Không tải được chi tiết: ' + esc(detErr) : !det ? 'Đang tải chi tiết căn...' : 'Căn này chưa có thông tin chi tiết.') + '</p>';
    // Giá người Việt / nước ngoài gộp 1 khung, bấm nút để chuyển cho gọn
    function prows(list){ return list.map(function(x){
      var kind = priceKind(x[0]), title = kind === "net" ? "Giá trị thuần (không gồm VAT, PBT)" : kind === "vat" ? "Giá trị bao gồm VAT" : clean(x[0]);
      return '<div class="pr' + (kind === "vat" ? ' hi' : '') + '"><span>' + esc(title) + '</span><b>' + money(x[1]) + '</b></div>';
    }).join(""); }
    if (g.vn.length || g.nn.length) {
      var cur = (ptab === "nn" && g.nn.length) || !g.vn.length ? "nn" : "vn", both = g.vn.length && g.nn.length;
      h += '<section class="card"><h3>Giá bán <small>VNĐ</small></h3>' +
        (both ? '<div class="seg"><button type="button" data-p="vn"' + (cur === "vn" ? ' class="on"' : '') + '>Người Việt Nam</button><button type="button" data-p="nn"' + (cur === "nn" ? ' class="on"' : '') + '>Người nước ngoài</button></div>' : '') +
        '<div class="pv" data-p="vn"' + (cur !== "vn" ? ' hidden' : '') + '>' + prows(g.vn) + '</div>' +
        '<div class="pv" data-p="nn"' + (cur !== "nn" ? ' hidden' : '') + '>' + prows(g.nn) + '</div>' +
        '<p class="dnote">Dữ liệu cập nhật ngày 12/11/2026</p>' + '</section>';
    }
    if (g.pay.length) h += '<section class="card"><h3>Lịch thanh toán</h3>' + g.pay.map(function(x){
      var p = x[1].split(/\s+-\s+/);
      return '<div class="pay"><b>' + esc(p[0]) + '</b>' + (p.length > 1 ? '<span>' + esc(p.slice(1).join(" - ")) + '</span>' : '') + '</div>';
    }).join("") + '</section>';
    var pl = g.plan[0] && g.plan[0][1];
    if (pl) h += '<section class="card"><h3>Sơ đồ mặt bằng</h3><div class="plan">' + (
      /\.(png|jpe?g|webp|gif|svg)(\?|$)|googleusercontent/i.test(pl) ? '<img src="' + esc(pl) + '" alt="Mặt bằng ' + esc(openId) + '" loading="lazy">' :
      /^https?:\/\//i.test(pl) ? '<a href="' + esc(pl) + '" target="_blank" rel="noopener">Mở sơ đồ mặt bằng ↗</a>' : esc(pl)) + '</div></section>';
    $("dpB").innerHTML = h;
    if(draft){var f=document.querySelector(".bk-seller-form");if(f){Object.keys(draft.values).forEach(function(k){if(f.elements[k])f.elements[k].value=draft.values[k];});if(draft.key)f.dataset.requestKey=draft.key;if(draft.token)f.dataset.token=draft.token;}}
  }
  function openPanel(id){
    if (!canViewDetails(id)) return;
    if (!openId) history.pushState({rh:1}, ""); // để thao tác quay lại của điện thoại đóng bảng thay vì rời trang
    panelOpener = document.activeElement;
    openId = id; fill(); $("dpB").scrollTop = 0;
    $("dp").inert = false;
    document.querySelectorAll('header,#demo,.board-tools,#board').forEach(function(el){ el.inert = true; });
    $("dp").classList.add("on"); $("ov").classList.add("on"); $("dp").setAttribute("aria-hidden", "false");
    document.body.classList.add("lock"); $("dpX").focus();
  }
  function closePanel(){
    var goBack = history.state && history.state.rh;
    hidePanel();
    if (goBack) history.back();
  }
  function hidePanel(){
    var returnId = openId; openId = null;
    document.querySelectorAll('header,#demo,.board-tools,#board').forEach(function(el){ el.inert = false; });
    $("dp").inert = true;
    $("dp").classList.remove("on"); $("ov").classList.remove("on"); $("dp").setAttribute("aria-hidden", "true");
    document.body.classList.remove("lock");
    $("dpB").textContent = ""; $("dpT").textContent = ""; $("dpS").textContent = "";
    var focusTarget = panelOpener && panelOpener.isConnected && !panelOpener.disabled ? panelOpener : document.querySelector('.c[data-id="' + CSS.escape(returnId || "") + '"]');
    if (!focusTarget || focusTarget.disabled) focusTarget = $("unitQuery");
    focusTarget.focus({preventScroll:true});
  }

  function acceptSnapshot(j){
    if(!j.ok||!Array.isArray(j.units)||!Array.isArray(j.shopItems))throw new Error("Dữ liệu đồng bộ chưa hợp lệ");
    syncSnapshot=j;SHOP_ITEMS=j.shopItems;det=j.rows;detCols=j.cols;detErr="";
    var changedSnapshot=!last||!last.version||last.version!==j.version;
    fails=0;last=j;if(changedSnapshot){render(j);if(openId)fill();}
    if(window.PalmBooking)window.PalmBooking.inventory(j);
    $("live").classList.remove("off");
    var at=new Date(j.at),synced=new Date((j.server_time||Date.now()/1000)*1000);$("at").textContent="Đồng bộ "+synced.toLocaleTimeString("vi-VN",{hour12:false});$("at").title="Dữ liệu thay đổi gần nhất: "+at.toLocaleString("vi-VN",{hour12:false});
  }
  function tick(){
    if(adminManaged)return adminRefresh?adminRefresh():Promise.resolve();
    if(loading||document.hidden)return Promise.resolve();loading=true;
    return load().then(function(j){if(!adminManaged)acceptSnapshot(j);}).catch(function(err){
      fails++;$("live").classList.add("off");$("at").textContent=last?"Mất kết nối":"Chưa kết nối";
      if(!last)$("board").innerHTML="<p class=msg>Chưa tải được dữ liệu hiện tại. Vui lòng thử lại.</p>";
    }).finally(function(){loading=false;clearTimeout(timer);if(!document.hidden&&!adminManaged)timer=setTimeout(tick,Math.min(5000*Math.pow(2,Math.min(fails,3)),40000));});
  }

  $("adm").hidden = true;
  if (isAdmin) document.body.classList.add("admin");
  var tipT = null;
  function notify(message){
    $("tip").textContent = message; $("tip").classList.add("on"); clearTimeout(tipT);
    tipT = setTimeout(function(){ $("tip").classList.remove("on"); }, 3500);
  }
  $("board").addEventListener("click", function(e){
    var c = e.target.closest(".c[data-id]"); if (!c) return;
    if (!canViewDetails(c.getAttribute("data-id"))) return;
    if (isAdmin) { openPanel(c.getAttribute("data-id")); return; }
    var st = c.classList.contains("s") ? "s" : c.classList.contains("b") ? "b" : "a";
    $("tip").innerHTML = '<i style="background:' + LBL[st][1] + '"></i>' + esc(c.getAttribute("data-id")) + " · " + LBL[st][0] + (c.getAttribute("data-n") ? " · " + esc(c.getAttribute("data-n")) : "");
    $("tip").classList.add("on"); clearTimeout(tipT); tipT = setTimeout(function(){ $("tip").classList.remove("on"); }, 2500);
  });
  // Rê chuột vào ô: tô đậm số tầng + số căn tương ứng để dễ dò
  var hl = [];
  function clearHl(){ hl.forEach(function(e){ e.classList.remove("on"); }); hl = []; }
  $("board").addEventListener("mouseover", function(e){
    var c = e.target.closest(".c[data-fi]"); clearHl(); if (!c || !matchMedia("(hover:hover)").matches) return;
    var grid = c.parentNode;
    hl = [grid.querySelector('.fl[data-fi="' + c.getAttribute("data-fi") + '"]'), grid.querySelector('.hd[data-ci="' + c.getAttribute("data-ci") + '"]')].filter(Boolean);
    hl.forEach(function(e){ e.classList.add("on"); });
  });
  $("board").addEventListener("mouseleave", clearHl);
  window.addEventListener("popstate", function(){ if (openId) hidePanel(); });
  // Mobile: vuốt từ trái sang phải trên bảng chi tiết để quay lại
  (function(){
    var dp = $("dp"), ov = $("ov"), sx = 0, sy = 0, st = 0, dx = 0, lock = null;
    dp.addEventListener("touchstart", function(e){
      var t = e.touches[0]; sx = t.clientX; sy = t.clientY; st = Date.now(); dx = 0; lock = null;
    }, {passive:true});
    dp.addEventListener("touchmove", function(e){
      var t = e.touches[0], mx = t.clientX - sx, my = t.clientY - sy;
      if (lock === null && (Math.abs(mx) > 10 || Math.abs(my) > 10)) lock = (mx > 0 && Math.abs(mx) > Math.abs(my) * 1.2) ? "x" : "y";
      if (lock !== "x") return;
      e.preventDefault();
      dx = Math.max(0, mx);
      dp.style.transition = "none"; dp.style.transform = "translateX(" + dx + "px)";
      ov.style.transition = "none"; ov.style.opacity = String(Math.max(0, 1 - dx / dp.offsetWidth));
    }, {passive:false});
    function end(){
      if (lock !== "x") return;
      var fast = dx / Math.max(1, Date.now() - st) > 0.5;
      dp.style.transition = ""; dp.style.transform = ""; ov.style.transition = ""; ov.style.opacity = "";
      if (dx > dp.offsetWidth * 0.3 || (fast && dx > 40)) closePanel();
      lock = null;
    }
    dp.addEventListener("touchend", end); dp.addEventListener("touchcancel", end);
  })();
  $("dpB").addEventListener("click", function(e){
    var b = e.target.closest(".seg button"); if (!b) return;
    ptab = b.getAttribute("data-p");
    [].forEach.call($("dpB").querySelectorAll(".seg button"), function(x){ x.classList.toggle("on", x === b); });
    [].forEach.call($("dpB").querySelectorAll(".pv"), function(x){ x.hidden = x.getAttribute("data-p") !== ptab; });
  });
  // Chạm vào giờ cập nhật = lấy dữ liệu mới ngay
  $("live").style.cursor = "pointer";
  $("live").addEventListener("click", function(){ $("at").textContent = "Đang tải..."; clearTimeout(timer); tick(); });
  $("dpX").addEventListener("click", closePanel);
  $("ov").addEventListener("click", closePanel);
  document.addEventListener("keydown", function(e){
    if (!openId) return;
    if (e.key === "Escape") { closePanel(); return; }
    if (e.key === "Tab") {
      var focusable = [].filter.call($("dp").querySelectorAll('button,a[href],input,select,textarea,[tabindex="0"]'), function(el){ return !el.disabled && el.getClientRects().length; });
      var first = focusable[0], last = focusable[focusable.length - 1];
      if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
      else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
    }
  });
  $("tabs").addEventListener("click", function(e){
    var b = e.target.closest("button"); if (!b) return;
    only = b.getAttribute("data-t");
    history.replaceState(null, "", only ? "#toa-" + slug(only) : location.pathname + location.search);
    if (last) render(last);
  });
  $("fs").addEventListener("click", function(){
    if (document.fullscreenElement) document.exitFullscreen(); else document.documentElement.requestFullscreen().catch(function(){});
  });
  $("pauseDemo").hidden = true;
  $("findUnit").addEventListener("submit", function(e){
    e.preventDefault();
    var query = norm($("unitQuery").value).replace(/\s+/g, "");
    if (!query) { $("findStatus").textContent = "Nhập mã căn cần tìm"; $("unitQuery").focus(); return; }
    var matches = Object.keys(units).filter(function(id){ return norm(units[id][7] || id).replace(/\s+/g, "").indexOf(query) >= 0; });
    matches.sort(function(a,b){ return (norm(units[a][7] || a) === query ? -1 : norm(units[b][7] || b) === query ? 1 : 0) || (units[a][0] === only ? -1 : units[b][0] === only ? 1 : 0); });
    if (!matches.length) { $("findStatus").textContent = "Không tìm thấy mã căn " + $("unitQuery").value; $("unitQuery").setCustomValidity("Không tìm thấy mã căn. Thử mã khác hoặc chọn trực tiếp trên bảng."); $("unitQuery").reportValidity(); return; }
    var id = matches[0]; only = units[id][0];
    history.replaceState(null, "", location.pathname+location.search+"#toa-" + slug(only)); if (last) render(last);
    if (!canViewDetails(id)) {
      var message = (units[id][7] || id) + " - " + LBL[units[id][4]][0] + ". Chỉ căn còn trống mới xem được chi tiết.";
      $("findStatus").textContent = message; notify(message); return;
    }
    $("findStatus").textContent = "Đã tìm thấy " + (units[id][7] || id);
    var cell = document.querySelector('.c[data-id="' + CSS.escape(id) + '"]');
    if (cell) { cell.scrollIntoView({block:"center",inline:"nearest"}); cell.focus({preventScroll:true}); if (isAdmin) openPanel(id); else cell.click(); }
  });
  $("unitQuery").addEventListener("input", function(){ this.setCustomValidity(""); });
  document.addEventListener("visibilitychange", function(){ clearTimeout(timer); if (!document.hidden && !(DEMO && demoPaused)) tick(); });
  tick();
  window.PalmInventory={refresh:tick,accept:acceptSnapshot,manage:function(refresh){adminManaged=true;adminRefresh=refresh;clearTimeout(timer);}};
  if (isAdmin) loadDetails();
})();
</script>
</body>
</html>
