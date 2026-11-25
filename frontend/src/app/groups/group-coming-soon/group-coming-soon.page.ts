import { Component, OnInit } from '@angular/core';
import { ActivatedRoute } from '@angular/router';

@Component({
  selector: 'app-group-coming-soon',
  templateUrl: './group-coming-soon.page.html',
  styleUrls: ['./group-coming-soon.page.scss'],
  standalone: false,
})
export class GroupComingSoonPage implements OnInit {
  title = '';
  message = '';
  groupId = Number(this.route.snapshot.paramMap.get('id'));
  backHref = `/groups/${this.groupId}/mas`;

  constructor(private route: ActivatedRoute) {}

  ngOnInit(): void {
    this.route.data.subscribe((data) => {
      this.title = data['title'] ?? 'Próximamente';
      this.message =
        data['message'] ??
        'Esta función estará disponible en una próxima actualización del grupo.';
    });
  }
}
