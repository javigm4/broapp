import { ChangeDetectorRef, Component, OnInit } from '@angular/core';
import { FormBuilder, Validators } from '@angular/forms';
import { Router } from '@angular/router';
import { AlertController, ToastController } from '@ionic/angular';
import { HttpClient } from '@angular/common/http';
import { environment } from '../../environments/environment';
import { AuthService } from '../core/services/auth.service';
import { User } from '../core/models/user.model';
import { BlockedUser } from '../core/models/moderation.model';
import { ModerationService } from '../core/services/moderation.service';

@Component({
  selector: 'app-profile',
  templateUrl: './profile.page.html',
  styleUrls: ['./profile.page.scss'],
  standalone: false,
})
export class ProfilePage implements OnInit {
  user: User | null = null;
  saving = false;
  uploadingAvatar = false;
  lightboxUrl: string | null = null;
  blockedUsers: BlockedUser[] = [];
  blockedListOpen = false;
  unblockingId: number | null = null;

  form = this.fb.group({
    name: ['', [Validators.required, Validators.maxLength(255)]],
    email: ['', [Validators.required, Validators.email]],
    phone: ['', [Validators.pattern(/^[+0-9 ]{6,30}$/)]],
  });

  constructor(
    private fb: FormBuilder,
    private auth: AuthService,
    private http: HttpClient,
    private router: Router,
    private alertCtrl: AlertController,
    private toastCtrl: ToastController,
    private moderation: ModerationService,
    private cd: ChangeDetectorRef
  ) {}

  ngOnInit(): void {
    this.auth.currentUser$.subscribe((user) => {
      this.user = user;
      if (user) {
        this.form.patchValue({ name: user.name, email: user.email, phone: user.phone ?? '' }, { emitEvent: false });
      }
      this.cd.detectChanges();
    });
  }

  get hasPhone(): boolean {
    return !!this.user?.phone;
  }

  openLightbox(url: string | null | undefined): void {
    if (url) this.lightboxUrl = url;
  }

  closeLightbox(): void {
    this.lightboxUrl = null;
  }

  async save(): Promise<void> {
    if (this.form.invalid || this.saving) {
      this.form.markAllAsTouched();
      return;
    }

    this.saving = true;
    const { name, email, phone } = this.form.getRawValue();

    this.auth.updateProfile({ name: name!, email: email!, phone: phone?.trim() || null }).subscribe({
      next: async () => {
        this.saving = false;
        this.cd.detectChanges();
        const toast = await this.toastCtrl.create({ message: 'Perfil actualizado', duration: 1500 });
        await toast.present();
      },
      error: async (err) => {
        this.saving = false;
        this.cd.detectChanges();
        await this.showError('No se pudo guardar', err);
      },
    });
  }

  async onAvatarSelected(event: Event): Promise<void> {
    const file = (event.target as HTMLInputElement).files?.[0];
    if (!file) return;

    this.uploadingAvatar = true;
    this.cd.detectChanges();

    this.http.post<{ path: string; url: string }>(`${environment.apiUrl}/media`, this.toFormData(file)).subscribe({
      next: ({ url }) => {
        this.auth.updateProfile({ avatar_url: url }).subscribe({
          next: () => {
            this.uploadingAvatar = false;
            this.cd.detectChanges();
          },
          error: async (err) => {
            this.uploadingAvatar = false;
            this.cd.detectChanges();
            await this.showError('No se pudo guardar la foto', err);
          },
        });
      },
      error: async (err) => {
        this.uploadingAvatar = false;
        this.cd.detectChanges();
        await this.showError('No se pudo subir la imagen', err);
      },
    });

    (event.target as HTMLInputElement).value = '';
  }

  async resetPassword(): Promise<void> {
    if (!this.user) return;

    this.auth.forgotPassword(this.user.email).subscribe({
      next: async () => {
        const alert = await this.alertCtrl.create({
          header: 'Correo enviado',
          message: 'Si el email está registrado, recibirás un enlace para cambiar tu contraseña.',
          buttons: ['OK'],
        });
        await alert.present();
      },
      error: async (err) => this.showError('No se pudo enviar el correo', err),
    });
  }

  async logout(): Promise<void> {
    this.auth.logout().subscribe(() => this.router.navigateByUrl('/auth/login', { replaceUrl: true }));
  }

  toggleBlockedList(): void {
    this.blockedListOpen = !this.blockedListOpen;
    if (this.blockedListOpen && !this.blockedUsers.length) {
      this.moderation.myBlocks().subscribe({
        next: (users) => {
          this.blockedUsers = users;
          this.cd.detectChanges();
        },
      });
    }
  }

  unblock(user: BlockedUser): void {
    if (this.unblockingId) return;

    this.unblockingId = user.id;
    this.moderation.unblock(user.id).subscribe({
      next: async () => {
        this.unblockingId = null;
        this.blockedUsers = this.blockedUsers.filter((u) => u.id !== user.id);
        this.cd.detectChanges();
        const toast = await this.toastCtrl.create({ message: `${user.name} desbloqueado.`, duration: 2000 });
        await toast.present();
      },
      error: () => {
        this.unblockingId = null;
        this.cd.detectChanges();
      },
    });
  }

  private toFormData(file: File): FormData {
    const formData = new FormData();
    formData.append('image', file);
    return formData;
  }

  private async showError(header: string, err: { error?: { message?: string; errors?: Record<string, string[]> } }): Promise<void> {
    const firstError = err?.error?.errors ? Object.values(err.error.errors)[0]?.[0] : null;
    const alert = await this.alertCtrl.create({
      header,
      message: firstError ?? err?.error?.message ?? 'Inténtalo de nuevo.',
      buttons: ['OK'],
    });
    await alert.present();
  }
}
