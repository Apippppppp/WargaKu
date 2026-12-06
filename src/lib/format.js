const MONTHS = { Jan: 1, Feb: 2, Mar: 3, Apr: 4, Mei: 5, Jun: 6, Jul: 7, Agt: 8, Sep: 9, Okt: 10, Nov: 11, Des: 12 };

/** "Nov 2026" -> "2026-11" (format periode di database). */
export function periodToRaw(label) {
  const [mon, year] = String(label || '').split(' ');
  const m = MONTHS[mon];
  return m && year ? `${year}-${String(m).padStart(2, '0')}` : null;
}
