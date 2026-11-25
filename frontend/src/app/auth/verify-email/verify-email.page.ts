import { Component, OnInit } from '@angular/core';
import { Router } from '@angular/router';
import { AlertController } from '@ionic/angular';
import { PENDING_INVITE_KEY } from '../../core/models/pending-invite';
import { AuthService } from '../../core/services/auth.service';

@Component({
  selector: 'app-verify-email',
  templateUrl: './verify-email.page.html',
  styleUrls: ['./verify-email.page.scss'],
  standalone: false,
})
export class VerifyEmailPage implements OnInit {
  email = '';
  resending = false;
  checking = false;

  constructor(private auth: AuthService, private router: Router, private alertCtrl: AlertController) {}

  ngOnInit(): void {
    this.email = this.auth.currentUser?.email ?? '';
    // Covers the common case where the person verified in another tab/device and came straight
    // back here — no need to make them tap "ya verifiqué" themselves.
    this.refreshStatus(false);
  }

  resend(): void {
    if (this.resending) return;

    this.resending = true;
    this.auth.resendVerificationEmail().subscribe({
      next: async (res) => {
        this.resending = false;
        await this.showAlert('Enlace enviado', res.message);
      },
      error: async (err) => {
        this.resending = false;
        await this.showAlert('Ups', err?.error?.message ?? 'No se pudo reenviar el enlace. Inténtalo de nuevo.');
      },
    });
  }

  checkAgain(): void {
    this.refreshStatus(true);
  }

  logout(): void {
    this.auth.logout().subscribe({
      complete: () => this.router.navigateByUrl('/auth/login', { replaceUrl: true }),
    });
  }

  private refreshStatus(showFeedbackIfNotYet: boolean): void {
    this.checking = true;
    this.auth.getMe().subscribe({
      next: async (user) => {
        this.checking = false;
        this.email = user.email;

        if (user.email_verified_at) {
          const pendingCode = sessionStorage.getItem(PENDING_INVITE_KEY);
          if (pendingCode) {
            this.router.navigate(['/join', pendingCode], { replaceUrl: true });
          } else {
            this.router.navigateByUrl('/groups', { replaceUrl: true });
          }
          return;
        }

        if (showFeedbackIfNotYet) {
          await this.showAlert('Todavía no', 'No hemos detectado la verificación. Revisa tu bandeja de entrada (y spam) y pulsa el enlace.');
        }
      },
      error: () => {
        this.checking = false;
      },
    });
  }

  private async showAlert(header: string, message: string): Promise<void> {
    const alert = await this.alertCtrl.create({ header, message, buttons: ['OK'] });
    await alert.present();
  }
}
