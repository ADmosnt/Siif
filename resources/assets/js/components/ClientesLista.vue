<template>
  <div class="clientes-lista">
    <!-- Encabezado con estadísticas -->
    <div class="card-header purple-gradient d-flex justify-content-between align-items-center mb-3 p-3 text-black">
      <h5 class="mb-0 font-weight-bold" style="font-size: 16px;">
        Visitas del Ciclo: {{ ciclo }} &nbsp;
            <span v-if="Dhabiles" class="text-black">
            Días hábiles del Ciclo: {{ Dhabiles }} &nbsp;
            Visitas Diarias: {{ (ciclo / Dhabiles).toFixed(2) }} &nbsp;
            </span>
        Cobertura: {{ ((visitados / ciclo) * 100).toFixed(2) }}%
      </h5>
    </div>

    <!-- Filtro y botón de descarga -->
    <div class="row mb-3">
      <div class="col-md-6">
        <v-text-field
          append-icon="mdi-magnify "
          label="Buscar"
          single-line
          hide-details
          v-model="search"
        ></v-text-field>
      </div>
      <div class="col-md-6 text-right">
        <download-excel
          class="btn btn-success btn-w siif"
          :data="clientes"
          :fields="xlsFields"
          name="ClientesAvisitar.xls"
        >
          Descargar XLS <i class="far fa-file-alt ml-1"></i>
        </download-excel>
      </div>
    </div>

    <!-- Tabla de clientes -->
    <v-data-table
      :headers="headers"
      :items="clientes"
      :search="search"
      no-data-text="Sin Clientes"
      :rows-per-page-items="[15, 25, 50, { text: 'Todo', value: -1 }]"
      rows-per-page-text="Registros por página"
    >
      <template v-slot:items="props">
        <tr>
          <td>{{ props.item.idRFV }}</td>
          <td>{{ props.item.nombre_completo_razon_social }}</td>
          <td>{{ props.item.idranking }}</td>
          <td>{{ props.item.idactividad_negocio }}</td>
          <td>
            <v-menu offset-x transition="slide-x-transition">
              <template v-slot:activator="{ on }">
                <v-btn icon dark v-on="on" class="p-0">
                  <span class="mdi--dots-vertical"></span>
                </v-btn>
              </template>
              <v-list dense>
                <v-list-item v-for="(dia, i) in props.item.dias_visita" :key="i">
                {{ dia.descripcion_dias_visita }}
                </v-list-item>
              </v-list>
            </v-menu>
          </td>
          <td>
            <v-menu offset-x transition="slide-x-transition">
              <template v-slot:activator="{ on }">
                <v-btn icon dark v-on="on" class="p-0">
                  <span class="mdi--dots-vertical"></span>
                </v-btn>
              </template>
              <v-list dense>
                <v-list-item v-for="(hora, i) in props.item.horarios" :key="i">
                  {{ hora.descripcion_horarios }}
                </v-list-item>
              </v-list>
            </v-menu>
          </td>
          <td>{{ props.item.visitado + " / " + props.item.frecuencia }}</td>
        </tr>
      </template>

      <v-alert slot="no-results" :value="true" color="error" icon="warning">
        Tu búsqueda para "{{ search }}" no tuvo resultados.
      </v-alert>
    </v-data-table>
  </div>
</template>

<script>
import DownloadExcel from 'vue-json-excel';

export default {
  components: {
    DownloadExcel
  },
  props: {
    clientes: {
      type: Array,
      required: true
    },
    ciclo: {
      type: Number,
      required: true
    },
    Dhabiles: {
      type: Number,
      default: null
    },
    visitados: {
      type: Number,
      required: true
    }
  },
  data() {
    return {
      search: '',
      headers: [
        { text: 'ID RFV', value: 'idRFV' },
        { text: 'Nombre', value: 'nombre_completo_razon_social' },
        { text: 'Ranking', value: 'idranking' },
        { text: 'Actividad', value: 'idactividad_negocio' },
        { text: 'Días Visita', value: 'dias_visita' },
        { text: 'Horarios', value: 'horarios' },
        { text: 'Visitas', value: 'visitado' }
      ],
    xlsFields: {
      'ID RFV': 'idRFV',
      'Nombre': 'nombre_completo_razon_social',
      'Ranking': 'idranking',
      'Actividad': 'idactividad_negocio',
      'Días Visita': 'dias_visita.descripcion_dias_visita', // ver nota abajo
      'Horarios': 'horarios.descripcion_horarios',         // ver nota abajo
      'Visitas': 'visitado'
    }
    };
  }
};
</script>

<style scoped>
.text-black {
  color: #000000 !important;
}

.mdi--dots-vertical {
  display: inline-block;
  width: 24px;
  height: 24px;
  background-repeat: no-repeat;
  background-size: 100% 100%;
  background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24'%3E%3Cpath fill='%232e54e6' d='M12 16a2 2 0 0 1 2 2a2 2 0 0 1-2 2a2 2 0 0 1-2-2a2 2 0 0 1 2-2m0-6a2 2 0 0 1 2 2a2 2 0 0 1-2 2a2 2 0 0 1-2-2a2 2 0 0 1 2-2m0-6a2 2 0 0 1 2 2a2 2 0 0 1-2 2a2 2 0 0 1-2-2a2 2 0 0 1 2-2'/%3E%3C/svg%3E");
}
</style>