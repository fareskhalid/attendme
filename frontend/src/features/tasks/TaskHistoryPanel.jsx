import { useEffect, useMemo, useState } from "react";
import { IconChart } from "../../components/icons";
import { localTodayStr, monthLabel, shiftMonth } from "../../lib/date";
import { getTasksByMonth } from "../../services/tasksApi";

export default function TaskHistoryPanel() {
  const now = new Date();
  const [year, setYear] = useState(now.getFullYear());
  const [month, setMonth] = useState(now.getMonth() + 1);
  const [days, setDays] = useState([]);
  const [loading, setLoading] = useState(false);
  const today = localTodayStr();

  async function load() {
    setLoading(true);
    try {
      const data = await getTasksByMonth(year, month);
      setDays(data.days || []);
    } catch {
      setDays([]);
    } finally {
      setLoading(false);
    }
  }

  useEffect(() => {
    load();
  }, [year, month]);

  function handleShiftMonth(delta) {
    const next = shiftMonth(year, month, delta);
    setYear(next.year);
    setMonth(next.month);
  }

  const label = useMemo(() => monthLabel(year, month), [year, month]);

  return (
    <section className="panel panel-wide">
      <div className="panel-header">
        <div>
          <h2>
            <span className="icon-wrap" aria-hidden>
              <IconChart />
            </span>
            Task history by month
          </h2>
          <p>Tasks grouped by day. Only today&apos;s entries can be changed from the panel above.</p>
        </div>
        <div className="month-nav">
          <button type="button" className="btn btn-secondary btn-icon" onClick={() => handleShiftMonth(-1)} aria-label="Previous month">
            ‹
          </button>
          <span className="month-label">{label}</span>
          <button type="button" className="btn btn-secondary btn-icon" onClick={() => handleShiftMonth(1)} aria-label="Next month">
            ›
          </button>
        </div>
      </div>
      <div className="panel-body">
        {loading ? <p className="muted">Loading...</p> : null}
        {!loading && days.length === 0 ? <div className="empty-state">No tasks recorded this month.</div> : null}
        <div className="day-groups">
          {days.map((group) => (
            <div key={group.date} className="day-group">
              <div className="day-group-head">
                <span className="day-date">{group.date}</span>
                {group.date === today ? <span className="pill pill-today">Today</span> : null}
              </div>
              <ul className="history-task-list">
                {group.tasks.map((t) => (
                  <li key={t.id} className={Number(t.is_done) === 1 ? "done" : ""}>
                    <span className="dot" aria-hidden />
                    {t.task_title}
                    {Number(t.is_done) === 1 ? <span className="pill pill-done">Done</span> : null}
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
