import { Component, computed, inject } from '@angular/core';
import { RouterLink } from '@angular/router';
import { MatButtonModule } from '@angular/material/button';
import { MatCardModule } from '@angular/material/card';
import { MatIconModule } from '@angular/material/icon';
import { AuthService } from '../../shared/services/auth.service';
import { Roles } from '../../shared/models/roles';

@Component({
  imports: [RouterLink, MatCardModule, MatButtonModule, MatIconModule],
  selector: 'app-home',
  styleUrl: './home.css',
  templateUrl: './home.html',
})
export class Home {
  protected readonly authService = inject(AuthService);
  readonly esAdmin = computed(() => this.authService.userActualS().rol_id === Roles.Admin);
  readonly nombreRol = computed(() => {
    switch (this.authService.userActualS().rol_id) {
      case Roles.Admin:
        return 'Administrador';
      case Roles.Medico:
        return 'Médico';
      case Roles.Paciente:
        return 'Paciente';
      default:
        return '';
    }
  });
}
