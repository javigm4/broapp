import { ChangeDetectorRef, Component, OnInit } from '@angular/core';
import { ActivatedRoute } from '@angular/router';
import { AlertController, ToastController } from '@ionic/angular';
import { googleCalendarUrl, isIOS } from '../../core/models/calendar-links';
import { Plan } from '../../core/models/plan.model';
import { GroupService } from '../../core/services/group.service';
import { PlanService } from '../../core/services/plan.service';

@Component({
  selector: 'app-group-planes',
  templateUrl: './group-planes.page.html',
  styleUrls: ['./group-planes.page.scss'],
  standalone: false,
})
export class GroupPlanesPage implements OnInit {
  groupId = Number(this.route.snapshot.paramMap.get('id'));
  plans: Plan[] = [];
  loading = true;
  isAdmin = false;
  groupName = 'Grupo';

  showCreateForm = false;
  creating = false;
  newTitle = '';
  newLocation = '';
  newDescription = '';
  newStartsAt = '';
  newEndsAt = '';

  constructor(
    private route: ActivatedRoute,
    private planService: PlanService,
    private groupService: GroupService,
    private alertCtrl: AlertController,
    private toastCtrl: ToastController,
    private cd: ChangeDetectorRef
  ) {}

  ngOnInit(): void {
    this.groupService.get(this.groupId).subscribe((group) => {
      this.groupName = group.name;
      this.isAdmin = group.pivot?.role === 'admin';
      this.cd.detectChanges();
    });
    this.load();
  }

  ionViewWillEnter(): void {
    this.load();
  }

  load(): void {
    this.loading = true;
    this.planService.listForGroup(this.groupId).subscribe({
      next: (plans) => {
        this.plans = plans;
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
    this.newLocation = '';
    this.newDescription = '';
    this.newStartsAt = '';
    this.newEndsAt = '';
  }

  createPlan(): void {
    const title = this.newTitle.trim();
    if (!this.isAdmin || !title || !this.newStartsAt || this.creating) return;

    this.creating = true;
    this.planService
      .create(this.groupId, {
        title,
        description: this.newDescription.trim() || undefined,
        location: this.newLocation.trim() || undefined,
        starts_at: new Date(this.newStartsAt).toISOString(),
        ends_at: this.newEndsAt ? new Date(this.newEndsAt).toISOString() : undefined,
      })
      .subscribe({
        next: (plan) => {
          this.plans = [...this.plans, plan].sort((a, b) => a.starts_at.localeCompare(b.starts_at));
          this.creating = false;
          this.toggleCreateForm();
          this.cd.detectChanges();
        },
        error: async (err) => {
          this.creating = false;
          this.cd.detectChanges();
          const alert = await this.alertCtrl.create({
            header: 'No se pudo crear el plan',
            message: err?.error?.message ?? 'Revisa los datos e inténtalo de nuevo.',
            buttons: ['OK'],
          });
          await alert.present();
        },
      });
  }

  /** True when starts_at and ends_at fall on the same calendar day, so the card can show a short "HH:mm" end time instead of repeating the date. */
  sameDay(plan: Plan): boolean {
    if (!plan.ends_at) return true;
    const start = new Date(plan.starts_at);
    const end = new Date(plan.ends_at);
    return start.toDateString() === end.toDateString();
  }

  async deletePlan(plan: Plan): Promise<void> {
    const alert = await this.alertCtrl.create({
      header: '¿Cancelar plan?',
      message: `"${plan.title}" se borrará para todo el grupo.`,
      buttons: [
        { text: 'No', role: 'cancel' },
        {
          text: 'Cancelar plan',
          role: 'destructive',
          handler: () => {
            this.planService.delete(plan.id).subscribe(() => {
              this.plans = this.plans.filter((p) => p.id !== plan.id);
              this.cd.detectChanges();
            });
          },
        },
      ],
    });
    await alert.present();
  }

  /** One icon, one tap: iOS opens the native Calendar app via the signed .ics link, everything else goes to Google Calendar. */
  addToCalendar(plan: Plan): void {
    if (isIOS()) {
      this.planService.icsLink(plan.id).subscribe({
        next: ({ url }) => {
          window.location.href = url;
        },
        error: async () => {
          const toast = await this.toastCtrl.create({ message: 'No se pudo generar el enlace del calendario.', duration: 2000 });
          await toast.present();
        },
      });
      return;
    }

    window.open(googleCalendarUrl(plan), '_blank');
  }
}
