/* Palm River booking. Private tokens stay in this browser and URL fragment only. */
(function(){'use strict';
const $=s=>document.querySelector(s),esc=s=>String(s??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
const status={pending:'Chờ duyệt',approved:'Đã duyệt - Đang giữ chỗ',rejected:'Từ chối',cancelled:'Đã hủy',expired:'Hết hạn'};
const date=s=>s?new Date(Number(s)*1000).toLocaleString('vi-VN',{hour12:false}):'-';
const api='booking-api.php';let csrf='',logged=false,username='',adminData=null,adminBusy=false;
const rand=n=>[...crypto.getRandomValues(new Uint8Array(n))].map(x=>x.toString(16).padStart(2,'0')).join('');
async function request(action,data){const options={credentials:'same-origin',cache:'no-store',headers:{}};let url=api+'?action='+encodeURIComponent(action);if(data!==undefined){options.method='POST';options.headers={'Content-Type':'application/json','X-CSRF-Token':csrf};options.body=JSON.stringify({...data,action});}const r=await fetch(url,options),j=await r.json();if(!r.ok||!j.ok)throw new Error(j.error||'Không thể xử lý. Vui lòng thử lại.');return j;}
async function session(){const s=await request('session');csrf=s.csrf;logged=s.admin;username=s.username||'';return s;}
function message(el,text,error=false){el.className='bk-message'+(error?' error':'');el.textContent=text;}
function saved(){try{return JSON.parse(localStorage.getItem('palm-booking-requests')||'[]').filter(x=>x&&x.id&&x.token);}catch{return[];}}
function remember(x){try{localStorage.setItem('palm-booking-requests',JSON.stringify([x,...saved().filter(y=>y.id!==x.id)].slice(0,30)));}catch{}}
function trackingUrl(id,token){return new URL('booking-status.html',location.href).href+'#'+id+'.'+token;}
window.PalmBooking={inventory(){}};
function publicSetup(){
 if(!$('#findUnit')||document.body.dataset.booking==='admin')return;
 const icon=(body)=>'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">'+body+'</svg>';
 const icons={search:icon('<circle cx="10.5" cy="10.5" r="6.5"/><path d="m16 16 4.5 4.5"/>'),info:icon('<circle cx="12" cy="12" r="9"/><path d="M12 11v6"/><path d="M12 7h.01"/>'),refresh:icon('<path d="M20 7v5h-5"/><path d="M4 17v-5h5"/><path d="M6.1 7a7 7 0 0 1 11.6-1L20 9M4 15l2.3 3A7 7 0 0 0 17.9 17"/>')};
 const tools=document.querySelector('.board-tools'),search=$('#findUnit button[type=submit]');tools.classList.add('inventory-toolbar');search.innerHTML=icons.search+'<span class="inventory-button-label">Tìm</span>';search.setAttribute('aria-label','Tìm căn');search.title='Tìm căn';
 const actions=document.createElement('div');actions.className='inventory-tools-actions';actions.innerHTML='<button type="button" id="inventory-help" class="inventory-icon-button" title="Chú giải trạng thái căn" aria-label="Chú giải trạng thái căn" aria-expanded="false" aria-controls="inventory-legend">'+icons.info+'<span class="inventory-button-label">Chú giải</span></button><button type="button" id="inventory-refresh" class="inventory-icon-button" aria-label="Làm mới bảng hàng" title="Làm mới bảng hàng">'+icons.refresh+'<span class="inventory-button-label">Làm mới</span></button>';tools.append(actions);
 const legend=document.createElement('div');legend.id='inventory-legend';legend.className='inventory-legend';legend.hidden=true;legend.setAttribute('role','region');legend.setAttribute('aria-label','Chú giải trạng thái căn');legend.innerHTML='<b>Trạng thái căn</b>'+[['a','Còn trống - xem thông tin căn'],['b','Đang giữ chỗ'],['l','Chưa mở']].map(([c,t])=>'<span><i class="legend-dot '+c+'" aria-hidden="true"></i>'+t+'</span>').join('');tools.append(legend);
 const help=$('#inventory-help'),closeLegend=(restore=false)=>{legend.hidden=true;help.setAttribute('aria-expanded','false');if(restore)help.focus();};
 help.onclick=()=>{const show=legend.hidden;legend.hidden=!show;help.setAttribute('aria-expanded',String(show));};
 document.addEventListener('keydown',e=>{if(e.key==='Escape'&&!legend.hidden)closeLegend(true);});
 document.addEventListener('click',e=>{if(!legend.hidden&&!legend.contains(e.target)&&!help.contains(e.target))closeLegend();});
 $('#inventory-refresh').onclick=async()=>{const b=$('#inventory-refresh');b.disabled=true;b.setAttribute('aria-busy','true');try{await window.PalmInventory?.refresh();}finally{b.disabled=false;b.removeAttribute('aria-busy');}};
}

async function statusInit(){let token='',id='';const raw=location.hash.slice(1);if(raw){[id,token]=raw.split('.');try{sessionStorage.setItem('palm-booking-tracking',JSON.stringify({id,token}));}catch{}}else try{({id,token}=JSON.parse(sessionStorage.getItem('palm-booking-tracking')||'{}'));}catch{}
 const root=$('#bk-status-body'),button=$('#bk-check-status'),msg=$('#bk-status-msg'),sync=$('#bk-status-sync');if(!id||!token){root.innerHTML='<div class="bk-empty"><h2>Cần link theo dõi booking</h2><p>Mở link riêng đã nhận sau khi gửi đăng ký để xem trạng thái.</p></div>';button.hidden=true;return;}
 await session();let busy=false,timer=null,signature='',failures=0;
 async function update(){if(busy||document.hidden)return;busy=true;button.disabled=true;button.setAttribute('aria-busy','true');try{const j=await request('status',{id,token}),b=j.booking,sig=JSON.stringify(b);if(sig!==signature){signature=sig;root.innerHTML='<span class="bk-status '+b.status+'">'+esc(status[b.status])+'</span><h2 class="bk-tracking-unit">'+esc(b.unit_id)+'</h2><p class="bk-meta">'+esc(b.id)+'</p><dl class="bk-record-fields">'+[['Đăng ký',date(b.created_at)],['Duyệt lúc',date(b.approved_at)],['Giữ đến',date(b.expires_at)]].map(([k,v])=>'<dt>'+esc(k)+'</dt><dd>'+esc(v)+'</dd>').join('')+'</dl><p class="bk-tracking-explanation">'+(b.status==='pending'?'Yêu cầu đang chờ xét duyệt. Căn chưa được xác nhận giữ chỗ.':b.status==='approved'?'Căn đang được giữ cho yêu cầu này đến thời hạn trên.':'Yêu cầu đã kết thúc. Bạn có thể chọn một căn còn trống trên bảng hàng.')+'</p>';}failures=0;message(msg,'');sync.textContent='Đã kiểm tra '+new Date().toLocaleTimeString('vi-VN',{hour12:false});}catch(e){failures++;if(!signature)root.innerHTML='<p class="bk-meta">Chưa tải được trạng thái yêu cầu.</p>';message(msg,e.message,true);}finally{busy=false;button.disabled=false;button.removeAttribute('aria-busy');clearTimeout(timer);if(!document.hidden)timer=setTimeout(update,Math.min(15000*Math.pow(2,Math.min(failures,2)),60000));}}
 button.onclick=update;document.addEventListener('visibilitychange',()=>{clearTimeout(timer);if(!document.hidden)update();});await update();
}
document.addEventListener('DOMContentLoaded',()=>{if(document.body.dataset.booking==='status')statusInit().catch(e=>message($('#bk-status-msg'),e.message,true));else publicSetup();});

})();
