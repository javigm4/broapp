import { Component, OnInit } from '@angular/core';
import { addIcons } from 'ionicons';
import {
  add,
  addCircleOutline,
  albumsOutline,
  alertCircleOutline,
  appsOutline,
  banOutline,
  calendarOutline,
  cameraOutline,
  cashOutline,
  chatbubbleOutline,
  chatbubblesOutline,
  checkboxOutline,
  checkmarkCircleOutline,
  chevronBackOutline,
  chevronDownOutline,
  chevronForwardOutline,
  chevronUpOutline,
  close,
  closeCircle,
  closeOutline,
  constructOutline,
  copyOutline,
  createOutline,
  diamondOutline,
  discOutline,
  documentTextOutline,
  ellipse,
  ellipsisHorizontal,
  ellipsisHorizontalOutline,
  exitOutline,
  eyeOffOutline,
  eyeOutline,
  flagOutline,
  flameOutline,
  flashOutline,
  folderOpenOutline,
  folderOutline,
  giftOutline,
  gameControllerOutline,
  gridOutline,
  happyOutline,
  heart,
  heartOutline,
  helpCircleOutline,
  imageOutline,
  imagesOutline,
  key,
  keyOutline,
  locationOutline,
  lockClosedOutline,
  logoWhatsapp,
  mailOutline,
  newspaperOutline,
  notificationsOutline,
  optionsOutline,
  people,
  personCircleOutline,
  personOutline,
  personRemoveOutline,
  podiumOutline,
  refreshOutline,
  remove,
  rocketOutline,
  searchOutline,
  send,
  settingsOutline,
  shareOutline,
  shieldCheckmarkOutline,
  shieldOutline,
  skullOutline,
  star,
  starOutline,
  statsChartOutline,
  swapHorizontalOutline,
  textOutline,
  trashOutline,
  trophyOutline,
} from 'ionicons/icons';
import { ToastController } from '@ionic/angular';
import { AuthService } from './core/services/auth.service';
import { NotificationService } from './core/services/notification.service';
import { VersionCheckService } from './core/services/version-check.service';

@Component({
  selector: 'app-root',
  templateUrl: 'app.component.html',
  styleUrls: ['app.component.scss'],
  standalone: false,
})
export class AppComponent implements OnInit {
  constructor(
    private auth: AuthService,
    private notificationService: NotificationService,
    private versionCheck: VersionCheckService,
    private toastCtrl: ToastController
  ) {
    addIcons({
      add,
      remove,
      close,
      people,
      key,
      star,
      ellipse,
      'ellipsis-horizontal': ellipsisHorizontal,
      send,
      heart,
      'heart-outline': heartOutline,
      'exit-outline': exitOutline,
      'refresh-outline': refreshOutline,
      'rocket-outline': rocketOutline,
      'copy-outline': copyOutline,
      'person-remove-outline': personRemoveOutline,
      'shield-checkmark-outline': shieldCheckmarkOutline,
      'shield-outline': shieldOutline,
      'skull-outline': skullOutline,
      'add-circle-outline': addCircleOutline,
      'albums-outline': albumsOutline,
      'alert-circle-outline': alertCircleOutline,
      'apps-outline': appsOutline,
      'ban-outline': banOutline,
      'calendar-outline': calendarOutline,
      'camera-outline': cameraOutline,
      'cash-outline': cashOutline,
      'chatbubble-outline': chatbubbleOutline,
      'chatbubbles-outline': chatbubblesOutline,
      'checkbox-outline': checkboxOutline,
      'checkmark-circle-outline': checkmarkCircleOutline,
      'chevron-back-outline': chevronBackOutline,
      'chevron-down-outline': chevronDownOutline,
      'chevron-forward-outline': chevronForwardOutline,
      'chevron-up-outline': chevronUpOutline,
      'close-circle': closeCircle,
      'close-outline': closeOutline,
      'construct-outline': constructOutline,
      'create-outline': createOutline,
      'diamond-outline': diamondOutline,
      'disc-outline': discOutline,
      'document-text-outline': documentTextOutline,
      'ellipsis-horizontal-outline': ellipsisHorizontalOutline,
      'eye-off-outline': eyeOffOutline,
      'eye-outline': eyeOutline,
      'flag-outline': flagOutline,
      'flame-outline': flameOutline,
      'flash-outline': flashOutline,
      'folder-open-outline': folderOpenOutline,
      'folder-outline': folderOutline,
      'gift-outline': giftOutline,
      'game-controller-outline': gameControllerOutline,
      'grid-outline': gridOutline,
      'happy-outline': happyOutline,
      'help-circle-outline': helpCircleOutline,
      'image-outline': imageOutline,
      'images-outline': imagesOutline,
      'key-outline': keyOutline,
      'location-outline': locationOutline,
      'lock-closed-outline': lockClosedOutline,
      'logo-whatsapp': logoWhatsapp,
      'mail-outline': mailOutline,
      'newspaper-outline': newspaperOutline,
      'notifications-outline': notificationsOutline,
      'options-outline': optionsOutline,
      'person-circle-outline': personCircleOutline,
      'person-outline': personOutline,
      'podium-outline': podiumOutline,
      'search-outline': searchOutline,
      'settings-outline': settingsOutline,
      'share-outline': shareOutline,
      'star-outline': starOutline,
      'stats-chart-outline': statsChartOutline,
      'swap-horizontal-outline': swapHorizontalOutline,
      'text-outline': textOutline,
      'trash-outline': trashOutline,
      'trophy-outline': trophyOutline,
    });
  }

  ngOnInit(): void {
    // Keeps the live notification connection open for the whole session, not just
    // while the user happens to be on a page that calls NotificationService.init()
    // itself — otherwise push toasts/badge updates only arrived on the group feed tab.
    this.auth.currentUser$.subscribe((user) => {
      if (user) {
        this.notificationService.init(user.id);
      } else {
        this.notificationService.reset();
      }
    });

    this.versionCheck.init();
    document.addEventListener('visibilitychange', () => {
      if (document.visibilityState === 'visible') {
        this.checkForUpdate();
      }
    });
  }

  private async checkForUpdate(): Promise<void> {
    const hasUpdate = await this.versionCheck.checkForUpdate();
    if (!hasUpdate) return;

    const toast = await this.toastCtrl.create({
      message: 'Hay una versión nueva de BroApp. Toca para actualizar.',
      position: 'top',
      color: 'dark',
      buttons: [{ text: 'Actualizar', handler: () => this.versionCheck.reload() }],
    });
    await toast.present();
  }
}
