"""Report: ngân sách + post đang chạy + like/view mỗi post (FB/IG/TikTok). Ghi out_report.json."""
import json, sys
from palm_api import *
out = {}
# Meta campaigns
camps, err = meta_all(ACT + '/campaigns', {'fields': 'id,name,objective,effective_status,daily_budget,lifetime_budget', 'filtering': [{'field': 'effective_status', 'operator': 'IN', 'value': ['ACTIVE']}]})
adsets, err2 = meta_all(ACT + '/adsets', {'fields': 'id,name,campaign_id,daily_budget,effective_status', 'filtering': [{'field': 'effective_status', 'operator': 'IN', 'value': ['ACTIVE']}]}, 2000)
ins_today = meta(ACT + '/insights', {'level': 'campaign', 'date_preset': 'today', 'fields': 'campaign_id,spend', 'limit': 200}).get('data', [])
spend_today = {r['campaign_id']: float(r['spend']) for r in ins_today}
out['camps'] = []
for c in camps:
    ab = sum(int(a.get('daily_budget') or 0) for a in adsets if a['campaign_id'] == c['id'])
    out['camps'].append({'id': c['id'], 'name': c['name'], 'obj': c['objective'], 'cbo': int(c.get('daily_budget') or 0), 'adset_sum': ab, 'n_adsets': sum(1 for a in adsets if a['campaign_id'] == c['id']), 'spend_today': spend_today.get(c['id'], 0)})
# Active ads + lifetime insights
ads, err3 = meta_all(ACT + '/ads', {'fields': 'id,name,campaign_id,creative{effective_object_story_id,effective_instagram_media_id,object_story_id}', 'filtering': [{'field': 'effective_status', 'operator': 'IN', 'value': ['ACTIVE', 'PENDING_REVIEW', 'IN_PROCESS']}]}, 3000)
ins, err4 = meta_all(ACT + '/insights', {'level': 'ad', 'date_preset': 'maximum', 'fields': 'ad_id,spend,reach,impressions,actions', 'filtering': [{'field': 'ad.effective_status', 'operator': 'IN', 'value': ['ACTIVE', 'PENDING_REVIEW', 'IN_PROCESS']}]}, 3000)
im = {r['ad_id']: r for r in ins}
out['ads'] = []
for a in ads:
    r = im.get(a['id'], {}); act = {x['action_type']: float(x['value']) for x in r.get('actions', [])}
    cr = a.get('creative', {})
    out['ads'].append({'id': a['id'], 'name': a['name'], 'camp': a['campaign_id'], 'story': cr.get('effective_object_story_id') or cr.get('object_story_id'), 'spend': float(r.get('spend', 0)), 'reach': int(r.get('reach', 0)), 'impr': int(r.get('impressions', 0)), 'react': act.get('post_reaction', 0), 'like': act.get('like', 0), 'vv': act.get('video_view', 0), 'eng': act.get('post_engagement', 0)})
out['errs'] = [e for e in (err, err2, err3, err4) if e]
json.dump(out, open('out_report.json', 'w'), ensure_ascii=False, indent=1)
print(len(camps), 'camps', len(adsets), 'adsets', len(ads), 'ads', 'errs', out['errs'])
