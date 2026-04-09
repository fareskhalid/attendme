import { apiRequest } from "../api";

export function login(email, password) {
  return apiRequest("/api/auth/login", {
    method: "POST",
    body: JSON.stringify({ email, password }),
  });
}

export function me() {
  return apiRequest("/api/me");
}

export function logout() {
  return apiRequest("/api/auth/logout", { method: "POST" });
}
