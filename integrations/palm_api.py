"""Helper gọi Meta Graph + TikTok Business API. Token đọc từ ~/.palmcity/secrets.env (không lưu trong repo)."""
import json, os, urllib.request, urllib.parse, time

def _env():
    d = {}
    for line in open(os.path.expanduser('~/.palmcity/secrets.env')):
        if '=' in line and not line.startswith('#'):
            k, v = line.rstrip('\n').split('=', 1); d[k] = v
    return d
ENV = _env()
GV = ENV.get('META_GRAPH_API_VERSION', 'v27.0')
ACT = 'act_' + ENV['META_AD_ACCOUNT_ID']
ADV = ENV['TIKTOK_ADVERTISER_ID']

def meta(path, params=None, method='GET'):
    params = dict(params or {}); params['access_token'] = ENV['META_ACCESS_TOKEN']
    for k, v in list(params.items()):
        if isinstance(v, (dict, list)): params[k] = json.dumps(v)
    url = f'https://graph.facebook.com/{GV}/{path.lstrip("/")}'
    data = None
    if method == 'GET': url += '?' + urllib.parse.urlencode(params)
    else: data = urllib.parse.urlencode(params).encode()
    req = urllib.request.Request(url, data=data, method=method)
    try:
        return json.load(urllib.request.urlopen(req, timeout=60))
    except urllib.error.HTTPError as e:
        return json.loads(e.read() or b'{}')

def meta_all(path, params=None, limit=500):
    out = []; r = meta(path, dict(params or {}, limit=200))
    while True:
        if 'error' in r: return out, r['error']
        out += r.get('data', [])
        nxt = r.get('paging', {}).get('next')
        if not nxt or len(out) >= limit: return out, None
        r = json.load(urllib.request.urlopen(nxt, timeout=60))

def tt(path, params=None, method='GET'):
    params = dict(params or {})
    url = f'https://business-api.tiktok.com/open_api/{ENV.get("TIKTOK_API_VERSION","v1.3")}/{path.strip("/")}/'
    h = {'Access-Token': ENV['TIKTOK_ACCESS_TOKEN'], 'Content-Type': 'application/json'}
    if method == 'GET':
        q = {k: (json.dumps(v) if isinstance(v, (dict, list)) else v) for k, v in params.items()}
        req = urllib.request.Request(url + '?' + urllib.parse.urlencode(q), headers=h)
    else:
        req = urllib.request.Request(url, data=json.dumps(params).encode(), headers=h, method='POST')
    return json.load(urllib.request.urlopen(req, timeout=60))
