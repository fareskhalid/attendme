import { useState } from "react";
import { IconChart, IconLayers, IconList, IconUsers } from "../../components/icons";
import AdminTeamsPanel from "./AdminTeamsPanel";
import AdminEmployeesPanel from "./AdminEmployeesPanel";
import AdminDailyReportPanel from "./AdminDailyReportPanel";
import AdminEmployeeTasksPanel from "./AdminEmployeeTasksPanel";

export default function AdminHub() {
  const [tab, setTab] = useState("teams");

  return (
    <div className="admin-hub">
      <nav className="admin-tabs" aria-label="Admin sections">
        <button type="button" className={tab === "teams" ? "active" : ""} onClick={() => setTab("teams")}>
          <IconLayers /> Teams
        </button>
        <button type="button" className={tab === "people" ? "active" : ""} onClick={() => setTab("people")}>
          <IconUsers /> Employees
        </button>
        <button type="button" className={tab === "report" ? "active" : ""} onClick={() => setTab("report")}>
          <IconChart /> Daily report
        </button>
        <button type="button" className={tab === "empTasks" ? "active" : ""} onClick={() => setTab("empTasks")}>
          <IconList /> Tasks by employee
        </button>
      </nav>

      {tab === "teams" ? <AdminTeamsPanel /> : null}
      {tab === "people" ? <AdminEmployeesPanel /> : null}
      {tab === "report" ? <AdminDailyReportPanel /> : null}
      {tab === "empTasks" ? <AdminEmployeeTasksPanel /> : null}
    </div>
  );
}
