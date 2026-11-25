import { ChangeDetectorRef, Component, OnDestroy, OnInit } from '@angular/core';
import { ActivatedRoute, ActivatedRouteSnapshot, Router } from '@angular/router';
import { AlertController } from '@ionic/angular';
import { FlashGroup, FlashItem, FlashViewer } from '../../core/models/flash.model';
import { FlashService } from '../../core/services/flash.service';

const SLIDE_DURATION_MS = 5000;
const TICK_MS = 60;

@Component({
  selector: 'app-group-flash-viewer',
  templateUrl: './group-flash-viewer.page.html',
  styleUrls: ['./group-flash-viewer.page.scss'],
  standalone: false,
})
export class GroupFlashViewerPage implements OnInit, OnDestroy {
  groupId = Number(this.findParam(this.route.snapshot, 'id'));
  private startUserId = Number(this.route.snapshot.paramMap.get('userId'));

  groups: FlashGroup[] = [];
  groupIndex = 0;
  flashIndex = 0;
  loading = true;
  progress = 0;
  viewers: FlashViewer[] = [];
  showViewers = false;

  private timer: ReturnType<typeof setInterval> | null = null;

  get backHref(): string {
    return `/groups/${this.groupId}/feed`;
  }

  get currentGroup(): FlashGroup | null {
    return this.groups[this.groupIndex] ?? null;
  }

  get currentFlash(): FlashItem | null {
    return this.currentGroup?.flashes[this.flashIndex] ?? null;
  }

  get isMine(): boolean {
    return this.currentGroup?.is_mine ?? false;
  }

  constructor(
    private route: ActivatedRoute,
    private router: Router,
    private flashService: FlashService,
    private alertCtrl: AlertController,
    private cd: ChangeDetectorRef
  ) {}

  ngOnInit(): void {
    this.flashService.list(this.groupId).subscribe({
      next: (groups) => {
        this.groups = groups.filter((g) => g.flashes.length > 0);
        this.loading = false;

        if (!this.groups.length) {
          this.close();
          return;
        }

        const idx = this.groups.findIndex((g) => g.user.id === this.startUserId);
        this.groupIndex = idx >= 0 ? idx : 0;
        this.flashIndex = 0;
        this.cd.detectChanges();
        this.startCurrent();
      },
      error: () => {
        this.loading = false;
        this.close();
      },
    });
  }

  ngOnDestroy(): void {
    this.stopTimer();
  }

  private findParam(snapshot: ActivatedRouteSnapshot | null, key: string): string | null {
    for (let node: ActivatedRouteSnapshot | null = snapshot; node; node = node.parent) {
      const value = node.paramMap.get(key);
      if (value !== null) return value;
    }
    return null;
  }

  private startCurrent(): void {
    this.stopTimer();
    this.progress = 0;

    const flash = this.currentFlash;
    if (!flash) return;

    if (!flash.seen_by_me) {
      flash.seen_by_me = true;
      this.flashService.markViewed(flash.id).subscribe();
    }

    const step = TICK_MS / SLIDE_DURATION_MS;
    this.timer = setInterval(() => {
      this.progress += step;
      if (this.progress >= 1) {
        this.next();
      } else {
        this.cd.detectChanges();
      }
    }, TICK_MS);
  }

  private stopTimer(): void {
    if (this.timer) {
      clearInterval(this.timer);
      this.timer = null;
    }
  }

  next(): void {
    const group = this.currentGroup;
    if (!group) {
      this.close();
      return;
    }

    if (this.flashIndex < group.flashes.length - 1) {
      this.flashIndex++;
      this.startCurrent();
      return;
    }

    if (this.groupIndex < this.groups.length - 1) {
      this.groupIndex++;
      this.flashIndex = 0;
      this.startCurrent();
      return;
    }

    this.close();
  }

  prev(): void {
    if (this.flashIndex > 0) {
      this.flashIndex--;
      this.startCurrent();
      return;
    }

    if (this.groupIndex > 0) {
      this.groupIndex--;
      this.flashIndex = (this.groups[this.groupIndex]?.flashes.length ?? 1) - 1;
      this.startCurrent();
      return;
    }

    this.startCurrent();
  }

  onTapZone(zone: 'prev' | 'next'): void {
    if (zone === 'prev') this.prev();
    else this.next();
  }

  close(): void {
    this.stopTimer();
    this.router.navigateByUrl(this.backHref);
  }

  async openViewers(): Promise<void> {
    const flash = this.currentFlash;
    if (!flash || !this.isMine) return;

    this.stopTimer();
    this.flashService.viewers(flash.id).subscribe({
      next: (viewers) => {
        this.viewers = viewers;
        this.showViewers = true;
        this.cd.detectChanges();
      },
    });
  }

  closeViewers(): void {
    this.showViewers = false;
    this.startCurrent();
  }

  async deleteCurrent(): Promise<void> {
    const flash = this.currentFlash;
    if (!flash || !this.isMine) return;

    this.stopTimer();
    const alert = await this.alertCtrl.create({
      header: '¿Eliminar este flash?',
      buttons: [
        { text: 'Cancelar', role: 'cancel', handler: () => this.startCurrent() },
        {
          text: 'Eliminar',
          role: 'destructive',
          handler: () => this.removeCurrent(flash.id),
        },
      ],
    });
    await alert.present();
  }

  private removeCurrent(flashId: number): void {
    this.flashService.delete(flashId).subscribe({
      next: () => {
        const group = this.currentGroup;
        if (!group) {
          this.close();
          return;
        }

        group.flashes.splice(this.flashIndex, 1);

        if (group.flashes.length === 0) {
          this.groups.splice(this.groupIndex, 1);
          if (!this.groups.length) {
            this.close();
            return;
          }
          if (this.groupIndex >= this.groups.length) this.groupIndex = this.groups.length - 1;
          this.flashIndex = 0;
        } else if (this.flashIndex >= group.flashes.length) {
          this.flashIndex = group.flashes.length - 1;
        }

        this.cd.detectChanges();
        this.startCurrent();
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

  timeAgo(iso: string): string {
    const diffMs = Date.now() - new Date(iso).getTime();
    const minutes = Math.floor(diffMs / 60000);
    if (minutes < 1) return 'ahora';
    if (minutes < 60) return `hace ${minutes}m`;
    return `hace ${Math.floor(minutes / 60)}h`;
  }
}
