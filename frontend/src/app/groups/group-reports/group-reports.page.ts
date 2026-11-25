import { ChangeDetectorRef, Component } from '@angular/core';
import { ActivatedRoute } from '@angular/router';
import { ToastController } from '@ionic/angular';
import { Report } from '../../core/models/moderation.model';
import { ModerationService } from '../../core/services/moderation.service';

const TYPE_LABELS: Record<string, string> = {
  post: 'una publicación',
  comment: 'un comentario',
  flash: 'una historia',
  user: 'a un usuario',
};

@Component({
  selector: 'app-group-reports',
  templateUrl: './group-reports.page.html',
  styleUrls: ['./group-reports.page.scss'],
  standalone: false,
})
export class GroupReportsPage {
  groupId = Number(this.route.snapshot.paramMap.get('id'));
  reports: Report[] = [];
  loading = true;
  busyId: number | null = null;

  constructor(
    private route: ActivatedRoute,
    private moderation: ModerationService,
    private toastCtrl: ToastController,
    private cd: ChangeDetectorRef
  ) {}

  get backHref(): string {
    return `/groups/${this.groupId}/group`;
  }

  ionViewWillEnter(): void {
    this.load();
  }

  private load(): void {
    this.loading = true;
    this.moderation.groupReports(this.groupId).subscribe({
      next: (reports) => {
        this.reports = reports;
        this.loading = false;
        this.cd.detectChanges();
      },
      error: () => {
        this.loading = false;
        this.cd.detectChanges();
      },
    });
  }

  typeLabel(report: Report): string {
    return TYPE_LABELS[report.reportable_type] ?? report.reportable_type;
  }

  markReviewed(report: Report): void {
    if (this.busyId) return;

    this.busyId = report.id;
    this.moderation.markReviewed(report.id).subscribe({
      next: async () => {
        this.busyId = null;
        this.reports = this.reports.filter((r) => r.id !== report.id);
        this.cd.detectChanges();
        const toast = await this.toastCtrl.create({ message: 'Restaurado — vuelve a ser visible para el grupo.', duration: 2000 });
        await toast.present();
      },
      error: async (err) => {
        this.busyId = null;
        this.cd.detectChanges();
        const toast = await this.toastCtrl.create({
          message: err?.error?.message ?? 'No se pudo marcar como revisado.',
          duration: 2200,
        });
        await toast.present();
      },
    });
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
