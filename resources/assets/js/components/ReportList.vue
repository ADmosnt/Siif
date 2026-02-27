<template>
    <div>
      <div class="row">
        <!-- Filtro de Búsqueda -->
        <div class="col-12 mb-4">
          <div class="row justify-content-center pt-3 border border-dark rounded">
            <!-- Fecha Desde -->
            <div class="col-sm-6 col-md-3">
              <v-menu
                            ref="menuD"
                            lazy
                            :close-on-content-click="false"
                            v-model="menuD"
                            transition="scale-transition"
                            offset-y
                            full-width
                            :nudge-right="40"
                            min-width="290px"
                            :return-value.sync="dateD"
                    >
                        <v-text-field
                                slot="activator"
                                label="Fecha desde"
                                v-model="dateD"
                                prepend-icon="event"
                                readonly
                                name="dateD"
                        ></v-text-field>
                        <v-date-picker
                          v-model="dateD"
                          no-title scrollable locale="es-ES"
                          @change="$refs.menuD.save(dateD)"
                          :max="new Date().toISOString().substr(0, 10)"
                          >

                        </v-date-picker>
                    </v-menu>
                </div>
                <div class="col-sm-6 col-md-3">
                    <v-menu
                            ref="menuH"
                            lazy
                            :close-on-content-click="false"
                            v-model="menuH"
                            transition="scale-transition"
                            offset-y
                            full-width
                            :nudge-right="40"
                            min-width="290px"
                            :return-value.sync="dateH"
                    >
                        <v-text-field
                                slot="activator"
                                label="Fecha hasta"
                                v-model="dateH"
                                prepend-icon="event"
                                readonly
                                name="dateH"
                        ></v-text-field>
                        <v-date-picker
                        v-model="dateH"
                        no-title scrollable
                        locale="es-ES"
                        @change="$refs.menuH.save(dateH)"
                        :max="new Date().toISOString().substr(0, 10)"
                        >
                        </v-date-picker>
                    </v-menu>
                </div>
          </div>
        </div>
  
        <div class="row">
          <div class="col-12">
            <div class="card card-cascade narrower mt-1 p-3 cuadro-tabla">
              <div class="view gradient-card-header purple-gradient narrower py-2 mx-1 mb-1 d-flex justify-content-center align-items-center">
                <h5 class="font-bold font-up mb-0" style="width: 80%;font-size: 16px;">
                  Visitas del Ciclo: {{ Tvisit }} &nbsp;
                  <span v-if="Dhabiles">
                    Dias habiles del Ciclo: {{ Dhabiles }} &nbsp;
                    Visitas Diarias: {{ (Tvisit/Dhabiles).toFixed(2) }} &nbsp;
                  </span>
                  <span v-if="Tvisit">Cobertura: {{ ((visit/Tvisit) * 100).toFixed(2) }}%</span>
                </h5>
              </div>
  
              <div class="col-12 mt-3 table-responsive">
                <v-data-table
                  :headers="headers_tablas.reportes"
                  :items="ActiviD"
                  class="table-bordered forced-scroll-table"
                  id="table"
                  no-data-text="Sin Reportes"
                  :rows-per-page-items="[10,25,50,{'text':'All','value':-1}]"
                  rows-per-page-text="Registros por pagina"
                >
                  <template v-slot:items="props">
                    <td>{{ props.item.idRFV }}</td>
                    <td>{{ props.item.idCliente }}</td>
                    <td>{{ props.item.fecha_actividad }}</td>
                    <td>{{ props.item.idtipo_actividades }}</td>
                    <td>{{ props.item.observaciones_cliente || 'S/C' }}</td>
                    <td class="justify-center layout">
                      <v-btn class="mx-0 p-0 btn-w" 
                      data-toggle="modal" 
                      data-target="#myModal" 
                      color="siif" :loading="props.item.loading" 
                      @click="detallereporte(props.item)">
                                Ver Detalle
                      </v-btn>
                    </td>
                  </template>
                </v-data-table>
              </div>
            </div>
          </div>
        </div>
        <div class="modal fade bs-example-modal-lg" id="myModal" tabindex="-1" role="dialog" aria-labelledby="myModalLabel">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header accent">
                    <h4 class="modal-title" id="myModalLabel" style="color:white;">Reporte de Actividad</h4>
                    <button type="button" class="close btn-w" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-12">
                            <!--Table-->
                            <table class="table table-bordered table-hover ">
                                <tr>
                                    <td style="width: 45%; font-weight: 700;">RFV</td>
                                    <td style="width: 45%; font-weight: 700;">CLIENTE</td>
                                </tr>
                                <tr>
                                  <td>{{ currentItem.idRFV || 'N/A' }}</td>
                                  <td>{{ currentItem.idCliente || 'N/A' }}</td>
                                </tr>
                            </table>
                            <br>
                            <table class="table table-bordered table-hover ">
                                <tr>
                                    <td style="width: 45%; font-weight: 700;">ACTIVIDAD</td>
                                    <td style="width: 45%; font-weight: 700;">FECHA</td>
                                </tr>
                                <tr>
                                  <td>{{ currentItem.idtipo_actividades }}</td>
                                  <td>{{ currentItem.fecha_actividad }}</td>
                                </tr>
                            </table>
                            <div v-if="currentItem.muestras && currentItem.muestras.length">
                                <br>
                                <table class="table table-bordered " >
                                        <tr align="center" >
                                            <td style="width: 14%; font-weight: 700;">CODIGO</td>
                                            <td style="width: 55%; font-weight: 700;">DESCRIPCION</td>
                                            <td style="width: 7%; font-weight: 700;">CANT.</td>
                                            <td style="width: 14%; font-weight: 700;">LOTE</td>

                                        </tr>
                                        <tr v-for="(muestra, index) in currentItem.muestras" :key="index">
                                        <td>{{ muestra.codigo }}</td>
                                        <td>{{ muestra.descripcion }}</td>
                                        <td align="right">{{ muestra.cantidad }}</td>
                                        <td align="right">{{ muestra.lote }}</td>
                                      </tr>
                                    </table>
                                  </div>

                                  <br>
                            <table class="table table-bordered table-hover">
                                <tr>
                                    <td style="width: 45%; font-weight: 700;">COMENTARIO</td>
                                    <td style="width: 45%; font-weight: 700;">FIRMA DEL VISITADO</td>
                                </tr>
                                <tr>
                                  <td>{{ currentItem.observaciones_cliente || 'S/C' }}</td>
                                  <td>
                                    <img 
                                      :src="currentItem.firma_path" 
                                      alt="Firma" 
                                      style="max-width: 200px;"
                                    >
                                  </td>
                                </tr>
                            </table>
                            <!--Table-->
                        </div>
                    </div>
                    <div id="loader" style="position: absolute;	text-align: center;	top: 55px;	width: 100%;display:none;"></div><!-- Carga gif animado -->
                    <div class="outer_div" ></div><!-- Datos ajax Final -->
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-ct btn-w siif"  data-dismiss="modal">Cerrar</button>
                        </div>
                      </div>
                    </div>
                </div>
              </div>
            </div>
  </template>
  
  <script>
  export default {
      props: ['initialData', 'breadcrumbData'],
      data() {
          return {
              currentItem: {},
              menuD: false, 
              menuH: false,
              dateD: null, // Cambiado a null
              dateH: null, // Cambiado a null
              headers_tablas: {
                  reportes: [
                      { text: 'RFV', value: 'RFV' },
                      { text: 'Cliente', value: 'Cliente' },
                      { text: 'Fecha', value: 'fecha_actividad' },
                      { text: 'Descripcion de Actividad', value: 'tipo_actividades' },
                      { text: 'Comentarios', value: 'observaciones_cliente' },
                      { text: 'Acciones', value: 'actions', sortable: false }
                  ]
              },
              ActiviD: [],
              Tvisit: 0,
              Dhabiles: 0,
              visit: 0,
              loadermuestras: false,
          }
      },
      watch: {
        dateD(newVal) {
            if (!newVal) this.dateD = this.getTodayDate(); // Nuevo watcher
            if (this.dateH && newVal) {
                if (new Date(newVal) > new Date(this.dateH)) {
                    this.dateD = this.dateH
                }
            }
            this.fetchReports()
        },
        dateH(newVal) {
            if (!newVal) this.dateH = this.getTodayDate(); // Nuevo watcher
            if (this.dateD && newVal) {
                if (new Date(newVal) < new Date(this.dateD)) {
                    this.dateH = this.dateD
                }
            }
            this.fetchReports()
        }
    },
    methods: {
        getTodayDate() {
            return new Date().toISOString().split('T')[0]; // Método nuevo
        },
        async fetchReports() {
            this.loadermuestras = true;
            try {
                const response = await axios.get('/RTR/reportes/list', {
                    params: { fechaInicio: this.dateD, fechaFin: this.dateH }
                });
                this.$set(this, 'ActiviD', response.data.ActiviD || []);
                this.Tvisit = response.data.Tvisit || 0;
                this.Dhabiles = response.data.Dhabiles || 0;
                this.visit = response.data.visit || 0;
            } catch (error) {
                console.error('Error:', error.response?.data?.error || 'Error desconocido');
                this.$notify.error('Error al cargar datos. Verifica la consola.');
            } finally {
                this.loadermuestras = false;
            }
        },
        detallereporte(item) {
          this.confirm = item.RFV || '';
          this.codigo = item.Cliente || '';
          this.actividad = item.tipo_actividades || '';
          this.date = item.fecha_actividad || '';
          this.comentario = item.observaciones_cliente || 'S/C';
          this.nombre = item.firma_url || '';
          this.mayorista = item.muestras || [];
          this.cantidad = this.mayorista.length;
          this.currentItem = item;
}
        
    },
    mounted() {  // Sección nueva
        // Inicializar fechas después de montar el componente
        this.dateD = this.getTodayDate()
        this.dateH = this.getTodayDate()
        this.fetchReports()
    },
    filters: {  // Filtros nuevos opcionales
        formatDate(value) {
            if (!value) return ''
            return new Date(value).toLocaleDateString('es-ES')
        }
    }
}
</script>
<style>
.forced-scroll-table {
  min-width: 1200px;
  white-space: nowrap;
}

.table-responsive {
  overflow-x: auto;
  border: 1px solid #ddd;
  border-radius: 4px;
}

.text-truncate {
  max-width: 200px;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

@media (max-width: 768px) {
  .hidden-mobile {
    display: none;
  }
  
  .v-data-table {
    font-size: 12px;
  }
  
  .v-btn {
    padding: 0 8px;
    font-size: 12px;
  }
}
</style>