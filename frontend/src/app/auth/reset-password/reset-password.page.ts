import { Component, OnInit } from '@angular/core';
import { FormBuilder, Validators } from '@angular/forms';
import { ActivatedRoute, Router } from '@angular/router';
import { AlertController, LoadingController } from '@ionic/angular';
import { AuthService } from '../../core/services/auth.service';

@Component({
  selector: 'app-reset-password',
  templateUrl: './reset-password.page.html',
  styleUrls: ['./reset-password.page.scss'],
  standalone: false,
})
export class ResetPasswordPage implements OnInit {
  token = '';
  email = '';

  form = this.fb.group({
    password: ['', [Validators.required, Validators.minLength(8)]],
    password_confirmation: ['', [Validators.required]],
  });

  constructor(
    private fb: FormBuilder,
    private route: ActivatedRoute,
    private router: Router,
    private auth: AuthService,
    private alertCtrl: AlertController,
    private loadingCtrl: LoadingController
  ) {}

  ngOnInit(): void {
    this.token = this.route.snapshot.queryParamMap.get('token') ?? '';
    this.email = this.route.snapshot.queryParamMap.get('email') ?? '';
  }

  async submit(): Promise<void> {
    if (this.form.invalid) {
      this.form.markAllAsTouched();
      return;
    }

    if (this.form.value.password !== this.form.value.password_confirmation) {
      await this.showError('Las contraseñas no coinciden.');
      return;
    }

    if (!this.token || !this.email) {
      await this.showError('Enlace no válido. Solicita uno nuevo.');
      return;
    }

    const loading = await this.loadingCtrl.create({ message: 'Guardando...' });
    await loading.present();

    this.auth
      .resetPassword({
        token: this.token,
        email: this.email,
        password: this.form.value.password!,
        password_confirmation: this.form.value.password_confirmation!,
      })
      .subscribe({
        next: async () => {
          await loading.dismiss();
          const alert = await this.alertCtrl.create({
            header: 'Contraseña actualizada',
            message: 'Ya puedes iniciar sesión con tu nueva contraseña.',
            buttons: [{ text: 'OK', handler: () => this.router.navigateByUrl('/auth/login', { replaceUrl: true }) }],
          });
          await alert.present();
        },
        error: async (err) => {
          await loading.dismiss();
          await this.showError(err?.error?.message ?? 'No se pudo cambiar la contraseña. El enlace puede haber caducado.');
        },
      });
  }

  private async showError(message: string): Promise<void> {
    const alert = await this.alertCtrl.create({ header: 'Ups', message, buttons: ['OK'] });
    await alert.present();
  }
}
