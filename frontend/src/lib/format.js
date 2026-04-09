export function formatEmploymentType(value) {
  if (value == null || value === "") return "—";
  return String(value).replace(/_/g, " ");
}
