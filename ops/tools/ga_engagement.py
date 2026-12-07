"""GA4 engagement per day: sessions, page views per session, share of sessions with 2+ pages, engagement rate,
engagement seconds per session. Usage: python3 ga_engagement.py SITE [start end]
Prints three tables: all traffic, traffic excluding your own visits (SITEOPS_INTERNAL), Organic Search only.
SITEOPS_INTERNAL example: "country=Japan;language=Japanese;source=claude.ai" (leave unset to skip the second table)."""
import datetime as dt, os, sys
from siteops_google import *

site = sys.argv[1]
start = sys.argv[2] if len(sys.argv) > 2 else str(dt.date.today() - dt.timedelta(days=21))
end = sys.argv[3] if len(sys.argv) > 3 else str(dt.date.today())
MET = ["sessions", "screenPageViews", "screenPageViewsPerSession", "bounceRate", "engagementRate", "userEngagementDuration"]
FIELD = {"country": ("country", "EXACT"), "language": ("language", "BEGINS_WITH"), "source": ("sessionSource", "EXACT")}


def internal_filter():
    parts = []
    for kv in os.environ.get("SITEOPS_INTERNAL", "").split(";"):
        if "=" in kv:
            k, v = kv.split("=", 1)
            f, mt = FIELD[k.strip()]
            parts.append({"notExpression": {"filter": {"fieldName": f, "stringFilter": {"matchType": mt, "value": v.strip()}}}})
    return {"andGroup": {"expressions": parts}} if parts else None


def run(title, flt=None):
    body = {"dateRanges": [{"startDate": start, "endDate": end}], "dimensions": [{"name": "date"}],
            "metrics": [{"name": m} for m in MET], "orderBys": [{"dimension": {"dimensionName": "date"}}]}
    if flt:
        body["dimensionFilter"] = flt
    r = ga4_report(site, body)
    if "error" in r:
        return print(r)
    print("---", title)
    print("date        sess   pv  pv/sess  2p+%  engRate  eng_s/sess")
    for d, v in ga4_rows(r):
        s = v[0] or 1
        print(f"{d[0][:4]}-{d[0][4:6]}-{d[0][6:]} {int(v[0]):5d} {int(v[1]):4d}  {v[2]:6.2f}  {100*(1-v[3]):5.1f}  {v[4]:6.2f}  {v[5]/s:8.1f}")


run("all traffic")
inf = internal_filter()
if inf:
    run("excluding your own visits", inf)
run("Organic Search only", {"filter": {"fieldName": "sessionDefaultChannelGroup", "stringFilter": {"value": "Organic Search"}}})
