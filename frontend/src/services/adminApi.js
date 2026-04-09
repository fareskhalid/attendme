import { apiRequest } from "../api";

export function getTeams() {
  return apiRequest("/api/admin/teams");
}

export function createTeam(name) {
  return apiRequest("/api/admin/teams", {
    method: "POST",
    body: JSON.stringify({ name }),
  });
}

export function updateTeam(teamId, name) {
  return apiRequest(`/api/admin/teams/${teamId}`, {
    method: "PATCH",
    body: JSON.stringify({ name }),
  });
}

export function deleteTeam(teamId) {
  return apiRequest(`/api/admin/teams/${teamId}`, { method: "DELETE" });
}

export function getEmployees() {
  return apiRequest("/api/admin/employees");
}

export function createEmployee(payload) {
  return apiRequest("/api/admin/employees", {
    method: "POST",
    body: JSON.stringify(payload),
  });
}

export function updateEmployee(employeeId, payload) {
  return apiRequest(`/api/admin/employees/${employeeId}`, {
    method: "PATCH",
    body: JSON.stringify(payload),
  });
}

export function deleteEmployee(employeeId) {
  return apiRequest(`/api/admin/employees/${employeeId}`, { method: "DELETE" });
}

export function getDailyReport(date) {
  return apiRequest(`/api/admin/reports/daily?date=${date}`);
}

export function getEmployeeTasksByMonth(employeeId, year, month) {
  return apiRequest(`/api/admin/employees/${employeeId}/tasks/by-month?year=${year}&month=${month}`);
}
