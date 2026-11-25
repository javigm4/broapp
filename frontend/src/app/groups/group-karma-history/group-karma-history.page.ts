import { ChangeDetectorRef, Component, OnInit } from '@angular/core';
import { ActivatedRoute } from '@angular/router';
import { KarmaHistoryPeriod } from '../../core/models/karma-history.model';
import { KarmaHistoryService } from '../../core/services/karma-history.service';

const MONTH_NAMES = [
  'enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio',
  'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre',
];

@Component({
  selector: 'app-group-karma-history',
  templateUrl: './group-karma-history.page.html',
  styleUrls: ['./group-karma-history.page.scss'],
  standalone: false,
})
export class GroupKarmaHistoryPage implements OnInit {
  groupId = Number(this.route.snapshot.paramMap.get('id'));
  periods: KarmaHistoryPeriod[] = [];
  loading = true;

  constructor(
    private route: ActivatedRoute,
    private karmaHistoryService: KarmaHistoryService,
    private cd: ChangeDetectorRef
  ) {}

  get backHref(): string {
    return `/groups/${this.groupId}/group`;
  }

  ngOnInit(): void {
    this.karmaHistoryService.list(this.groupId).subscribe({
      next: (periods) => {
        this.periods = periods;
        this.loading = false;
        this.cd.detectChanges();
      },
      error: () => {
        this.loading = false;
        this.cd.detectChanges();
      },
    });
  }

  periodLabel(period: string): string {
    const [year, month] = period.split('-').map(Number);
    const name = MONTH_NAMES[(month ?? 1) - 1] ?? period;
    return `${name.charAt(0).toUpperCase()}${name.slice(1)} ${year}`;
  }

  initials(name: string): string {
    return name
      .split(' ')
      .filter(Boolean)
      .slice(0, 2)
      .map((part) => part[0]?.toUpperCase() ?? '')
      .join('');
  }
}
