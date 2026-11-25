import { ChangeDetectorRef, Component, OnInit } from '@angular/core';
import { ActivatedRoute } from '@angular/router';
import { AlertController } from '@ionic/angular';
import { Challenge } from '../../core/models/challenge.model';
import { GroupMemberSummary } from '../../core/models/group.model';
import { AuthService } from '../../core/services/auth.service';
import { ChallengeService } from '../../core/services/challenge.service';
import { GroupService } from '../../core/services/group.service';

@Component({
  selector: 'app-group-challenges',
  templateUrl: './group-challenges.page.html',
  styleUrls: ['./group-challenges.page.scss'],
  standalone: false,
})
export class GroupChallengesPage implements OnInit {
  groupId = Number(this.route.snapshot.paramMap.get('id'));
  challenges: Challenge[] = [];
  members: GroupMemberSummary[] = [];
  loading = true;
  isAdmin = false;
  currentUserId: number | null = null;

  /** Only reachable from the "Más" menu — defaultHref="." doesn't resolve to a real route, so back would silently do nothing. */
  get backHref(): string {
    return `/groups/${this.groupId}/mas`;
  }

  showCreateForm = false;
  newTitle = '';
  newDescription = '';
  newKarmaReward = 20;
  newTargetUserId: number | null = null;
  creating = false;

  constructor(
    private route: ActivatedRoute,
    private challengeService: ChallengeService,
    private groupService: GroupService,
    private auth: AuthService,
    private alertCtrl: AlertController,
    private cd: ChangeDetectorRef
  ) {}

  ngOnInit(): void {
    this.groupService.get(this.groupId).subscribe((group) => {
      this.members = group.members ?? [];
      this.isAdmin = group.pivot?.role === 'admin';
      this.cd.detectChanges();
    });
    this.auth.currentUser$.subscribe((user) => {
      this.currentUserId = user?.id ?? null;
      this.cd.detectChanges();
    });
    this.load();
  }

  /** Matches ChallengePolicy::complete() — a personal challenge is completed by its own target; an open one, by an admin. */
  canComplete(challenge: Challenge): boolean {
    if (challenge.target_user_id) {
      return challenge.target_user_id === this.currentUserId;
    }

    return this.isAdmin;
  }

  ionViewWillEnter(): void {
    this.load();
  }

  load(): void {
    this.loading = true;
    this.challengeService.listForGroup(this.groupId).subscribe({
      next: (challenges) => {
        this.challenges = challenges;
        this.loading = false;
        this.cd.detectChanges();
      },
      error: () => {
        this.loading = false;
        this.cd.detectChanges();
      },
    });
  }

  toggleCreateForm(): void {
    this.showCreateForm = !this.showCreateForm;
    this.newTitle = '';
    this.newDescription = '';
    this.newKarmaReward = 20;
    this.newTargetUserId = null;
  }

  createChallenge(): void {
    const title = this.newTitle.trim();
    if (!title || this.creating) return;

    this.creating = true;
    this.challengeService
      .create(this.groupId, {
        title,
        description: this.newDescription.trim() || undefined,
        karma_reward: this.newKarmaReward,
        target_user_id: this.newTargetUserId ?? undefined,
      })
      .subscribe({
        next: (challenge) => {
          this.challenges = [challenge, ...this.challenges];
          this.creating = false;
          this.toggleCreateForm();
          this.cd.detectChanges();
        },
        error: () => {
          this.creating = false;
          this.cd.detectChanges();
        },
      });
  }

  async complete(challenge: Challenge): Promise<void> {
    if (challenge.target_user_id) {
      this.doComplete(challenge, challenge.target_user_id);
      return;
    }

    const alert = await this.alertCtrl.create({
      header: '¿Quién lo ha completado?',
      inputs: this.members.map((m) => ({
        type: 'radio' as const,
        label: m.pivot.nickname || m.name,
        value: m.id,
      })),
      buttons: [
        { text: 'Cancelar', role: 'cancel' },
        {
          text: 'Confirmar',
          handler: (userId: number) => {
            if (userId) this.doComplete(challenge, userId);
          },
        },
      ],
    });
    await alert.present();
  }

  private doComplete(challenge: Challenge, completedBy: number): void {
    this.challengeService.complete(challenge.id, completedBy).subscribe({
      next: (updated) => {
        const index = this.challenges.findIndex((c) => c.id === updated.id);
        if (index !== -1) this.challenges[index] = updated;
        this.cd.detectChanges();
      },
    });
  }
}
