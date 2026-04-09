import { useEffect, useMemo, useState } from "react";
import { getEmployeeTasksByMonth, getEmployees } from "../../services/adminApi";
import { monthLabel, shiftMonth } from "../../lib/date";

export default function AdminEmployeeTasksPanel() {
  const [employees, setEmployees] = useState([]);
  const [employeeId, setEmployeeId] = useState("");
  const now = new Date();
  const [year, setYear] = useState(now.getFullYear());
  const [month, setMonth] = useState(now.getMonth() + 1);
  const [days, setDays] = useState([]);
  const [meta, setMeta] = useState(null);
  const [loading, setLoading] = useState(false);

  useEffect(() => {
    (async () => {
      const data = await getEmployees();
      setEmployees(data.employees || []);
    })();
  }, []);

  async function load() {
    if (!employeeId) return;
    setLoading(true);
    try {
      const data = await getEmployeeTasksByMonth(employeeId, year, month);
      setDays(data.days || []);
      setMeta(data.employee);
    } catch {
      setDays([]);
      setMeta(null);
    } finally {
      setLoading(false);
    }
  }

  useEffect(() => {
    if (!employeeId) {
      setDays([]);
      setMeta(null);
      return;
    }
    load();
  }, [employeeId, year, month]);

  function handleShiftMonth(delta) {
    const next = shiftMonth(year, month, delta);
    setYear(next.year);
    setMonth(next.month);
  }

  const label = useMemo(() => monthLabel(year, month), [year, month]);

  return (
    <section className="panel">
      <div className="panel-header">
        <div>
          <h2>Tasks by employee</h2>
          <p>Browse any employee&apos;s tasks by month and day (read-only).</p>
        </div>
      </div>
      <div className="panel-body">
        <div className="toolbar toolbar-wrap">
          <select className="input input-select" value={employeeId} onChange={(e) => setEmployeeId(e.target.value)}>
            <option value="">Select employee</option>
            {employees.map((emp) => (
              <option key={emp.id} value={emp.id}>
                {emp.full_name} ({emp.email})
              </option>
            ))}
          </select>
          <div className="month-nav">
            <button type="button" className="btn btn-secondary btn-icon" onClick={() => handleShiftMonth(-1)}>
              ‹
            </button>
            <span className="month-label">{label}</span>
            <button type="button" className="btn btn-secondary btn-icon" onClick={() => handleShiftMonth(1)}>
              ›
            </button>
          </div>
        </div>
        {meta ? (
          <p className="muted">
            Viewing: <strong>{meta.full_name}</strong>
            {meta.team_name ? ` · ${meta.team_name}` : ""}
          </p>
        ) : null}
        {loading ? <p className="muted">Loading...</p> : null}
        {!loading && employeeId && days.length === 0 ? <div className="empty-state">No tasks this month.</div> : null}
        <div className="day-groups">
          {days.map((group) => (
            <div key={group.date} className="day-group">
              <div className="day-group-head">
                <span className="day-date">{group.date}</span>
              </div>
              <ul className="history-task-list">
                {group.tasks.map((task) => (
                  <li key={task.id} className={Number(task.is_done) === 1 ? "done" : ""}>
                    <span className="dot" aria-hidden />
                    {task.task_title}
                    {Number(task.is_done) === 1 ? <span className="pill pill-done">Done</span> : null}
                  </li>
                ))}
              </ul>
            </div>
          ))}
        </div>
      </div>
    </section>
  );
}
