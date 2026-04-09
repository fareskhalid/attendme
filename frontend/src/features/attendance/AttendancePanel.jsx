import { useCallback, useEffect, useState } from "react";
import { checkIn, checkOut, getTodayAttendance } from "../../services/attendanceApi";
import { formatEmploymentType } from "../../lib/format";
import { IconClock } from "../../components/icons";

export default function AttendancePanel({ user, onStatusChange }) {
  const [status, setStatus] = useState(null);
  const [msg, setMsg] = useState("");
  const [msgTone, setMsgTone] = useState("");

  const checkedIn = Boolean(status?.check_in_at);
  const checkedOut = Boolean(status?.check_out_at);

  const fetchStatus = useCallback(async () => {
    const data = await getTodayAttendance();
    setStatus(data.attendance);
    onStatusChange?.();
  }, [onStatusChange]);

  useEffect(() => {
    fetchStatus();
  }, [fetchStatus]);

  async function handleCheckIn() {
    setMsg("");
    setMsgTone("");
    try {
      const data = await checkIn();
      setMsg(data.message);
      setMsgTone("ok");
      await fetchStatus();
    } catch (err) {
      setMsg(err.message);
      setMsgTone("err");
    }
  }

  async function handleCheckOut() {
    setMsg("");
    setMsgTone("");
    try {
      const data = await checkOut();
      setMsg(data.message);
      setMsgTone("ok");
      await fetchStatus();
    } catch (err) {
      setMsg(err.message);
      setMsgTone("err");
    }
  }

  return (
    <section className="panel">
      <div className="panel-header">
        <div>
          <h2>
            <span className="icon-wrap" aria-hidden>
              <IconClock />
            </span>
            Attendance
          </h2>
          <p>
            {user.full_name} · {formatEmploymentType(user.employment_type)}
            {user.team_name ? ` · ${user.team_name}` : user.role === "employee" ? " · No team" : ""}
          </p>
        </div>
      </div>
      <div className="panel-body">
        <div className="stat-row">
          <div className="stat">
            <div className="stat-label">Check-in</div>
            <div className="stat-value">{status?.check_in_at || "—"}</div>
          </div>
          <div className="stat">
            <div className="stat-label">Check-out</div>
            <div className="stat-value">{status?.check_out_at || "—"}</div>
          </div>
        </div>
        <div className="actions-row">
          <button type="button" className="btn btn-primary" onClick={handleCheckIn} disabled={checkedIn}>
            Check in
          </button>
          <button type="button" className="btn btn-secondary" onClick={handleCheckOut} disabled={!checkedIn || checkedOut}>
            Check out
          </button>
        </div>
        {msg ? <div className={`toast-inline ${msgTone === "ok" ? "ok" : "err"}`}>{msg}</div> : null}
        <p className="hint">Full-time: check-in window 09:00-18:00 (server time). You must check in before adding tasks.</p>
      </div>
    </section>
  );
}
