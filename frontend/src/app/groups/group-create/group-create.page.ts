import { Component } from '@angular/core';
import { FormBuilder, Validators } from '@angular/forms';
import { Router } from '@angular/router';
import { LoadingController, AlertController } from '@ionic/angular';
import { GroupService } from '../../core/services/group.service';

@Component({
  selector: 'app-group-create',
  templateUrl: './group-create.page.html',
  styleUrls: ['./group-create.page.scss'],
  standalone: false,
})
export class GroupCreatePage {
  form = this.fb.group({
    name: ['', [Validators.required, Validators.maxLength(255)]],
    description: [''],
  });

  constructor(
    private fb: FormBuilder,
    private groupService: GroupService,
    private router: Router,
    private loadingCtrl: LoadingController,
    private alertCtrl: AlertController
  ) {}

  async submit(): Promise<void> {
    if (this.form.invalid) {
      this.form.markAllAsTouched();
      return;
    }

    const loading = await this.loadingCtrl.create({ message: 'Creando grupo...' });
    await loading.present();

    this.groupService
      .create({
        name: this.form.value.name!,
        description: this.form.value.description ?? undefined,
      })
      .subscribe({
        next: async (group) => {
          await loading.dismiss();
          this.router.navigate(['/groups', group.id], { replaceUrl: true });
        },
        error: async (err) => {
          await loading.dismiss();
          const alert = await this.alertCtrl.create({
            header: 'Ups',
            message: err?.error?.message ?? 'No se pudo crear el grupo.',
            buttons: ['OK'],
          });
          await alert.present();
        },
      });
  }
}
