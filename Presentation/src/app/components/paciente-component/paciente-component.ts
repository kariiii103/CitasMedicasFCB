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
import { PacienteService } from '../../shared/services/paciente-service';
import { PacienteCreateInput, PacienteModel } from '../../shared/models/paciente-model';
import { PrintService } from '../../shared/services/print.service';
import { FrmPaciente } from '../forms/frm-paciente/frm-paciente';
import { DialogoGeneral } from '../forms/dialogo-general/dialogo-general';
import { FrmResetPassword } from '../forms/frm-reset-password/frm-reset-password';
type FilterForm = {
  nombre: string;
  cedula: string;
};
@Component({
  imports: [MatCardModule, MatButtonModule, MatIconModule, MatTableModule,
    MatDialogModule, MatExpansionModule, MatFormFieldModule, MatInputModule,
    FormField, MatPaginatorModule],
  selector: 'app-paciente-component',
  styleUrl: './paciente-component.css',
  templateUrl: './paciente-component.html',
})
export class PacienteComponent implements OnInit {
  displayedColumns: string[] = [
    'id',
    'cedula',
    'nombre_completo',
    'fecha_nacimiento',
    'telefono',
    'botonera'
  ];
  srvPaciente = inject(PacienteService);
  private readonly srvPrint = inject(PrintService);
  dialog = inject(MatDialog);
  panelFilterState = signal(false);

  // Paginación
  readonly opcionesPagina = [5, 10, 20];
  pageIndex = signal(0);
  pageSize = signal(5);
  totalPacientes = computed(() => this.srvPaciente.pacientes.value()?.pagination?.total ?? 0);
  dataSource = computed<PacienteModel[]>(() => this.srvPaciente.pacientes.value()?.data ?? []);

  objFilter = signal<FilterForm>({
    nombre : '',
    cedula : ''
  });

  frmFilter = form(this.objFilter, (s) => {
    s.nombre;
    s.cedula;
  });

  private resetearFiltro() {
    this.objFilter.set({ nombre: '', cedula: '' });
    this.filtrarPacientes();
  }
  private filtrarPacientes() {
    this.pageIndex.set(0);
    this.srvPaciente.filtrar(this.objFilter());
  }
  onPage(evento: PageEvent) {
    this.pageIndex.set(evento.pageIndex);
    this.pageSize.set(evento.pageSize);
    this.srvPaciente.paginar(evento.pageIndex * evento.pageSize, evento.pageSize);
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

  public mostrarDialogo(titulo: string, datos?: PacienteModel, info?: boolean, id?: number) {
    const dialogRef = this.dialog.open<FrmPaciente, unknown, PacienteCreateInput | false | undefined>(FrmPaciente, {
      width: '50vw',
      maxWidth: '35rem',
      data: {
        title: titulo,
        data: datos,
        info: info
      },
      disableClose : true
    });
    dialogRef.afterClosed().subscribe((paciente) => {
      if (paciente === undefined || paciente === false) {
        return;
      }

      this.srvPaciente.guardar(paciente, id).subscribe({
        complete: () => {
          this.srvPaciente.recargar();
          this.alertar('check', id === undefined ? 'Datos creados' : 'Datos actualizados', ' Aceptar ');
        },
        error: (error: HttpErrorResponse) => {
          this.alertar('error', this.mensajeError(error, 'No se pudo guardar el paciente'), ' Aceptar ');
        },
      });
    });
  }

  onCreate() {
    this.mostrarDialogo('Nuevo Paciente');
  }
  onEdit(paciente: PacienteModel) {
    this.mostrarDialogo('Editar Paciente', paciente, false, paciente.id);
  }
  onInfo(paciente: PacienteModel) {
    this.mostrarDialogo('Detalle del Paciente', paciente, true);
  }
  onDelete(paciente: PacienteModel) {
    const dialogRef = this.dialog.open(DialogoGeneral, {
      width: '30vw',
      maxWidth: '20rem',
      data: {
        icono: 'help',
        texto: `¿Desea eliminar al paciente ${paciente.nombre_completo}?`,
        textoAceptar: ' Aceptar ',
        textoCancelar: ' Cancelar '
      }
    });
    dialogRef.afterClosed().subscribe((aceptado) => {
      if (aceptado !== true) {
        return;
      }
      this.srvPaciente.eliminar(paciente.id!).subscribe({
        complete: () => {
          this.srvPaciente.recargar();
          this.alertar('check', 'Paciente eliminado', ' Aceptar ');
        },
        error: (error: HttpErrorResponse) => {
          this.alertar('error', this.mensajeError(error, 'No se pudo eliminar el paciente'), ' Aceptar ');
        }
      });
    });
  }
  onResetPassw(paciente: PacienteModel) {
    const dialogRef = this.dialog.open<FrmResetPassword, unknown, boolean>(FrmResetPassword, {
      width: '50vw',
      maxWidth: '30rem',
      data: {
        usuarioId: paciente.usuario_id,
        nombre: paciente.nombre_completo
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
    const columnas = ['Id', 'Cédula', 'Nombre', 'Fecha de nacimiento', 'Teléfono'];
    const filas = this.dataSource().map((fila) => [
      fila.id?.toString() ?? '',
      fila.cedula,
      fila.nombre_completo,
      fila.fecha_nacimiento,
      fila.telefono ?? ''
    ]);
    this.srvPrint.print(columnas, filas, 'Catálogo de pacientes');
  }
  onFilterClose() {
    this.resetearFiltro();
    this.panelFilterState.set(false);
  }
  toggleFilterPanel(): void {
    this.panelFilterState.update((isOpen) => !isOpen);
  }

  onFilterChange() {
    this.filtrarPacientes();
  }

  ngOnInit(): void {
    this.resetearFiltro();
  }
}
