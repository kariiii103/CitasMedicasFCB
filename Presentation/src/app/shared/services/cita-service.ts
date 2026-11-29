import { inject, Injectable, signal } from '@angular/core';
import { HttpClient, httpResource } from '@angular/common/http';
import { CitaCreateInput, CitaModel, EstadoCita, OpcionCatalogo } from '../models/cita-model';
import { environment } from '../../../environments/environment';

type ParametrosCita = Record<string, string | number | boolean>;
const _SERVIDOR = environment.servidor;
interface RespuestaCitas {
  data: CitaModel[];
  pagination: {
    offset: number;
    limit: number;
    total: number;
  };
}

interface RespuestaMisCitas {
  data: CitaModel[];
}

interface RespuestaCatalogo {
  data: OpcionCatalogo[];
}

@Injectable({ providedIn: 'root' })
export class CitaService {
  private readonly parametros = signal<ParametrosCita | null>(null);
  private readonly pagina = signal({ offset: 0, limit: 5 });
  private readonly consultarMisCitas = signal(false);
  private readonly consultarCatalogos = signal(false);
  private readonly http = inject(HttpClient);

  readonly citas = httpResource<RespuestaCitas>(() => {
    const parametros = this.parametros();
    const { offset, limit } = this.pagina();
    if (parametros === null) {
      return undefined;
    }

    return {
      url: `${_SERVIDOR}/citas/filter/${offset}/${limit}`,
      params: parametros,
    };
  });

  readonly misCitas = httpResource<RespuestaMisCitas>(() => {
    return this.consultarMisCitas() ? `${_SERVIDOR}/citas/mis-citas` : undefined;
  });

  readonly pacientes = httpResource<RespuestaCatalogo>(() => {
    return this.consultarCatalogos() ? `${_SERVIDOR}/pacientes` : undefined;
  });

  readonly medicos = httpResource<RespuestaCatalogo>(() => {
    return this.consultarCatalogos() ? `${_SERVIDOR}/medicos` : undefined;
  });

  filtrar(parametros: ParametrosCita): void {
    this.pagina.update((p) => ({ ...p, offset: 0 }));
    this.parametros.set({ ...parametros });
  }

  paginar(offset: number, limit: number): void {
    this.pagina.set({ offset, limit });
  }

  cargarMisCitas(): void {
    this.consultarMisCitas.set(true);
    this.misCitas.reload();
  }

  cargarCatalogos(): void {
    this.consultarCatalogos.set(true);
  }

  recargar(): void {
    this.citas.reload();
    this.misCitas.reload();
  }

  guardar(datos: CitaCreateInput, id?: number) {
    if (id !== undefined) {
      return this.http.put<any>(`${_SERVIDOR}/citas/${id}`, datos);
    } else {
      return this.http.post<any>(`${_SERVIDOR}/citas`, datos);
    }
  }

  cancelar(id: number) {
    return this.http.patch<any>(`${_SERVIDOR}/citas/cancel/${id}`, {});
  }

  cambiarEstado(id: number, estado: EstadoCita) {
    return this.http.patch<any>(`${_SERVIDOR}/citas/estado/${id}`, { estado });
  }

  eliminar(id: number) {
    return this.http.delete<any>(`${_SERVIDOR}/citas/${id}`);
  }
}
