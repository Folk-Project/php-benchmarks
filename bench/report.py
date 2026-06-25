#!/usr/bin/env python3
"""Parse k6 NDJSON results and generate a self-contained report.html."""

import json, glob, os

RESULTS_DIR = os.path.join(os.path.dirname(__file__), "results")
OUT_HTML    = os.path.join(os.path.dirname(os.path.dirname(__file__)), "report.html")
DURATION_S  = 30

def parse_file(path):
    total_reqs = 0
    durations  = []
    for line in open(path):
        d = json.loads(line)
        if d.get("type") != "Point":
            continue
        m = d.get("metric")
        v = d["data"]["value"]
        if m == "http_reqs":
            total_reqs += v
        elif m == "http_req_duration":
            durations.append(v)
    durations.sort()
    n = len(durations)
    def pct(p):
        return round(durations[min(int(n * p / 100), n - 1)], 2) if n else 0
    return {
        "rps": round(total_reqs / DURATION_S),
        "p50": pct(50),
        "p75": pct(75),
        "p90": pct(90),
        "p95": pct(95),
        "p99": pct(99),
    }

def collect():
    data = {}
    files = [f for f in glob.glob(os.path.join(RESULTS_DIR, "*.json"))
             if not os.path.basename(f).startswith("summary")]
    for i, path in enumerate(sorted(files)):
        name  = os.path.basename(path).replace(".json", "")
        parts = name.split("-")
        if len(parts) < 3:
            continue
        scenario, framework, runner = parts[0], parts[1], parts[2]
        key = f"{framework}/{scenario}"
        print(f"  [{i+1}/{len(files)}] {name} ...", flush=True)
        data.setdefault(key, {})[runner] = parse_file(path)
    with open(os.path.join(RESULTS_DIR, "summary.json"), "w") as f:
        json.dump(data, f, indent=2)
    return data

HTML_TEMPLATE = r"""<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>PHP Runner Benchmarks</title>
<style>
  :root { --bg:#0f172a; --card:#1e293b; --text:#e2e8f0; --sub:#94a3b8; --border:#334155; }
  * { box-sizing:border-box; margin:0; padding:0; }
  body { background:var(--bg); color:var(--text); font-family:system-ui,sans-serif; padding:2rem; max-width:900px; margin:0 auto; }
  h1   { font-size:1.8rem; margin-bottom:.25rem; }
  .sub { color:var(--sub); font-size:.9rem; margin-bottom:2.5rem; }
  h2   { font-size:1.1rem; margin:2.5rem 0 .75rem; padding-bottom:.5rem; border-bottom:1px solid var(--border); }
  h2 .desc { font-size:.8rem; font-weight:400; color:var(--sub); margin-left:.6rem; }
  .card  { background:var(--card); border:1px solid var(--border); border-radius:12px; overflow:hidden; margin-bottom:1.5rem; }
  table  { width:100%; border-collapse:collapse; font-size:.85rem; }
  th, td { padding:.55rem .9rem; border-bottom:1px solid var(--border); text-align:right; white-space:nowrap; }
  th:first-child, td:first-child { text-align:left; }
  tr:last-child td { border-bottom:none; }
  th     { color:var(--sub); font-weight:500; font-size:.78rem; text-transform:uppercase; letter-spacing:.03em; background:#16213a; }
  .badge { display:inline-block; width:9px; height:9px; border-radius:50%; margin-right:7px; flex-shrink:0; }
  .name  { display:flex; align-items:center; }
  .win   { font-weight:700; color:#fbbf24; }
  .note  { color:var(--sub); font-size:.8rem; margin-top:2rem; line-height:1.7; }
  .col-rps { color:#7dd3fc; }
  .sep   { background:#0f172a; padding:0!important; height:1px; }
</style>
</head>
<body>

<h1>PHP Runner Benchmarks</h1>
<p class="sub">Symfony 8.0 · 4 workers · 50 VUs · 30 s · PHP 8.4 · arm64</p>

<div id="tables"></div>

<p class="note">
  <b>ping</b> — empty JSON response, measures runner overhead<br>
  <b>cpu</b> — bcrypt(cost=4), CPU-bound, all runners block equally<br>
  <b>io</b> — usleep(10ms), IO-bound: async/coroutine runners serve many requests per worker simultaneously; sync runners queue
</p>

<script>
const DATA = __DATA__;

const COLORS = {
  folk:       "#3b82f6",
  swoole:     "#22c55e",
  franken:    "#a855f7",
  roadrunner: "#f97316",
};
const LABELS = {
  folk: "Folk", swoole: "Swoole", franken: "FrankenPHP", roadrunner: "RoadRunner",
};
const SCENARIO_DESC = {
  ping: "empty JSON — runner overhead",
  cpu:  "bcrypt cost=4 — CPU bound",
  io:   "usleep(10ms) — IO bound / concurrency",
};
const FRAMEWORK_LABEL = {
  symfony: "Symfony",
  laravel: "Laravel",
};
const COLS     = ["rps","p50","p75","p90","p95","p99"];
const COL_HEAD = ["RPS ↑","p50","p75","p90","p95","p99"];

// Detect which frameworks have data
const frameworks = [...new Set(Object.keys(DATA).map(k => k.split("/")[0]))].sort();

const container = document.getElementById("tables");

frameworks.forEach(fw => {
  const fwLabel = FRAMEWORK_LABEL[fw] ?? fw;

  const fwHeader = document.createElement("h2");
  fwHeader.style.cssText = "font-size:1.3rem;margin:2.5rem 0 1rem;color:var(--text);border-bottom:2px solid #3b82f6;padding-bottom:.5rem;";
  fwHeader.textContent = fwLabel;
  container.appendChild(fwHeader);

  ["ping","cpu","io"].forEach(sc => {
    const key     = `${fw}/${sc}`;
    const runners = Object.keys(COLORS).filter(r => DATA[key]?.[r]);
    if (!runners.length) return;

    const section = document.createElement("div");
    section.innerHTML = `<h2>${sc.toUpperCase()} Results<span class="desc">${SCENARIO_DESC[sc]}</span></h2>`;

    const card  = document.createElement("div"); card.className = "card";
    let   html  = `<table><thead><tr><th>Runner</th>`;
    COLS.forEach((c, i) => {
      html += `<th>${COL_HEAD[i]}${c!=="rps" ? " ms ↓" : ""}</th>`;
    });
    html += `</tr></thead><tbody>`;

    runners.forEach(r => {
      const m = DATA[key][r];
      html += `<tr>`;
      html += `<td><div class="name"><span class="badge" style="background:${COLORS[r]}"></span>${LABELS[r]}</div></td>`;
      COLS.forEach(c => {
        const v   = m[c] ?? "–";
        const all = runners.map(x => DATA[key][x][c] ?? null).filter(x=>x!==null);
        const best = c === "rps" ? Math.max(...all) : Math.min(...all);
        const win  = v === best;
        const disp = c === "rps" ? Number(v).toLocaleString() : v;
        html += `<td class="${win ? "win" : ""} ${c==="rps"?"col-rps":""}">${disp}</td>`;
      });
      html += `</tr>`;
    });

    html += `</tbody></table>`;
    card.innerHTML = html;
    section.appendChild(card);
    container.appendChild(section);
  });
});
</script>
</body>
</html>
"""

def main():
    print("Parsing results...")
    data = collect()
    print(f"\nGenerating {OUT_HTML}")
    html = HTML_TEMPLATE.replace("__DATA__", json.dumps(data, indent=2))
    with open(OUT_HTML, "w") as f:
        f.write(html)
    print("Done — open report.html in your browser")

if __name__ == "__main__":
    main()
