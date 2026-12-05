(function(){'use strict';
const M=window.PalmQuoteMath,$=id=>document.getElementById(id),esc=s=>String(s??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
const fmt=n=>Number.isFinite(n)?Math.round(n).toLocaleString('vi-VN'):'-',pct=n=>(n*100).toLocaleString('vi-VN',{maximumFractionDigits:2})+'%',size=n=>Number.isFinite(n)?n.toLocaleString('vi-VN',{maximumFractionDigits:2})+' m²':'Chưa có';
const params=new URLSearchParams(location.search);let policy=null,stock=[],selected=params.get('can')||'',quote=null,fresh=false,busy=false,failures=0,timer=null,lastSignature='',manualPrice=false,actionBusy=false;
const field=id=>$('q-'+id),message=(text,error=false)=>{field('message').textContent=text;field('message').classList.toggle('error',error);};
function block(){quote=null;document.body.classList.add('quote-blocked');field('download').disabled=true;field('copy').disabled=true;}
function controls(){field('download').disabled=!quote||!fresh||actionBusy;field('copy').disabled=!quote||!fresh||actionBusy;document.body.classList.toggle('quote-blocked',!quote||!fresh);}
function option(list){return list.map((x,i)=>'<option value="'+i+'">'+esc(x.label)+(x.rate?' - '+pct(x.rate):'')+'</option>').join('');}
function defaults(){
 const p=policy.plans.find(p=>p.id===field('plan').value);if(!p)return;
 const early3=policy.event?.early3;
 const early=field('early');
 early.innerHTML=option(p.early);
 early.value=String(p.early.findIndex(x=>x.rate===0));
 const usable=early3 && !p.initialOnly;
 if(usable)early.add(new Option(early3.label+' - '+fmt(early3.amount)+' đ','early3'),early.options[Number(early.value)]);
 const note=field('early-note');
 note.hidden=!usable;
 note.textContent=usable?'GĐ3 dành cho hồ sơ booking từ '+displayDate(early3.start)+' đến '+displayDate(early3.end)+'. Chọn khi đã đối chiếu hồ sơ.':'';
 field('other').disabled=!p.otherAllowed||p.initialOnly;if(!p.otherAllowed||p.initialOnly)field('other').value='0';field('other-note').hidden=p.otherAllowed||p.initialOnly;
 field('promotions').hidden=p.initialOnly;
 field('plan-note').textContent=p.initialOnly?'Thanh toán 5% khi ký văn bản thỏa thuận, làm tròn xuống triệu đồng.':p.loan?'Lịch thanh toán tách riêng phần khách hàng và phần ngân hàng.':p.limited?'Phương án dành cho rổ đặc biệt theo điều kiện áp dụng.':'Theo tiến độ của phương án trong bảng tính ngày '+policy.sourceDate+'.';
}
function unit(){return stock.find(u=>u.id===selected);}
function choosePlans(){
 const u=unit(),before=field('plan').value,plans=u?M.plansFor(u,policy):[];
 field('plan').innerHTML='<option value="">Chọn phương án</option>'+plans.map(p=>'<option value="'+esc(p.id)+'">'+esc(p.name)+'</option>').join('');
 field('plan').value=plans.some(p=>p.id===before)?before:plans.find(p=>p.id==='standard')?.id||'';defaults();
}
function setPrice(){
 const u=unit(),price=field('nation').value==='nn'?u?.priceNN:u?.priceVN;
 const fromStock=policy.priceSource==='list-before-incentives'&&Number.isFinite(price);
 field('price').readOnly=fromStock;
 if(fromStock){field('price').value=fmt(price);manualPrice=false;field('price-note').textContent='Giá niêm yết theo dữ liệu rổ hàng hiện tại.';}
 else {if(!manualPrice)field('price').value='';field('price-note').textContent=Number.isFinite(price)?'Giá trị thuần trên rổ hàng: '+fmt(price)+'đ. Nhập giá niêm yết trước ưu đãi để tính báo giá.':'Chưa có giá niêm yết của căn cho quốc tịch đã chọn. Nhập giá trước ưu đãi để tính.';}
}
function list(){
 const search=M.norm(field('search').value).replace(/\s/g,''),matching=stock.filter(u=>M.norm(u.id).includes(search)||M.norm(u.name).includes(search));
 const old=field('unit').value,html='<option value="">Chọn căn còn trống</option>'+matching.map(u=>'<option value="'+esc(u.id)+'">'+esc(u.name)+' - '+esc(u.tower)+'</option>').join('');
 if(field('unit').innerHTML!==html)field('unit').innerHTML=html;
 if(matching.some(u=>u.id===selected))field('unit').value=selected;
 else if(selected&&stock.some(u=>u.id===selected)){
  const u=unit(),o=document.createElement('option');o.value=u.id;o.textContent=u.name+' - đang chọn';field('unit').append(o);field('unit').value=selected;
 }else field('unit').value='';
}
function select(id){if(selected!==id)field('programs').querySelectorAll('select').forEach(select=>select.value='');selected=id;manualPrice=false;list();choosePlans();setPrice();
 const url=new URL(location.href);if(id)url.searchParams.set('can',id);else url.searchParams.delete('can');url.searchParams.set('qt',field('nation').value);history.replaceState(null,'',url);render();
}
function row(label,value,css=''){return '<tr class="'+css+'"><td>'+esc(label)+'</td><td class="amount">'+fmt(value)+'</td></tr>';}
const displayDate = value => value ? value.split('-').reverse().join('/') : '';
const dateFields = ['agreement','contract','handover','certificate'];
const contacts = [
 ['customer','Tên khách hàng'],['customer-phone','SĐT khách hàng'],['agency','Đại lý'],
 ['advisor','Chuyên viên tư vấn'],['advisor-phone','SĐT CVTV']
];
const sellerFields=['agency','advisor','advisor-phone'];
const sellerKey='palm-quote-agency-v1';
function quoteMetadata(){
 const milestoneLabels=['Ngày ký TT tài khoản đặc quyền','Ngày ký HĐMB (dự kiến)','Bàn giao dự kiến','Cấp GCN dự kiến'];
 const milestones=dateFields.map((id,i)=>[milestoneLabels[i],displayDate(field(id).value) || (i>=2?'Theo thông báo của CĐT':'')]);
 return [
  {title:'Mốc thời gian', rows:milestones.filter(([,value])=>value)},
  {title:'Khách hàng & đại lý', rows:contacts.map(([id,label])=>[label,field(id).value.trim()]).filter(([,value])=>value)}
 ].filter(group=>group.rows.length);
}
function addDays(value, days){
 if(!value)return '';
 const date=new Date(value+'T00:00:00Z');
 date.setUTCDate(date.getUTCDate()+days);
 return date.toISOString().slice(0,10);
}
function setupMetadata(){
 const agreement=field('agreement'),contract=field('contract');
 agreement.value=field('date').value;
 let suggested=addDays(agreement.value,30);
 contract.value=suggested;
 agreement.addEventListener('input',()=>{
  const next=addDays(agreement.value,30);
  if(contract.value===suggested)contract.value=next;
  suggested=next;
 });
 try{
  const saved=JSON.parse(localStorage.getItem(sellerKey)||'{}');
  for(const id of sellerFields)if(typeof saved?.[id]==='string')field(id).value=saved[id].slice(0,field(id).maxLength);
 }catch{/* Browsers may disable local storage. */}
 for(const id of sellerFields)field(id).addEventListener('input',()=>{
  try{localStorage.setItem(sellerKey,JSON.stringify(Object.fromEntries(sellerFields.map(key=>[key,field(key).value]))));}
  catch{/* The current quote remains usable without storage. */}
 });
}
function documentHTML(u,q){
 const p=q.plan,date=field('date').value,ref='BG-'+date.replace(/-/g,'')+'-'+u.id;
 const schedule=q.schedule.map((r,i)=>'<tr><td>'+esc(r.kind==='pbt'?'PBT':i===q.schedule.length-1&&!p.initialOnly?'Cuối':i+1)+'</td><td>'+esc(r.label)+'</td><td class="percent">'+(r.kind==='pbt'?(q.customMaintenance?'Theo công thức':'2% giá thuần'):pct(r.cust))+'</td><td class="amount">'+fmt(r.customer)+'</td>'+(p.loan?'<td class="percent">'+(r.kind==='pbt'?'-':pct(r.bank))+'</td><td class="amount">'+fmt(r.bankAmount)+'</td>':'')+'<td class="percent">'+(r.kind==='pbt'?'-':pct(r.accumulated))+'</td></tr>').join('');
 const paid=q.schedule.reduce((s,r)=>s+r.customer,0),bank=q.schedule.reduce((s,r)=>s+r.bankAmount,0);
 return '<header class="quote-document-head"><div class="quote-document-title"><img class="quote-document-logo" src="'+esc($('palm-logo').src)+'" alt="Palm River" width="191" height="23"><h2>Bảng báo giá Palm River</h2><p>'+esc(p.name)+'</p></div><div class="quote-ref">Số: '+esc(ref)+'<br>Ngày: '+esc(date.split('-').reverse().join('/'))+'<br>Bảng tính: '+esc(policy.sourceDate)+'</div></header>'+
 quoteMetadata().map(group=>'<section class="quote-section quote-meta-output"><h3>'+esc(group.title)+'</h3><table><tbody>'+group.rows.map(([name,value])=>'<tr><th scope="row">'+esc(name)+'</th><td>'+esc(value)+'</td></tr>').join('')+'</tbody></table></section>').join('')+
 '<div class="quote-unit">'+[['Mã căn',u.name],['Block / Tòa',u.tower],['Loại căn',u.type||'Chưa có'],['View',u.view||'Chưa có'],['DT tim tường / Thông thủy',size(u.gfa)+' / '+size(u.nsa)],['Quốc tịch',field('nation').selectedOptions[0].textContent]].map(([k,v],i)=>'<div><span>'+esc(k)+'</span><b'+(!i?' class="unit-code"':'')+'>'+esc(v)+'</b></div>').join('')+'</div>'+
 (!p.initialOnly?'<section class="quote-section"><h3>Ưu đãi áp dụng</h3><div class="table-scroll" tabindex="0" role="region" aria-label="Chi tiết ưu đãi"><table class="quote-offers"><colgroup><col class="offer-description"><col class="offer-rate"><col class="offer-value"></colgroup><thead><tr><th>Nội dung</th><th class="amount">Tỷ lệ</th><th class="amount">Giá trị (VNĐ)</th></tr></thead><tbody><tr><td>Giá niêm yết chưa VAT, PBT</td><td></td><td class="amount">'+fmt(q.price)+'</td></tr>'+q.offers.map(o=>'<tr><td>'+esc(o.label)+'<small>'+esc(o.detail)+'</small></td><td class="amount">'+(o.rate===null?'-':pct(o.rate))+'</td><td class="amount">'+(o.amount?(o.amount<0?'+ ':'− ')+fmt(Math.abs(o.amount)):'0')+'</td></tr>').join('')+'<tr class="total-row"><td>Tổng ưu đãi chưa VAT</td><td class="amount">'+pct(q.discount/q.price)+'</td><td class="amount">− '+fmt(q.discount)+'</td></tr></tbody></table></div></section>':'')+
 '<section class="quote-section"><h3>'+(p.initialOnly?'Giá trị tạm tính':'Giá trị sau ưu đãi')+'</h3><table><tbody>'+row('Giá trị thuần chưa VAT, PBT',q.net)+row(q.vatLabel,q.vat)+row('Giá trị gồm VAT, chưa phí bảo trì',q.gross,'grand-row')+(p.initialOnly?'':row(q.maintenanceLabel,q.pbt))+row('Đơn giá thuần / m² tim tường',q.net/u.gfa)+row('Đơn giá gồm VAT / m² tim tường',q.gross/u.gfa)+'</tbody></table><p class="quote-words">Bằng chữ (giá trị gồm VAT, chưa PBT): '+esc(M.words(q.gross))+'.</p></section>'+
 '<section class="quote-section"><h3>Tiến độ thanh toán chi tiết</h3><p class="hint">Đơn vị: VNĐ. Phí bảo trì tính riêng, ngoài lũy kế.</p><div class="table-scroll" tabindex="0" role="region" aria-label="Tiến độ thanh toán"><table class="quote-schedule'+(p.loan?' loan':'')+'"><thead><tr><th>Đợt</th><th>Thời gian</th><th class="amount">% '+(p.loan?'KH':'')+'</th><th class="amount">'+(p.loan?'Khách hàng':'Số tiền')+'</th>'+(p.loan?'<th class="amount">% NH</th><th class="amount">Ngân hàng</th>':'')+'<th class="amount">Lũy kế</th></tr></thead><tbody>'+schedule+'<tr class="total-row"><td colspan="3">Tổng thanh toán'+(p.initialOnly?' đợt thỏa thuận':' gồm PBT')+'</td><td class="amount">'+fmt(paid)+'</td>'+(p.loan?'<td></td><td class="amount">'+fmt(bank)+'</td>':'')+'<td></td></tr></tbody></table></div></section>'+
 '<p class="quote-foot">Các ưu đãi theo chính sách do Chủ đầu tư công bố và điều kiện áp dụng của từng chương trình. Giá trị và tiến độ chính thức được ghi nhận tại hợp đồng ký kết. Tiền hiển thị làm tròn đến đồng. '+(p.initialOnly?'Đây là tiến độ đợt ký văn bản thỏa thuận, chưa phải toàn bộ tiến độ hợp đồng.':'Đợt đầu tính trên giá niêm yết gồm VAT và làm tròn xuống triệu đồng; đợt ký HĐMB bù đủ tỷ lệ lũy kế sau ưu đãi.')+'</p>';
}
function render(){
 block();const u=unit();if(!u){$('quote-result').innerHTML='<div class="quote-empty"><h2>'+(selected?'Căn hiện không còn trống':'Chọn căn để xem báo giá')+'</h2><p>'+(selected?'Chọn một căn còn trống khác trong danh sách.':'Bảng giá và tiến độ thanh toán sẽ hiển thị tại đây.')+'</p></div>';return;}
 try{
  if(!field('date').value||!field('date').validity.valid)throw Error('Chọn ngày báo giá hợp lệ.');
  if(dateFields.some(id=>!field(id).validity.valid))throw Error('Kiểm tra lại các mốc thời gian.');
 if(field('agreement').value&&field('contract').value&&field('contract').value<field('agreement').value)throw Error('Ngày ký HĐMB phải từ ngày ký thỏa thuận trở đi.');
 if(!M.plansFor(u,policy).some(p=>p.id===field('plan').value))throw Error('Phương án chưa được áp dụng cho căn này.');
  const q=M.calculate({price:field('price').value,plan:field('plan').value,early:field('early').value,bulk:field('bulk').value,loyalty:field('loyalty').value,programOffers:programChoices(),other:field('other').value},policy);
  const milestones={deposit:field('agreement').value,adjust:field('contract').value};
  q.schedule=q.schedule.map(row=>milestones[row.kind]
    ? {...row,label:row.label+' · '+displayDate(milestones[row.kind])}
    : row);
  quote=q;$('quote-result').innerHTML=documentHTML(u,q);if(fresh)message('');controls();
 }catch(e){$('quote-result').innerHTML='<div class="quote-empty"><h2>'+esc(u.name)+'</h2><p>'+esc(e.message)+'</p></div>';}
}
function programChoices(){
 return Object.fromEntries([...field('programs').querySelectorAll('select')]
  .filter(select=>select.value).map(select=>[select.dataset.program,select.value]));
}
function setEventPolicy(event){
 const chosen=programChoices();
 const container=field('programs');
 policy.event=event;
 container.replaceChildren();
 for(const program of event.programs){
  const label=document.createElement('label');
  label.textContent=program.title;
  label.htmlFor='q-program-'+program.id;
  const select=document.createElement('select');
  select.id=label.htmlFor;
  select.dataset.program=program.id;
  select.add(new Option('Không áp dụng',''));
  for(const offer of program.offers){
   const discount=offer.rate===null ? fmt(offer.amount)+' đ' : pct(offer.rate);
   const name=offer.label==='Mức áp dụng' ? discount : offer.label+' - '+discount;
   select.add(new Option(name,offer.id));
  }
  if(program.offers.some(offer=>offer.id===chosen[program.id]))select.value=chosen[program.id];
  container.append(label,select);
 }
}
async function refresh(){
 if(busy||document.hidden)return false;busy=true;field('retry').disabled=true;clearTimeout(timer);
 try{
  const response=await fetch('data.php?quote_formula=1&t='+Date.now(),{cache:'no-store',credentials:'omit',signal:AbortSignal.timeout(20000)});if(!response.ok)throw Error('Không tải được rổ hàng.');
  const snapshot=await response.json(),next=M.units(snapshot),event=snapshot.quote_event;
  if(!event||!Array.isArray(event.programs))throw Error('Không tải được ưu đãi hiện hành.');
  const formula=snapshot.quote_formula;
  if(!formula||!formula.compiled)throw Error('Không tải được công thức giá.');
  const signature=JSON.stringify([snapshot.version,next,event,formula]);
  policy.formula=formula;
  if(JSON.stringify(policy.event)!==JSON.stringify(event))setEventPolicy(event);
  stock=next;fresh=true;failures=0;
  if(signature!==lastSignature){lastSignature=signature;list();if(unit()){const previousPlan=field('plan').value,previousEarly=field('early').value;choosePlans();if(previousPlan===field('plan').value&&[...field('early').options].some(o=>o.value===previousEarly))field('early').value=previousEarly;setPrice();}render();}
  controls();field('sync').textContent='Đồng bộ '+new Date((snapshot.server_time||Date.now()/1000)*1000).toLocaleTimeString('vi-VN',{hour12:false});return true;
 }catch(e){fresh=false;failures++;controls();field('sync').textContent='Mất kết nối - tạm ngừng xuất báo giá';message('Chưa kiểm tra được trạng thái và giá hiện tại. Bấm Làm mới dữ liệu để thử lại.',true);return false;}
 finally{busy=false;field('retry').disabled=false;if(!document.hidden)timer=setTimeout(refresh,Math.min(5000*2**Math.min(failures,3),40000));}
}
function shareText(){const u=unit(),q=quote;return ['BẢNG BÁO GIÁ PALM RIVER',u.name+' - '+u.tower,q.plan.name,'Quốc tịch: '+field('nation').selectedOptions[0].textContent,'Giá niêm yết chưa VAT/PBT: '+fmt(q.price)+' VNĐ',...q.offers.map(o=>o.label+': '+o.detail+' - '+(o.rate===null?'':pct(o.rate)+' - ')+(o.amount<0?'Tăng '+fmt(-o.amount):fmt(o.amount))+' VNĐ'),'Giá thuần sau ưu đãi: '+fmt(q.net)+' VNĐ','VAT: '+fmt(q.vat)+' VNĐ','Giá gồm VAT, chưa PBT: '+fmt(q.gross)+' VNĐ','Phí bảo trì: '+fmt(q.pbt)+' VNĐ','TIẾN ĐỘ THANH TOÁN',...q.schedule.map((r,i)=>(r.kind==='pbt'?'PBT':'Đợt '+(i+1))+': '+r.label+' - KH '+fmt(r.customer)+' VNĐ'+(q.plan.loan?' / NH '+fmt(r.bankAmount)+' VNĐ':'')),...quoteMetadata().flatMap(group=>[group.title,...group.rows.map(([key,value])=>key+': '+value)]),'Ngày: '+field('date').value.split('-').reverse().join('/'),'Chính sách và điều kiện áp dụng theo Chủ đầu tư.'].join('\n');}
async function action(type){
 if(actionBusy)return;actionBusy=true;controls();
 try{while(busy)await new Promise(resolve=>setTimeout(resolve,80));if(!await refresh())return;render();if(!quote||!fresh)throw Error('Kiểm tra lại căn, giá và lựa chọn ưu đãi.');
 if(type==='pdf'){
 const payload=()=>({unit:unit(),quote,nationality:field('nation').selectedOptions[0].textContent,date:field('date').value,metadata:quoteMetadata(),policyDate:policy.sourceDate,words:M.words(quote.gross),logo:$('palm-logo').src});
 const data=payload(),signature=JSON.stringify(data);field('download').textContent='Đang tạo PDF...';field('download').setAttribute('aria-busy','true');message('Đang tạo file PDF...');
 await window.PalmQuotePDF.download(data,async()=>{if(!await refresh())return false;render();return !!quote&&fresh&&signature===JSON.stringify(payload());});message('Đã tạo file PDF. Kiểm tra mục tải xuống của trình duyệt.');
 }
 else {const text=shareText();try{await navigator.clipboard.writeText(text);message('Đã sao chép. Bạn có thể dán vào Zalo.');}catch(e){const a=document.createElement('textarea');a.value=text;a.setAttribute('readonly','');document.body.append(a);a.select();const copied=document.execCommand('copy');a.remove();if(!copied)throw Error('Trình duyệt chưa cho sao chép. Cho phép quyền clipboard rồi thử lại.');message('Đã sao chép. Bạn có thể dán vào Zalo.');}}
 }catch(e){message(e.message,true);}finally{actionBusy=false;field('download').textContent='Tải PDF';field('download').removeAttribute('aria-busy');controls();}
}
async function init(){
 const now=new Date(),vn=new Date(now.toLocaleString('en-US',{timeZone:'Asia/Ho_Chi_Minh'}));field('date').value=vn.getFullYear()+'-'+String(vn.getMonth()+1).padStart(2,'0')+'-'+String(vn.getDate()).padStart(2,'0');
 setupMetadata();
 field('nation').value=params.get('qt')==='nn'?'nn':'vn';
 try{const r=await fetch('quote-policy-r12.json?v=20261123-1',{cache:'no-store',signal:AbortSignal.timeout(20000)});if(!r.ok)throw Error('Không tải được phương án báo giá.');policy=await r.json();if(!Array.isArray(policy.plans)||policy.plans.length!==8)throw Error('Dữ liệu phương án chưa hợp lệ.');
 field('bulk').innerHTML=option(policy.bulk);field('loyalty').innerHTML=option(policy.loyalty);field('loyalty').value=String(policy.loyalty.findIndex(x=>x.rate===0));
 field('search').oninput=list;field('unit').onchange=()=>select(field('unit').value);field('plan').onchange=()=>{defaults();render();};
 field('nation').onchange=()=>{manualPrice=false;setPrice();const url=new URL(location.href);url.searchParams.set('qt',field('nation').value);history.replaceState(null,'',url);render();};
 field('form').onsubmit=e=>e.preventDefault();field('form').addEventListener('input',e=>{if(e.target===field('search'))return;if(e.target===field('price'))manualPrice=true;render();});field('form').addEventListener('change',e=>{if(e.target!==field('unit')&&e.target!==field('plan')&&e.target!==field('nation'))render();});
 field('price').addEventListener('blur',()=>{const n=M.moneyInput(field('price').value);if(Number.isFinite(n))field('price').value=fmt(n);});
 field('download').onclick=()=>action('pdf');field('copy').onclick=()=>action('copy');field('retry').onclick=refresh;
 document.addEventListener('visibilitychange',()=>{clearTimeout(timer);if(document.hidden){fresh=false;controls();}else refresh();});
 await refresh();
 }catch(e){block();message(e.message+' Tải lại trang để thử lại.',true);field('sync').textContent='Chưa tải được phương án';field('retry').onclick=()=>location.reload();}
}
init();
})();
