/* Palm River quote calculations. Rules extracted from workbook 261112. */
(function(root){'use strict';
const norm=s=>String(s??'').normalize('NFD').replace(/[\u0300-\u036f]/g,'').replace(/đ/g,'d').toLowerCase();
function moneyInput(value){
 const s=String(value??'').trim();
 if(!/^(?:\d+|\d{1,3}(?:[.,\s]\d{3})+)$/.test(s))return NaN;
 const n=Number(s.replace(/[.,\s]/g,''));return Number.isSafeInteger(n)&&n>0?n:NaN;
}
function area(value){const m=String(value??'').replace(/\s*m[²2].*$/i,'').trim().replace(',','.');return /^\d+(?:\.\d+)?$/.test(m)?Number(m):NaN;}
function units(snapshot){
 if(!snapshot?.ok||!Array.isArray(snapshot.units)||!Array.isArray(snapshot.cols)||!snapshot.rows)throw Error('Dữ liệu rổ hàng chưa hợp lệ.');
 return snapshot.units.filter(u=>u[4]==='a').map(u=>{
  const values=snapshot.rows[u[3]]||[],fields={};snapshot.cols.forEach((c,i)=>fields[norm(c)]=values[i]);
  const lookup=pattern=>{const k=Object.keys(fields).find(k=>pattern.test(k));return k?fields[k]:'';};
  return {id:u[3],name:u[7]||u[3],tower:u[0],floor:u[1],type:lookup(/^loai can/),view:lookup(/^view/),gfa:area(lookup(/dt tim tuong/)),nsa:area(lookup(/dt thong thuy/)),priceVN:moneyInput(lookup(/gia tri thuan vn/)),priceNN:moneyInput(lookup(/gia tri thuan nn/)),limited:lookup(/^ro dac biet$/)==='Có'};
 });
}
function plansFor(unit,policy){const special=unit.limited||(policy.limitedScope==='duplex-penthouse'&&/duplex|penthouse/.test(norm(unit.type)));return policy.plans.filter(p=>p.limited?special:p.regularOnly?!special:true);}
function evaluate(tokens, values, label){
 const stack=[];
 for(const token of tokens){
  if(typeof token==='number')stack.push(token);
  else if(Object.hasOwn(values,token))stack.push(values[token]);
  else if(token==='neg')stack.push(-stack.pop());
  else {
   const right=stack.pop(),left=stack.pop();
   switch(token){
    case '+': stack.push(left+right); break;
    case '-': stack.push(left-right); break;
    case '*': stack.push(left*right); break;
    case '/': stack.push(left/right); break;
    default: throw Error('Công thức không hợp lệ: '+label+'.');
   }
  }
  if(!Number.isFinite(stack.at(-1)))throw Error('Kết quả không hợp lệ: '+label+'. Kiểm tra công thức giá.');
 }
 const amount=stack[0];
 if(stack.length!==1||Math.abs(amount)>Number.MAX_SAFE_INTEGER)throw Error('Kết quả vượt giới hạn: '+label+'.');
 return amount;
}
function calculate(input,policy){
 const plan=policy.plans.find(p=>p.id===input.plan);if(!plan)throw Error('Chọn phương án tài chính.');
 const price=moneyInput(input.price);if(!Number.isFinite(price))throw Error('Nhập giá niêm yết hợp lệ, bằng số nguyên VNĐ.');
 const pick=(list,index)=>{const x=list[Number(index)];if(!x)throw Error('Lựa chọn ưu đãi không hợp lệ.');return x;};
 const early3 = !plan.initialOnly && input.early === 'early3' ? policy.event?.early3 : null;
 if(!plan.initialOnly && input.early === 'early3' && !early3)throw Error('Early Birds GĐ3 hiện không áp dụng.');
 const early=early3 || pick(plan.early,plan.initialOnly && input.early === 'early3' ? plan.early.findIndex(x=>x.rate===0) : input.early);
 const bulk=pick(policy.bulk,input.bulk),loyalty=pick(policy.loyalty,input.loyalty);
 const gift=early3?.amount ?? 0,other=Number(input.other||0)/100;
 if(!Number.isSafeInteger(gift)||gift<0||!Number.isFinite(other)||other<0||other>=1)throw Error('Ưu đãi không hợp lệ.');
 if(!plan.otherAllowed&&other)throw Error('Phương án này không cộng ưu đãi khác theo bảng tính.');
 if(gift>=price)throw Error('Giá niêm yết phải lớn hơn giá trị quà tặng.');
 const formulas=plan.initialOnly?{}:policy.formula?.compiled??{};
 const values={gia_niem_yet:price,giam_iphone:gift,ty_le_vat:policy.vat,ty_le_bao_tri:policy.maintenance};
 const resolve=(key,fallback,label)=>formulas[key]?evaluate(formulas[key],values,label):fallback;
 const base=resolve('base',price-gift,'Giá cơ sở');
 if(base<0)throw Error('Giá cơ sở tính chiết khấu phải từ 0 trở lên.');
 values.gia_co_so=base;
 const choices=input.programOffers ?? {};
 const programRows=Object.entries(choices).map(([id, offerId])=>{
  const program=policy.event?.programs.find(item=>item.id===id);
  const offer=program?.offers.find(item=>item.id===offerId);
  if(!offer)throw Error('Chương trình ưu đãi không còn hiệu lực.');
  return {label:program.title,detail:offer.label,rate:offer.rate,amount:offer.amount ?? base*offer.rate};
 });
 const offers=plan.initialOnly?[]:[
  {label:'Theo phương án tài chính',detail:plan.name,rate:plan.discount,amount:base*plan.discount},
  {label:'Ưu đãi Early Birds',detail:early.label,rate:early3?null:early.rate,amount:early3?gift:base*early.rate},
  {label:'Khách hàng đăng ký sỉ',detail:bulk.label,rate:bulk.rate,amount:base*bulk.rate},
  {label:'Khách hàng thân thiết',detail:loyalty.label,rate:loyalty.rate,amount:base*loyalty.rate},
  ...programRows,
  {label:'Ưu đãi khác',detail:other?'Theo tỷ lệ đã nhập':'Không áp dụng',rate:other,amount:base*other}
 ];
 const offerDiscount=offers.reduce((s,o)=>s+o.amount,0);
 if(offerDiscount>=price)throw Error('Tổng ưu đãi phải nhỏ hơn giá niêm yết.');
 values.tong_uu_dai=offerDiscount;
 const net=resolve('net',price-offerDiscount,'Giá thuần');
 if(net<=0||net>price)throw Error('Giá thuần phải lớn hơn 0 và tối đa bằng giá niêm yết.');
 const adjustment=(price-offerDiscount)-net;
 if(adjustment)offers.push({label:'Điều chỉnh theo công thức',detail:'Chênh lệch giá thuần',rate:null,amount:adjustment});
 const discount=adjustment?price-net:offerDiscount;
 values.gia_thuan=net;
 const vatAmount=resolve('vat',net*policy.vat,'Thuế VAT');
 const vat=plan.roundVat?Math.round(vatAmount):vatAmount;
 values.tien_vat=vatAmount;
 const gross=net+vat;
 const pbt=plan.initialOnly?0:resolve('maintenance',net*policy.maintenance,'Phí bảo trì');
 if(vatAmount<0||pbt<0||gross+pbt>Number.MAX_SAFE_INTEGER)throw Error('Kiểm tra VAT, phí bảo trì và tổng giá trị.');
 let accumulated=0,paid=0;
 const schedule=plan.rows.map(r=>{
  const pbtRow=r.kind==='pbt';if(!pbtRow)accumulated+=r.cust+r.bank;
  const bank=pbtRow?0:gross*r.bank;
  const customer=pbtRow?pbt:r.kind==='deposit'?Math.floor((plan.initialOnly?gross:price*1.1)*r.cust/1000000)*1000000:r.kind==='adjust'?accumulated*gross-paid-bank:gross*r.cust;
  if(customer<-.01)throw Error('Giá/ưu đãi khiến đợt ký HĐMB âm. Kiểm tra lại lựa chọn.');
  if(!pbtRow)paid+=customer+bank;
  return {...r,customer,bankAmount:bank,accumulated};
 });
 const vatLabel=formulas.vat?'Thuế VAT':'Thuế VAT (10%)';
 const maintenanceLabel=formulas.maintenance?'Phí bảo trì':'Phí bảo trì (2% giá trị thuần)';
 return {plan,price,offers,discount,net,vat,gross,pbt,vatLabel,maintenanceLabel,
  customMaintenance:!!formulas.maintenance,schedule,total:gross+pbt,initialPayment:schedule[0].customer};
}
function words(value){
 const a=['không','một','hai','ba','bốn','năm','sáu','bảy','tám','chín'];
 function three(n,full){const h=Math.floor(n/100),t=Math.floor(n/10)%10,u=n%10;let s=[];if(h||full)s.push(a[h],'trăm');if(t>1)s.push(a[t],'mươi');else if(t===1)s.push('mười');else if(u&&(h||full))s.push('lẻ');if(u)s.push(u===1&&t>1?'mốt':u===5&&t>0?'lăm':a[u]);return s.join(' ');}
 let n=Math.round(value);if(!Number.isSafeInteger(n)||n<0)return '';if(!n)return 'Không đồng';
 let groups=[],i=0;while(n){groups.push(n%1000);n=Math.floor(n/1000);}
 const names=['','nghìn','triệu','tỷ','nghìn tỷ','triệu tỷ'];let out=[];for(i=groups.length-1;i>=0;i--)if(groups[i])out.push(three(groups[i],i<groups.length-1),names[i]);
 const s=out.filter(Boolean).join(' ');return s[0].toUpperCase()+s.slice(1)+' đồng';
}
const api={norm,moneyInput,area,units,plansFor,calculate,words};root.PalmQuoteMath=api;if(typeof module!=='undefined'&&module.exports)module.exports=api;
})(typeof window!=='undefined'?window:globalThis);
