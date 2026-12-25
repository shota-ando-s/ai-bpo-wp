"""Has Google moved the old-domain URLs yet? Inspects a fixed list of old URLs (always the same 60).
Usage: python3 old_url_status.py [SITE=hikitsugi] [LIST=ops/records/old-url-sample.txt]
Baseline 2026-12-25: 57 of 60 still indexed under the old URL. It only reads."""
import collections as C, concurrent.futures as cf, os, sys
from siteops_google import *

site = sys.argv[1] if len(sys.argv) > 1 else "hikitsugi"
path = sys.argv[2] if len(sys.argv) > 2 else os.path.join(os.path.dirname(os.path.abspath(__file__)), "../records/old-url-sample.txt")
urls = open(path).read().split()
tok = token(GSC_SCOPE)
with cf.ThreadPoolExecutor(8) as ex:
    res = list(ex.map(lambda u: gsc_inspect(site, u, tok), urls))
err = [r for r in res if not r["state"] or r["state"].startswith("ERR")]
still = [r for r in res if r["state"] == "Submitted and indexed" or r["state"] == "Indexed, not submitted in sitemap"]
print(f"inspected {len(res)}, errors {len(err)}, still indexed under the old URL: {len(still)}")
for k, v in C.Counter(r["state"] for r in res).most_common(): print(f"  {v:4d}  {k}")
print("last crawl by month-day:", sorted(C.Counter((r.get("lastCrawl") or "none") for r in res).items())[-8:])
print("crawled on/after 2026-12-25:", sum((r.get("lastCrawl") or "") >= "2026-12-25" for r in res))
