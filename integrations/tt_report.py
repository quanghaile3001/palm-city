import json
from palm_api import *
gs=[];page=1
while True:
    r=tt('smart_plus/adgroup/get',{'advertiser_id':ADV,'page':page,'page_size':100,'fields':['adgroup_id','adgroup_name','operation_status','secondary_status','budget','budget_mode','campaign_id']})
    d=r.get('data',{}); gs+=d.get('list',[])
    if page>=d.get('page_info',{}).get('total_page',1): break
    page+=1
on=[g for g in gs if g.get('operation_status')=='ENABLE']
ids=[g['adgroup_id'] for g in on]
rows=[]
for i in range(0,len(ids),100):
    rep=tt('report/integrated/get',{'advertiser_id':ADV,'report_type':'BASIC','data_level':'AUCTION_ADGROUP','dimensions':['adgroup_id'],'metrics':['spend','impressions','reach','likes','video_play_actions','video_watched_6s','comments','shares'],'query_lifetime':True,'page_size':200,'filtering':[{'field_name':'adgroup_ids','filter_type':'IN','filter_value':json.dumps(ids[i:i+100])}]})
    if rep.get('code'): print(rep.get('message'))
    rows+=rep.get('data',{}).get('list',[])
today=tt('report/integrated/get',{'advertiser_id':ADV,'report_type':'BASIC','data_level':'AUCTION_ADVERTISER','dimensions':['advertiser_id'],'metrics':['spend'],'start_date':'2026-12-02','end_date':'2026-12-02'})
m={r['dimensions']['adgroup_id']:r['metrics'] for r in rows}
# ad names
names={}
for i in range(0,len(ids),20):
    r=tt('smart_plus/ad/get',{'advertiser_id':ADV,'filtering':{'adgroup_ids':ids[i:i+20]},'page_size':100})
    for a in r.get('data',{}).get('list',[]): names.setdefault(a['adgroup_id'],a.get('ad_name'))
out=[{'id':g['adgroup_id'],'name':g['adgroup_name'],'ad':names.get(g['adgroup_id']),'st':g.get('secondary_status'),'budget':g.get('budget'),'mode':g.get('budget_mode'),**m.get(g['adgroup_id'],{})} for g in on]
json.dump({'groups':out,'today':today.get('data',{}).get('list'),'n_all':len(gs)},open('out_tt_report.json','w'),ensure_ascii=False,indent=1)
print(len(gs),'groups',len(on),'enabled; today',today.get('data',{}).get('list'), today.get('message'))
for o in sorted(out,key=lambda x:-float(x.get('spend') or 0)): print(o['ad'],o['st'],o['budget'],o.get('spend'),o.get('likes'),o.get('video_play_actions'))
