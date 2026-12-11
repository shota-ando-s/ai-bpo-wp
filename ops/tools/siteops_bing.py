"""Bing Webmaster Tools client (python3 standard library only). Reads only.

Settings come from the environment or ~/.config/siteops/env (loaded by siteops_google), never from the repo:
  BING_API_KEY   API key from Bing Webmaster Tools (Settings -> API access -> API Key)
  BING_SITES     "name=https://www.example.com/,other=..."  (site URL as registered in Bing; optional,
                 defaults to the URL passed on the command line)

Usage: python3 siteops_bing.py SITE https://www.example.com [DAYS]
Prints: sites the key can see, daily clicks/impressions, top queries and pages for the last DAYS (default 14).
Bing's numbers lag about 2-3 days, like Search Console's."""
import datetime as dt, json, os, re, sys, urllib.error, urllib.parse, urllib.request
import siteops_google  # noqa: F401  (loads ~/.config/siteops/env into the environment)

API = "https://ssl.bing.com/webmaster/api.svc/json/"


def _key():
    k = os.environ.get("BING_API_KEY")
    if not k:
        raise SystemExit("BING_API_KEY is not set (ask the owner to add it to ~/.config/siteops/env; never paste it in chat)")
    return k


def site_url(site, base=None):
    pairs = dict(p.split("=", 1) for p in os.environ.get("BING_SITES", "").split(",") if "=" in p)
    return pairs.get(site) or (base.rstrip("/") + "/")


def call(method, **params):
    params["apikey"] = _key()
    try:
        r = json.load(urllib.request.urlopen(API + method + "?" + urllib.parse.urlencode(params), timeout=60))
        return r.get("d", r)
    except urllib.error.HTTPError as e:
        body = e.read().decode()[:300]
        return {"error": e.code, "body": body.replace(params["apikey"], "***")}


def day(v):
    """'/Date(1733011200000-0800)/' -> datetime.date"""
    m = re.search(r"(-?\d+)", v or "")
    return dt.datetime.fromtimestamp(int(m.group(1)) / 1000, dt.timezone.utc).date() if m else None


def user_sites():
    r = call("GetUserSites")
    return r if isinstance(r, dict) else [s.get("Url") for s in r]


def traffic(url):
    """[(date, clicks, impressions)] for every day Bing has, oldest first."""
    r = call("GetRankAndTrafficStats", siteUrl=url)
    if isinstance(r, dict):
        return r
    return sorted((day(x["Date"]), x.get("Clicks", 0), x.get("Impressions", 0)) for x in r)


def _agg(method, url, since):
    r = call(method, siteUrl=url)
    if isinstance(r, dict):
        return r
    out = {}
    for x in r:
        d = day(x.get("Date"))
        if d and d < since:
            continue
        a = out.setdefault(x["Query"], [0, 0, 0.0])
        a[0] += x.get("Clicks", 0)
        a[1] += x.get("Impressions", 0)
        a[2] += x.get("AvgImpressionPosition", 0) * x.get("Impressions", 0)
    return sorted(((q, c, i, (p / i if i else 0)) for q, (c, i, p) in out.items()), key=lambda t: (-t[1], -t[2]))


def queries(url, since):
    """[(query, clicks, impressions, avg position)] since a date, most clicked first."""
    return _agg("GetQueryStats", url, since)


def pages(url, since):
    return _agg("GetPageStats", url, since)


if __name__ == "__main__":
    site, base = sys.argv[1], sys.argv[2]
    days = int(sys.argv[3]) if len(sys.argv) > 3 else 14
    url = site_url(site, base)
    since = dt.date.today() - dt.timedelta(days=days)
    us = user_sites()
    print("    Bing sites for this key:", us)
    if isinstance(us, list) and url not in us:
        print("!! site not registered/verified in Bing Webmaster Tools under this URL:", url)
    t = traffic(url)
    if isinstance(t, dict):
        print("!! Bing traffic error", t)
    else:
        print("    Bing daily (clicks / impressions):")
        for d, c, i in t[-10:]:
            print(f"      {d}  {c:4d} {i:6d}")
    for name, fn in (("queries", queries), ("pages", pages)):
        rows = fn(url, since)
        if isinstance(rows, dict):
            print(f"!! Bing {name} error", rows)
            continue
        print(f"    Bing top {name} since {since} (clicks / impressions / avg position):")
        for q, c, i, p in rows[:25]:
            print(f"      {c:4d} {i:6d}  pos {p:5.1f}  {q}")
