import { useState } from "react";
import { login } from "../../services/authApi";

export default function LoginPage({ onLoggedIn, error, setError }) {
  const [email, setEmail] = useState("");
  const [password, setPassword] = useState("");
  const [loading, setLoading] = useState(false);

  async function submit(e) {
    e.preventDefault();
    setLoading(true);
    setError("");
    try {
      const data = await login(email, password);
      localStorage.setItem("token", data.token);
      localStorage.setItem("user", JSON.stringify(data.user));
      onLoggedIn(data.user);
    } catch (err) {
      setError(err.message);
    } finally {
      setLoading(false);
    }
  }

  return (
    <div className="auth-page">
      <div className="auth-hero" aria-hidden>
        <div className="auth-hero-inner">
          <h2>Attendance and daily work, in one place.</h2>
          <p>Structured check-in, teams, and task history without the noise of chat-only tracking.</p>
        </div>
      </div>
      <div className="auth-panel">
        <div className="auth-card">
          <div className="auth-brand">
            <div className="auth-brand-mark" aria-hidden>
              <img src="/favicon.svg" alt="" className="brand-logo" />
            </div>
            <div>
              <h1>AttendMe</h1>
              <span>Workplace attendance</span>
            </div>
          </div>
          <h2>Welcome back</h2>
          <p className="auth-sub">Sign in with your work email.</p>
          <form className="form-stack" onSubmit={submit}>
            <div className="field">
              <label htmlFor="login-email">Email</label>
              <input
                id="login-email"
                className="input"
                type="email"
                autoComplete="username"
                placeholder="you@company.com"
                value={email}
                onChange={(e) => setEmail(e.target.value)}
              />
            </div>
            <div className="field">
              <label htmlFor="login-password">Password</label>
              <input
                id="login-password"
                className="input"
                type="password"
                autoComplete="current-password"
                placeholder="••••••••"
                value={password}
                onChange={(e) => setPassword(e.target.value)}
              />
            </div>
            <button type="submit" className="btn btn-primary btn-block" disabled={loading}>
              {loading ? "Signing in..." : "Sign in"}
            </button>
          </form>
          {error ? <div className="alert alert-error">{error}</div> : null}
        </div>
      </div>
    </div>
  );
}
