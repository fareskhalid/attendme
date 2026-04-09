import { useEffect, useMemo, useState } from "react";
import { createTask, deleteTask, getTodayTasks, toggleTask } from "../../services/tasksApi";
import { localTodayStr } from "../../lib/date";
import { IconList } from "../../components/icons";

export default function TaskPanel({ refreshKey }) {
  const [tasks, setTasks] = useState([]);
  const [canAdd, setCanAdd] = useState(false);
  const [title, setTitle] = useState("");
  const [message, setMessage] = useState("");
  const [messageTone, setMessageTone] = useState("");
  const today = localTodayStr();

  async function loadTasks() {
    const data = await getTodayTasks();
    setTasks(data.tasks || []);
    setCanAdd(Boolean(data.can_add_tasks));
  }

  useEffect(() => {
    loadTasks();
  }, [refreshKey]);

  async function handleCreateTask(e) {
    e.preventDefault();
    if (!title.trim()) return;
    setMessage("");
    setMessageTone("");
    try {
      await createTask(title);
      setTitle("");
      setMessage("Task added.");
      setMessageTone("ok");
      await loadTasks();
    } catch (err) {
      setMessage(err.message);
      setMessageTone("err");
    }
  }

  async function handleToggleTask(taskId) {
    try {
      await toggleTask(taskId);
      await loadTasks();
    } catch {
      // Ignore here, server still enforces rules.
    }
  }

  async function handleDeleteTask(taskId) {
    try {
      await deleteTask(taskId);
      await loadTasks();
    } catch {
      // Ignore here, server still enforces rules.
    }
  }

  const doneRatio = useMemo(() => {
    if (!tasks.length) return { done: 0, total: 0 };
    const done = tasks.filter((t) => Number(t.is_done) === 1).length;
    return { done, total: tasks.length };
  }, [tasks]);

  const blockAdd = !canAdd;

  return (
    <section className="panel">
      <div className="panel-header">
        <div>
          <h2>
            <span className="icon-wrap" aria-hidden>
              <IconList />
            </span>
            Today&apos;s tasks
          </h2>
          <p>Only today&apos;s tasks can be edited. Check in first to add new items.</p>
        </div>
      </div>
      <div className="panel-body">
        <p className="task-meta">
          Completed: <strong>{doneRatio.done}</strong> / {doneRatio.total}
        </p>
        {blockAdd ? <div className="banner-note">Check in to add new tasks for today.</div> : null}
        <form className="task-form" onSubmit={handleCreateTask}>
          <input
            className="input"
            placeholder="What did you work on today?"
            value={title}
            onChange={(e) => setTitle(e.target.value)}
            aria-label="New task"
            disabled={blockAdd}
          />
          <button type="submit" className="btn btn-primary" disabled={blockAdd}>
            Add
          </button>
        </form>

        {tasks.length === 0 ? (
          <div className="empty-state">No tasks for today yet.</div>
        ) : (
          <ul className="task-list">
            {tasks.map((task) => {
              const done = Number(task.is_done) === 1;
              const isTodayRow = String(task.task_date || today) === today;
              const editable = isTodayRow;
              return (
                <li key={task.id} className={`task-item${done ? " done" : ""}`}>
                  <label>
                    <input
                      type="checkbox"
                      className="task-check"
                      checked={done}
                      disabled={!editable}
                      onChange={() => editable && handleToggleTask(task.id)}
                    />
                    <span className="task-title">{task.task_title}</span>
                  </label>
                  {editable ? (
                    <button type="button" className="btn btn-danger-ghost" onClick={() => handleDeleteTask(task.id)}>
                      Remove
                    </button>
                  ) : (
                    <span className="task-readonly">Past day</span>
                  )}
                </li>
              );
            })}
          </ul>
        )}

        {message ? <div className={`toast-inline ${messageTone === "ok" ? "ok" : "err"}`}>{message}</div> : null}
      </div>
    </section>
  );
}
