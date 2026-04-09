import { apiRequest } from "../api";

export function getTodayAttendance() {
  return apiRequest("/api/attendance/today");
}

export function checkIn() {
  return apiRequest("/api/attendance/check-in", { method: "POST" });
}

export function checkOut() {
  return apiRequest("/api/attendance/check-out", { method: "POST" });
}
