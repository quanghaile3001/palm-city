"""Tạo Smart+ adgroup (clone cấu hình 1883365829453218) + Spark ad 1 video. Dùng: tt_create_spark.py <adgroup_name> <item_id> <ad_name> <campaign_id> <interest_ids,comma>"""
import sys, json, datetime, time
from palm_api import *
name, item, adname, camp, ints = sys.argv[1], sys.argv[2], sys.argv[3], sys.argv[4], sys.argv[5].split(',')
src = tt('smart_plus/adgroup/get', {'advertiser_id': ADV, 'filtering': {'adgroup_ids': ['1883365829453218']}})['data']['list'][0]
ts = dict(src['targeting_spec']); ts['interest_category_ids'] = ints; ts.pop('vertical_sensitivity_id', None)
# TikTok schedule_start_time là giờ UTC (không cộng 7), phải >= 15 phút sau thời điểm gửi
start = datetime.datetime.now(datetime.UTC) + datetime.timedelta(minutes=20)
body = {'request_id': str(int(time.time()*1000)), 'advertiser_id': ADV, 'campaign_id': camp, 'adgroup_name': name,
        'budget_mode': 'BUDGET_MODE_DYNAMIC_DAILY_BUDGET', 'budget': 200000, 'schedule_type': 'SCHEDULE_FROM_NOW',
        'schedule_start_time': start.strftime('%Y-%m-%d %H:%M:%S'), 'optimization_goal': 'REACH', 'billing_event': 'CPM',
        'bid_type': 'BID_TYPE_NO_BID', 'pacing': 'PACING_MODE_SMOOTH', 'promotion_type': 'WEBSITE_OR_DISPLAY',
        'placement_type': 'PLACEMENT_TYPE_NORMAL', 'placements': ['PLACEMENT_TIKTOK'], 'frequency': 3, 'frequency_schedule': 7,
        'targeting_optimization_mode': 'MANUAL', 'targeting_spec': ts, 'skip_learning_phase': True,
        'comment_disabled': False, 'share_disabled': False, 'video_download_disabled': False}
r = tt('smart_plus/adgroup/create', body, 'POST'); print('adgroup', r['code'], r['message'], r.get('data'))
gid = (r.get('data') or {}).get('adgroup_id')
if not gid: sys.exit(1)
ad = {'request_id': str(int(time.time()*1000)+1), 'advertiser_id': ADV, 'adgroup_id': gid, 'ad_name': adname,
      'creative_list': [{'creative_info': {'ad_format': 'SINGLE_VIDEO', 'identity_type': 'BC_AUTH_TT', 'identity_id': 'c9e85b30-78d6-53c0-ae99-8920fa26ca1d',
                                           'identity_authorized_bc_id': '7641041878816718849', 'tiktok_item_id': item}}],
      'landing_page_url_list': [{'landing_page_url': 'https://palm-city.com.vn/'}],
      'ad_configuration': {'call_to_action_id': '7710129862492687378',
                           'utm_params': [{'key': 'utm_source', 'value': 'tiktok'}, {'key': 'utm_medium', 'value': 'traffic'}, {'key': 'utm_campaign', 'value': 'palmcity'}, {'key': 'utm_content', 'value': '__CID__'}],
                           'auto_add_rule': {'creator_content_auto_add_toggle': 'DISABLE_AUTO_ADD', 'own_content_auto_add_toggle': 'DISABLE_AUTO_ADD'}}}
r2 = tt('smart_plus/ad/create', ad, 'POST'); print('ad', r2['code'], r2['message'], r2.get('data'))
time.sleep(2)
g = tt('smart_plus/adgroup/get', {'advertiser_id': ADV, 'filtering': {'adgroup_ids': [gid]}})['data']['list'][0]
a = tt('smart_plus/ad/get', {'advertiser_id': ADV, 'filtering': {'adgroup_ids': [gid]}})['data']['list']
print('readback', gid, g['operation_status'], g['secondary_status'], g['budget'], g['targeting_spec']['interest_category_ids'],
      [(x['smart_plus_ad_id'], x['operation_status'], x['secondary_status'], x['creative_list'][0]['creative_info']['tiktok_item_id']) for x in a])
