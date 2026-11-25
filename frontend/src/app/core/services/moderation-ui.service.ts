import { Injectable } from '@angular/core';
import { AlertController, ToastController } from '@ionic/angular';
import { ReportableType } from '../models/moderation.model';
import { ModerationService } from './moderation.service';

/** Shared report/block confirmation dialogs — used from the feed (posts/comments) and the
 *  member list, so the wording and error handling only live in one place. */
@Injectable({ providedIn: 'root' })
export class ModerationUiService {
  constructor(
    private moderation: ModerationService,
    private alertCtrl: AlertController,
    private toastCtrl: ToastController
  ) {}

  async promptReport(groupId: number, reportableType: ReportableType, reportableId: number): Promise<void> {
    const alert = await this.alertCtrl.create({
      header: 'Reportar',
      message: 'Cuéntanos qué pasa — un administrador del grupo lo revisará.',
      inputs: [{ name: 'reason', type: 'textarea', placeholder: 'Motivo del reporte...' }],
      buttons: [
        { text: 'Cancelar', role: 'cancel' },
        {
          text: 'Enviar',
          handler: (data) => {
            const reason = String(data?.reason ?? '').trim();
            if (!reason) return false; // keeps the alert open instead of submitting an empty reason

            this.moderation.report({ group_id: groupId, reportable_type: reportableType, reportable_id: reportableId, reason }).subscribe({
              next: () => this.toast('Reporte enviado. Gracias.'),
              error: (err) => this.toast(err?.error?.message ?? 'No se pudo enviar el reporte.'),
            });
            return true;
          },
        },
      ],
    });
    await alert.present();
  }

  async confirmBlock(userId: number, userName: string, onBlocked?: () => void): Promise<void> {
    const alert = await this.alertCtrl.create({
      header: `¿Bloquear a ${userName}?`,
      message: 'Ya no veréis las publicaciones, comentarios ni historias del otro en los grupos que compartís.',
      buttons: [
        { text: 'Cancelar', role: 'cancel' },
        {
          text: 'Bloquear',
          role: 'destructive',
          handler: () => {
            this.moderation.block(userId).subscribe({
              next: () => {
                this.toast('Usuario bloqueado.');
                onBlocked?.();
              },
              error: (err) => this.toast(err?.error?.message ?? 'No se pudo bloquear.'),
            });
          },
        },
      ],
    });
    await alert.present();
  }

  private async toast(message: string): Promise<void> {
    const toast = await this.toastCtrl.create({ message, duration: 2200 });
    await toast.present();
  }
}
