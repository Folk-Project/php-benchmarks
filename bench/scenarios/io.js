import http from "k6/http";
import { check } from "k6";

// IO-bound: usleep(10ms) inside PHP — KEY test that exposes the concurrency model.
// Sync runners (Folk, RR) cap at ~workers/0.01 rps.
// Async runners (Swoole, FrankenPHP) should handle far more at same worker count.
export const options = {
  vus: __ENV.VUS ? parseInt(__ENV.VUS) : 200,
  duration: __ENV.DURATION || "30s",
};

const BASE = __ENV.TARGET || "http://app:8080";

export default function () {
  const res = http.get(`${BASE}/bench/io`);
  check(res, {
    "status 200":  (r) => r.status === 200,
    "slept 10ms":  (r) => r.json("slept_ms") === 10,
  });
}
