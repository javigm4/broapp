import { Plan } from './plan.model';

/** UTC "YYYYMMDDTHHMMSSZ", the format both .ics and Google Calendar's URL expect. */
function toUtcStamp(iso: string): string {
  return new Date(iso).toISOString().replace(/[-:]/g, '').split('.')[0] + 'Z';
}

/** Google has no "add to calendar" API — this is its documented render-with-prefilled-fields URL. */
export function googleCalendarUrl(plan: Plan): string {
  const start = toUtcStamp(plan.starts_at);
  const end = toUtcStamp(plan.ends_at ?? new Date(new Date(plan.starts_at).getTime() + 60 * 60 * 1000).toISOString());

  const params = new URLSearchParams({
    action: 'TEMPLATE',
    text: plan.title,
    dates: `${start}/${end}`,
    details: plan.description ?? '',
    location: plan.location ?? '',
  });

  return `https://calendar.google.com/calendar/render?${params.toString()}`;
}

/**
 * iPadOS 13+ reports itself as "Macintosh" (desktop Safari UA), so a plain
 * iPhone/iPad/iPod check misses iPads — the touch-point check catches those.
 */
export function isIOS(): boolean {
  const ua = navigator.userAgent;
  if (/iPad|iPhone|iPod/.test(ua)) return true;

  return /Macintosh/.test(ua) && navigator.maxTouchPoints > 1;
}
