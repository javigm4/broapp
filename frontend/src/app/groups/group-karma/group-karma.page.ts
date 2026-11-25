import { ChangeDetectorRef, Component, OnInit } from '@angular/core';
import { ActivatedRoute } from '@angular/router';
import { AlertController } from '@ionic/angular';
import { Group, GroupMemberSummary } from '../../core/models/group.model';
import { GroupService } from '../../core/services/group.service';
import { AuthService } from '../../core/services/auth.service';

@Component({
  selector: 'app-group-karma',
  templateUrl: './group-karma.page.html',
  styleUrls: ['./group-karma.page.scss'],
  standalone: false,
})
export class GroupKarmaPage implements OnInit {
  groupId = Number(this.route.snapshot.paramMap.get('id'));
  group: Group | null = null;
  members: GroupMemberSummary[] = [];
  loading = true;
  currentUserId: number | null = null;

  /** Only reachable from the "Más" menu — defaultHref="." doesn't resolve to a real route, so back would silently do nothing. */
  get backHref(): string {
    return `/groups/${this.groupId}/mas`;
  }

  constructor(
    private route: ActivatedRoute,
    private groupService: GroupService,
    private auth: AuthService,
    private alertCtrl: AlertController,
    private cd: ChangeDetectorRef
  ) {}

  get isAdmin(): boolean {
    return this.group?.pivot?.role === 'admin';
  }

  initials(name: string): string {
    return name
      .split(' ')
      .filter(Boolean)
      .slice(0, 2)
      .map((part) => part[0]?.toUpperCase() ?? '')
      .join('');
  }

  ngOnInit(): void {
    this.auth.currentUser$.subscribe((user) => {
      this.currentUserId = user?.id ?? null;
      this.cd.detectChanges();
    });
    this.load();
  }

  ionViewWillEnter(): void {
    this.load();
  }

  load(): void {
    this.loading = true;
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
  }

  get myKarma(): number {
    return this.group?.pivot?.karma_points ?? 0;
  }

  get sortedMembers(): GroupMemberSummary[] {
    return [...this.members].sort((a, b) => {
      const aPoints = a.pivot?.karma_points ?? 0;
      const bPoints = b.pivot?.karma_points ?? 0;
      return bPoints - aPoints;
    });
  }

  async grantKarma(member: GroupMemberSummary): Promise<void> {
    if (!this.isAdmin) return;

    const alert = await this.alertCtrl.create({
      header: `Karma para ${member.pivot.nickname || member.name}`,
      inputs: [{ name: 'amount', type: 'number', placeholder: 'Ej. 10 o -5' }],
      buttons: [
        { text: 'Cancelar', role: 'cancel' },
        {
          text: 'Aplicar',
          handler: ({ amount }) => {
            const value = parseInt(amount, 10);
            if (!value) return;

            this.groupService.grantKarma(this.groupId, member.id, value).subscribe({
              next: () => {
                member.pivot.karma_points += value;
                if (member.id === this.currentUserId && this.group?.pivot) {
                  this.group.pivot.karma_points += value;
                }
                this.cd.detectChanges();
              },
            });
          },
        },
      ],
    });
    await alert.present();
  }
}
