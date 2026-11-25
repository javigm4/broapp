import { ChangeDetectorRef, Component, OnInit } from '@angular/core';
import { ActivatedRoute } from '@angular/router';
import { Group, GroupMemberSummary } from '../../core/models/group.model';
import { GroupService } from '../../core/services/group.service';
import { CounterService } from '../../core/services/counter.service';

@Component({
  selector: 'app-group-ranking',
  templateUrl: './group-ranking.page.html',
  styleUrls: ['./group-ranking.page.scss'],
  standalone: false,
})
export class GroupRankingPage implements OnInit {
  groupId = Number(this.route.snapshot.paramMap.get('id'));
  group: Group | null = null;
  members: GroupMemberSummary[] = [];
  counterRanking: Array<{ name: string; total: number; avatar_url: string | null }> = [];
  loading = true;

  get backHref(): string {
    return `/groups/${this.groupId}/mas`;
  }

  constructor(
    private route: ActivatedRoute,
    private groupService: GroupService,
    private counterService: CounterService,
    private cd: ChangeDetectorRef
  ) {}

  ngOnInit(): void {
    this.groupService.get(this.groupId).subscribe({
      next: (group) => {
        this.group = group;
        this.members = group.members ?? [];
        this.loading = false;
        this.cd.detectChanges();
      },
      error: () => {
        this.loading = false;
        this.cd.detectChanges();
      },
    });

    this.counterService.groupRanking(this.groupId).subscribe({
      next: (rows) => {
        this.counterRanking = rows.map((row) => ({
          name: row.user?.nickname || row.user?.name || 'Alguien',
          total: row.total,
          avatar_url: row.user?.avatar_url ?? null,
        }));
        this.cd.detectChanges();
      },
    });
  }

  get karmaRanking(): GroupMemberSummary[] {
    return [...this.members].sort((a, b) => (b.pivot?.karma_points ?? 0) - (a.pivot?.karma_points ?? 0));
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
