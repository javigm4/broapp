import { ChangeDetectorRef, Component, OnInit } from '@angular/core';
import { Router } from '@angular/router';
import { Group } from '../../core/models/group.model';
import { GroupService } from '../../core/services/group.service';
import { AuthService } from '../../core/services/auth.service';
import { StreakService } from '../../core/services/streak.service';

@Component({
  selector: 'app-group-list',
  templateUrl: './group-list.page.html',
  styleUrls: ['./group-list.page.scss'],
  standalone: false,
})
export class GroupListPage implements OnInit {
  groups: Group[] = [];
  loading = true;

  streak = 0;
  streakDoneToday = false;

  constructor(
    private groupService: GroupService,
    private auth: AuthService,
    private streakService: StreakService,
    private router: Router,
    private cd: ChangeDetectorRef
  ) {}

  ngOnInit(): void {
    this.load();
    this.loadStreak();
  }

  ionViewWillEnter(): void {
    this.load();
    this.loadStreak();
  }

  /** Purely informational — the streak itself advances server-side when you post or upload a flash, there's nothing to tap here. */
  private loadStreak(): void {
    this.streakService.status().subscribe({
      next: (status) => {
        this.streak = status.streak;
        this.streakDoneToday = status.claimed_today;
        this.cd.detectChanges();
      },
    });
  }

  load(): void {
    this.loading = true;
    this.groupService.list().subscribe({
      next: (groups) => {
        this.groups = groups;
        this.loading = false;
        this.cd.detectChanges();
      },
      error: () => {
        this.loading = false;
        this.cd.detectChanges();
      },
    });
  }

  openGroup(group: Group): void {
    this.router.navigate(['/groups', group.id]);
  }

  initials(name: string): string {
    return name
      .split(' ')
      .filter(Boolean)
      .slice(0, 2)
      .map((part) => part[0]?.toUpperCase() ?? '')
      .join('');
  }

  /** A stable pastel per group (by id) so the fallback avatar isn't the same color for every group. */
  pastelClass(groupId: number): string {
    const pastels = ['pastel-blue', 'pastel-pink', 'pastel-yellow', 'pastel-green', 'pastel-violet'];
    return pastels[groupId % pastels.length];
  }

  logout(): void {
    this.auth.logout().subscribe(() => this.router.navigateByUrl('/auth/login', { replaceUrl: true }));
  }
}
