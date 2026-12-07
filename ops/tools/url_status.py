"""HTTP status of every page that has Search Console impressions, WITHOUT following redirects.
Usage: python3 url_status.py OUTDIR [min_impressions=2]   (needs weekly_data.py output)
Prints the split of impressions: 200 (live) / 301-302 -> final status and hops / 404 / other,
and writes OUTDIR/status.json. Watch: multi-hop redirects, redirects landing on a home/section page, rising 404 share."""
import collections as C, concurrent.futures as cf, json, re, sys, urllib.error, urllib.parse, urllib.request

out = sys.argv[1]; mn = int(sys.argv[2]) if len(sys.argv) > 2 else 2
pages = sorted(json.load(open(f"{out}/gsc_page.json")), key=lambda r: -r["impressions"])
targets = [r for r in pages if r["impressions"] >= mn]


class NoRedirect(urllib.request.HTTPRedirectHandler):
    def redirect_request(self, *a, **k): return None


op = urllib.request.build_opener(NoRedirect)


def head(u):
    try:
        return op.open(urllib.request.Request(u, method="HEAD", headers={"User-Agent": "siteops-check"}), timeout=20).status, None
    except urllib.error.HTTPError as e:
        return e.code, e.headers.get("Location")
    except Exception as e:
        return 0, str(e)[:50]


def chain(u):
    cur, hops = u, 0
    while hops < 5:
        s, loc = head(cur)
        if s in (301, 302, 307, 308) and loc:
            hops += 1; cur = urllib.parse.urljoin(cur, loc); continue
        return s, hops, cur
    return -1, hops, cur


print(len(targets), "URLs of", len(pages), "(>=%d impressions)" % mn)
with cf.ThreadPoolExecutor(24) as ex:
    res = list(ex.map(lambda r: (r, chain(r["keys"][0])), targets))
agg = C.defaultdict(lambda: [0, 0, 0]); rows = []
for r, (s, h, fin) in res:
    k = "200 live" if (s == 200 and h == 0) else f"redirect x{h} -> {s}" if h else str(s)
    a = agg[k]; a[0] += 1; a[1] += r["impressions"]; a[2] += r["clicks"]
    rows.append([r["keys"][0], r["impressions"], r["clicks"], s, h, fin])
json.dump(rows, open(f"{out}/status.json", "w"))
tot = sum(a[1] for a in agg.values())
for k, a in sorted(agg.items(), key=lambda x: -x[1][1]):
    print(f"  {k:24s} {a[0]:5d} URLs {int(a[1]):7d} imp ({a[1]/tot:.0%}) {int(a[2]):4d} clk")
home = [x for x in rows if x[4] and re.fullmatch(r"https?://[^/]+/([a-z]{2}/)?([^/]+/)?", x[5])]
print("redirects landing on a home/section page (soft-404 risk): %d URLs, %d imp" % (len(home), sum(x[1] for x in home)))
print("404 with most impressions:"); [print("  ", x[0], x[1], x[2]) for x in sorted([x for x in rows if x[3] == 404], key=lambda x: -x[1])[:10]]
