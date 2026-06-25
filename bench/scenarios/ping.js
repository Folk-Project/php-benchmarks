import http from "k6/http";
import { check } from "k6";

// Baseline: pure runner overhead, no business logic
export const options = {
  vus: __ENV.VUS ? parseInt(__ENV.VUS) : 50,
  duration: __ENV.DURATION || "30s",
};

const BASE = __ENV.TARGET || "http://app:8080";

export default function () {
  const res = http.get(`${BASE}/ping`);
  check(res, {
    "status 200": (r) => r.status === 200,
    "body ok":    (r) => r.json("status") === "ok",
  });
}
