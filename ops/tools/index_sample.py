"""Indexing check by Search Console URL Inspection on a random sample of sitemap URLs.
Usage: python3 index_sample.py SITE https://www.example.com [N=60] [seed=1]
Reuse the same seed to re-inspect the SAME URLs next time and see movement (unknown -> discovered -> indexed).
Quota is about 2,000 inspections/day per property; 60 is plenty."""
import collections as C, concurrent.futures as cf, random, re, sys, urllib.request
from siteops_google import *

site, base = sys.argv[1], sys.argv[2].rstrip("/")
n = int(sys.argv[3]) if len(sys.argv) > 3 else 60; seed = int(sys.argv[4]) if len(sys.argv) > 4 else 1
fetch = lambda u: urllib.request.urlopen(urllib.request.Request(u, headers={"User-Agent": "siteops-check"}), timeout=90).read().decode("utf-8", "replace")
locs = re.findall(r"<loc>([^<]+)</loc>", fetch(base + "/sitemap.xml"))
if locs and all(l.endswith(".xml") for l in locs):
    kids, locs = locs, []
    for k in kids: locs += re.findall(r"<loc>([^<]+)</loc>", fetch(k))
random.seed(seed); sample = sorted(random.sample(locs, min(n, len(locs))))
tok = token(GSC_SCOPE)
with cf.ThreadPoolExecutor(8) as ex:
    res = list(ex.map(lambda u: gsc_inspect(site, u, tok), sample))
c = C.Counter(r["state"] for r in res)
print(len(locs), "URLs in sitemap; inspected", len(res))
for k, v in c.most_common(): print(f"  {v:4d}  {k}  ({v/len(res):.0%})")
print("canonical differs from the URL:", [r["url"] for r in res if r.get("googleCanonical") and r["googleCanonical"] != r["url"]][:5])
print("not indexed / noindex examples (state, last crawl, URL):")
for r in res:
    if r["state"] and ("noindex" in r["state"].lower() or "not indexed" in r["state"].lower()): print("  ", r["state"], r.get("lastCrawl"), r["url"])
