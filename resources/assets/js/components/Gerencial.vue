l<template>
    <div>
        <div class="row justify-content-center">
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
                    <v-date-picker v-model="dateD" no-title scrollable locale="es-ES" @change="$refs.menuD.save(dateD)" :max="new Date().toISOString().substr(0, 10)">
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
                    <v-date-picker v-model="dateH" no-title scrollable locale="es-ES" @change="$refs.menuH.save(dateH)" :max="new Date().toISOString().substr(0, 10)">
                    </v-date-picker>
                </v-menu>
            </div>
            <div class="col-sm-6 col-md-3 md-form">
                <v-select
                        :items="zonas"
                        label="Zona"
                        item-text="descripcion_zona"
                        item-value="idzona"
                        return-object
                        autocomplete
                        multiple
                        chips
                        v-model=zona
                        dense
                ></v-select>
            </div>
            <div class="col-sm-6 col-md-3 md-form">
                <v-select
                        :items="rutas"
                        label="Brick-Ruta"
                        item-text="Descripcion"
                        item-value="idbrick"
                        return-object
                        autocomplete
                        multiple
                        chips
                        v-model=ruta
                        dense
                        :disabled="!zona"
                ></v-select>
            </div>
            <div class="col-sm-6 col-md-3 md-form">
                <v-select
                        :items="sups"
                        label="Supervisor"
                        item-text="nombre_completo_razon_social"
                        item-value="idPersona"
                        return-object
                        autocomplete
                        multiple
                        chips
                        v-model=sup
                        dense
                ></v-select>
            </div>
            <div class="col-sm-6 col-md-3 md-form">
                <v-select
                        :items="rfvs"
                        label="RFV"
                        item-text="nombre_completo_razon_social"
                        item-value="idPersona"
                        return-object
                        autocomplete
                        multiple
                        chips
                        v-model=rfv
                        dense
                ></v-select>
            </div>
            <div class="col-2">
                <button class="btn siif btn-w float-right px-4 " @click="consultaGerencial()" >Consultar</button>
            </div>
            <div class="col-1">
                <button id="BotonGPS" class="btn siif btn-w float-none px-5" @click="modalGPS = true">GPS</button>
            </div>
        </div>
        <div class="col-12 mt-3">
            <v-data-table
                        :headers="headercobertura"
                        :items="cobertura"
                        class="table-bordered table-responsive"
                        id="table"
                        no-data-text="Sin Cobertura"
                        :rows-per-page-items='[15,25,50,{"text":"All","value":-1}]'
                        rows-per-page-text="Registros por pagina"
                >
                    <template slot="items" slot-scope="props">
                        <td>{{ props.item.idsupervisor}}</td>
                        <td >{{ props.item.idRFV}}</td>
                        <td >{{ props.item.idzona?props.item.idzona:"S/C"}}</td>
                        <td>{{ props.item.idruta?props.item.idruta:"S/C"}}</td>
                        <td>{{ props.item.idestado?props.item.idestado:"S/C"}}</td>
                        <td>{{ props.item.idciudad?props.item.idciudad:"S/C"}}</td>
                        <td>{{ props.item.Mes}}</td>
                        <td >{{ props.item.cobertura}}</td>
                        <td >{{ props.item.cantEsp}}</td>
                        <td >{{ props.item.montoEsp}}</td>
                        <td >{{ props.item.cantFact}}</td>
                        <td >{{ props.item.montoFact}}</td>
                    </template>
                    <template slot="footer">
                        <td colspan="100%">
                            <div class="row">
                                <div class="col-sm-12 justify-content-start d-flex">
                                <v-subheader>Descargar como:</v-subheader>
                                <v-btn
                                    color="red"
                                    icon
                                    small
                                    :loading="loading"
                                    @click="pdf('g','Cobertura')"
                                    >
                                    <v-icon dark class="btn-w">fa-file-pdf</v-icon>
                                </v-btn>
                                <download-excel
                                    :data   = "cobertura"
                                    :fields = "xlscobertura"
                                    name    = "Cobertura.xls"
                                    type="xls"
                                    >
                                    <v-btn
                                        color="green"
                                        icon
                                        small
                                        >
                                        <v-icon class="btn-w">fa-file-excel</v-icon>
                                    </v-btn>
                                </download-excel>
                                </div>
                                <div class="col-sm-3 md-form">
                                    <v-subheader>Ordenes Esperadas: {{ cantE.toLocaleString() }} </v-subheader>
                                </div>
                                <div class="col-sm-3 md-form">
                                    <v-subheader>Total Esperado: {{ totalE.toLocaleString() }}</v-subheader>
                                </div>
                                <div class="col-sm-3 md-form">
                                    <v-subheader>Ordenes Facturadas: {{ cantF.toLocaleString() }} </v-subheader>
                                </div>
                                <div class="col-sm-3 md-form">
                                    <v-subheader>Total Facturado: {{ totalF.toLocaleString() }}</v-subheader>
                                </div>
                            </div>
                        </td>
                    </template>
                </v-data-table>

            <v-dialog v-model="modalGPS" max-width="1100px" transition="dialog-bottom-transition" fullscreen persistent>
                <v-card class="pa-4">
                    <V-card-title class="headline">
                        Rutas GPS
                        <v-spacer></v-spacer>
        
                    </V-card-title>
                       
                                            <!-- v-card text class y v-container class para quitar el espaciado que tenia -->
                                            <template>
                                        <v-card-text class="pt-0 pb-0">
                                            <v-container fluid class="pa-0 mt-0">
                                            <div class="d-flex align-center">
                                                <v-select
                                                v-model="empleadoSeleccionado"
                                                :items="rfvGpsItems"
                                                item-text="nombre"
                                                item-value="id"
                                                label="Seleccionar Empleado (RFV)"
                                                dense
                                                class="mr-4"
                                                style="max-width: 200px;"
                                                />
                                                <v-text-field
                                                v-model="fechaDesde"
                                                label="Fecha desde"
                                                type="date"
                                                dense
                                                class="mr-4"
                                                style="max-width: 150px;"
                                                />
                                                <v-text-field
                                                v-model="fechaHasta"
                                                label="Fecha hasta"
                                                type="date"
                                                dense
                                                style="max-width: 150px;"
                                                />
                                            </div>
                                                
                                            </v-container>
                                        </v-card-text>
                                        </template>

                                    
                                        <v-col cols="12" class="d-flex flex-row">
                                            <!-- Consultar -->
                                            <v-btn
                                                 class="mr-2"
                                                :style="{ backgroundColor: '#63c10d', color: 'white' }"
                                                @click="consultarCoordenadas"
                                            >
                                                Consultar
                                            </v-btn>

                                                <!-- Descargar Datos -->
                                                <v-btn
                                                    class="mr-2"
                                                    :style="{ backgroundColor: '#63c10d', color: 'white' }"
                                                    @click="descargarExcelGPS"
                                                    :loading="loading"
                                                >
                                                    Descargar Datos
                                                </v-btn>

                                            <!-- boton de salida del gps -->
                                            <v-btn
                                                :style="{ backgroundColor: '#63c10d', color: 'white' }"
                                                text
                                                @click="modalGPS = false"
                                            >
                                                Salir
                                            </v-btn>
                                        </v-col>  
                                            <!-- Mapa -->
                                            <v-col cols="12" md="8" class="mt-4">
                                            <div id="map" style="height: 600px; width: 1080px;"></div>
                                            </v-col>

                                            <!-- Total Visitas + Categorías distribuidas -->
                                            <v-col cols="12" class="mt-4">
                                            <div class="text-lg font-weight-bold mb-2">
                                                Total Visitas: <span class="text-error">{{ totalVisitas }}</span>
                                            </div>

                                            <div
                                                class="d-flex flex-wrap"
                                                style="gap: 10px;"
                                            >
                                                <div
                                                v-for="(item, index) in leyendaCategorias"
                                                :key="index"
                                                class="d-flex align-center text-lg font-weight-bold px-2 py-1"
                                                style="background-color: #f0f0f0; border-radius: 4px; width: 260px;"
                                                >
                                                <div
                                                    class="color-box mr-2"
                                                    :style="{ backgroundColor: item.color, width: '12px', height: '12px', borderRadius: '2px' }"
                                                ></div>
                                                <span>{{ item.actividad }} : {{ item.cantidad }}</span>
                                                </div>
                                            </div>
                                            </v-col>
                </v-card>
            </v-dialog>
          </div>
    </div>
</template>

<script>
import L from 'leaflet'
import 'leaflet/dist/leaflet.css'

const greenMarker = L.divIcon({
  className: 'custom-green-marker',  // Usaremos esta clase CSS para aplicar estilo
  html: '<div></div>',  // El contenido del marcador (un div vacío)
  iconSize: [30, 30],  // Tamaño del marcador
  iconAnchor: [15, 30],  // Anclar el icono en la parte inferior
  popupAnchor: [0, -30],  // Ajuste del popup
});


    export default{
        props:{
            zonas: {
                type: Array,
                default: function () {
                    return []
                }
            },
            rutas: {
                type: Array,
                default: function () {
                    return []
                }
            },
            sups: {
                type: Array,
                default: function () {
                    return []
                }
            },
            rfvs: {
                type: Array,
                default: function () {
                    return []
                }
            }
        },
        data: () =>({
            menuD:false,
            dateD:new Date().toISOString().substr(0, 10),
            dateH:new Date().toISOString().substr(0, 10),
            menuH:false,
            modalGPS: false,
            rfvGpsItems: [],
            marcadores: [],
            fechaLeyendas: [],
            categoriaColores: {},
            leyendaCategorias: [],
            totalVisitas: 0,
            empleadoSeleccionado: null,
            fechaDesde: "",
            fechaHasta: "",
            mapa: null,
            loading:false,
            dialog: false,
            zona: [],
            ruta: [],
            sup: [],
            rfv: [],
            cantE:0,
            cantF:0,
            totalE:0,
            totalF:0,
            cobertura:[],
            headercobertura:[
                { text:'Supervisor', value:'idsupervisor'},
                { text:'RFV', value:'idRFV'},
                { text:'Zona', value:'idzona'},
                { text:'Brick', value:'idruta'},
                { text:'Estado', value:'idestado'},
                { text:'Ciudad', value:'idciudad'},
                { text:'Mes-Año', value:'Mes'},
                { text:'% Cobertura', value:'cobertura'},
                { text:'Cantidad Esperada', value:'cantEsp'},
                { text:'Monto Esperado', value:'montoEsp'},
                { text:'Cantidad Facturada', value:'cantFact'},
                { text:'Monto Facturado', value:'montoFact'},
            ],
            xlscobertura:{
                'Supervisor':'idsupervisor',
                'RFV':'idRFV',
                'Zona':'idzona',
                'Brick':'idruta',
                'Estado':'idestado',
                'Ciudad':'idciudad',
                'Mes-Año':'Mes',
                '% Cobertura':'cobertura',
                'Cantidad Esperada':'cantEsp',
                'Monto Esperado':'montoEsp',
                'Cantidad Facturada':'cantFact',
                'Monto Facturado':'montoFact',
            }
        }),
        watch : {
            dateD (val) {
                if(this.dateH && val)
                {
                let a= new Date(val);
                let b=new Date(this.dateH);
                if(a.getTime() > b.getTime())
                    this.dateD = this.dateH;
                }
            },
            dateH (val) {
                if(this.dateD && val)
                {
                let a= new Date(val);
                let b=new Date(this.dateD);
                if(a.getTime() < b.getTime())
                    this.dateH = this.dateD;
                }
            },
            modalGPS(val){
                if (val) {
                    this.$nextTick(() => {
                        this.initMap();
                        this.cargarRFVsGPS();
                    })
                }
            }
        },

        mounted(){
            this.setInitialDates();
        },

        methods: {
            descargarExcelGPS() {
               if (!this.empleadoSeleccionado) {
                  this.$emit('alert', 'Por favor seleccione un RFV');
                  return;
                }
            
                // Construimos el nombre de archivo: "{nombreRFV} - informe de actividades.xlsx"
                const nombreRFV = this.rfvGpsItems.find(r => r.id === this.empleadoSeleccionado).nombre;
                const fileName = `${nombreRFV} - informe de actividades.xlsx`;
            
                axios.post('/gps/exportar-actividades', {
                  fechaDesde: this.fechaDesde,
                  fechaHasta: this.fechaHasta,
                  idRFV: this.empleadoSeleccionado
                }, { responseType: 'blob' })
                .then(response => {
                  const url = window.URL.createObjectURL(new Blob([response.data]));
                  const link = document.createElement('a');
                  link.href = url;
                  link.setAttribute('download', fileName);
                  document.body.appendChild(link);
                  link.click();
                  this.dialog = false;
                })
                .catch(error => {
                  console.error("Error al descargar Excel GPS:", error);
                  this.dialog = false;
                });
              },

            consultaGerencial(){
                axios.post('/services/consultaGerencial',{'filtros':{
                    'fechaIni':this.dateD,
                    'fechaFin':this.dateH,
                    'ciclo': '',
                    'supervisores': this.sup.map(item => item.idPersona),
                    'rfv': this.rfv.map(item => item.idPersona),         
                    'zonas': this.zona.map(item => item.idzona),         
                    'rutas': this.ruta.map(item => item.idbrick)  
                }})
                    .then((res)=>{
                        console.log("Datos crudos del servidor:", res.data);
                        if(Array.isArray(res.data)){
                            // Procesar datos (nombres de supervisores, zonas, etc.)
                            for (let a in res.data) {
                            let sup = this.sups.find(o => o.idPersona == res.data[a].idsupervisor);
                            if (sup) res.data[a].idsupervisor = sup.nombre_completo_razon_social;

                            let rfv = this.rfvs.find(o => o.idPersona == res.data[a].idRFV);
                            if (rfv) res.data[a].idRFV = rfv.nombre_completo_razon_social;

                            let zona = this.zonas.find(o => o.idzona == res.data[a].idzona);
                            if (zona) {
                                res.data[a].idzona = zona.descripcion_zona;
                                res.data[a].idestado = zona.idestado;
                                res.data[a].idciudad = zona.idciudad;
                            }

                            let brick = this.rutas.find(o => o.idbrick == res.data[a].idruta);
                            if (brick) res.data[a].idruta = brick.Descripcion;

                            // Asegurar que los campos sean números [[6]]
                            res.data[a].cantEsp = Number(res.data[a].cantEsp);
                            res.data[a].montoEsp = Number(res.data[a].montoEsp);
                            res.data[a].cantFact = Number(res.data[a].cantFact);
                            res.data[a].montoFact = Number(res.data[a].montoFact);
                            }

                            // Asignar datos a cobertura
                            this.cobertura = res.data;

                            // Calcular totales con reduce() [[3]]
                            this.cantE = this.cobertura.reduce((sum, item) => sum + item.cantEsp, 0);
                            this.totalE = this.cobertura.reduce((sum, item) => sum + item.montoEsp, 0);
                            this.cantF = this.cobertura.reduce((sum, item) => sum + item.cantFact, 0);
                            this.totalF = this.cobertura.reduce((sum, item) => sum + item.montoFact, 0);
                        }else{
                            this.cobertura=[];
                            console.log("No es un arreglo", res.data);
                        }
                    })
                    .catch((error)=>{
                        this.cobertura=[];
                        console.error("Error consulta",error);
                    });

                     
            },

  


            setInitialDates(){
                const today = new Date();

                const firstDayOfMonth = new Date(today.getFullYear(), today.getMonth(), 1);
                this.fechaDesde = firstDayOfMonth.toISOString().split('T')[0];

                this.fechaHasta = today.toISOString().split('T')[0];
            },

            consultarCoordenadas() {

                const empleado = this.rfvGpsItems.find(emp => emp.id === this.empleadoSeleccionado);
                if (!empleado || !this.fechaDesde || !this.fechaHasta) return;

                axios.post('/services/gps/obtener-coordenadas',{
                    idRFV: empleado.id,
                    fechaDesde: this.fechaDesde,
                    fechaHasta: this.fechaHasta
                })
                .then(res => {
                    if (this.marcadores){
                        this.marcadores.forEach(m => this.mapa.removeLayer(m));
                        this.marcadores = [];
                        this.fechaLeyendas = [];
                        this.categoriaColores = {};
                        this.leyendaCategorias = [];
                        this.totalVisitas = 0;
                    }

                    const data = res.data;
                    const bounds = [];
                    const colores = ['#FF5733', '#33FF57', '#3357FF', '#F333FF', '#FF33A1', '#33FFF6', '#F6FF33', '#8C33FF'];
                    const categoriasUnicas = [...new Set(res.data.map(c => c.nombre_actividad))];

                    categoriasUnicas.forEach((categoria, index) => {
                        const color = colores[index % colores.length];
                        this.categoriaColores[categoria] = color;
                    });

                    const contadorActividades = {};
                    let totalVisitas = 0;

                    data.forEach(coord =>{
                        const lat = parseFloat(coord.latitud);
                        const lng = parseFloat(coord.longitud);     

                        if (!isNaN(lat) && !isNaN(lng)){
                            const popupContent = `
                                <div class="custom-popup"
                                    <strong>Cliente:</strong> ${coord.nombre_cliente || 'N/A'}<br>
                                    <strong>Fecha:</strong> ${coord.fecha_actividad}<br>
                                    <strong>Especialidad:</strong> ${coord.nombre_especialidad || '-'}<br>
                                    <strong>Observaciones:</strong> ${coord.observaciones_cliente   || '-'}<br>
                                    <strong>Tipo Actividad:</strong> ${coord.nombre_actividad || '-'}
                                </div>
                            `;
                            
                            const markerColor = this.categoriaColores[coord.nombre_actividad] || '#63c10d';
                            const customMarker = L.divIcon({
                                className: 'custom-marker',
                                html: `<div style="background-color: ${markerColor}"></div>`,
                                iconSize: [20, 20],
                                iconAnchor: [10, 20],
                            });

                            

                            const marker = L.marker([lat, lng], {icon: customMarker}).addTo(this.mapa).bindPopup(popupContent);

                            this.marcadores.push(marker);
                            this.fechaLeyendas.push(`(${lat.toFixed(4)}, ${lng.toFixed(4)}) - ${coord.fecha_actividad}`);
                            bounds.push([lat, lng]);

                            const actividad = coord.nombre_actividad || 'Sin Actividad';
                            contadorActividades [actividad] = (contadorActividades [actividad] || 0) + 1;                  
                            totalVisitas++;                        
                        }
                    }); 

                    this.totalVisitas = totalVisitas;
                    this.leyendaCategorias = Object.keys(contadorActividades).map(actividad => ({
                        actividad,
                        cantidad: contadorActividades[actividad],
                        color: this.categoriaColores[actividad] || '#63c10d'
                    }));


                    if (bounds.length === 1){
                        this.mapa.setView(bounds[0], 13);
                    }else if (bounds.length > 1){
                        this.mapa.fitBounds(bounds, { padding: [50, 50] });
                    }

                    this.datosGPS = res.data;
                })
                .catch(err => {
                    console.error("Error al consultar coordenadas:", err);
                });
            },

            cargarRFVsGPS(){
                axios.get('/services/gps/lista-rfv').then(res => {
                    this.rfvGpsItems = res.data.map(item => ({
                        id: item.idRFV,
                        nombre: item.nombre_completo_razon_social
                    }));
                })
                .catch(err =>{
                    console.error("Error cargando RFVs GPS:", err);
                });
            },

            pdf(data,title){
                var cabecera;
                let busqueda;
                var total;
                var cantidad;
                total=0;
                cantidad=0;
                this.loading=true;
                axios({
                    method:'post',
                    url:'/services/generarpdf',
                    responseType:'blob',
                    data: {
                        'cabecera':this.headercobertura,
                        'busqueda':this.cobertura,
                        'tipo':data,
                        'titulo':title,
                        'filtros':[],
                        'fechaIni':this.dateD,
                        'fechaFin':this.dateH,
                        'total': this.totalF,
                        'unidades': this.totalE,
                        'OE': this.cantE,
                        'OF': this.cantF
                    }
                }).then((response)=> {
                    this.loading=false;
                    const url = window.URL.createObjectURL(new Blob([response.data]));
                    const link = document.createElement('a');
                    link.href = url;
                    link.setAttribute('download', 'Gerencial.pdf');
                    document.body.appendChild(link);
                    link.click();

                    }

                );
            },
            initMap() {
                if (this.mapa) {
                    this.mapa.remove() // Evitar multiples instancias
                }
                this.mapa = L.map('map').setView([10.491, -66.879], 12); // Caracas

                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    attribution: '&copy; OpenStreetMap'
                }).addTo(this.mapa);

                setTimeout(() => {
                    this.mapa.invalidateSize();
                }, 200);
            }
        }
    }
</script>       

<style >
@import "~leaflet/dist/leaflet.css";

    .custom-marker div {
        width: 20px;
        height: 20px;
        border-radius: 50%;
        border: 2px solid white;
        box-shadow: 0 0 6px rgba(0,0,0,0.5);
    }

    .color-box {
        width: 20px;
        height: 20px;
        border-radius: 4px;
        border: 1px solid #ddd;
    }

    .custom-popup {
        min-width: 250px;
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    }

    .custom-popup strong {
        color: #2c3e50;
        display: inline-block;
        width: 120px;
    }

    .custom-popup br {
        margin-bottom: 5px;
        display: block;
        content: "";
    }

    .btn2{
        padding: 0 !important;
    }
    #map{
        height: 400px;
        width: 100%;
        border: 1px solid #ccc;
    }
    .custom-green-marker div {
        width: 20px;             /* Ancho del marcador */
        height: 20px;            /* Alto del marcador */
        background-color: rgb(99, 193, 13); /* Color de fondo (verde) */
        border-radius: 50%;      /* Hacer que el marcador sea redondo */
        border: 2px solid white; /* Borde blanco alrededor del marcador */
        box-shadow: 0 0 6px rgba(0, 0, 0, 0.5); /* Sombra alrededor del marcador */
    }
        .custom-red-marker div {
        width: 20px;             /* Ancho del marcador */
        height: 20px;            /* Alto del marcador */
        background-color: rgb(193, 25, 13); /* Color de fondo (verde) */
        border-radius: 50%;      /* Hacer que el marcador sea redondo */
        border: 2px solid white; /* Borde blanco alrededor del marcador */
        box-shadow: 0 0 6px rgba(0, 0, 0, 0.5); /* Sombra alrededor del marcador */
    }
            .custom-blue-marker div {
        width: 20px;             /* Ancho del marcador */
        height: 20px;            /* Alto del marcador */
        background-color: rgb(23, 152, 226); /* Color de fondo (verde) */
        border-radius: 50%;      /* Hacer que el marcador sea redondo */
        border: 2px solid white; /* Borde blanco alrededor del marcador */
        box-shadow: 0 0 6px rgba(0, 0, 0, 0.5); /* Sombra alrededor del marcador */
    }

</style>