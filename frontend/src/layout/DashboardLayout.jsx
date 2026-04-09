export default function DashboardLayout({ user, onLogout, children }) {
  return (
    <div className="app-shell">
      <header className="topbar">
        <div className="topbar-brand">
          <div className="topbar-mark" aria-hidden>
            <img src="/favicon.svg" alt="" className="brand-logo brand-logo-sm" />
          </div>
          <div className="topbar-titles">
            <h1>AttendMe</h1>
            <p>
              {user.full_name}
              {user.team_name ? ` · ${user.team_name}` : null} · {user.role === "admin" ? "Administrator" : "Team member"}
            </p>
          </div>
        </div>
        <div className="topbar-actions">
          <span className="badge-role">{user.role}</span>
          <button type="button" className="btn btn-ghost" onClick={onLogout}>
            Log out
          </button>
        </div>
      </header>
      <main className="main-content">{children}</main>
    </div>
  );
}
