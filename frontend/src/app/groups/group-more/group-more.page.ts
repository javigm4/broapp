import { Component, OnInit } from '@angular/core';
import { ActivatedRoute } from '@angular/router';
import { GroupService } from '../../core/services/group.service';

interface MoreMenuItem {
  label: string;
  icon: string;
  route?: string;
  comingSoon?: boolean;
  /** One of the pastel/accent tokens used for the row's icon tile background. */
  tile: 'blue' | 'yellow' | 'green' | 'violet' | 'lime' | 'orange' | 'pink' | 'ink';
}

interface MoreMenuSection {
  label: string;
  items: MoreMenuItem[];
}

@Component({
  selector: 'app-group-more',
  templateUrl: './group-more.page.html',
  styleUrls: ['./group-more.page.scss'],
  standalone: false,
})
export class GroupMorePage implements OnInit {
  groupId = Number(this.route.snapshot.paramMap.get('id'));
  groupName = 'Grupo';

  sections: MoreMenuSection[] = [
    {
      label: 'El grupo',
      items: [
        { label: 'Info y ajustes del grupo', icon: 'settings-outline', route: 'group', tile: 'ink' },
        { label: 'Contrato del grupo', icon: 'document-text-outline', route: 'contract', tile: 'ink' },
      ],
    },
    {
      label: 'A jugar',
      items: [
        { label: 'Votaciones', icon: 'checkbox-outline', route: 'votes', tile: 'blue' },
        { label: 'Retos', icon: 'trophy-outline', route: 'challenges', tile: 'yellow' },
        { label: 'Misiones semanales', icon: 'flag-outline', route: 'weekly-missions', tile: 'green' },
        { label: 'Trivial del grupo', icon: 'help-circle-outline', route: 'group-trivia', tile: 'violet' },
        { label: 'Karma y poderes', icon: 'flash-outline', route: 'karma', tile: 'lime' },
        { label: 'Ranking general', icon: 'podium-outline', route: 'ranking', tile: 'blue' },
        { label: 'Juegos', icon: 'game-controller-outline', route: 'games', tile: 'violet' },
      ],
    },
    {
      label: 'El día a día',
      items: [
        { label: 'Multas', icon: 'cash-outline', route: 'fines', tile: 'orange' },
        { label: 'Objetos perdidos', icon: 'search-outline', route: 'lost-items', tile: 'pink' },
      ],
    },
  ];

  constructor(private route: ActivatedRoute, private groupService: GroupService) {}

  ngOnInit(): void {
    this.groupService.get(this.groupId).subscribe((group) => (this.groupName = group.name));
  }
}
