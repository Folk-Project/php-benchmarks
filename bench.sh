#!/usr/bin/env bash
# bench.sh — run k6 benchmarks against one or all runner/framework combos
#
# Usage:
#   ./bench.sh [framework] [runner] [scenario]
#
# Examples:
#   ./bench.sh                          # all: all frameworks × all runners × all scenarios
#   ./bench.sh symfony                  # all runners for symfony
#   ./bench.sh symfony folk             # only folk runner for symfony
#   ./bench.sh symfony folk ping        # single scenario
#
# Env overrides:
#   WORKERS=4  BENCH_CPUS=2  BENCH_MEMORY=512m  VUS=50  DURATION=30s

set -euo pipefail

FRAMEWORKS=(symfony laravel spiral yii3)
RUNNERS=(folk swoole franken roadrunner)
SCENARIOS=(ping cpu io)

FRAMEWORK="${1:-all}"
RUNNER="${2:-all}"
SCENARIO="${3:-all}"

WORKERS="${WORKERS:-4}"
BENCH_CPUS="${BENCH_CPUS:-2}"
BENCH_MEMORY="${BENCH_MEMORY:-512m}"
VUS="${VUS:-50}"
DURATION="${DURATION:-30s}"
NETWORK="bench-net"

wait_healthy() {
  local container="$1"
  local retries=30
  echo -n "  waiting for healthy"
  while [[ $retries -gt 0 ]]; do
    status=$(docker inspect --format='{{.State.Health.Status}}' "$container" 2>/dev/null || echo "missing")
    if [[ "$status" == "healthy" ]]; then
      echo " ✓"
      return 0
    fi
    echo -n "."
    sleep 2
    ((retries--))
  done
  echo " TIMEOUT"
  docker logs "$container" | tail -20
  docker rm -f "$container"
  return 1
}

run_bench() {
  local fw="$1" runner="$2" scenario="$3"
  local image="bench-${fw}-${runner}"
  local container="bench-${fw}-${runner}"

  echo ""
  echo "══════════════════════════════════════════════════"
  echo "  ${fw} × ${runner} × ${scenario}"
  echo "══════════════════════════════════════════════════"

  # Start app (only if not already running from a previous scenario)
  if ! docker ps --format '{{.Names}}' | grep -q "^${container}$"; then
    docker run -d \
      --name    "${container}" \
      --network "${NETWORK}" \
      --cpus    "${BENCH_CPUS}" \
      --memory  "${BENCH_MEMORY}" \
      -e WORKERS="${WORKERS}" \
      "${image}"
    wait_healthy "${container}"
  fi

  # Run k6
  docker run --rm \
    --network "${NETWORK}" \
    -v "$(pwd)/bench/scenarios:/scenarios:ro" \
    -v "$(pwd)/bench/results:/results" \
    -e TARGET="http://${container}:8080" \
    -e VUS="${VUS}" \
    -e DURATION="${DURATION}" \
    grafana/k6:latest run \
      --out "json=/results/${scenario}-${fw}-${runner}.json" \
      "/scenarios/${scenario}.js"

  echo "  → bench/results/${scenario}-${fw}-${runner}.json"
}

stop_runner() {
  local fw="$1" runner="$2"
  local container="bench-${fw}-${runner}"
  docker rm -f "${container}" 2>/dev/null || true
}

# Resolve which combos to run
[[ "$FRAMEWORK" == "all" ]] && fw_list=("${FRAMEWORKS[@]}") || fw_list=("$FRAMEWORK")
[[ "$RUNNER"    == "all" ]] && rn_list=("${RUNNERS[@]}")    || rn_list=("$RUNNER")
[[ "$SCENARIO"  == "all" ]] && sc_list=("${SCENARIOS[@]}")  || sc_list=("$SCENARIO")

mkdir -p bench/results

# Ensure bench network exists
docker network create "${NETWORK}" 2>/dev/null || true

# For each runner: start once, run all scenarios, stop
for fw in "${fw_list[@]}"; do
  for runner in "${rn_list[@]}"; do
    for scenario in "${sc_list[@]}"; do
      run_bench "$fw" "$runner" "$scenario"
    done
    stop_runner "$fw" "$runner"
  done
done

echo ""
echo "════════════════════════════════════════"
echo "  Done — results in bench/results/"
echo "════════════════════════════════════════"
