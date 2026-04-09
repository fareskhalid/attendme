import { useEffect, useState } from "react";
import { logout, me } from "../services/authApi";

export default function useAuthSession() {
  const [user, setUser] = useState(() => {
    const raw = localStorage.getItem("user");
    return raw ? JSON.parse(raw) : null;
  });
  const [authError, setAuthError] = useState("");

  useEffect(() => {
    const token = localStorage.getItem("token");
    if (!token) return;
    let cancelled = false;

    (async () => {
      try {
        const data = await me();
        if (cancelled || !data.user || Object.keys(data.user).length === 0) return;
        setUser(data.user);
        localStorage.setItem("user", JSON.stringify(data.user));
      } catch {
        localStorage.removeItem("token");
        localStorage.removeItem("user");
        if (!cancelled) setUser(null);
      }
    })();

    return () => {
      cancelled = true;
    };
  }, []);

  const login = (nextUser) => {
    setUser(nextUser);
  };

  const signOut = async () => {
    try {
      await logout();
    } catch {
      // Ignore API failures and clear local state anyway.
    } finally {
      localStorage.removeItem("token");
      localStorage.removeItem("user");
      setUser(null);
      setAuthError("");
    }
  };

  return {
    user,
    authError,
    setAuthError,
    setUser: login,
    logout: signOut,
  };
}
