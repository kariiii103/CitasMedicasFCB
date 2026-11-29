import { Component, computed, inject, OnInit, signal } from '@angular/core';
import { HttpErrorResponse } from '@angular/common/http';
import { MatPaginatorModule, PageEvent } from '@angular/material/paginator';
import { MatButtonModule } from '@angular/material/button';
import { MatCardModule } from '@angular/material/card';
import { MatIconModule } from '@angular/material/icon';
import { MatTableModule } from '@angular/material/table';
import { MatDialogModule, MatDialog } from '@angular/material/dialog';
import { MatInputModule } from '@angular/material/input';
import { MatFormFieldModule } from '@angular/material/form-field';
import { MatExpansionModule } from '@angular/material/expansion';
import { form, FormField } from '@angular/forms/signals';
import { AdministradorService } from '../../shared/services/administrador-service';
import { AdministradorCreateInput, AdministradorModel, AdministradorUpdateInput } from '../../shared/models/administrador-model';
import { AuthService } from '../../shared/services/auth.service';
import { PrintService } from '../../shared/services/print.service';
import { FrmAdministrador } from '../forms/frm-administrador/frm-administrador';
import { DialogoGeneral } from '../forms/dialogo-general/dialogo-general';
import { FrmResetPassword } from '../forms/frm-reset-password/frm-reset-password';
type FilterForm = {
  nombre: string;
};
@Component({
  imports: [MatCardModule, MatButtonModule, MatIconModule, MatTableModule,
    MatDialogModule, MatExpansionModule, MatFormFieldModule, MatInputModule,
    FormField, MatPaginatorModule],
  selector: 'app-admin-component',
  styleUrl: './admin-component.css',
  templateUrl: './admin-component.html',
})
export class AdminComponent implements OnInit {
  displayedColumns: string[] = [
    'id',
    'nombre_completo',
    'username',
    'botonera'
  ];
  srvAdministrador = inject(AdministradorService);
  private readonly srvAuth = inject(AuthService);
  private readonly srvPrint = inject(PrintService);
  dialog = inject(MatDialog);
  panelFilterState = signal(false);

  // Paginación
  readonly opcionesPagina = [5, 10, 20];
  pageIndex = signal(0);
  pageSize = signal(5);
  totalAdministradores = computed(() => this.srvAdministrador.administradores.value()?.pagination?.total ?? 0);
  dataSource = computed<AdministradorModel[]>(() => this.srvAdministrador.administradores.value()?.data ?? []);

  objFilter = signal<FilterForm>({
    nombre : ''
  });

  frmFilter = form(this.objFilter, (s) => {
    s.nombre;
  });

  private resetearFiltro() {
    this.objFilter.set({ nombre: '' });
    this.filtrarAdministradores();
  }
  private filtrarAdministradores() {
    this.pageIndex.set(0);
    this.srvAdministrador.filtrar(this.objFilter());
  }
  onPage(evento: PageEvent) {
    this.pageIndex.set(evento.pageIndex);
    this.pageSize.set(evento.pageSize);
    this.srvAdministrador.paginar(evento.pageIndex * evento.pageSize, evento.pageSize);
  }
  private alertar(icono: string, mensaje: string, textoAceptar: string) {
    this.dialog.open(DialogoGeneral, {
      width: '30vw',
      maxWidth: '20rem',
      data: {
        icono: icono,
        texto: mensaje,
        textoAceptar: textoAceptar
      }
    });
  }
  private mensajeError(error: HttpErrorResponse, mensaje: string): string {
    if (typeof error.error?.error === 'string') {
      return error.error.error;
    }
    if (error.error?.errors) {
      return Object.values(error.error.errors).join(' ');
    }
    return mensaje;
  }

  esUsuarioActual(administrador: AdministradorModel): boolean {
    return administrador.usuario_id?.toString() === this.srvAuth.userActualS().id?.toString();
  }

  public mostrarDialogo(titulo: string, datos?: AdministradorModel, id?: number) {
    const dialogRef = this.dialog.open<FrmAdministrador, unknown, AdministradorCreateInput | AdministradorUpdateInput | false | undefined>(FrmAdministrador, {
      width: '50vw',
      maxWidth: '35rem',
      data: {
        title: titulo,
        data: datos
      },
      disableClose : true
    });
    dialogRef.afterClosed().subscribe((administrador) => {
      if (administrador === undefined || administrador === false) {
        return;
      }

      this.srvAdministrador.guardar(administrador, id).subscribe({
        complete: () => {
          this.srvAdministrador.recargar();
          this.alertar('check', id === undefined ? 'Datos creados' : 'Datos actualizados', ' Aceptar ');
        },
        error: (error: HttpErrorResponse) => {
          this.alertar('error', this.mensajeError(error, 'No se pudo guardar el administrativo'), ' Aceptar ');
        },
      });
    });
  }

  onCreate() {
    this.mostrarDialogo('Nuevo Administrativo');
  }
  onEdit(administrador: AdministradorModel) {
    this.mostrarDialogo('Editar Administrativo', administrador, administrador.id);
  }
  onDelete(administrador: AdministradorModel) {
    const dialogRef = this.dialog.open(DialogoGeneral, {
      width: '30vw',
      maxWidth: '20rem',
      data: {
        icono: 'help',
        texto: `¿Desea eliminar al administrativo ${administrador.nombre_completo}?`,
        textoAceptar: ' Aceptar ',
        textoCancelar: ' Cancelar '
      }
    });
    dialogRef.afterClosed().subscribe((aceptado) => {
      if (aceptado !== true) {
        return;
      }
      this.srvAdministrador.eliminar(administrador.id!).subscribe({
        complete: () => {
          this.srvAdministrador.recargar();
          this.alertar('check', 'Administrativo eliminado', ' Aceptar ');
        },
        error: (error: HttpErrorResponse) => {
          this.alertar('error', this.mensajeError(error, 'No se pudo eliminar el administrativo'), ' Aceptar ');
        }
      });
    });
  }
  onResetPassw(administrador: AdministradorModel) {
    const dialogRef = this.dialog.open<FrmResetPassword, unknown, boolean>(FrmResetPassword, {
      width: '50vw',
      maxWidth: '30rem',
      data: {
        usuarioId: administrador.usuario_id,
        nombre: administrador.nombre_completo
      },
      disableClose: true
    });
    dialogRef.afterClosed().subscribe((restablecida) => {
      if (restablecida === true) {
        this.alertar('check', 'Contraseña restablecida', ' Aceptar ');
      }
    });
  }
  onPrint(): void {
    const columnas = ['Id', 'Nombre', 'Usuario'];
    const filas = this.dataSource().map((fila) => [
      fila.id?.toString() ?? '',
      fila.nombre_completo,
      fila.username
    ]);
    this.srvPrint.print(columnas, filas, 'Catálogo de administrativos');
  }
  onFilterClose() {
    this.resetearFiltro();
    this.panelFilterState.set(false);
  }
  toggleFilterPanel(): void {
    this.panelFilterState.update((isOpen) => !isOpen);
  }

  onFilterChange() {
    this.filtrarAdministradores();
  }

  ngOnInit(): void {
    this.resetearFiltro();
  }
}
