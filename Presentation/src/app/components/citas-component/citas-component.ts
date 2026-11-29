import { Component, computed, inject, OnInit, signal } from '@angular/core';
import { HttpErrorResponse } from '@angular/common/http';
import { Observable } from 'rxjs';
import { MatPaginatorModule, PageEvent } from '@angular/material/paginator';
import { MatButtonModule } from '@angular/material/button';
import { MatCardModule } from '@angular/material/card';
import { MatIconModule } from '@angular/material/icon';
import { MatTableModule } from '@angular/material/table';
import { MatDialogModule, MatDialog } from '@angular/material/dialog';
import { MatInputModule } from '@angular/material/input';
import { MatFormFieldModule } from '@angular/material/form-field';
import { MatExpansionModule } from '@angular/material/expansion';
import { MatTooltipModule } from '@angular/material/tooltip';
import { form, FormField } from '@angular/forms/signals';
import { CitaService } from '../../shared/services/cita-service';
import { AuthService } from '../../shared/services/auth.service';
import { PrintService } from '../../shared/services/print.service';
import { CitaCreateInput, CitaModel, EstadoCita } from '../../shared/models/cita-model';
import { Roles } from '../../shared/models/roles';
import { FrmCita } from '../forms/frm-cita/frm-cita';
import { DialogoGeneral } from '../forms/dialogo-general/dialogo-general';
type FilterForm = {
  estado: string;
  medico_id: string;
  paciente_id: string;
  fecha_inicio: string;
  fecha_fin: string;
};
@Component({
  imports: [MatCardModule, MatButtonModule, MatIconModule, MatTableModule,
    MatDialogModule, MatExpansionModule, MatFormFieldModule, MatInputModule,
    MatTooltipModule, FormField, MatPaginatorModule],
  selector: 'app-citas-component',
  styleUrl: './citas-component.css',
  templateUrl: './citas-component.html',
})
export class CitasComponent implements OnInit {
  srvCita = inject(CitaService);
  private readonly srvAuth = inject(AuthService);
  private readonly srvPrint = inject(PrintService);
  dialog = inject(MatDialog);
  panelFilterState = signal(false);

  readonly esAdmin = this.srvAuth.userActualS().rol_id === Roles.Admin;
  readonly esMedico = this.srvAuth.userActualS().rol_id === Roles.Medico;
  readonly esPaciente = this.srvAuth.userActualS().rol_id === Roles.Paciente;
  readonly estados: EstadoCita[] = ['Programada', 'Completada', 'Cancelada'];

  displayedColumns: string[] = [
    'id',
    'fecha_hora',
    ...(this.esPaciente ? [] : ['paciente']),
    ...(this.esMedico ? [] : ['medico', 'especialidad']),
    'estado',
    'motivo',
    'botonera'
  ];

  // Paginación
  readonly opcionesPagina = [5, 10, 20];
  pageIndex = signal(0);
  pageSize = signal(5);

  private readonly misCitas = computed(() => this.srvCita.misCitas.value()?.data ?? []);
  totalCitas = computed(() => this.esAdmin
    ? this.srvCita.citas.value()?.pagination?.total ?? 0
    : this.misCitas().length);
  dataSource = computed<CitaModel[]>(() => {
    if (this.esAdmin) {
      return this.srvCita.citas.value()?.data ?? [];
    }
    const inicio = this.pageIndex() * this.pageSize();
    return this.misCitas().slice(inicio, inicio + this.pageSize());
  });
  cargando = computed(() => this.esAdmin ? this.srvCita.citas.isLoading() : this.srvCita.misCitas.isLoading());

  objFilter = signal<FilterForm>({
    estado: '',
    medico_id: '',
    paciente_id: '',
    fecha_inicio: '',
    fecha_fin: ''
  });

  frmFilter = form(this.objFilter, (s) => {
    s.estado;
    s.medico_id;
    s.paciente_id;
    s.fecha_inicio;
    s.fecha_fin;
  });

  private resetearFiltro() {
    this.objFilter.set({ estado: '', medico_id: '', paciente_id: '', fecha_inicio: '', fecha_fin: '' });
    this.filtrarCitas();
  }
  private filtrarCitas() {
    this.pageIndex.set(0);
    this.srvCita.filtrar(this.objFilter());
  }
  onPage(evento: PageEvent) {
    this.pageIndex.set(evento.pageIndex);
    this.pageSize.set(evento.pageSize);
    if (this.esAdmin) {
      this.srvCita.paginar(evento.pageIndex * evento.pageSize, evento.pageSize);
    }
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
  private confirmar(texto: string, accion: () => Observable<unknown>, exito: string, fallo: string) {
    const dialogRef = this.dialog.open(DialogoGeneral, {
      width: '30vw',
      maxWidth: '20rem',
      data: {
        icono: 'help',
        texto: texto,
        textoAceptar: ' Aceptar ',
        textoCancelar: ' Cancelar '
      }
    });
    dialogRef.afterClosed().subscribe((aceptado) => {
      if (aceptado !== true) {
        return;
      }
      accion().subscribe({
        complete: () => {
          this.srvCita.recargar();
          this.alertar('check', exito, ' Aceptar ');
        },
        error: (error: HttpErrorResponse) => {
          this.alertar('error', this.mensajeError(error, fallo), ' Aceptar ');
        }
      });
    });
  }

  public mostrarDialogo(titulo: string, datos?: CitaModel, id?: number) {
    const dialogRef = this.dialog.open<FrmCita, unknown, CitaCreateInput | false | undefined>(FrmCita, {
      width: '50vw',
      maxWidth: '35rem',
      data: {
        title: titulo,
        data: datos,
        pacientes: this.srvCita.pacientes.value()?.data ?? [],
        medicos: this.srvCita.medicos.value()?.data ?? []
      },
      disableClose : true
    });
    dialogRef.afterClosed().subscribe((cita) => {
      if (cita === undefined || cita === false) {
        return;
      }

      this.srvCita.guardar(cita, id).subscribe({
        complete: () => {
          this.srvCita.recargar();
          this.alertar('check', id === undefined ? 'Cita creada' : 'Cita actualizada', ' Aceptar ');
        },
        error: (error: HttpErrorResponse) => {
          this.alertar('error', this.mensajeError(error, 'No se pudo guardar la cita'), ' Aceptar ');
        },
      });
    });
  }

  estadoTexto(estado?: EstadoCita): string {
    return estado === 'Completada' ? 'Atendida' : estado ?? '';
  }

  onCreate() {
    this.mostrarDialogo('Nueva Cita');
  }
  onEdit(cita: CitaModel) {
    this.mostrarDialogo('Editar Cita', cita, cita.id);
  }
  onCancel(cita: CitaModel) {
    this.confirmar(`¿Desea cancelar la cita del ${cita.fecha_hora.slice(0, 16)}?`,
      () => this.srvCita.cancelar(cita.id!), 'Cita cancelada', 'No se pudo cancelar la cita');
  }
  onComplete(cita: CitaModel) {
    this.confirmar(`¿Desea marcar como atendida la cita del ${cita.fecha_hora.slice(0, 16)}?`,
      () => this.srvCita.cambiarEstado(cita.id!, 'Completada'), 'Cita marcada como atendida', 'No se pudo cambiar el estado de la cita');
  }
  onDelete(cita: CitaModel) {
    this.confirmar(`¿Desea eliminar la cita del ${cita.fecha_hora.slice(0, 16)}?`,
      () => this.srvCita.eliminar(cita.id!), 'Cita eliminada', 'No se pudo eliminar la cita');
  }
  onPrint(): void {
    const columnas = ['Id', 'Fecha y hora', 'Paciente', 'Médico', 'Estado', 'Motivo'];
    const filas = this.dataSource().map((fila) => [
      fila.id?.toString() ?? '',
      fila.fecha_hora.slice(0, 16),
      fila.paciente ?? '',
      fila.medico ?? '',
      this.estadoTexto(fila.estado),
      fila.motivo ?? ''
    ]);
    this.srvPrint.print(columnas, filas, 'Citas');
  }
  onFilterClose() {
    this.resetearFiltro();
    this.panelFilterState.set(false);
  }
  toggleFilterPanel(): void {
    this.panelFilterState.update((isOpen) => !isOpen);
  }

  onFilterChange() {
    this.filtrarCitas();
  }

  ngOnInit(): void {
    if (this.esAdmin) {
      this.srvCita.cargarCatalogos();
      this.resetearFiltro();
    } else {
      this.srvCita.cargarMisCitas();
    }
  }
}
