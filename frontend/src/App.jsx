import { useCallback, useState } from "react";
import LoginPage from "./features/auth/LoginPage";
import DashboardLayout from "./layout/DashboardLayout";
import AttendancePanel from "./features/attendance/AttendancePanel";
import TaskPanel from "./features/tasks/TaskPanel";
import TaskHistoryPanel from "./features/tasks/TaskHistoryPanel";
import AdminHub from "./features/admin/AdminHub";
import useAuthSession from "./hooks/useAuthSession";

export default function App() {
  const [taskRefresh, setTaskRefresh] = useState(0);
  const { user, authError, setAuthError, setUser, logout } = useAuthSession();

  const bumpTaskContext = useCallback(() => {
    setTaskRefresh((x) => x + 1);
  }, []);

  if (!user) {
    return <LoginPage onLoggedIn={setUser} error={authError} setError={setAuthError} />;
  }

  return (
    <DashboardLayout user={user} onLogout={logout}>
      <div className="dashboard-grid">
        <AttendancePanel user={user} onStatusChange={bumpTaskContext} />
        <TaskPanel refreshKey={taskRefresh} />
      </div>
      <TaskHistoryPanel />
      {user.role === "admin" ? <AdminHub /> : null}
    </DashboardLayout>
  );
}
