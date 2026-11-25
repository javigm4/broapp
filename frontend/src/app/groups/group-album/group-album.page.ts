import { ChangeDetectorRef, Component, OnInit } from '@angular/core';
import { ActivatedRoute } from '@angular/router';
import { AlertController, ToastController } from '@ionic/angular';
import { firstValueFrom } from 'rxjs';
import { AlbumPhoto, AlbumTrade } from '../../core/models/album.model';
import { GroupMemberSummary } from '../../core/models/group.model';
import { AlbumService } from '../../core/services/album.service';
import { AuthService } from '../../core/services/auth.service';
import { GroupService } from '../../core/services/group.service';

@Component({
  selector: 'app-group-album',
  templateUrl: './group-album.page.html',
  styleUrls: ['./group-album.page.scss'],
  standalone: false,
})
export class GroupAlbumPage implements OnInit {
  groupId = Number(this.route.snapshot.paramMap.get('id'));
  photos: AlbumPhoto[] = [];
  trades: AlbumTrade[] = [];
  members: GroupMemberSummary[] = [];
  loading = true;
  uploadingFromGallery = false;
  openingPack = false;
  openingFreePack = false;
  freePackClaimedToday = false;
  proposingTrade = false;
  tradeToUserId: number | null = null;
  offeredPhotoId: number | null = null;
  requestedPhotoId: number | null = null;
  revealCards: Array<AlbumPhoto & { is_new?: boolean }> = [];
  revealVisible = false;
  packOpening = false;
  duplicatesOpen = false;
  selectedPhoto: AlbumPhoto | null = null;
  isAdmin = false;
  currentUserId: number | null = null;
  tradeBusy = false;

  readonly pageSize = 6;
  readonly maxGalleryUpload = 5;
  currentPage = 1;

  constructor(
    private route: ActivatedRoute,
    private albumService: AlbumService,
    private groupService: GroupService,
    private auth: AuthService,
    private toastCtrl: ToastController,
    private alertCtrl: AlertController,
    private cd: ChangeDetectorRef
  ) {}

  ngOnInit(): void {
    this.auth.currentUser$.subscribe((user) => {
      this.currentUserId = user?.id ?? null;
    });
    this.loadGroup();
    this.loadCollection();
  }

  ionViewWillEnter(): void {
    this.loadGroup();
    this.loadCollection();
  }

  private loadGroup(): void {
    this.groupService.get(this.groupId).subscribe({
      next: (group) => {
        this.members = group.members ?? [];
        this.isAdmin = group.pivot?.role === 'admin';
        this.cd.detectChanges();
      },
    });
  }

  private loadCollection(): void {
    this.loading = true;
    this.albumService.collection(this.groupId).subscribe({
      next: (photos) => {
        this.photos = photos;
        this.loading = false;
        this.currentPage = Math.min(this.currentPage, this.totalPages);
        this.loadTrades();
        this.cd.detectChanges();
      },
      error: async () => {
        this.loading = false;
        this.cd.detectChanges();
        const toast = await this.toastCtrl.create({
          message: 'No se pudo cargar el álbum.',
          duration: 2000,
        });
        await toast.present();
      },
    });
  }

  private loadTrades(): void {
    this.albumService.listTrades(this.groupId).subscribe({
      next: (trades) => {
        this.trades = trades;
        this.cd.detectChanges();
      },
    });
  }

  get duplicatePhotos(): AlbumPhoto[] {
    return (this.photos ?? []).filter((photo) => (photo.count ?? 0) > 1);
  }

  get ownedPhotos(): AlbumPhoto[] {
    return (this.photos ?? []).filter((photo) => (photo.count ?? 0) > 0);
  }

  get totalPages(): number {
    return Math.max(1, Math.ceil(this.photos.length / this.pageSize));
  }

  get pagedPhotos(): AlbumPhoto[] {
    const start = (this.currentPage - 1) * this.pageSize;
    return this.photos.slice(start, start + this.pageSize);
  }

  goToPage(page: number): void {
    this.currentPage = Math.min(Math.max(1, page), this.totalPages);
  }

  toggleDuplicates(): void {
    this.duplicatesOpen = !this.duplicatesOpen;
  }

  openLightbox(photo: AlbumPhoto): void {
    if (!photo.image_url) return;
    // Locked (never personally pulled) slots stay a mystery for regular players — but an admin needs to see and
    // moderate every photo in the pool, including ones they haven't happened to pull themselves in a pack.
    if (!(photo.count ?? 0) && !this.isAdmin) return;
    this.selectedPhoto = photo;
  }

  closeLightbox(): void {
    this.selectedPhoto = null;
  }

  async deletePhoto(photo: AlbumPhoto): Promise<void> {
    if (!this.isAdmin) return;

    const alert = await this.alertCtrl.create({
      header: '¿Eliminar esta foto?',
      message: 'Desaparece del álbum de todo el grupo — nadie podrá conservarla ni intercambiarla.',
      buttons: [
        { text: 'Cancelar', role: 'cancel' },
        {
          text: 'Eliminar',
          role: 'destructive',
          handler: () => {
            this.albumService.deletePhoto(this.groupId, photo.id).subscribe({
              next: () => {
                this.photos = this.photos.filter((p) => p.id !== photo.id);
                this.closeLightbox();
                this.cd.detectChanges();
              },
            });
          },
        },
      ],
    });
    await alert.present();
  }

  get backHref(): string {
    return '/groups';
  }

  async onGalleryFileSelected(event: Event): Promise<void> {
    const input = event.target as HTMLInputElement;
    const files = Array.from(input.files ?? []);
    input.value = '';
    if (!files.length || this.uploadingFromGallery) return;

    if (files.length > this.maxGalleryUpload) {
      const toast = await this.toastCtrl.create({
        message: `Puedes subir como máximo ${this.maxGalleryUpload} fotos a la vez. Se subirán las primeras ${this.maxGalleryUpload}.`,
        duration: 2500,
      });
      await toast.present();
    }

    const toUpload = files.slice(0, this.maxGalleryUpload);
    let failures = 0;

    this.uploadingFromGallery = true;
    this.cd.detectChanges();

    for (const file of toUpload) {
      try {
        const { url } = await firstValueFrom(this.albumService.uploadImage(file));
        await firstValueFrom(this.albumService.uploadPhoto(this.groupId, { image_url: url }));
      } catch {
        failures++;
      }
    }

    this.uploadingFromGallery = false;
    this.cd.detectChanges();
    this.loadCollection();

    if (failures > 0) {
      const toast = await this.toastCtrl.create({
        message: failures === toUpload.length ? 'No se pudo subir ninguna foto.' : `No se pudieron subir ${failures} foto(s).`,
        duration: 2200,
      });
      await toast.present();
    }
  }

  openPack(): void {
    if (this.openingPack || this.packOpening) return;

    this.openingPack = true;
    this.albumService.openPack(this.groupId).subscribe({
      next: async (result) => {
        this.openingPack = false;
        this.revealCards = [];
        this.revealVisible = true;
        this.packOpening = true;
        this.cd.detectChanges();
        this.loadCollection();

        window.setTimeout(() => {
          this.packOpening = false;
          this.revealCards = result.cards;
          this.cd.detectChanges();
        }, 550);

        const toast = await this.toastCtrl.create({
          message: result.album_completed
            ? '¡Has completado el álbum!'
            : `Has abierto un sobre y ganado ${result.cards.length} cromos.`,
          duration: 1800,
        });
        await toast.present();
      },
      error: async () => {
        this.openingPack = false;
        this.packOpening = false;
        this.revealVisible = false;
        this.cd.detectChanges();
        const toast = await this.toastCtrl.create({
          message: 'No se pudo abrir el sobre. Revisa tus puntos de karma.',
          duration: 2200,
        });
        await toast.present();
      },
    });
  }

  /** One per group per day, no karma needed — the retention hook: always a reason to open the album. */
  openFreePack(): void {
    if (this.openingFreePack || this.openingPack || this.packOpening || this.freePackClaimedToday) return;

    this.openingFreePack = true;
    this.albumService.freePack(this.groupId).subscribe({
      next: async (result) => {
        this.openingFreePack = false;
        this.freePackClaimedToday = true;
        this.revealCards = [];
        this.revealVisible = true;
        this.packOpening = true;
        this.cd.detectChanges();
        this.loadCollection();

        window.setTimeout(() => {
          this.packOpening = false;
          this.revealCards = result.cards;
          this.cd.detectChanges();
        }, 550);

        const toast = await this.toastCtrl.create({
          message: result.album_completed
            ? '¡Has completado el álbum!'
            : `Sobre gratis del día: ${result.cards.length} cromos.`,
          duration: 1800,
        });
        await toast.present();
      },
      error: async (err) => {
        this.openingFreePack = false;
        this.cd.detectChanges();
        if (err?.status === 422) {
          this.freePackClaimedToday = true;
          this.cd.detectChanges();
        }
        const toast = await this.toastCtrl.create({
          message: err?.error?.message ?? 'No se pudo abrir el sobre gratis.',
          duration: 2200,
        });
        await toast.present();
      },
    });
  }

  closePackReveal(): void {
    this.revealVisible = false;
    this.packOpening = false;
    this.revealCards = [];
    // Belt and braces: guarantees the grid is fresh the moment it's visible
    // again, regardless of how the earlier mid-flight refresh landed.
    this.loadCollection();
  }

  proposeTrade(): void {
    if (!this.tradeToUserId || !this.offeredPhotoId || !this.requestedPhotoId || this.proposingTrade) {
      return;
    }

    this.proposingTrade = true;
    this.albumService
      .proposeTrade(this.groupId, {
        to_user_id: this.tradeToUserId,
        offered_photo_id: this.offeredPhotoId,
        requested_photo_id: this.requestedPhotoId,
      })
      .subscribe({
        next: async () => {
          this.proposingTrade = false;
          this.tradeToUserId = null;
          this.offeredPhotoId = null;
          this.requestedPhotoId = null;
          this.loadCollection();
          const toast = await this.toastCtrl.create({
            message: 'Solicitud de intercambio enviada.',
            duration: 2000,
          });
          await toast.present();
        },
        error: async (err) => {
          this.proposingTrade = false;
          this.cd.detectChanges();
          const toast = await this.toastCtrl.create({
            message: err?.error?.message ?? 'No se pudo crear el intercambio.',
            duration: 2800,
          });
          await toast.present();
        },
      });
  }

  acceptTrade(trade: AlbumTrade): void {
    if (this.tradeBusy) return;
    this.tradeBusy = true;

    this.albumService.respondTrade(trade.id, true).subscribe({
      next: () => {
        this.tradeBusy = false;
        this.loadCollection();
      },
      error: async (err) => {
        this.tradeBusy = false;
        this.cd.detectChanges();
        await this.showTradeError(err);
      },
    });
  }

  declineTrade(trade: AlbumTrade): void {
    if (this.tradeBusy) return;
    this.tradeBusy = true;

    this.albumService.respondTrade(trade.id, false).subscribe({
      next: () => {
        this.tradeBusy = false;
        this.loadCollection();
      },
      error: async (err) => {
        this.tradeBusy = false;
        this.cd.detectChanges();
        await this.showTradeError(err);
      },
    });
  }

  cancelTrade(trade: AlbumTrade): void {
    if (this.tradeBusy) return;
    this.tradeBusy = true;

    this.albumService.cancelTrade(trade.id).subscribe({
      next: () => {
        this.tradeBusy = false;
        this.loadCollection();
      },
      error: async (err) => {
        this.tradeBusy = false;
        this.cd.detectChanges();
        await this.showTradeError(err);
      },
    });
  }

  private async showTradeError(err: any): Promise<void> {
    const toast = await this.toastCtrl.create({
      message: err?.error?.message ?? 'No se pudo completar la acción.',
      duration: 2400,
    });
    await toast.present();
  }
}
