"""Search Console for a moved domain: new + old property, side by side and summed.
Usage: python3 gsc_combined.py [NEW=kantan] [OLD=hikitsugi] [DAYS=35]
Prints impressions/clicks per day (last 10 days), then per week (Sun-Sat), then per week split into /area/ and the rest.
Page-level sums (the /area/ split) can differ slightly from the property totals. It only reads."""
import concurrent.futures as cf, datetime as dt, sys
from siteops_google import *

new = sys.argv[1] if len(sys.argv) > 1 else "kantan"
old = sys.argv[2] if len(sys.argv) > 2 else "hikitsugi"
days = int(sys.argv[3]) if len(sys.argv) > 3 else 35
end = dt.date.today(); start = end - dt.timedelta(days=days)
tok = token(GSC_SCOPE)
jobs = [(s, d) for d in (["date"], ["date", "page"]) for s in (new, old)]
with cf.ThreadPoolExecutor(4) as ex:
    res = list(ex.map(lambda j: gsc_query(j[0], str(start), str(end), j[1], tok=tok), jobs))
for j, r in zip(jobs, res):
    if isinstance(r, dict):
        sys.exit(f"!! Search Console error {j}: {r}")


def add(t, key, i, r):
    v = t.setdefault(key, [0, 0, 0, 0]); v[i] += int(r["impressions"]); v[i + 1] += int(r["clicks"])


def week(d):
    d = dt.date.fromisoformat(d); return d - dt.timedelta(days=(d.weekday() + 1) % 7)


def show(title, t):
    print(f"{title}\n    {'':24s}{new:>12s}{old:>12s}{'total':>12s}  (impressions/clicks)")
    for k in sorted(t):
        a, b, c, d = t[k]
        print(f"    {k:24s}{f'{a}/{b}':>12s}{f'{c}/{d}':>12s}{f'{a + c}/{b + d}':>12s}")


daily, weekly, split = {}, {}, {}
last = max((r["keys"][0] for rows in res[:2] for r in rows), default="")
label = lambda w: f"{w} - {str(w + dt.timedelta(days=6))[5:]}"
for i, rows in ((0, res[0]), (2, res[1])):
    for r in rows:
        d = r["keys"][0]; add(daily, d, i, r)
        if week(d) >= start: add(weekly, label(week(d)), i, r)
for i, rows in ((0, res[2]), (2, res[3])):
    for r in rows:
        d, p = r["keys"]
        if week(d) >= start: add(split, label(week(d)) + (" /area/" if "/area/" in p else " other"), i, r)
show("Daily", dict(sorted(daily.items())[-10:]))
show("Weekly (Sun-Sat)", weekly)
show("Weekly, /area/ vs the rest", split)
print(f"    newest date {last}; the latest 2-3 days are still being finalised, and the last week may be partial")
