"""Weekly/analysis data pull. Usage: python3 weekly_data.py SITE OUTDIR [YYYY-MM-DD start]
Saves Search Console (date, country, device, page, query, query+page, page+country, date+country) and
GA4 (channel, country, language, device, landing page, page, source, events, outbound-click domains, date)
as JSON in OUTDIR. weekly_report.py then prints the standard tables from these files."""
import datetime as dt, json, os, sys
from siteops_google import *

site, out = sys.argv[1], sys.argv[2]
start = sys.argv[3] if len(sys.argv) > 3 else str(dt.date.today() - dt.timedelta(days=90))
end = str(dt.date.today())
os.makedirs(out, exist_ok=True)
tok = token(GSC_SCOPE)
for name, dims, lim in [("date", ["date"], 25000), ("country", ["country"], 25000), ("device", ["device"], 25000),
                        ("date_country", ["date", "country"], 50000), ("page", ["page"], 50000), ("query", ["query"], 25000),
                        ("page_country", ["page", "country"], 50000), ("query_page", ["query", "page"], 50000)]:
    rows = gsc_query(site, start, end, dims, row_limit=lim, tok=tok)
    json.dump(rows, open(f"{out}/gsc_{name}.json", "w"), ensure_ascii=False)
    print("gsc", name, len(rows) if isinstance(rows, list) else rows)
gt = token(GA_SCOPE)
M = ["sessions", "totalUsers", "newUsers", "screenPageViews", "engagedSessions", "userEngagementDuration", "bounceRate"]


def ga(name, dims, mets, limit=10000):
    r = ga4_report(site, {"dateRanges": [{"startDate": start, "endDate": "today"}], "dimensions": [{"name": d} for d in dims],
                          "metrics": [{"name": m} for m in mets], "limit": limit}, tok=gt)
    json.dump(r, open(f"{out}/ga_{name}.json", "w"), ensure_ascii=False)
    print("ga", name, len(r.get("rows", [])) if "error" not in r else r)


ga("channel", ["sessionDefaultChannelGroup"], M); ga("source", ["sessionSourceMedium"], M)
ga("date_channel", ["date", "sessionDefaultChannelGroup"], ["sessions", "screenPageViews", "engagedSessions"])
ga("country", ["country"], M); ga("language", ["language"], M); ga("device", ["deviceCategory"], M)
ga("landing", ["landingPagePlusQueryString"], M, 5000); ga("page", ["pagePath"], ["screenPageViews", "sessions", "userEngagementDuration"], 5000)
ga("events", ["eventName"], ["eventCount", "totalUsers"]); ga("click_events", ["eventName", "linkDomain"], ["eventCount"], 500)
ga("date", ["date"], M)
