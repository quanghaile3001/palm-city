const M=require('./live/quote-math-r12-8.js');const fs=require('fs');
const policy=JSON.parse(fs.readFileSync('./live/quote-policy-r12.json','utf8'));
const offers=[['can-ho-duoi-100','Căn hộ thường dưới 100 m²',236e6],['can-ho-tren-100','x',356e6],['garden-duoi-100','x',268e6],['garden-tren-100','x',468e6],['penthouse','Penthouse',2.5e9]].map(([id,label,amount])=>({id,label,amount,rate:null}));
policy.event={revision:1,title:'t',offers:[],programs:[{id:'tiered-trai-nghiem-261205',title:'Ưu đãi đặc quyền trải nghiệm',offers}],early3:null};
policy.formula={revision:0,compiled:{}};
const r2=x=>Math.round(x);
const cases=[['standard',8e9,'can-ho-duoi-100'],['loan',12e9,'can-ho-tren-100'],['special',9e9,'can-ho-duoi-100'],['fast',10e9,'can-ho-tren-100'],['limited-special',60e9,'penthouse'],['limited-fast1',62467644898,'penthouse'],['limited-fast2',30e9,'garden-tren-100']];
for(const [plan,price,off] of cases){
 const p=policy.plans.find(x=>x.id===plan);const exp=offers.find(o=>o.id===off).amount;
 let q;try{q=M.calculate({price:String(price),plan,early:p.early.length-1,bulk:0,loyalty:policy.loyalty.length-1,programOffers:{'tiered-trai-nghiem-261205':off},other:'0'},policy);}catch(e){console.log(plan,'ERR',e.message);continue}
 const xlNet=price-p.discount*price-exp; const xlVat=p.roundVat?Math.round(xlNet*0.1):xlNet*0.1;
 console.log(plan.padEnd(16),'net',q.net,'excel',xlNet,q.net===xlNet?'OK':'DIFF','| vat',Math.round(q.vat),Math.round(xlVat),'| rows',q.offers.map(o=>o.label+':'+Math.round(o.amount)).filter(s=>!s.endsWith(':0')).join('; '));
}
