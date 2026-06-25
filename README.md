# php-benchmarks

k6 benchmarks for PHP application servers: **Folk**, **Swoole**, **FrankenPHP**, **RoadRunner**.

Frameworks covered: Laravel, Symfony, Spiral, Yii3.

## Requirements

- Docker
- [k6](https://k6.io/) (runs inside Docker, nothing to install)
- `gh` CLI (optional, for creating repos)

## Quick start

```bash
# All frameworks × all runners × all scenarios (~2 hours)
./bench.sh

# One framework, all runners
./bench.sh laravel

# One framework, one runner
./bench.sh laravel folk

# One combination, one scenario
./bench.sh laravel folk ping
```

After the run, generate the HTML report:

```bash
python3 bench/report.py
open report.html
```

## Configuration

All parameters are environment variables:

| Variable | Default | Description |
|---|---|---|
| `WORKERS` | `4` | PHP worker count per runner |
| `BENCH_CPUS` | `2` | CPU limit for the app container |
| `BENCH_MEMORY` | `1g` | Memory limit for the app container |
| `VUS` | `50` | k6 virtual users (concurrent connections) |
| `DURATION` | `30s` | Duration of each scenario |

Each app container runs with `--cpus` and `--memory` limits enforced by Docker. k6 runs without limits on the host side.

Example with custom settings:

```bash
WORKERS=8 BENCH_CPUS=4 BENCH_MEMORY=1g VUS=100 DURATION=60s ./bench.sh symfony folk
```

## Scenarios

| Scenario | Endpoint | What it measures |
|---|---|---|
| `ping` | `GET /ping` | Pure server + framework overhead |
| `cpu` | `GET /bench/cpu` | CPU-bound work (tight loop) |
| `io` | `GET /bench/io` | Blocking I/O (tempfile write/read) |

> **Note on `io`:** Swoole and FrankenPHP use async/coroutine I/O and can serve many requests during a wait. Folk and RoadRunner use blocking workers limited by `WORKERS`. The results reflect real-world behavior under these architectures, not an apples-to-apples comparison.

## Project structure

```
apps/
  laravel/          # Laravel app (shared across all runners)
  symfony/          # Symfony app
  spiral/           # Spiral app
  yii3/             # Minimal Yii3 PSR-15 app

runners/
  {framework}/
    folk/           # Dockerfile + folk.toml + entrypoint
    swoole/         # Dockerfile + server.php
    franken/        # Dockerfile + worker.php + entrypoint
    roadrunner/     # Dockerfile + worker.php + .rr.yaml + entrypoint

bench/
  scenarios/        # k6 scripts (ping.js, cpu.js, io.js)
  results/          # NDJSON output from k6 (gitignored, multi-GB)
  report.py         # Parses results → report.html

bench.sh            # Main runner script
report.html         # Generated report (open in browser)
```

## Adding a new framework

1. Create `apps/{framework}/` with `composer.json` and route handlers for `/ping`, `/bench/cpu`, `/bench/io`.
2. Create `runners/{framework}/{runner}/Dockerfile` for each runner. Build context is the repo root so you can `COPY apps/{framework}/ .` and `COPY runners/{framework}/{runner}/... .`.
3. Add the framework name to `FRAMEWORKS=(...)` in `bench.sh`.
4. Run `./bench.sh {framework}` to build and benchmark.

## Adding a new runner

1. Create `runners/{framework}/{runner}/` for every framework you want to cover.
2. Add the runner name to `RUNNERS=(...)` in `bench.sh`.
3. Add a `HEALTHCHECK` to the Dockerfile — `bench.sh` waits for healthy status before starting k6.
