"""Search Console / GA4 client (python3 standard library + openssl only).

Credentials come from environment variables, never from files in the repo:
  GOOGLE_SA_JSON      the service-account key as ONE line of JSON (or GOOGLE_SA_JSON_B64: the same, base64)
  SITEOPS_SITES       "name=sc-domain:example.com,other=https://www.other.com/"   (Search Console property per site)
  GA4_PROPERTY_IDS    "name=123456789,other=987654321"                            (GA4 property id per site)
Optional, for GA4 comparisons that should leave out the owner's own visits:
  SITEOPS_INTERNAL    "country=Japan;language=Japanese;source=claude.ai"          (see ga_engagement.py)
"""
import base64, json, os, subprocess, tempfile, time, urllib.error, urllib.parse, urllib.request

# Local (Mac) runs: settings that are not in the environment are read from a file OUTSIDE the repo,
# ~/.config/siteops/env (KEY=VALUE per line; override the path with SITEOPS_ENV_FILE).
# GOOGLE_SA_JSON_FILE may point to the key JSON file instead of putting the JSON itself in a variable.
_envf = os.path.expanduser(os.environ.get("SITEOPS_ENV_FILE", "~/.config/siteops/env"))
if os.path.exists(_envf):
    for _l in open(_envf):
        _l = _l.strip()
        if _l and not _l.startswith("#") and "=" in _l:
            _k, _v = _l.split("=", 1)
            os.environ.setdefault(_k.strip(), _v.strip().strip('"').strip("'"))


def _pairs(var):
    return dict(p.split("=", 1) for p in os.environ.get(var, "").split(",") if "=" in p)


def sites():
    return _pairs("SITEOPS_SITES")


def _sa():
    raw = os.environ.get("GOOGLE_SA_JSON")
    if not raw and os.environ.get("GOOGLE_SA_JSON_FILE"):
        p = os.path.expanduser(os.environ["GOOGLE_SA_JSON_FILE"])
        if not os.path.exists(p):
            raise SystemExit(f"service-account key not found at {p} (ask the owner to save the key JSON there; never paste it in chat)")
        raw = open(p).read()
    if not raw and os.environ.get("GOOGLE_SA_JSON_B64"):
        raw = base64.b64decode(os.environ["GOOGLE_SA_JSON_B64"]).decode()
    if not raw:
        raise SystemExit("GOOGLE_SA_JSON is not set (ask the owner to put the service-account key in the environment settings)")
    return json.loads(raw)


def _b64(b):
    return base64.urlsafe_b64encode(b).rstrip(b"=")


def token(scope):
    sa = _sa()
    now = int(time.time())
    head = _b64(json.dumps({"alg": "RS256", "typ": "JWT"}).encode())
    claim = _b64(json.dumps({"iss": sa["client_email"], "scope": scope, "aud": sa["token_uri"],
                             "iat": now, "exp": now + 3600}).encode())
    msg = head + b"." + claim
    with tempfile.NamedTemporaryFile("w", delete=False) as f:
        f.write(sa["private_key"])
        key = f.name
    try:
        sig = subprocess.run(["openssl", "dgst", "-sha256", "-sign", key], input=msg, capture_output=True, check=True).stdout
    finally:
        os.unlink(key)
    data = urllib.parse.urlencode({"grant_type": "urn:ietf:params:oauth:grant-type:jwt-bearer",
                                   "assertion": (msg + b"." + _b64(sig)).decode()}).encode()
    return json.load(urllib.request.urlopen(urllib.request.Request(sa["token_uri"], data)))["access_token"]


GSC_SCOPE = "https://www.googleapis.com/auth/webmasters.readonly"
GA_SCOPE = "https://www.googleapis.com/auth/analytics.readonly"


def call(url, tok, body=None, timeout=60):
    req = urllib.request.Request(url, data=json.dumps(body).encode() if body is not None else None,
                                 headers={"Authorization": "Bearer " + tok, "Content-Type": "application/json"})
    try:
        return json.load(urllib.request.urlopen(req, timeout=timeout))
    except urllib.error.HTTPError as e:
        return {"error": e.code, "body": e.read().decode()[:300]}


def gsc_prop(site):
    return urllib.parse.quote(sites()[site], safe="")


def gsc_query(site, start, end, dimensions, row_limit=25000, tok=None, filters=None):
    """Search Console rows; pages through 25,000 at a time. Last ~2-3 days are not final yet."""
    tok = tok or token(GSC_SCOPE)
    url = f"https://searchconsole.googleapis.com/webmasters/v3/sites/{gsc_prop(site)}/searchAnalytics/query"
    rows, off = [], 0
    while len(rows) < row_limit:
        body = {"startDate": start, "endDate": end, "dimensions": dimensions, "rowLimit": min(25000, row_limit), "startRow": off}
        if filters:
            body["dimensionFilterGroups"] = [{"filters": filters}]
        r = call(url, tok, body)
        if "error" in r:
            return r
        got = r.get("rows", [])
        rows += got
        if len(got) < 25000:
            break
        off += 25000
    return rows


def gsc_sitemaps(site, tok=None):
    tok = tok or token(GSC_SCOPE)
    return call(f"https://searchconsole.googleapis.com/webmasters/v3/sites/{gsc_prop(site)}/sitemaps", tok)


def gsc_inspect(site, url, tok):
    r = call("https://searchconsole.googleapis.com/v1/urlInspection/index:inspect", tok,
             {"inspectionUrl": url, "siteUrl": sites()[site]}, timeout=45)
    if "error" in r:
        return {"url": url, "state": "ERR %s" % r["error"]}
    ix = r["inspectionResult"]["indexStatusResult"]
    return {"url": url, "state": ix.get("coverageState"), "lastCrawl": ix.get("lastCrawlTime", "")[:10],
            "googleCanonical": ix.get("googleCanonical")}


def ga4_report(site, body, tok=None):
    tok = tok or token(GA_SCOPE)
    pid = _pairs("GA4_PROPERTY_IDS")[site]
    return call(f"https://analyticsdata.googleapis.com/v1beta/properties/{pid}:runReport", tok, body)


def ga4_rows(r):
    """GA4 report -> [(dimension values, metric values as floats)]"""
    return [([x["value"] for x in w.get("dimensionValues", [])], [float(x["value"]) for x in w["metricValues"]])
            for w in r.get("rows", [])]
