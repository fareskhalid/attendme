import { useEffect, useState } from "react";
import { getDailyReport } from "../../services/adminApi";
import { formatEmploymentType } from "../../lib/format";

export default function AdminDailyReportPanel() {
  const [date, setDate] = useState(new Date().toISOString().slice(0, 10));
  const [report, setReport] = useState([]);
  const [error, setError] = useState("");

  async function loadReport() {
    setError("");
    try {
      const data = await getDailyReport(date);
      setReport(data.report);
    } catch (err) {
      setError(err.message);
    }
  }

  useEffect(() => {
    loadReport();
  }, []);

  return (
    <section className="panel">
      <div className="panel-header">
        <div>
          <h2>Daily report</h2>
          <p>Active employees only. Includes team.</p>
        </div>
      </div>
      <div className="panel-body">
        <div className="toolbar">
          <input type="date" value={date} onChange={(e) => setDate(e.target.value)} />
          <button type="button" className="btn btn-secondary" onClick={loadReport}>
            Refresh
          </button>
        </div>
        {error ? <div className="alert alert-error">{error}</div> : null}
        <div className="table-wrap">
          <table className="data-table">
            <thead>
              <tr>
                <th>Employee</th>
                <th>Team</th>
                <th>Type</th>
                <th>Check-in</th>
                <th>Check-out</th>
                <th>Tasks</th>
              </tr>
            </thead>
            <tbody>
              {report.map((row) => (
                <tr key={row.user_id}>
                  <td>{row.full_name}</td>
                  <td>{row.team_name || "—"}</td>
                  <td>{formatEmploymentType(row.employment_type)}</td>
                  <td>{row.check_in_at || "—"}</td>
                  <td>{row.check_out_at || "—"}</td>
                  <td>
                    {row.tasks_done}/{row.total_tasks}
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      </div>
    </section>
  );
}
