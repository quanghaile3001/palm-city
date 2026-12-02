"""Canh trần chi TRỌN ĐỜI cho adgroup TikTok: tắt nhóm khi chi >= cap. Dùng: python3 tt_cap_guard.py <adgroup_id>:<cap> ..."""
import sys, json
from palm_api import *
caps = dict((a.split(':')[0], float(a.split(':')[1])) for a in sys.argv[1:])
rep = tt('report/integrated/get', {'advertiser_id': ADV, 'report_type': 'BASIC', 'data_level': 'AUCTION_ADGROUP', 'dimensions': ['adgroup_id'],
         'metrics': ['spend'], 'query_lifetime': True, 'filtering': [{'field_name': 'adgroup_ids', 'filter_type': 'IN', 'filter_value': json.dumps(list(caps))}]})
for row in rep.get('data', {}).get('list', []):
    gid = row['dimensions']['adgroup_id']; s = float(row['metrics']['spend'])
    if s >= caps[gid]:
        r = tt('smart_plus/adgroup/status/update', {'advertiser_id': ADV, 'adgroup_ids': [gid], 'operation_status': 'DISABLE'}, 'POST')
        print(gid, f'chi {s:,.0f} >= {caps[gid]:,.0f} -> TẮT', r['code'], r['message'])
    else:
        print(gid, f'chi {s:,.0f} / {caps[gid]:,.0f} - giữ')
