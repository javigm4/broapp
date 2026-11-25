import { Component, OnDestroy, OnInit } from '@angular/core';
import { ActivatedRoute } from '@angular/router';
import { AlertController } from '@ionic/angular';
import { Observable, Subscription } from 'rxjs';
import { GroupContractService } from '../../core/services/group-contract.service';
import { GroupService } from '../../core/services/group.service';
import { GroupWallpaperService } from '../../core/services/group-wallpaper.service';

@Component({
  selector: 'app-group-tabs',
  templateUrl: './group-tabs.page.html',
  styleUrls: ['./group-tabs.page.scss'],
  standalone: false,
})
export class GroupTabsPage implements OnInit, OnDestroy {
  groupId = Number(this.route.snapshot.paramMap.get('id'));
  wallpaperUrl$: Observable<string | null> = this.wallpaper.visibleUrl$;

  private groupSub?: Subscription;

  constructor(
    private route: ActivatedRoute,
    private groupService: GroupService,
    private wallpaper: GroupWallpaperService,
    private contractService: GroupContractService,
    private alertCtrl: AlertController
  ) {}

  ngOnInit(): void {
    this.groupSub = this.groupService.get(this.groupId).subscribe((group) => {
      this.wallpaper.set(group.wallpaper_url, group.pivot?.hide_wallpaper ?? false);
    });

    this.checkContract();
  }

  ngOnDestroy(): void {
    this.groupSub?.unsubscribe();
    this.wallpaper.clear();
  }

  /** Blocking prompt — fires whenever the admin has written or changed the group contract and this member hasn't accepted the current version yet. */
  private checkContract(): void {
    this.contractService.get(this.groupId).subscribe((contract) => {
      if (!contract.id || !contract.needs_acceptance) return;

      this.showContractPrompt(contract.body ?? '');
    });
  }

  private async showContractPrompt(body: string): Promise<void> {
    const alert = await this.alertCtrl.create({
      header: 'Actualización de contrato',
      message: body.replace(/\n/g, '<br>'),
      backdropDismiss: false,
      buttons: [
        {
          text: 'He leído y acepto',
          handler: () => {
            this.contractService.accept(this.groupId).subscribe();
          },
        },
      ],
    });
    await alert.present();
  }
}
