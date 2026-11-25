import { Component } from '@angular/core';

@Component({
  selector: 'app-terms-of-service',
  templateUrl: './terms-of-service.page.html',
  styleUrls: ['../legal.scss'],
  standalone: false,
})
export class TermsOfServicePage {
  readonly updatedAt = '15 de octubre de 2026';
  readonly contactEmail = 'contact@example.com';
}
