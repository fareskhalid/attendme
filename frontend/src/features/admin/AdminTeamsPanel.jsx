import { useEffect, useState } from "react";
import { createTeam, deleteTeam, getTeams, updateTeam } from "../../services/adminApi";

export default function AdminTeamsPanel() {
  const [teams, setTeams] = useState([]);
  const [name, setName] = useState("");
  const [editId, setEditId] = useState(null);
  const [editName, setEditName] = useState("");
  const [msg, setMsg] = useState("");

  async function load() {
    const data = await getTeams();
    setTeams(data.teams || []);
  }

  useEffect(() => {
    load();
  }, []);

  async function handleCreateTeam(e) {
    e.preventDefault();
    if (!name.trim()) return;
    setMsg("");
    try {
      await createTeam(name.trim());
      setName("");
      await load();
    } catch (err) {
      setMsg(err.message);
    }
  }

  async function handleSaveEdit(id) {
    setMsg("");
    try {
      await updateTeam(id, editName.trim());
      setEditId(null);
      await load();
    } catch (err) {
      setMsg(err.message);
    }
  }

  async function handleDeleteTeam(id) {
    if (!window.confirm("Delete this team? Members will be unassigned from this team (team will become empty).")) return;
    setMsg("");
    try {
      await deleteTeam(id);
      await load();
    } catch (err) {
      setMsg(err.message);
    }
  }

  return (
    <section className="panel">
      <div className="panel-header">
        <div>
          <h2>Teams</h2>
          <p>Create departments like Social Media, Web, or Mobile. Employees must belong to a team.</p>
        </div>
      </div>
      <div className="panel-body">
        <form className="task-form" onSubmit={handleCreateTeam}>
          <input className="input" placeholder="New team name" value={name} onChange={(e) => setName(e.target.value)} />
          <button type="submit" className="btn btn-primary">
            Add team
          </button>
        </form>
        {msg ? <div className="alert alert-error">{msg}</div> : null}
        <ul className="admin-list">
          {teams.map((team) => (
            <li key={team.id} className="admin-list-item">
              {editId === team.id ? (
                <>
                  <input className="input input-inline" value={editName} onChange={(e) => setEditName(e.target.value)} />
                  <button type="button" className="btn btn-primary btn-sm" onClick={() => handleSaveEdit(team.id)}>
                    Save
                  </button>
                  <button type="button" className="btn btn-ghost btn-sm" onClick={() => setEditId(null)}>
                    Cancel
                  </button>
                </>
              ) : (
                <>
                  <span className="admin-list-title">{team.name}</span>
                  <button
                    type="button"
                    className="btn btn-secondary btn-sm"
                    onClick={() => {
                      setEditId(team.id);
                      setEditName(team.name);
                    }}
                  >
                    Rename
                  </button>
                  <button type="button" className="btn btn-danger-ghost btn-sm" onClick={() => handleDeleteTeam(team.id)}>
                    Delete
                  </button>
                </>
              )}
            </li>
          ))}
        </ul>
      </div>
    </section>
  );
}
