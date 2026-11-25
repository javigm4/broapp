import { ChangeDetectorRef, Component, OnInit } from '@angular/core';
import { ActivatedRoute } from '@angular/router';
import { AlertController } from '@ionic/angular';
import { LostItem } from '../../core/models/lost-item.model';
import { LostItemService } from '../../core/services/lost-item.service';

@Component({
  selector: 'app-group-lost-items',
  templateUrl: './group-lost-items.page.html',
  styleUrls: ['./group-lost-items.page.scss'],
  standalone: false,
})
export class GroupLostItemsPage implements OnInit {
  groupId = Number(this.route.snapshot.paramMap.get('id'));
  items: LostItem[] = [];
  loading = true;

  /** Only reachable from the "Más" menu — defaultHref="." doesn't resolve to a real route, so back would silently do nothing. */
  get backHref(): string {
    return `/groups/${this.groupId}/mas`;
  }

  showCreateForm = false;
  newTitle = '';
  newDescription = '';
  creating = false;

  constructor(
    private route: ActivatedRoute,
    private lostItemService: LostItemService,
    private alertCtrl: AlertController,
    private cd: ChangeDetectorRef
  ) {}

  ngOnInit(): void {
    this.load();
  }

  ionViewWillEnter(): void {
    this.load();
  }

  load(): void {
    this.loading = true;
    this.lostItemService.listForGroup(this.groupId).subscribe({
      next: (items) => {
        this.items = items;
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
  }

  report(): void {
    const title = this.newTitle.trim();
    if (!title || this.creating) return;

    this.creating = true;
    this.lostItemService.report(this.groupId, { title, description: this.newDescription.trim() || undefined }).subscribe({
      next: (item) => {
        this.items = [item, ...this.items];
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

  async markRecovered(item: LostItem): Promise<void> {
    const alert = await this.alertCtrl.create({
      header: `¿"${item.title}" ha aparecido?`,
      buttons: [
        { text: 'Cancelar', role: 'cancel' },
        {
          text: 'Marcar recuperado',
          handler: () => {
            this.lostItemService.markRecovered(item.id).subscribe({
              next: (updated) => {
                const index = this.items.findIndex((i) => i.id === updated.id);
                if (index !== -1) this.items[index] = updated;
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
