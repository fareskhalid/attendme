import { useEffect, useState } from "react";
import { createEmployee, deleteEmployee, getEmployees, getTeams, updateEmployee } from "../../services/adminApi";

export default function AdminEmployeesPanel() {
  const [employees, setEmployees] = useState([]);
  const [teams, setTeams] = useState([]);
  const [msg, setMsg] = useState("");
  const [form, setForm] = useState({
    full_name: "",
    email: "",
    password: "",
    employment_type: "full_time",
    role: "employee",
    team_id: "",
  });
  const [editing, setEditing] = useState(null);

  async function loadAll() {
    const [employeesRes, teamsRes] = await Promise.all([getEmployees(), getTeams()]);
    setEmployees(employeesRes.employees || []);
    setTeams(teamsRes.teams || []);
  }

  useEffect(() => {
    loadAll();
  }, []);

  async function handleCreateEmployee(e) {
    e.preventDefault();
    setMsg("");
    const teamId = form.team_id === "" ? null : Number(form.team_id);
    const payload = {
      full_name: form.full_name.trim(),
      email: form.email.trim(),
      password: form.password,
      employment_type: form.employment_type,
      role: form.role,
      team_id: form.role === "admin" ? null : teamId,
    };
    try {
      await createEmployee(payload);
      setForm({ full_name: "", email: "", password: "", employment_type: "full_time", role: "employee", team_id: "" });
      await loadAll();
    } catch (err) {
      setMsg(err.message);
    }
  }

  async function handleSaveEdit() {
    if (!editing) return;
    setMsg("");
    const payload = {
      full_name: editing.full_name.trim(),
      email: editing.email.trim(),
      employment_type: editing.employment_type,
      role: editing.role,
      is_active: editing.is_active,
      team_id: editing.role === "admin" ? null : editing.team_id === "" || editing.team_id === null ? null : Number(editing.team_id),
    };
    if (editing.password) payload.password = editing.password;
    try {
      await updateEmployee(editing.id, payload);
      setEditing(null);
      await loadAll();
    } catch (err) {
      setMsg(err.message);
    }
  }

  async function handleDeleteEmployee(employeeId) {
    if (!window.confirm("Permanently delete this employee and all their data?")) return;
    setMsg("");
    try {
      await deleteEmployee(employeeId);
      await loadAll();
    } catch (err) {
      setMsg(err.message);
    }
  }

  return (
    <section className="panel">
      <div className="panel-header">
        <div>
          <h2>Employees</h2>
          <p>Add, edit, disable, or remove accounts. Admins are not assigned to a team.</p>
        </div>
      </div>
      <div className="panel-body">
        <h3 className="subhead">Create employee</h3>
        <form className="form-grid" onSubmit={handleCreateEmployee}>
          <input className="input" placeholder="Full name" value={form.full_name} onChange={(e) => setForm({ ...form, full_name: e.target.value })} required />
          <input className="input" type="email" placeholder="Email" value={form.email} onChange={(e) => setForm({ ...form, email: e.target.value })} required />
          <input className="input" type="password" placeholder="Password" value={form.password} onChange={(e) => setForm({ ...form, password: e.target.value })} required />
          <select className="input" value={form.employment_type} onChange={(e) => setForm({ ...form, employment_type: e.target.value })}>
            <option value="full_time">Full-time</option>
            <option value="part_time">Part-time</option>
          </select>
          <select className="input" value={form.role} onChange={(e) => setForm({ ...form, role: e.target.value })}>
            <option value="employee">Employee</option>
            <option value="admin">Admin</option>
          </select>
          {form.role === "employee" ? (
            <select className="input" value={form.team_id} onChange={(e) => setForm({ ...form, team_id: e.target.value })} required>
              <option value="">Select team</option>
              {teams.map((team) => (
                <option key={team.id} value={team.id}>
                  {team.name}
                </option>
              ))}
            </select>
          ) : null}
          <button type="submit" className="btn btn-primary">
            Create
          </button>
        </form>

        {msg ? <div className="alert alert-error">{msg}</div> : null}

        <h3 className="subhead">All accounts</h3>
        <div className="table-wrap">
          <table className="data-table">
            <thead>
              <tr>
                <th>Name</th>
                <th>Email</th>
                <th>Team</th>
                <th>Role</th>
                <th>Status</th>
                <th />
              </tr>
            </thead>
            <tbody>
              {employees.map((row) => (
                <tr key={row.id} className={Number(row.is_active) === 0 ? "row-muted" : ""}>
                  <td>{row.full_name}</td>
                  <td>{row.email}</td>
                  <td>{row.team_name || "—"}</td>
                  <td>{row.role}</td>
                  <td>{Number(row.is_active) === 1 ? "Active" : "Disabled"}</td>
                  <td className="td-actions">
                    <button type="button" className="btn btn-secondary btn-sm" onClick={() => setEditing({ ...row, password: "", team_id: row.team_id ?? "" })}>
                      Edit
                    </button>
                    <button type="button" className="btn btn-danger-ghost btn-sm" onClick={() => handleDeleteEmployee(row.id)}>
                      Delete
                    </button>
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>

        {editing ? (
          <div className="modal-overlay" role="dialog" aria-modal="true">
            <div className="modal-card">
              <h3>Edit employee</h3>
              <div className="form-stack">
                <input className="input" value={editing.full_name} onChange={(e) => setEditing({ ...editing, full_name: e.target.value })} />
                <input className="input" type="email" value={editing.email} onChange={(e) => setEditing({ ...editing, email: e.target.value })} />
                <input className="input" type="password" placeholder="New password (optional)" value={editing.password} onChange={(e) => setEditing({ ...editing, password: e.target.value })} />
                <select className="input" value={editing.employment_type} onChange={(e) => setEditing({ ...editing, employment_type: e.target.value })}>
                  <option value="full_time">Full-time</option>
                  <option value="part_time">Part-time</option>
                </select>
                <select className="input" value={editing.role} onChange={(e) => setEditing({ ...editing, role: e.target.value })}>
                  <option value="employee">Employee</option>
                  <option value="admin">Admin</option>
                </select>
                {editing.role === "employee" ? (
                  <select
                    className="input"
                    value={editing.team_id === null || editing.team_id === "" ? "" : String(editing.team_id)}
                    onChange={(e) => setEditing({ ...editing, team_id: e.target.value === "" ? null : e.target.value })}
                  >
                    <option value="">Select team</option>
                    {teams.map((team) => (
                      <option key={team.id} value={String(team.id)}>
                        {team.name}
                      </option>
                    ))}
                  </select>
                ) : null}
                <label className="check-row">
                  <input type="checkbox" checked={Number(editing.is_active) === 1} onChange={(e) => setEditing({ ...editing, is_active: e.target.checked ? 1 : 0 })} />
                  Active (can sign in)
                </label>
              </div>
              <div className="modal-actions">
                <button type="button" className="btn btn-primary" onClick={handleSaveEdit}>
                  Save
                </button>
                <button type="button" className="btn btn-ghost" onClick={() => setEditing(null)}>
                  Cancel
                </button>
              </div>
            </div>
          </div>
        ) : null}
      </div>
    </section>
  );
}
