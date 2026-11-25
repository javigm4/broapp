import { ChangeDetectorRef, Component, OnInit } from '@angular/core';
import { ActivatedRoute } from '@angular/router';
import { AlertController } from '@ionic/angular';
import { Fine } from '../../core/models/fine.model';
import { GroupMemberSummary } from '../../core/models/group.model';
import { FineService } from '../../core/services/fine.service';
import { GroupService } from '../../core/services/group.service';
import { AuthService } from '../../core/services/auth.service';

@Component({
  selector: 'app-group-fines',
  templateUrl: './group-fines.page.html',
  styleUrls: ['./group-fines.page.scss'],
  standalone: false,
})
export class GroupFinesPage implements OnInit {
  groupId = Number(this.route.snapshot.paramMap.get('id'));
  fines: Fine[] = [];
  members: GroupMemberSummary[] = [];
  loading = true;
  currentUserId: number | null = null;

  /** Only reachable from the "Más" menu — defaultHref="." doesn't resolve to a real route, so back would silently do nothing. */
  get backHref(): string {
    return `/groups/${this.groupId}/mas`;
  }

  showCreateForm = false;
  newUserId: number | null = null;
  newReason = '';
  newEvidenceUrl = '';
  creating = false;

  constructor(
    private route: ActivatedRoute,
    private fineService: FineService,
    private groupService: GroupService,
    private auth: AuthService,
    private alertCtrl: AlertController,
    private cd: ChangeDetectorRef
  ) {}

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
        this.members = group.members ?? [];
        this.cd.detectChanges();
      },
    });
    this.fineService.listForGroup(this.groupId).subscribe({
      next: (fines) => {
        this.fines = fines;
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
    this.newUserId = null;
    this.newReason = '';
    this.newEvidenceUrl = '';
  }

  createFine(): void {
    const reason = this.newReason.trim();
    if (!this.newUserId || !reason || this.creating) return;

    this.creating = true;
    this.fineService
      .create(this.groupId, {
        user_id: this.newUserId,
        reason,
        evidence_url: this.newEvidenceUrl.trim() || undefined,
      })
      .subscribe({
        next: (fine) => {
          this.fines = [fine, ...this.fines];
          this.creating = false;
          this.toggleCreateForm();
          this.cd.detectChanges();
        },
        error: async (err) => {
          this.creating = false;
          this.cd.detectChanges();
          const alert = await this.alertCtrl.create({
            header: 'No se pudo crear la multa',
            message: err?.error?.message ?? 'Inténtalo de nuevo.',
            buttons: ['OK'],
          });
          await alert.present();
        },
      });
  }

  canRespond(fine: Fine): boolean {
    return fine.user_id === this.currentUserId && fine.status === 'pendiente';
  }

  accept(fine: Fine): void {
    this.fineService.accept(fine.id).subscribe({
      next: (updated) => this.replace(updated),
    });
  }

  appeal(fine: Fine): void {
    this.fineService.appeal(fine.id).subscribe({
      next: (updated) => this.replace(updated),
    });
  }

  private replace(updated: Fine): void {
    const index = this.fines.findIndex((f) => f.id === updated.id);
    if (index !== -1) this.fines[index] = { ...this.fines[index], ...updated };
    this.cd.detectChanges();
  }

  statusLabel(status: Fine['status']): string {
    return {
      pendiente: 'Pendiente',
      aceptada: 'Aceptada',
      apelada: 'En votación',
      anulada: 'Anulada',
    }[status];
  }
}
