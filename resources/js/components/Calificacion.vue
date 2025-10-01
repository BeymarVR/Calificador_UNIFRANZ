<template>
    <div class="calificador-container">
        <!-- Loading mientras carga datos -->
        <div v-if="cargandoDatos" class="loading-container">
            <div class="spinner-large"></div>
            <p>Cargando información...</p>
        </div>

        <!-- Contenido principal cuando los datos están listos -->
        <template v-else-if="areaSeleccionada && sedeNombre">
            <!-- Vista Principal - Selección de Nivel -->
            <div class="vista-seleccion">
                <div class="header-info">
                    <h1 class="calificador-titulo">¿Cómo fue tu atención?</h1>
                    <div class="ubicacion-info">
                        <i class="fas fa-map-marker-alt"></i>
                        <span>{{ areaSeleccionada.nombre }} - {{ sedeNombre }}</span>
                    </div>
                </div>
                
                <div class="caritas-wrapper">
                    <div class="caritas">
                        <!-- Caritas de niveles -->
                        <div v-for="nivel in nivelesCalificacion" :key="nivel.id" class="carita-group">
                            <div class="carita" @click="iniciarCuestionario(nivel)" :title="nivel.nombre">
                                <svg :viewBox="getSvgViewBox(nivel.id)">
                                    <circle cx="60" cy="60" r="58" :fill="getColorFondo(nivel.id)"/>
                                    <circle cx="45" cy="55" r="10" :fill="getColorOjos(nivel.id)"/>
                                    <circle cx="75" cy="55" r="10" :fill="getColorOjos(nivel.id)"/>
                                    <path :d="getBocaSvg(nivel.id)" :stroke="getColorOjos(nivel.id)" stroke-width="5" fill="none" stroke-linecap="round"/>
                                </svg>
                            </div>
                            <div class="carita-label" @click="iniciarCuestionario(nivel)">
                                {{ nivel.nombre }}
                            </div>
                        </div>
                    </div>
                </div>

                <div class="info-adicional">
                    <p>Selecciona cómo calificarías tu experiencia para continuar con la evaluación</p>
                </div>
            </div>

            <!-- Modal Cuestionario -->
            <div v-if="mostrarCuestionario" class="modal-overlay" @click="cancelarCuestionario">
                <div class="modal-container" @click.stop>
                    <div class="cuestionario-content">
                        <div class="cuestionario-header">
                            <div class="progreso-info">
                                <div class="progreso">
                                    <div class="progreso-bar">
                                        <div class="progreso-fill" :style="{ width: porcentajeProgreso + '%' }"></div>
                                    </div>
                                    <span class="progreso-texto">
                                        Pregunta {{ preguntaActual + 1 }} de {{ preguntas.length }}
                                    </span>
                                </div>
                                <div class="nivel-info">
                                    <span class="nivel-badge">Nivel: {{ nivelSeleccionado.nombre }}</span>
                                </div>
                            </div>
                            
                            <button @click="cancelarCuestionario" class="btn-cerrar-modal" title="Cerrar">
                                <i class="fas "></i>
                            </button>
                        </div>

                        <div class="pregunta-actual">
                            <div class="pregunta-header">
                                <h3 class="pregunta-texto">{{ preguntaActualData.pregunta }}</h3>
                                <span class="tipo-pregunta">{{ getTipoTexto(preguntaActualData.tipo) }}</span>
                            </div>
                            
                            <!-- Opción Única -->
                            <div v-if="preguntaActualData.tipo === 'opcion_unica'" class="opciones-container">
                                <div v-for="opcion in preguntaActualData.opciones" 
                                     :key="opcion.id"
                                     class="opcion-item"
                                     :class="{ seleccionada: respuestaUnica === opcion.id }"
                                     @click="seleccionarOpcionUnica(opcion.id)">
                                    <div class="opcion-radio">
                                        <div class="radio-circle" :class="{ activo: respuestaUnica === opcion.id }"></div>
                                    </div>
                                    <span class="opcion-texto">{{ opcion.opcion }}</span>
                                </div>
                            </div>

                            <!-- Opción Múltiple -->
                            <div v-if="preguntaActualData.tipo === 'opcion_multiple'" class="opciones-container">
                                <div v-for="opcion in preguntaActualData.opciones" 
                                     :key="opcion.id"
                                     class="opcion-item"
                                     :class="{ seleccionada: respuestaMultiple.includes(opcion.id) }"
                                     @click="toggleOpcionMultiple(opcion.id)">
                                    <div class="opcion-checkbox">
                                        <div class="checkbox-square" :class="{ activo: respuestaMultiple.includes(opcion.id) }">
                                            <i v-if="respuestaMultiple.includes(opcion.id)" class="fas fa-check"></i>
                                        </div>
                                    </div>
                                    <span class="opcion-texto">{{ opcion.opcion }}</span>
                                </div>
                            </div>

                            <!-- Texto Libre -->
                            <div v-if="preguntaActualData.tipo === 'texto_libre'" class="texto-libre-container">
                                <textarea 
                                    v-model="respuestaLibre"
                                    placeholder="Escribe tu respuesta aquí..."
                                    rows="4"
                                    class="texto-libre-input"
                                    @input="errorValidacion = ''"
                                ></textarea>
                                <div class="caracteres-info">
                                    {{ respuestaLibre.length }}/500 caracteres
                                </div>
                            </div>

                            <!-- Validación -->
                            <div v-if="errorValidacion" class="error-validacion">
                                <i class="fas fa-exclamation-circle"></i>
                                {{ errorValidacion }}
                            </div>
                        </div>

                        <div class="navegacion-modal">
                            <button v-if="preguntaActual > 0" @click="preguntaAnterior" class="btn btn-secondary">
                                <i class="fas fa-arrow-left"></i> Anterior
                            </button>
                            
                            <button v-else @click="cancelarCuestionario" class="btn btn-secondary">
                                <i class="fas fa-times"></i> Cancelar
                            </button>

                            <button @click="siguientePregunta" class="btn btn-primary" :disabled="!puedeContinuar">
                                <span v-if="cargando">
                                    <i class="fas fa-spinner fa-spin"></i> Procesando...
                                </span>
                                <span v-else>
                                    {{ esUltimaPregunta ? 'Finalizar' : 'Siguiente' }}
                                    <i class="fas fa-arrow-right"></i>
                                </span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Modal Final - Agradecimiento -->
            <div v-if="mostrarAgradecimiento" class="modal-overlay">
                <div class="modal-container final-modal" @click.stop>
                    <div class="final-content">
                        <div class="final-icon">🎉</div>
                        <h2 class="final-titulo">¡Gracias por tu opinión!</h2>
                        <p class="final-texto">Tu evaluación ha sido registrada exitosamente.</p>
                        
                        <div class="final-datos">
                            <div class="dato-item">
                                <i class="fas fa-map-marker-alt"></i>
                                <div>
                                    <strong>Ubicación</strong>
                                    <p>{{ sedeNombre }} - {{ areaSeleccionada.nombre }}</p>
                                </div>
                            </div>
                            <div class="dato-item">
                                <i class="fas fa-star"></i>
                                <div>
                                    <strong>Calificación</strong>
                                    <p>{{ nivelSeleccionado.nombre }}</p>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Barra de progreso para cierre automático -->
                        <div class="cierre-automatico">
                            <!-- <div class="tiempo-restante">
                                Cerrando en {{ tiempoRestante }} segundos...
                            </div> -->
                            <div class="barra-progreso">
                                <div class="barra-progreso-fill" :style="{ width: porcentajeTiempo + '%' }"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </template>

        <!-- Error si faltan datos -->
        <div v-else class="error-container">
            <div class="error-content">
                <i class="fas fa-exclamation-triangle error-icon"></i>
                <h2>Datos incompletos</h2>
                <p>No se pudo cargar la información necesaria para calificar.</p>
                <button @click="goToAreas" class="btn btn-primary">
                    <i class="fas fa-arrow-left"></i> Volver a seleccionar área
                </button>
            </div>
        </div>
    </div>
</template>

<script>
export default {
    name: 'Calificacion',
    data() {
        return {
            areaSeleccionada: null,
            sedeNombre: '',
            cargandoDatos: true,
            
            // Niveles de calificación
            nivelesCalificacion: [
                { id: 1, nombre: 'Muy Excelente', valor: 5 },
                { id: 2, nombre: 'Excelente', valor: 4 },
                { id: 3, nombre: 'Regular', valor: 3 },
                { id: 4, nombre: 'Malo', valor: 2 },
                { id: 5, nombre: 'Muy Malo', valor: 1 }
            ],
            
            // Datos del cuestionario
            nivelSeleccionado: null,
            preguntas: [],
            preguntaActual: 0,
            respuestas: {},
            cargando: false,
            errorValidacion: '',
            
            // Estados modales
            mostrarCuestionario: false,
            mostrarAgradecimiento: false,
            
            // Temporizador cierre automático
            tiempoRestante: 5,
            intervalo: null
        }
    },
    computed: {
        preguntaActualData() {
            return this.preguntas[this.preguntaActual] || {};
        },
        esUltimaPregunta() {
            return this.preguntaActual === this.preguntas.length - 1;
        },
        porcentajeProgreso() {
            return this.preguntas.length > 0 ? ((this.preguntaActual + 1) / this.preguntas.length) * 100 : 0;
        },
        porcentajeTiempo() {
            return ((5 - this.tiempoRestante) / 5) * 100;
        },
        puedeContinuar() {
            if (this.cargando) return false;
            
            const pregunta = this.preguntaActualData;
            if (!pregunta) return false;

            switch (pregunta.tipo) {
                case 'opcion_unica':
                    return this.respuestaUnica !== null;
                case 'opcion_multiple':
                    return this.respuestaMultiple.length > 0;
                case 'texto_libre':
                    return this.respuestaLibre.trim().length > 0;
                default:
                    return false;
            }
        },
        respuestaUnica: {
            get() {
                return this.respuestas[this.preguntaActualData.id] || null;
            },
            set(value) {
                this.respuestas[this.preguntaActualData.id] = value;
            }
        },
        respuestaMultiple: {
            get() {
                return this.respuestas[this.preguntaActualData.id] || [];
            },
            set(value) {
                this.respuestas[this.preguntaActualData.id] = value;
            }
        },
        respuestaLibre: {
            get() {
                return this.respuestas[this.preguntaActualData.id] || '';
            },
            set(value) {
                if (value.length <= 500) {
                    this.respuestas[this.preguntaActualData.id] = value;
                }
            }
        }
    },
    async mounted() {
        await this.cargarDatosIniciales();
    },
    beforeUnmount() {
        // Limpiar intervalo al destruir el componente
        if (this.intervalo) {
            clearInterval(this.intervalo);
        }
    },
    methods: {
        async cargarDatosIniciales() {
            this.cargandoDatos = true;
            try {
                const areaGuardada = localStorage.getItem('area_seleccionada');
                const sedeGuardada = localStorage.getItem('sede_seleccionada');
                
                if (areaGuardada) {
                    this.areaSeleccionada = JSON.parse(areaGuardada);
                }
                if (sedeGuardada) {
                    this.sedeNombre = sedeGuardada;
                }

                if (!this.areaSeleccionada || !this.sedeNombre) {
                    this.$router.push('/areas');
                    return;
                }

            } catch (error) {
                console.error('Error cargando datos iniciales:', error);
            } finally {
                this.cargandoDatos = false;
            }
        },

        async iniciarCuestionario(nivel) {
            this.nivelSeleccionado = nivel;
            this.cargando = true;
            
            try {
                const response = await fetch(`/api/preguntas?area_id=${this.areaSeleccionada.id}&nivel_id=${nivel.id}`);
                
                if (response.ok) {
                    this.preguntas = await response.json();
                    
                    if (this.preguntas.length > 0) {
                        this.mostrarCuestionario = true;
                        this.preguntaActual = 0;
                        this.respuestas = {};
                        this.errorValidacion = '';
                    } else {
                        alert('No hay preguntas configuradas para este nivel. Por favor, contacta al administrador.');
                    }
                } else {
                    const errorData = await response.json();
                    throw new Error(errorData.error || 'Error al cargar preguntas');
                }
            } catch (error) {
                console.error('Error cargando preguntas:', error);
                alert('Error al cargar las preguntas: ' + error.message);
            } finally {
                this.cargando = false;
            }
        },

        seleccionarOpcionUnica(opcionId) {
            this.respuestaUnica = opcionId;
            this.errorValidacion = '';
        },

        toggleOpcionMultiple(opcionId) {
            const current = this.respuestaMultiple;
            if (current.includes(opcionId)) {
                this.respuestaMultiple = current.filter(id => id !== opcionId);
            } else {
                this.respuestaMultiple = [...current, opcionId];
            }
            this.errorValidacion = '';
        },

        preguntaAnterior() {
            if (this.preguntaActual > 0) {
                this.preguntaActual--;
                this.errorValidacion = '';
            }
        },

        async siguientePregunta() {
            if (!this.puedeContinuar) {
                this.errorValidacion = 'Por favor responde esta pregunta antes de continuar.';
                return;
            }

            this.errorValidacion = '';
            this.cargando = true;

            try {
                if (this.esUltimaPregunta) {
                    await this.guardarCalificacionCompleta();
                    this.mostrarCuestionario = false;
                    this.mostrarAgradecimiento = true;
                    this.iniciarTemporizadorCierre();
                } else {
                    this.preguntaActual++;
                }
            } catch (error) {
                console.error('Error:', error);
                alert('Error al procesar la respuesta: ' + error.message);
            } finally {
                this.cargando = false;
            }
        },

async guardarCalificacionCompleta() {
            try {
                console.log('Guardando calificación completa...');
                
                const sedeResponse = await fetch(`/api/sedes/buscar?nombre=${encodeURIComponent(this.sedeNombre)}`);
                let sedeId = null;
                if (sedeResponse.ok) {
                    const sedeData = await sedeResponse.json();
                    sedeId = sedeData.id;
                    console.log('Sede ID encontrado:', sedeId);
                } else {
                    console.warn('No se pudo encontrar el ID de la sede');
                }

                const calificacionData = {
                    area_id: this.areaSeleccionada.id,
                    nivel_calificacion_id: this.nivelSeleccionado.id,
                    sede_id: sedeId,
                    respuestas: this.respuestas
                };

                console.log('Enviando datos:', calificacionData);

                const response = await fetch('/api/calificaciones/completa', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                    },
                    body: JSON.stringify(calificacionData)
                });

                if (!response.ok) {
                    const errorData = await response.json();
                    throw new Error(errorData.error || 'Error al guardar calificación');
                }

                const result = await response.json();
                console.log('Calificación guardada:', result);
                return result;

            } catch (error) {
                console.error('Error guardando calificación:', error);
                throw error;
            }
        },


        iniciarTemporizadorCierre() {
            this.tiempoRestante = 5;
            this.intervalo = setInterval(() => {
                this.tiempoRestante--;
                
                if (this.tiempoRestante <= 0) {
                    this.cerrarAgradecimiento();
                }
            }, 1000);
        },

        cerrarAgradecimiento() {
            if (this.intervalo) {
                clearInterval(this.intervalo);
            }
            this.mostrarAgradecimiento = false;
            this.reiniciarCalificacion();
        },

        cancelarCuestionario() {
            if (this.preguntaActual > 0 || Object.keys(this.respuestas).length > 0) {
                if (confirm('¿Estás seguro de cancelar la evaluación? Se perderán todas las respuestas.')) {
                    this.cerrarCuestionario();
                }
            } else {
                this.cerrarCuestionario();
            }
        },

        cerrarCuestionario() {
            this.mostrarCuestionario = false;
            this.reiniciarCalificacion();
        },

        reiniciarCalificacion() {
            this.nivelSeleccionado = null;
            this.preguntas = [];
            this.preguntaActual = 0;
            this.respuestas = {};
            this.errorValidacion = '';
        },

        goToAreas() {
            this.$router.push('/areas');
        },

        getTipoTexto(tipo) {
            const tipos = {
                'opcion_unica': 'Selecciona una opción',
                'opcion_multiple': 'Selecciona una o más opciones',
                'texto_libre': 'Escribe tu respuesta'
            };
            return tipos[tipo] || '';
        },

        // Métodos auxiliares para SVGs (sin cambios)
        getSvgViewBox(nivelId) {
            return '0 0 120 120';
        },
        getColorFondo(nivelId) {
            const colores = {
                1: '#d4edda', 2: '#cce4ff', 3: '#fff3cd', 4: '#f8d7da', 5: '#ffcccc'
            };
            return colores[nivelId] || '#f8f9fa';
        },
        getColorOjos(nivelId) {
            const colores = {
                1: '#155724', 2: '#0056b3', 3: '#856404', 4: '#721c24', 5: '#8b0000'
            };
            return colores[nivelId] || '#333';
        },
        getBocaSvg(nivelId) {
            const bocas = {
                1: 'M45 85c7 10 23 10 30 0',  // Sonriente
                2: 'M45 90c0 1 15 6 30 0',    // Neutral
                3: 'M45 90c0-2 5-10 30 0',    // Levemente triste
                4: 'M45 95c7-10 23-10 30 0',  // Triste
                5: 'M45 95c7-10 23-10 30 0'   // Muy triste
            };
            return bocas[nivelId] || 'M45 90c0 1 15 6 30 0';
        }
    }
}
</script>

<style scoped>
/* Estilos base del calificador */
.calificador-container {
    min-height: 100vh;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    padding: 2rem;
    position: relative;
}

/* Vista Selección */
.vista-seleccion {
    text-align: center;
    color: white;
    max-width: 1200px;
    margin: 0 auto;
}

.header-info {
    margin-bottom: 3rem;
}

.calificador-titulo {
    font-size: clamp(2.5rem, 6vw, 4rem);
    margin-bottom: 1rem;
    font-weight: 700;
    text-shadow: 2px 2px 4px rgba(0,0,0,0.3);
}

.ubicacion-info {
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    background: rgba(255, 255, 255, 0.2);
    padding: 0.75rem 1.5rem;
    border-radius: 50px;
    backdrop-filter: blur(10px);
    font-size: 1.1rem;
}

.caritas-wrapper {
    margin: 3rem auto;
}

.caritas {
    display: flex;
    gap: 2vw;
    justify-content: center;
    align-items: center;
    flex-wrap: wrap;
}

.carita-group {
    display: flex;
    flex-direction: column;
    align-items: center;
    margin: 1rem;
}

.carita {
    width: 180px;
    height: 180px;
    border-radius: 50%;
    background: #fff;
    border: 0px solid #fff;
    box-shadow: 0 8px 32px rgba(0,0,0,0.2);
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: all 0.3s ease;
    margin-bottom: 1.5rem;
}

.carita:hover {
    transform: scale(1.1) rotate(5deg);
    box-shadow: 0 12px 40px rgba(0,0,0,0.3);
}

.carita svg {
    width: 90%;
    height: 90%;
}

.carita-label {
    font-size: 1.5rem;
    font-weight: 600;
    color: white;
    text-shadow: 1px 1px 2px rgba(0,0,0,0.5);
    cursor: pointer;
    transition: color 0.3s ease;
}

.carita-label:hover {
    color: #f0f0f0;
}

.info-adicional {
    margin-top: 2rem;
    font-size: 1.2rem;
    opacity: 0.9;
}

/* Estilos para modales */
.modal-overlay {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.7);
    display: flex;
    align-items: center;
    justify-content: center;
    z-index: 1000;
    animation: fadeIn 0.3s ease;
}

@keyframes fadeIn {
    from { opacity: 0; }
    to { opacity: 1; }
}

.modal-container {
    background: white;
    border-radius: 20px;
    box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
    max-width: 90%;
    max-height: 90vh;
    overflow-y: auto;
    animation: slideUp 0.3s ease;
}

@keyframes slideUp {
    from {
        opacity: 0;
        transform: translateY(30px) scale(0.95);
    }
    to {
        opacity: 1;
        transform: translateY(0) scale(1);
    }
}

/* Modal de cuestionario */
.cuestionario-content {
    width: 800px;
    max-width: 95vw;
}

.cuestionario-header {
    padding: 1.5rem 2rem;
    background: linear-gradient(135deg, #4f46e5, #7c3aed);
    color: white;
    display: flex;
    justify-content: space-between;
    align-items: center;
    border-radius: 20px 20px 0 0;
}

.progreso-info {
    flex: 1;
}

.progreso {
    margin-bottom: 0.5rem;
}

.progreso-bar {
    width: 100%;
    height: 8px;
    background: rgba(255, 255, 255, 0.3);
    border-radius: 4px;
    overflow: hidden;
}

.progreso-fill {
    height: 100%;
    background: white;
    border-radius: 4px;
    transition: width 0.5s ease;
}

.progreso-texto {
    font-size: 0.9rem;
    opacity: 0.9;
}

.nivel-info {
    margin-top: 0.5rem;
}

.nivel-badge {
    background: rgba(255, 255, 255, 0.2);
    padding: 0.25rem 0.75rem;
    border-radius: 15px;
    font-size: 0.8rem;
    font-weight: 500;
}

.btn-cerrar-modal {
    background: rgba(255, 255, 255, 0.2);
    border: none;
    color: white;
    width: 40px;
    height: 40px;
    border-radius: 50%;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: background 0.3s ease;
}

.btn-cerrar-modal:hover {
    background: rgba(255, 255, 255, 0.3);
}

.pregunta-actual {
    padding: 3rem 2rem;
}

.pregunta-header {
    text-align: center;
    margin-bottom: 2rem;
}

.pregunta-texto {
    font-size: 1.5rem;
    color: #1f2937;
    margin-bottom: 0.5rem;
    line-height: 1.4;
}

.tipo-pregunta {
    color: #6b7280;
    font-size: 0.9rem;
    font-style: italic;
}

.opciones-container {
    display: flex;
    flex-direction: column;
    gap: 1rem;
    max-width: 600px;
    margin: 0 auto;
}

.opcion-item {
    display: flex;
    align-items: center;
    padding: 1.25rem 1.5rem;
    border: 2px solid #e5e7eb;
    border-radius: 12px;
    cursor: pointer;
    transition: all 0.3s ease;
    background: #fafafa;
}

.opcion-item:hover {
    border-color: #4f46e5;
    background: #f8fafc;
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(79, 70, 229, 0.1);
}

.opcion-item.seleccionada {
    border-color: #4f46e5;
    background: #eef2ff;
    box-shadow: 0 4px 12px rgba(79, 70, 229, 0.15);
}

.opcion-radio, .opcion-checkbox {
    margin-right: 1rem;
    flex-shrink: 0;
}

.radio-circle {
    width: 24px;
    height: 24px;
    border: 2px solid #d1d5db;
    border-radius: 50%;
    position: relative;
    transition: all 0.3s ease;
}

.radio-circle.activo {
    border-color: #4f46e5;
    background: #4f46e5;
}

.radio-circle.activo::after {
    content: '';
    position: absolute;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    width: 8px;
    height: 8px;
    background: white;
    border-radius: 50%;
}

.checkbox-square {
    width: 24px;
    height: 24px;
    border: 2px solid #d1d5db;
    border-radius: 6px;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: all 0.3s ease;
}

.checkbox-square.activo {
    border-color: #4f46e5;
    background: #4f46e5;
    color: white;
}

.opcion-texto {
    flex: 1;
    font-size: 1.1rem;
    color: #374151;
    font-weight: 500;
}

.texto-libre-container {
    max-width: 600px;
    margin: 0 auto;
}

.texto-libre-input {
    width: 100%;
    padding: 1.25rem;
    border: 2px solid #e5e7eb;
    border-radius: 12px;
    font-size: 1rem;
    resize: vertical;
    transition: border-color 0.3s ease;
    background: #fafafa;
    font-family: inherit;
}

.texto-libre-input:focus {
    outline: none;
    border-color: #4f46e5;
    background: white;
    box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.1);
}

.caracteres-info {
    text-align: right;
    font-size: 0.8rem;
    color: #6b7280;
    margin-top: 0.5rem;
}

.error-validacion {
    background: #fef2f2;
    border: 1px solid #fecaca;
    color: #dc2626;
    padding: 1rem 1.25rem;
    border-radius: 8px;
    margin-top: 1.5rem;
    display: flex;
    align-items: center;
    gap: 0.75rem;
    max-width: 600px;
    margin-left: auto;
    margin-right: auto;
}

.navegacion-modal {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 2rem;
    background: #f8fafc;
    border-top: 1px solid #e5e7eb;
    border-radius: 0 0 20px 20px;
}

.btn {
    padding: 0.75rem 1.5rem;
    border: none;
    border-radius: 8px;
    font-size: 1rem;
    font-weight: 500;
    cursor: pointer;
    transition: all 0.3s ease;
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
}

.btn:disabled {
    opacity: 0.6;
    cursor: not-allowed;
}

.btn-secondary {
    background: #6b7280;
    color: white;
}

.btn-secondary:hover:not(:disabled) {
    background: #4b5563;
}

.btn-primary {
    background: #4f46e5;
    color: white;
}

.btn-primary:hover:not(:disabled) {
    background: #4338ca;
    transform: translateY(-1px);
    box-shadow: 0 4px 12px rgba(79, 70, 229, 0.3);
}

/* Modal final de agradecimiento */
.final-modal {
    width: 500px;
    max-width: 90vw;
}

.final-content {
    padding: 3rem 3rem;
    text-align: center;
}

.final-icon {
    font-size: 4rem;
    margin-bottom: 1.5rem;
    animation: bounce 1s ease;
}

@keyframes bounce {
    0%, 20%, 50%, 80%, 100% {
        transform: translateY(0);
    }
    40% {
        transform: translateY(-10px);
    }
    60% {
        transform: translateY(-5px);
    }
}

.final-titulo {
    font-size: 2rem;
    color: #059669;
    margin-bottom: 1rem;
    font-weight: 700;
}

.final-texto {
    color: #6b7280;
    font-size: 1.1rem;
    margin-bottom: 2rem;
}

.final-datos {
    background: #f8fafc;
    padding: 1.5rem;
    border-radius: 12px;
    margin-bottom: 2rem;
    text-align: left;
}

.dato-item {
    display: flex;
    align-items: center;
    gap: 1rem;
    margin-bottom: 1rem;
}

.dato-item:last-child {
    margin-bottom: 0;
}

.dato-item i {
    width: 35px;
    height: 35px;
    background: #4f46e5;
    color: white;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}

.dato-item strong {
    display: block;
    color: #1f2937;
    margin-bottom: 0.25rem;
    font-size: 0.9rem;
}

.dato-item p {
    color: #6b7280;
    margin: 0;
    font-size: 0.9rem;
}

/* Barra de cierre automático */
.cierre-automatico {
    margin-top: 2rem;
    padding-top: 1.5rem;
    border-top: 1px solid #e5e7eb;
}

.tiempo-restante {
    color: #6b7280;
    font-size: 0.9rem;
    margin-bottom: 0.5rem;
}

.barra-progreso {
    width: 100%;
    height: 6px;
    background: #e5e7eb;
    border-radius: 3px;
    overflow: hidden;
}

.barra-progreso-fill {
    height: 100%;
    background: linear-gradient(90deg, #10b981, #059669);
    border-radius: 3px;
    transition: width 1s linear;
}

/* Estados de carga y error */
.loading-container {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    min-height: 100vh;
    background: #f8f9fa;
    color: #666;
}

.spinner-large {
    border: 4px solid #f3f3f3;
    border-top: 4px solid #007bff;
    border-radius: 50%;
    width: 50px;
    height: 50px;
    animation: spin 1s linear infinite;
    margin-bottom: 1rem;
}

@keyframes spin {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
}

.error-container {
    display: flex;
    align-items: center;
    justify-content: center;
    min-height: 100vh;
    padding: 2rem;
}

.error-content {
    text-align: center;
    background: white;
    padding: 3rem;
    border-radius: 20px;
    box-shadow: 0 20px 60px rgba(0, 0, 0, 0.1);
    max-width: 500px;
    width: 100%;
}

.error-icon {
    font-size: 4rem;
    color: #dc2626;
    margin-bottom: 1.5rem;
}

.error-content h2 {
    color: #1f2937;
    margin-bottom: 1rem;
    font-size: 1.8rem;
}

.error-content p {
    color: #6b7280;
    margin-bottom: 2rem;
    font-size: 1.1rem;
}

/* Estilos responsive */
@media (max-width: 768px) {
    .calificador-container {
        padding: 1rem;
    }
    
    .modal-container {
        margin: 1rem;
        max-width: calc(100% - 2rem);
    }
    
    .cuestionario-content {
        width: 100%;
    }
    
    .cuestionario-header,
    .pregunta-actual,
    .navegacion-modal {
        padding: 1.5rem 1rem;
    }
    
    .final-content {
        padding: 2rem 1.5rem;
    }
    
    .carita {
        width: 140px;
        height: 140px;
    }
    
    .carita-label {
        font-size: 1.2rem;
    }
    
    .pregunta-texto {
        font-size: 1.3rem;
    }
    
    .opcion-item {
        padding: 1rem 1.25rem;
    }
    
    .navegacion-modal {
        flex-direction: column;
        gap: 1rem;
    }
    
    .navegacion-modal .btn {
        width: 100%;
        justify-content: center;
    }
}

@media (max-width: 480px) {
    .carita {
        width: 120px;
        height: 120px;
    }
    
    .carita-label {
        font-size: 1rem;
    }
    
    .calificador-titulo {
        font-size: 2rem;
    }
    
    .ubicacion-info {
        font-size: 0.9rem;
        padding: 0.5rem 1rem;
    }
    
    .pregunta-texto {
        font-size: 1.1rem;
    }
    
    .opcion-texto {
        font-size: 1rem;
    }
}
</style>