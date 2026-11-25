import { ChangeDetectorRef, Component, OnInit } from '@angular/core';
import { ActivatedRoute } from '@angular/router';
import { ToastController } from '@ionic/angular';
import { GroupContract } from '../../core/models/group-contract.model';
import { GroupService } from '../../core/services/group.service';
import { GroupContractService } from '../../core/services/group-contract.service';

@Component({
  selector: 'app-group-contract',
  templateUrl: './group-contract.page.html',
  styleUrls: ['./group-contract.page.scss'],
  standalone: false,
})
export class GroupContractPage implements OnInit {
  groupId = Number(this.route.snapshot.paramMap.get('id'));
  contract: Partial<GroupContract> | null = null;
  loading = true;
  isAdmin = false;
  editing = false;
  draft = '';
  saving = false;

  /** Reachable from the "Más" menu and from notification deep-links — defaultHref="." doesn't resolve to a real route. */
  get backHref(): string {
    return `/groups/${this.groupId}/mas`;
  }

  constructor(
    private route: ActivatedRoute,
    private groupService: GroupService,
    private contractService: GroupContractService,
    private toastCtrl: ToastController,
    private cd: ChangeDetectorRef
  ) {}

  ngOnInit(): void {
    this.groupService.get(this.groupId).subscribe((group) => {
      this.isAdmin = group.pivot?.role === 'admin';
      this.cd.detectChanges();
    });
    this.load();
  }

  get hasContract(): boolean {
    return !!this.contract?.id;
  }

  load(): void {
    this.loading = true;
    this.contractService.get(this.groupId).subscribe({
      next: (contract) => {
        this.contract = contract;
        this.editing = !contract.id; // no contract yet — go straight to the editor for an admin
        this.draft = contract.body ?? '';
        this.loading = false;
        this.cd.detectChanges();
      },
      error: () => {
        this.loading = false;
        this.cd.detectChanges();
      },
    });
  }

  startEditing(): void {
    this.draft = this.contract?.body ?? '';
    this.editing = true;
  }

  save(): void {
    const body = this.draft.trim();
    if (!body || this.saving) return;

    this.saving = true;
    this.contractService.update(this.groupId, body).subscribe({
      next: (contract) => {
        this.contract = contract;
        this.editing = false;
        this.saving = false;
        this.cd.detectChanges();
      },
      error: async () => {
        this.saving = false;
        this.cd.detectChanges();
        const toast = await this.toastCtrl.create({ message: 'No se pudo guardar el contrato.', duration: 2000 });
        await toast.present();
      },
    });
  }

  accept(): void {
    this.contractService.accept(this.groupId).subscribe(() => {
      if (this.contract) this.contract.needs_acceptance = false;
      this.cd.detectChanges();
    });
  }
}
