import { Component } from '@angular/core';
import { FormBuilder, Validators } from '@angular/forms';
import { Router } from '@angular/router';
import { AlertController, LoadingController } from '@ionic/angular';
import { AuthService } from '../../core/services/auth.service';
import { PENDING_INVITE_KEY } from '../../core/models/pending-invite';

@Component({
  selector: 'app-login',
  templateUrl: './login.page.html',
  styleUrls: ['./login.page.scss'],
  standalone: false,
})
export class LoginPage {
  form = this.fb.group({
    email: ['', [Validators.required, Validators.email]],
    password: ['', [Validators.required]],
  });

  constructor(
    private fb: FormBuilder,
    private auth: AuthService,
    private router: Router,
    private alertCtrl: AlertController,
    private loadingCtrl: LoadingController
  ) {}

  async submit(): Promise<void> {
    if (this.form.invalid) {
      this.form.markAllAsTouched();
      await this.showError('Revisa el email y la contraseña.');
      return;
    }

    const loading = await this.loadingCtrl.create({ message: 'Entrando...' });
    await loading.present();

    const { email, password } = this.form.getRawValue();

    this.auth.login(email!, password!).subscribe({
      next: async () => {
        await loading.dismiss();
        if (!this.auth.isEmailVerified()) {
          this.router.navigateByUrl('/auth/verify-email', { replaceUrl: true });
          return;
        }
        const pendingCode = sessionStorage.getItem(PENDING_INVITE_KEY);
        if (pendingCode) {
          this.router.navigate(['/join', pendingCode], { replaceUrl: true });
        } else {
          this.router.navigateByUrl('/groups', { replaceUrl: true });
        }
      },
      error: async (err) => {
        await loading.dismiss();
        await this.showError(err?.error?.message ?? 'No se pudo iniciar sesión.');
      },
    });
  }

  private async showError(message: string): Promise<void> {
    const alert = await this.alertCtrl.create({
      header: 'Ups',
      message,
      buttons: ['OK'],
    });
    await alert.present();
  }
}
