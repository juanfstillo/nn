/**
 * Convierte un string de fecha UTC (ISO 8601) a un formato local legible.
 * Ej: "2026-03-10T13:00:00Z" -> "10 mar, 10:00"
 */
export const formatUTCTime = (utcString) => {
  if (!utcString) return 'Sin fecha';

  // Al pasarle la 'Z' al final, JS entiende que es UTC
  const date = new Date(utcString);

  // Verificamos que la fecha sea válida por si el backend manda algo raro
  if (isNaN(date.getTime())) return utcString;

  // Intl.DateTimeFormat usa automáticamente la zona horaria del dispositivo
  return new Intl.DateTimeFormat('es-AR', {
    day: '2-digit',
    month: 'short',
    hour: '2-digit',
    minute: '2-digit',
    hour12: false // Formato 24hs
  }).format(date);
};