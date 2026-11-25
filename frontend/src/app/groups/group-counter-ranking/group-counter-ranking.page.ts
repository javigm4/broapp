import { ChangeDetectorRef, Component, OnInit } from '@angular/core';
import { ActivatedRoute, ActivatedRouteSnapshot } from '@angular/router';
import { CounterEntry } from '../../core/models/counter.model';
import { CounterService } from '../../core/services/counter.service';

interface SeriesPoint {
  x: number;
  y: number;
}

interface Series {
  userId: number;
  name: string;
  avatarUrl: string | null;
  color: string;
  total: number;
  points: SeriesPoint[];
  path: string;
  labelX: number;
  labelY: number;
}

/** Fixed categorical order — never cycled/reassigned per render, so a user always gets the same color across visits. */
const PALETTE = ['var(--lime)', 'var(--orange)', 'var(--pastel-blue)', 'var(--pastel-pink)', 'var(--pastel-violet)', 'var(--pastel-green)', 'var(--pastel-yellow)'];

const WIDTH = 320;
const HEIGHT = 180;
const PADDING = 24;

@Component({
  selector: 'app-group-counter-ranking',
  templateUrl: './group-counter-ranking.page.html',
  styleUrls: ['./group-counter-ranking.page.scss'],
  standalone: false,
})
export class GroupCounterRankingPage implements OnInit {
  counterId = Number(this.route.snapshot.paramMap.get('counterId'));
  counterName = this.route.snapshot.queryParamMap.get('name') || 'Contador';

  loading = true;
  series: Series[] = [];
  ranking: Array<{ name: string; total: number; color: string; avatarUrl: string | null }> = [];
  gridLines: number[] = [0, 0.25, 0.5, 0.75, 1];
  chartWidth = WIDTH;
  chartHeight = HEIGHT;

  get backHref(): string {
    const groupId = this.findParam(this.route.snapshot, 'id');
    return `/groups/${groupId}/counters`;
  }

  constructor(private route: ActivatedRoute, private counterService: CounterService, private cd: ChangeDetectorRef) {}

  ngOnInit(): void {
    this.counterService.entries(this.counterId).subscribe({
      next: (entries) => {
        this.build(entries);
        this.loading = false;
        this.cd.detectChanges();
      },
      error: () => {
        this.loading = false;
        this.cd.detectChanges();
      },
    });
  }

  private build(entries: CounterEntry[]): void {
    if (!entries.length) return;

    const sorted = [...entries].sort((a, b) => a.created_at.localeCompare(b.created_at));
    const days = [...new Set(sorted.map((e) => e.created_at.slice(0, 10)))].sort();

    const byUser = new Map<number, { name: string; avatarUrl: string | null; running: number; perDay: Map<string, number> }>();
    for (const entry of sorted) {
      const key = entry.user_id;
      const bucket =
        byUser.get(key) ??
        {
          name: entry.user?.nickname || entry.user?.name || 'Alguien',
          avatarUrl: entry.user?.avatar_url ?? null,
          running: 0,
          perDay: new Map<string, number>(),
        };
      const day = entry.created_at.slice(0, 10);
      bucket.perDay.set(day, (bucket.perDay.get(day) ?? 0) + entry.amount);
      byUser.set(key, bucket);
    }

    const maxTotal = Math.max(
      1,
      ...[...byUser.values()].map((u) => [...u.perDay.values()].reduce((sum, v) => sum + v, 0))
    );

    const usableWidth = this.chartWidth - PADDING * 2;
    const usableHeight = this.chartHeight - PADDING * 2;
    const xFor = (i: number) => PADDING + (days.length > 1 ? (i / (days.length - 1)) * usableWidth : usableWidth / 2);
    const yFor = (value: number) => PADDING + usableHeight - (value / maxTotal) * usableHeight;

    let colorIndex = 0;
    this.series = [...byUser.entries()]
      .map(([userId, bucket]) => {
        let running = 0;
        const points: SeriesPoint[] = days.map((day, i) => {
          running += bucket.perDay.get(day) ?? 0;
          return { x: xFor(i), y: yFor(running) };
        });

        const color = PALETTE[colorIndex % PALETTE.length];
        colorIndex++;

        return {
          userId,
          name: bucket.name,
          avatarUrl: bucket.avatarUrl,
          color,
          total: running,
          points,
          path: points.map((p, i) => `${i === 0 ? 'M' : 'L'}${p.x.toFixed(1)},${p.y.toFixed(1)}`).join(' '),
          labelX: points[points.length - 1].x,
          labelY: points[points.length - 1].y,
        };
      })
      .sort((a, b) => b.total - a.total);

    this.ranking = this.series.map((s) => ({ name: s.name, total: s.total, color: s.color, avatarUrl: s.avatarUrl }));
  }

  private findParam(snapshot: ActivatedRouteSnapshot | null, key: string): string | null {
    for (let node: ActivatedRouteSnapshot | null = snapshot; node; node = node.parent) {
      const value = node.paramMap.get(key);
      if (value !== null) return value;
    }
    return null;
  }
}
