"""Liệt kê post FB/IG mới (N ngày) chưa có ad trong account. In tóm tắt."""
import sys, json, time
from palm_api import *
DAYS = int(sys.argv[1]) if len(sys.argv) > 1 else 3
since = int(time.time()) - DAYS*86400
PAGE = ENV['META_PAGE_ID']; IG = '17841436803626242'
# page token
acc, err = meta_all('me/accounts', {'fields': 'id,name,access_token'})
ptok = next((a['access_token'] for a in acc if a['id'] == PAGE), None)
print('page token:', 'có' if ptok else f'KHÔNG ({err})')
# ads in account -> story ids / ig media ids
ads, err = meta_all(f'{ACT}/ads', {'fields': 'id,name,effective_status,campaign_id,adset_id,creative{effective_object_story_id,object_story_id,effective_instagram_media_id,source_instagram_media_id,call_to_action_type}', 'limit': 200}, limit=5000)
if err: print('ads err', err)
used = set()
for a in ads:
    c = a.get('creative', {})
    for k in ('effective_object_story_id', 'object_story_id', 'effective_instagram_media_id', 'source_instagram_media_id'):
        if c.get(k): used.add(str(c[k]))
print('tổng ad:', len(ads))
json.dump(ads, open('/tmp/palm_ads.json' if False else 'out_ads.json', 'w'))
# FB posts
r = json.load(urllib.request.urlopen(f'https://graph.facebook.com/{GV}/{PAGE}/posts?' + urllib.parse.urlencode({'access_token': ptok or ENV['META_ACCESS_TOKEN'], 'fields': 'id,created_time,message,permalink_url,call_to_action,is_published,attachments{media_type,type}', 'since': since, 'limit': 50}), timeout=60))
print(f'\n== FB posts {DAYS} ngày ==')
for p in r.get('data', []):
    att = (p.get('attachments', {}).get('data') or [{}])[0]
    cta = p.get('call_to_action', {}).get('type')
    print(p['id'], p['created_time'][:16], att.get('type'), 'CTA=' + str(cta), 'ADS' if p['id'] in used else 'CHƯA AD', '|', (p.get('message') or '').split('\n')[0][:70])
# IG media
r = meta(f'{IG}/media', {'fields': 'id,timestamp,media_type,media_product_type,caption,permalink', 'limit': 30})
print(f'\n== IG media {DAYS} ngày ==', r.get('error', {}).get('message', ''))
for m in r.get('data', []):
    if time.mktime(time.strptime(m['timestamp'][:19], '%Y-%m-%dT%H:%M:%S')) - time.timezone < since: continue
    print(m['id'], m['timestamp'][:16], m.get('media_product_type'), m.get('media_type'), 'ADS' if m['id'] in used else 'CHƯA AD', '|', (m.get('caption') or '').split('\n')[0][:70])
