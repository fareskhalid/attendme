import { apiRequest } from "../api";

export function getTodayTasks() {
  return apiRequest("/api/tasks/today");
}

export function getTasksByMonth(year, month) {
  return apiRequest(`/api/tasks/by-month?year=${year}&month=${month}`);
}

export function createTask(taskTitle) {
  return apiRequest("/api/tasks", {
    method: "POST",
    body: JSON.stringify({ task_title: taskTitle }),
  });
}

export function toggleTask(taskId) {
  return apiRequest(`/api/tasks/${taskId}/toggle`, { method: "PATCH" });
}

export function deleteTask(taskId) {
  return apiRequest(`/api/tasks/${taskId}`, { method: "DELETE" });
}
