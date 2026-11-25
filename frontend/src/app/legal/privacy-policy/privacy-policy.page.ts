import { Component } from '@angular/core';

@Component({
  selector: 'app-privacy-policy',
  templateUrl: './privacy-policy.page.html',
  styleUrls: ['../legal.scss'],
  standalone: false,
})
export class PrivacyPolicyPage {
  readonly updatedAt = '15 de octubre de 2026';
  readonly contactEmail = 'contact@example.com';
}
