import { Component } from '@angular/core';
import { FormBuilder, Validators } from '@angular/forms';
import { Router } from '@angular/router';
import { AlertController, LoadingController } from '@ionic/angular';
import { AuthService } from '../../core/services/auth.service';

@Component({
  selector: 'app-register',
  templateUrl: './register.page.html',
  styleUrls: ['./register.page.scss'],
  standalone: false,
})
export class RegisterPage {
  form = this.fb.group({
    name: ['', [Validators.required, Validators.maxLength(255)]],
    email: ['', [Validators.required, Validators.email]],
    password: ['', [Validators.required, Validators.minLength(8)]],
    password_confirmation: ['', [Validators.required]],
    birthdate: ['', [Validators.required]],
    acceptedTerms: [false, [Validators.requiredTrue]],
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
      await this.showError(this.firstValidationError());
      return;
    }

    if (this.form.value.password !== this.form.value.password_confirmation) {
      await this.showError('Las contraseñas no coinciden.');
      return;
    }

    const loading = await this.loadingCtrl.create({ message: 'Creando cuenta...' });
    await loading.present();

    this.auth
      .register({
        name: this.form.value.name!,
        email: this.form.value.email!,
        password: this.form.value.password!,
        password_confirmation: this.form.value.password_confirmation!,
        birthdate: this.form.value.birthdate!,
      })
      .subscribe({
        next: async () => {
          await loading.dismiss();
          // A fresh registration is never pre-verified — the pending invite code stays in
          // sessionStorage and VerifyEmailPage picks up the same redirect-after-verifying logic
          // once the gate clears, so nobody loses their invite by having to verify first.
          this.router.navigateByUrl('/auth/verify-email', { replaceUrl: true });
        },
        error: async (err) => {
          await loading.dismiss();
          const errors = err?.error?.errors;
          const firstError = errors ? (Object.values(errors)[0] as string[])[0] : null;
          await this.showError(firstError ?? err?.error?.message ?? 'No se pudo completar el registro.');
        },
      });
  }

  private firstValidationError(): string {
    const labels: Record<string, string> = {
      name: 'nombre',
      email: 'email',
      password: 'contraseña (mínimo 8 caracteres)',
      password_confirmation: 'repetir contraseña',
      birthdate: 'fecha de nacimiento',
      acceptedTerms: 'acepto la política de privacidad y los términos de uso',
    };

    for (const field of Object.keys(labels)) {
      const control = this.form.get(field);
      if (control?.invalid) {
        return `Revisa el campo "${labels[field]}".`;
      }
    }

    return 'Hay algún campo sin rellenar correctamente.';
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
