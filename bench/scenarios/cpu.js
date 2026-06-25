import http from "k6/http";
import { check } from "k6";

// CPU-bound: bcrypt cost=4 inside PHP — tests worker saturation under compute
export const options = {
  vus: __ENV.VUS ? parseInt(__ENV.VUS) : 50,
  duration: __ENV.DURATION || "30s",
};

const BASE = __ENV.TARGET || "http://app:8080";

export default function () {
  const res = http.get(`${BASE}/bench/cpu`);
  check(res, {
    "status 200": (r) => r.status === 200,
    "has hash":   (r) => r.json("hash") !== undefined,
  });
}
