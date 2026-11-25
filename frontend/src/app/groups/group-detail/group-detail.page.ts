import { ChangeDetectorRef, Component, OnInit } from '@angular/core';
import { ActivatedRoute, Router } from '@angular/router';
import { ActionSheetController, AlertController, LoadingController, ToastController } from '@ionic/angular';
import { Group, GroupMemberSummary } from '../../core/models/group.model';
import { GroupService } from '../../core/services/group.service';
import { AuthService } from '../../core/services/auth.service';
import { GroupWallpaperService } from '../../core/services/group-wallpaper.service';
import { ModerationUiService } from '../../core/services/moderation-ui.service';

@Component({
  selector: 'app-group-detail',
  templateUrl: './group-detail.page.html',
  styleUrls: ['./group-detail.page.scss'],
  standalone: false,
})
export class GroupDetailPage implements OnInit {
  group: Group | null = null;
  loading = true;
  currentUserId: number | null = null;
  wallpaperBusy = false;
  avatarBusy = false;

  editingInfo = false;
  editName = '';
  editDescription = '';
  savingInfo = false;
  lightboxUrl: string | null = null;

  constructor(
    private route: ActivatedRoute,
    private router: Router,
    private groupService: GroupService,
    private auth: AuthService,
    private alertCtrl: AlertController,
    private actionSheetCtrl: ActionSheetController,
    private loadingCtrl: LoadingController,
    private toastCtrl: ToastController,
    private cd: ChangeDetectorRef,
    private wallpaper: GroupWallpaperService,
    private moderationUi: ModerationUiService
  ) {}

  readonly themeColors = ['#9ED8E8', '#FFB4D6', '#FFD84D', '#B8E6B0', '#C9B8FF', '#FF5B24', '#D4FF3A'];

  initials(name: string): string {
    return name
      .split(' ')
      .filter(Boolean)
      .slice(0, 2)
      .map((part) => part[0]?.toUpperCase() ?? '')
      .join('');
  }

  ngOnInit(): void {
    this.auth.currentUser$.subscribe((user) => {
      this.currentUserId = user?.id ?? null;
      this.cd.detectChanges();
    });
    this.load();
  }

  get isAdmin(): boolean {
    return this.group?.pivot?.role === 'admin';
  }

  isSuperAdmin(member: GroupMemberSummary): boolean {
    return !!this.group && member.id === this.group.super_admin_id;
  }

  openLightbox(url: string | null | undefined): void {
    if (url) this.lightboxUrl = url;
  }

  closeLightbox(): void {
    this.lightboxUrl = null;
  }

  /** Reached from "Info y ajustes del grupo" in the "Más" menu — back should return there, not to the global groups list. */
  get backHref(): string {
    const id = this.route.snapshot.paramMap.get('id');
    return `/groups/${id}/mas`;
  }

  load(): void {
    const id = Number(this.route.snapshot.paramMap.get('id'));
    this.loading = true;
    this.groupService.get(id).subscribe({
      next: (group) => {
        this.group = group;
        this.loading = false;
        this.cd.detectChanges();
      },
      error: () => {
        this.loading = false;
        this.cd.detectChanges();
      },
    });
  }

  toggleEditInfo(): void {
    this.editingInfo = !this.editingInfo;
    if (this.editingInfo && this.group) {
      this.editName = this.group.name;
      this.editDescription = this.group.description ?? '';
    }
  }

  saveInfo(): void {
    const name = this.editName.trim();
    if (!this.group || !name || this.savingInfo) return;

    this.savingInfo = true;
    this.groupService.update(this.group.id, { name, description: this.editDescription.trim() || null }).subscribe({
      next: (group) => {
        this.group = group;
        this.savingInfo = false;
        this.editingInfo = false;
        this.cd.detectChanges();
      },
      error: async (err) => {
        this.savingInfo = false;
        this.cd.detectChanges();
        await this.showError('No se pudo guardar', err);
      },
    });
  }

  async onAvatarSelected(event: Event): Promise<void> {
    const file = (event.target as HTMLInputElement).files?.[0];
    if (!file || !this.group) return;

    this.avatarBusy = true;
    this.cd.detectChanges();

    this.groupService.uploadAvatar(file).subscribe({
      next: ({ url }) => {
        this.groupService.update(this.group!.id, { avatar_url: url }).subscribe({
          next: (group) => {
            this.group = group;
            this.avatarBusy = false;
            this.cd.detectChanges();
          },
          error: async (err) => {
            this.avatarBusy = false;
            this.cd.detectChanges();
            await this.showError('No se pudo guardar el icono', err);
          },
        });
      },
      error: async (err) => {
        this.avatarBusy = false;
        this.cd.detectChanges();
        await this.showError('No se pudo subir la imagen', err);
      },
    });

    (event.target as HTMLInputElement).value = '';
  }

  async copyCode(): Promise<void> {
    if (!this.group?.invite?.code) return;
    await navigator.clipboard.writeText(this.group.invite.code);
    const toast = await this.toastCtrl.create({ message: 'Código copiado', duration: 1500 });
    await toast.present();
  }

  inviteLink(): string {
    return this.group?.invite?.code ? `${window.location.origin}/join/${this.group.invite.code}` : '';
  }

  async shareInviteLink(): Promise<void> {
    const url = this.inviteLink();
    if (!url) return;

    const nav = navigator as Navigator & { share?: (data: ShareData) => Promise<void> };
    if (nav.share) {
      try {
        await nav.share({ title: `Únete a ${this.group?.name}`, url });
      } catch {
        // User cancelled the share sheet — nothing to do.
      }
      return;
    }

    await navigator.clipboard.writeText(url);
    const toast = await this.toastCtrl.create({ message: 'Enlace copiado', duration: 1500 });
    await toast.present();
  }

  /**
   * navigator.share() only exists on mobile browsers with a real gesture —
   * on desktop (where most people first test this) it silently falls back
   * to a clipboard copy, which doesn't feel like "share" at all. wa.me works
   * everywhere: opens the WhatsApp app on mobile, WhatsApp Web on desktop.
   */
  shareViaWhatsapp(): void {
    const url = this.inviteLink();
    if (!url) return;

    const text = `Únete a "${this.group?.name}" en BroApp: ${url}`;
    window.open(`https://wa.me/?text=${encodeURIComponent(text)}`, '_blank');
  }

  async regenerateInvite(): Promise<void> {
    if (!this.group) return;

    const loading = await this.loadingCtrl.create({ message: 'Generando nuevo código...' });
    await loading.present();

    this.groupService.regenerateInvite(this.group.id).subscribe({
      next: async (invite) => {
        this.group = { ...this.group!, invite };
        this.cd.detectChanges();
        await loading.dismiss();
      },
      error: async (err) => {
        await loading.dismiss();
        const alert = await this.alertCtrl.create({
          header: 'No se pudo regenerar el código',
          message: err?.error?.message ?? 'Inténtalo de nuevo.',
          buttons: ['OK'],
        });
        await alert.present();
      },
    });
  }

  async leaveGroup(): Promise<void> {
    if (!this.group || !this.currentUserId) return;

    const alert = await this.alertCtrl.create({
      header: '¿Salir del grupo?',
      message: 'Dejarás de ver su contenido.',
      buttons: [
        { text: 'Cancelar', role: 'cancel' },
        {
          text: 'Salir',
          role: 'destructive',
          handler: () => {
            this.groupService.leave(this.group!.id, this.currentUserId!).subscribe({
              next: () => this.router.navigateByUrl('/groups', { replaceUrl: true }),
              error: async (err) => {
                const errAlert = await this.alertCtrl.create({
                  header: 'No se pudo salir',
                  message: err?.error?.message ?? 'Inténtalo de nuevo.',
                  buttons: ['OK'],
                });
                await errAlert.present();
              },
            });
          },
        },
      ],
    });
    await alert.present();
  }

  async onWallpaperSelected(event: Event): Promise<void> {
    const file = (event.target as HTMLInputElement).files?.[0];
    if (!file || !this.group) return;

    this.wallpaperBusy = true;
    this.cd.detectChanges();

    this.groupService.uploadWallpaper(file).subscribe({
      next: ({ url }) => {
        this.groupService.update(this.group!.id, { wallpaper_url: url }).subscribe({
          next: (group) => {
            this.group = group;
            this.wallpaper.setUrl(group.wallpaper_url);
            this.wallpaperBusy = false;
            this.cd.detectChanges();
          },
          error: async (err) => {
            this.wallpaperBusy = false;
            this.cd.detectChanges();
            await this.showError('No se pudo guardar el fondo', err);
          },
        });
      },
      error: async (err) => {
        this.wallpaperBusy = false;
        this.cd.detectChanges();
        await this.showError('No se pudo subir la imagen', err);
      },
    });

    (event.target as HTMLInputElement).value = '';
  }

  async removeWallpaper(): Promise<void> {
    if (!this.group) return;

    this.wallpaperBusy = true;
    this.cd.detectChanges();

    this.groupService.update(this.group.id, { wallpaper_url: null }).subscribe({
      next: (group) => {
        this.group = group;
        this.wallpaper.setUrl(null);
        this.wallpaperBusy = false;
        this.cd.detectChanges();
      },
      error: async (err) => {
        this.wallpaperBusy = false;
        this.cd.detectChanges();
        await this.showError('No se pudo quitar el fondo', err);
      },
    });
  }

  toggleWallpaperHidden(): void {
    if (!this.group?.pivot) return;

    const hidden = !this.group.pivot.hide_wallpaper;
    this.group.pivot.hide_wallpaper = hidden;
    this.wallpaper.setHidden(hidden);

    this.groupService.setWallpaperHidden(this.group.id, hidden).subscribe({
      error: async (err) => {
        // Revert on failure — the toggle already flipped optimistically.
        this.group!.pivot!.hide_wallpaper = !hidden;
        this.wallpaper.setHidden(!hidden);
        this.cd.detectChanges();
        await this.showError('No se pudo actualizar tu preferencia', err);
      },
    });
  }

  async editNickname(member: GroupMemberSummary): Promise<void> {
    if (!this.isAdmin || !this.group) return;

    const alert = await this.alertCtrl.create({
      header: `Mote para ${member.name}`,
      inputs: [{ name: 'nickname', type: 'text', value: member.pivot.nickname ?? '', placeholder: 'Sin mote' }],
      buttons: [
        { text: 'Cancelar', role: 'cancel' },
        {
          text: 'Guardar',
          handler: ({ nickname }) => {
            const trimmed = (nickname as string).trim();
            this.groupService.updateNickname(this.group!.id, member.id, trimmed || null).subscribe({
              next: () => {
                member.pivot.nickname = trimmed || null;
                this.cd.detectChanges();
              },
              error: async (err) => this.showError('No se pudo guardar el mote', err),
            });
          },
        },
      ],
    });
    await alert.present();
  }

  async toggleAdmin(member: GroupMemberSummary): Promise<void> {
    if (!this.isAdmin || !this.group || this.isSuperAdmin(member)) return;

    const makingAdmin = member.pivot.role !== 'admin';
    const nextRole = makingAdmin ? 'admin' : 'member';

    const alert = await this.alertCtrl.create({
      header: makingAdmin ? `¿Hacer admin a ${member.name}?` : `¿Quitar admin a ${member.name}?`,
      buttons: [
        { text: 'Cancelar', role: 'cancel' },
        {
          text: makingAdmin ? 'Hacer admin' : 'Quitar admin',
          handler: () => {
            this.groupService.updateRole(this.group!.id, member.id, nextRole).subscribe({
              next: () => {
                member.pivot.role = nextRole;
                this.cd.detectChanges();
              },
              error: async (err) => this.showError('No se pudo cambiar el rol', err),
            });
          },
        },
      ],
    });
    await alert.present();
  }

  async kickMember(member: GroupMemberSummary): Promise<void> {
    if (!this.isAdmin || !this.group || member.id === this.currentUserId) return;

    const alert = await this.alertCtrl.create({
      header: `¿Expulsar a ${member.name}?`,
      message: 'Dejará de ver el contenido del grupo.',
      buttons: [
        { text: 'Cancelar', role: 'cancel' },
        {
          text: 'Expulsar',
          role: 'destructive',
          handler: () => {
            this.groupService.removeMember(this.group!.id, member.id).subscribe({
              next: () => {
                this.group!.members = this.group!.members?.filter((m) => m.id !== member.id);
                this.cd.detectChanges();
              },
              error: async (err) => this.showError('No se pudo expulsar', err),
            });
          },
        },
      ],
    });
    await alert.present();
  }

  setThemeColor(color: string): void {
    if (!this.isAdmin || !this.group) return;

    const previous = this.group.theme_color;
    this.group.theme_color = color;
    this.cd.detectChanges();

    this.groupService.update(this.group.id, { theme_color: color }).subscribe({
      error: async (err) => {
        this.group!.theme_color = previous;
        this.cd.detectChanges();
        await this.showError('No se pudo guardar el color', err);
      },
    });
  }

  async openMemberActions(member: GroupMemberSummary): Promise<void> {
    if (!this.group || member.id === this.currentUserId) return;

    const buttons: unknown[] = [];

    if (this.isAdmin) {
      buttons.push({ text: 'Cambiar mote', icon: 'happy-outline', handler: () => this.editNickname(member) });

      if (!this.isSuperAdmin(member)) {
        buttons.push({
          text: member.pivot.role === 'admin' ? 'Quitar admin' : 'Hacer admin',
          icon: member.pivot.role === 'admin' ? 'shield-outline' : 'shield-checkmark-outline',
          handler: () => this.toggleAdmin(member),
        });
      }

      if (!this.isSuperAdmin(member)) {
        buttons.push({
          text: 'Expulsar',
          icon: 'person-remove-outline',
          role: 'destructive',
          handler: () => this.kickMember(member),
        });
      }
    }

    // Available to every member, not just admins — blocking/reporting is a personal
    // decision about someone bothering you, it shouldn't require moderation rights.
    buttons.push({
      text: 'Reportar',
      icon: 'flag-outline',
      handler: () => this.moderationUi.promptReport(this.group!.id, 'user', member.id),
    });
    buttons.push({
      text: 'Bloquear',
      icon: 'ban-outline',
      role: 'destructive',
      handler: () => this.moderationUi.confirmBlock(member.id, member.pivot.nickname || member.name),
    });

    buttons.push({ text: 'Cancelar', role: 'cancel' });

    const sheet = await this.actionSheetCtrl.create({
      header: member.pivot.nickname || member.name,
      buttons: buttons as never,
    });
    await sheet.present();
  }

  async deleteGroup(): Promise<void> {
    if (!this.isAdmin || !this.group) return;
    const groupName = this.group.name;

    const alert = await this.alertCtrl.create({
      header: '¿Eliminar el grupo?',
      message: `Esto borra "${groupName}" para siempre, sin vuelta atrás. Escribe el nombre exacto del grupo para confirmar.`,
      inputs: [{ name: 'confirmName', type: 'text', placeholder: groupName }],
      buttons: [
        { text: 'Cancelar', role: 'cancel' },
        {
          text: 'Eliminar',
          role: 'destructive',
          handler: ({ confirmName }) => {
            if (confirmName !== groupName) return false;

            this.groupService.delete(this.group!.id).subscribe({
              next: () => this.router.navigateByUrl('/groups', { replaceUrl: true }),
              error: async (err) => this.showError('No se pudo eliminar el grupo', err),
            });
            return true;
          },
        },
      ],
    });
    await alert.present();
  }

  private async showError(header: string, err: { error?: { message?: string } }): Promise<void> {
    const alert = await this.alertCtrl.create({
      header,
      message: err?.error?.message ?? 'Inténtalo de nuevo.',
      buttons: ['OK'],
    });
    await alert.present();
  }
}
