"""Daily check (about one minute). Usage: python3 daily_check.py SITE https://www.example.com
Prints: HTTP status of top / sitemap / robots / a random sample of sitemap URLs, Search Console daily
impressions+clicks with a week-over-week drop flag, sitemap status, GA4 daily sessions.
It only reads. Anything abnormal is printed with '!!'."""
import datetime as dt, random, re, sys, urllib.error, urllib.request
from siteops_google import *

site, base = sys.argv[1], sys.argv[2].rstrip("/")


def status(url):
    try:
        return urllib.request.urlopen(urllib.request.Request(url, method="HEAD", headers={"User-Agent": "siteops-check"}), timeout=30).status
    except urllib.error.HTTPError as e:
        return e.code
    except Exception as e:
        return "ERR " + str(e)[:40]


def fetch(url):
    return urllib.request.urlopen(urllib.request.Request(url, headers={"User-Agent": "siteops-check"}), timeout=90).read().decode("utf-8", "replace")


for p in ["/", "/sitemap.xml", "/robots.txt"]:
    s = status(base + p)
    print(("   " if s == 200 else "!! "), p, s)
# sitemap (follows a sitemap index)
try:
    locs = re.findall(r"<loc>([^<]+)</loc>", fetch(base + "/sitemap.xml"))
    if locs and all(l.endswith(".xml") for l in locs):
        kids, locs = locs, []
        for k in kids:
            locs += re.findall(r"<loc>([^<]+)</loc>", fetch(k))
        print("    sitemap index:", len(kids), "children,", len(locs), "URLs")
    else:
        print("    sitemap URLs:", len(locs))
    random.seed(dt.date.today().toordinal())
    bad = [(u, s) for u in random.sample(locs, min(12, len(locs))) if (s := status(u)) != 200]
    print("!! non-200 in 12-URL sample:" if bad else "    12-URL sample: all 200", bad or "")
except Exception as e:
    print("!! sitemap read failed:", e)

end = dt.date.today(); start = end - dt.timedelta(days=16)
rows = gsc_query(site, str(start), str(end), ["date"])
if isinstance(rows, dict):
    print("!! Search Console error", rows)
else:
    by = {r["keys"][0]: r for r in rows}
    print("    Search Console (impressions / clicks / avg position):")
    for d in sorted(by)[-8:]:
        r = by[d]
        prev = by.get(str(dt.date.fromisoformat(d) - dt.timedelta(days=7)))
        flag = ""
        if prev and prev["impressions"] > 50 and r["impressions"] <= prev["impressions"] * 0.5:
            flag = "  !! impressions -50% or worse vs same weekday last week"
        print(f"      {d}  {int(r['impressions']):6d} {int(r['clicks']):4d}  pos {r['position']:.1f}{flag}")
    print("      (the latest 2-3 days are still being finalised; do not read them as a drop)")
sm = gsc_sitemaps(site)
for s in sm.get("sitemap", []):
    print("    GSC sitemap:", s["path"], "downloaded", s.get("lastDownloaded", "")[:10], "errors", s.get("errors"), "warnings", s.get("warnings"))
g = ga4_report(site, {"dateRanges": [{"startDate": "10daysAgo", "endDate": "today"}], "dimensions": [{"name": "date"}],
                      "metrics": [{"name": "sessions"}, {"name": "screenPageViews"}], "orderBys": [{"dimension": {"dimensionName": "date"}}]})
print("    GA4 sessions/pageviews:", [(d[0][4:], int(m[0]), int(m[1])) for d, m in ga4_rows(g)] if "error" not in g else g)
# Bing Webmaster Tools (optional: skipped with a note when BING_API_KEY is not set)
if os.environ.get("BING_API_KEY"):
    import siteops_bing
    bt = siteops_bing.traffic(siteops_bing.site_url(site, base))
    print("    Bing clicks/impressions:", [(str(d)[5:], c, i) for d, c, i in bt[-8:]] if isinstance(bt, list) else ("!! %s" % bt))
else:
    print("    Bing: not connected (BING_API_KEY not set)")
