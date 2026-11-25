import { ChangeDetectorRef, Component, OnDestroy, OnInit } from '@angular/core';
import { ActivatedRoute } from '@angular/router';
import { AlertController } from '@ionic/angular';
import { Counter } from '../../core/models/counter.model';
import { GroupMemberSummary } from '../../core/models/group.model';
import { CounterService } from '../../core/services/counter.service';
import { GroupService } from '../../core/services/group.service';
import { AuthService } from '../../core/services/auth.service';
import { RealtimeService } from '../../core/services/realtime.service';

interface CounterEntryLoggedPayload {
  counter_id: number;
  total: number;
  streak: number;
}

@Component({
  selector: 'app-group-counters',
  templateUrl: './group-counters.page.html',
  styleUrls: ['./group-counters.page.scss'],
  standalone: false,
})
export class GroupCountersPage implements OnInit, OnDestroy {
  groupId = Number(this.route.snapshot.paramMap.get('id'));
  counters: Counter[] = [];
  members: GroupMemberSummary[] = [];
  loading = true;
  isAdmin = false;
  groupName = 'Grupo';
  currentUserId: number | null = null;

  showCreateForm = false;
  newCounterName = '';
  newCounterType: 'individual' | 'group' = 'group';
  newCounterSubjectId: number | null = null;
  newCounterIsCountdown = false;
  newCounterTargetAt = '';
  creating = false;
  updatingCounterIds = new Set<number>();

  private stopListening: (() => void) | null = null;
  private countdownTickId?: ReturnType<typeof setInterval>;

  constructor(
    private route: ActivatedRoute,
    private counterService: CounterService,
    private groupService: GroupService,
    private auth: AuthService,
    private realtime: RealtimeService,
    private alertCtrl: AlertController,
    private cd: ChangeDetectorRef
  ) {}

  ngOnInit(): void {
    this.auth.currentUser$.subscribe((user) => {
      this.currentUserId = user?.id ?? null;
      this.cd.detectChanges();
    });
    this.load();

    this.stopListening = this.realtime.onGroupEvent<CounterEntryLoggedPayload>(
      this.groupId,
      'counter.entry_logged',
      (payload) => {
        const counter = this.counters.find((c) => c.id === payload.counter_id);
        if (!counter) return;
        counter.total = payload.total;
        counter.streak = payload.streak;
        this.cd.detectChanges();
      }
    );

    // Just to re-render the "quedan X" labels periodically — the values themselves come from target_at, not from here.
    this.countdownTickId = setInterval(() => this.cd.detectChanges(), 30000);

    document.addEventListener('visibilitychange', this.onVisibilityChange);
  }

  /** A missed realtime update while backgrounded is gone for good — catch up by refetching on return. */
  private onVisibilityChange = (): void => {
    if (document.visibilityState === 'visible') {
      this.load();
    }
  };

  ionViewWillEnter(): void {
    this.load();
  }

  ngOnDestroy(): void {
    this.stopListening?.();
    if (this.countdownTickId) clearInterval(this.countdownTickId);
    document.removeEventListener('visibilitychange', this.onVisibilityChange);
  }

  load(): void {
    this.loading = true;
    this.groupService.get(this.groupId).subscribe({
      next: (group) => {
        this.members = group.members ?? [];
        this.groupName = group.name;
        this.isAdmin = group.pivot?.role === 'admin';
        this.cd.detectChanges();
      },
    });
    this.counterService.listForGroup(this.groupId).subscribe({
      next: (counters) => {
        this.counters = counters;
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
    this.newCounterName = '';
    this.newCounterType = 'group';
    this.newCounterSubjectId = null;
    this.newCounterIsCountdown = false;
    this.newCounterTargetAt = '';
  }

  createCounter(): void {
    const name = this.newCounterName.trim();
    if (!name || this.creating) return;
    if (this.newCounterType === 'individual' && !this.newCounterSubjectId) return;
    if (this.newCounterIsCountdown && !this.newCounterTargetAt) return;

    this.creating = true;
    this.counterService
      .create(this.groupId, {
        name,
        type: this.newCounterType,
        subject_user_id: this.newCounterType === 'individual' ? this.newCounterSubjectId! : undefined,
        target_at: this.newCounterIsCountdown ? new Date(this.newCounterTargetAt).toISOString() : undefined,
      })
      .subscribe({
        next: (counter) => {
          this.counters = [counter, ...this.counters];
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

  addEntry(counter: Counter, amount = 1): void {
    if (this.updatingCounterIds.has(counter.id)) return;
    const previousTotal = counter.total;
    const previousStreak = counter.streak;
    counter.total += amount;
    this.updatingCounterIds.add(counter.id);
    this.cd.detectChanges();

    this.counterService.addEntry(counter.id, { amount }).subscribe({
      next: (result) => {
        counter.total = result.total;
        counter.streak = result.streak;
        this.updatingCounterIds.delete(counter.id);
        this.cd.detectChanges();
      },
      error: () => {
        counter.total = previousTotal;
        counter.streak = previousStreak;
        this.updatingCounterIds.delete(counter.id);
        this.cd.detectChanges();
      },
    });
  }

  remainingLabel(counter: Counter): string {
    if (!counter.target_at) return '';

    const diffMs = new Date(counter.target_at).getTime() - Date.now();
    if (diffMs <= 0) return '¡Se acabó el tiempo!';

    const days = Math.floor(diffMs / 86400000);
    const hours = Math.floor((diffMs % 86400000) / 3600000);
    const minutes = Math.floor((diffMs % 3600000) / 60000);

    if (days > 0) return `Quedan ${days}d ${hours}h`;
    if (hours > 0) return `Quedan ${hours}h ${minutes}min`;
    return `Quedan ${minutes} min`;
  }

  canDelete(counter: Counter): boolean {
    return counter.created_by === this.currentUserId || this.isAdmin;
  }

  async deleteCounter(counter: Counter): Promise<void> {
    const alert = await this.alertCtrl.create({
      header: '¿Borrar contador?',
      message: `Se perderá el histórico de "${counter.name}".`,
      buttons: [
        { text: 'Cancelar', role: 'cancel' },
        {
          text: 'Borrar',
          role: 'destructive',
          handler: () => {
            this.counterService.delete(counter.id).subscribe({
              next: () => {
                this.counters = this.counters.filter((c) => c.id !== counter.id);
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
