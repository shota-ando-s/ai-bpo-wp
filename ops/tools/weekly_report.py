"""Prints the standard tables from weekly_data.py output. Usage: python3 weekly_report.py OUTDIR [segment_depth]
segment_depth = how many leading URL path segments identify a section of your site (default 1; e.g. 1 -> /blog/, 2 -> /en/travel/).
Sections: totals and week-over-week, device, countries, sections, position buckets, top clicked/impression pages
and queries, GA4 channels/countries."""
import collections as C, datetime as dt, json, re, sys

out = sys.argv[1]; depth = int(sys.argv[2]) if len(sys.argv) > 2 else 1
L = lambda n: json.load(open(f"{out}/{n}.json"))
d = L("gsc_date"); days = sorted(r["keys"][0] for r in d); last = days[-1]
print("last final-ish date:", last, "(the latest 2-3 days are not final)")
tot_i = sum(r["impressions"] for r in d); tot_c = sum(r["clicks"] for r in d)
print(f"total {int(tot_i)} impressions, {int(tot_c)} clicks, CTR {tot_c/max(tot_i,1):.2%}")
end = dt.date.fromisoformat(last)
for k in range(3):
    a = end - dt.timedelta(days=7 * (k + 1) - 1); b = end - dt.timedelta(days=7 * k)
    s = [r for r in d if str(a) <= r["keys"][0] <= str(b)]
    i = sum(r["impressions"] for r in s); c = sum(r["clicks"] for r in s)
    print(f"week {a}..{b}: {int(i)} imp, {int(c)} clk, CTR {c/max(i,1):.2%}, avg/day {i/7:.0f}/{c/7:.1f}")
for n in ["device", "country"]:
    print("\n" + n)
    for r in sorted(L(f"gsc_{n}"), key=lambda r: -r["impressions"])[:12]:
        print(f"  {r['keys'][0]:12s} {int(r['impressions']):7d} {int(r['clicks']):5d}  CTR {r['ctr']:.2%}  pos {r['position']:.1f}")
pg = L("gsc_page")
sec = C.defaultdict(lambda: [0, 0, 0.0, 0])
for r in pg:
    p = re.sub(r"^https?://[^/]+", "", r["keys"][0]).strip("/").split("/")
    k = "/" + "/".join(p[:depth]) + "/" if p != [""] else "/"
    s = sec[k]; s[0] += r["impressions"]; s[1] += r["clicks"]; s[2] += r["position"] * r["impressions"]; s[3] += 1
print("\nsections (impressions, clicks, CTR, avg position, pages)")
for k, s in sorted(sec.items(), key=lambda x: -x[1][0])[:20]:
    print(f"  {k:30s} {int(s[0]):7d} {int(s[1]):5d}  {s[1]/max(s[0],1):.2%}  pos {s[2]/max(s[0],1):.1f}  {s[3]} pages")
print(f"\npages with impressions: {len(pg)}; <=2 impressions: {sum(1 for r in pg if r['impressions']<=2)}; >=100: {sum(1 for r in pg if r['impressions']>=100)}; with clicks: {sum(1 for r in pg if r['clicks']>0)}")
print("position buckets for pages with >=10 impressions (pages, imp, clk, CTR)")
for lo, hi in [(0, 3), (3, 6), (6, 10), (10, 20), (20, 50), (50, 500)]:
    s = [r for r in pg if lo < r["position"] <= hi and r["impressions"] >= 10]
    i = sum(r["impressions"] for r in s); c = sum(r["clicks"] for r in s)
    print(f"  pos {lo:>2}-{hi:<3}: {len(s):4d} pages {int(i):6d} imp {int(c):4d} clk {c/max(i,1):.2%}")
print("\ntop clicked pages");  [print(f"  {r['keys'][0][:90]} clk {int(r['clicks'])} imp {int(r['impressions'])} pos {r['position']:.1f}") for r in sorted(pg, key=lambda r: -r["clicks"])[:15]]
print("top impression pages with zero clicks"); [print(f"  {r['keys'][0][:90]} imp {int(r['impressions'])} pos {r['position']:.1f}") for r in sorted([r for r in pg if r["clicks"] == 0], key=lambda r: -r["impressions"])[:15]]
q = L("gsc_query")
print(f"\nqueries visible: {len(q)} covering {int(sum(r['impressions'] for r in q))} of {int(tot_i)} impressions (the rest are anonymised)")
print("top clicked queries"); [print(f"  {r['keys'][0]} clk {int(r['clicks'])} imp {int(r['impressions'])} pos {r['position']:.1f}") for r in sorted(q, key=lambda r: -r["clicks"])[:15]]
print("top impression queries"); [print(f"  {r['keys'][0]} imp {int(r['impressions'])} clk {int(r['clicks'])} pos {r['position']:.1f}") for r in sorted(q, key=lambda r: -r["impressions"])[:15]]
print("\nGA4")
for n in ["channel", "country", "device"]:
    r = L(f"ga_{n}")
    if "error" in r: print(r); continue
    print(n, "(sessions, users, pageviews, engaged sessions)")
    rows = sorted(r.get("rows", []), key=lambda w: -float(w["metricValues"][0]["value"]))[:8]
    for w in rows:
        m = [float(x["value"]) for x in w["metricValues"]]
        print(f"  {w['dimensionValues'][0]['value']:20s} {int(m[0]):5d} {int(m[1]):5d} {int(m[3]):5d} {int(m[4]):5d}")
ev = L("ga_click_events")
print("outbound click domains:", [(w["dimensionValues"][1]["value"], int(float(w["metricValues"][0]["value"]))) for w in ev.get("rows", []) if w["dimensionValues"][0]["value"] == "click"][:10])
