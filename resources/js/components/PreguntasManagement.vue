<template>
    <div class="preguntas-management">
        <!-- Header Section -->
        <div class="header-section">
            <div class="header-content">
                <div class="header-info">
                    <h1 class="page-title">
                        <i class="fas fa-question-circle"></i>
                        Gestión de Preguntas
                    </h1>
                    <p class="page-subtitle">Administra las preguntas del sistema de calificación estudiantil</p>
                </div>
                <button @click="showCreateModal" class="btn-primary">
                    <i class="fas fa-plus"></i>
                    Nueva Pregunta
                </button>
            </div>
        </div>

        <!-- Filters Section -->
        <div class="filters-section">
            <div class="filters-container">
                <div class="filter-group">
                    <label class="filter-label">
                        <i class="fas fa-building"></i>
                        Área
                    </label>
                    <select v-model="filters.area_id" @change="loadPreguntas" class="filter-select">
                        <option value="">Todas las áreas</option>
                        <option v-for="area in areas" :key="area.id" :value="area.id">
                            {{ area.nombre }}
                        </option>
                    </select>
                </div>
                <div class="filter-group">
                    <label class="filter-label">
                        <i class="fas fa-layer-group"></i>
                        Nivel
                    </label>
                    <select v-model="filters.nivel_id" @change="loadPreguntas" class="filter-select">
                        <option value="">Todos los niveles</option>
                        <option v-for="nivel in nivelesCalificacion" :key="nivel.id" :value="nivel.id">
                            {{ nivel.nombre }}
                        </option>
                    </select>
                </div>
                <div class="filter-stats">
                    <span class="stats-item">
                        <i class="fas fa-list"></i>
                        {{ preguntas.length }} preguntas
                    </span>
                </div>
            </div>
        </div>

        <!-- Content Section -->
        <div class="content-section">
            <!-- Loading State -->
            <div v-if="loadingPreguntas" class="loading-container">
                <div class="loading-spinner"></div>
                <p class="loading-text">Cargando preguntas...</p>
            </div>

            <!-- Empty State -->
            <div v-else-if="preguntas.length === 0" class="empty-container">
                <div class="empty-icon">
                    <i class="fas fa-question-circle"></i>
                </div>
                <h3 class="empty-title">No hay preguntas disponibles</h3>
                <p class="empty-description">
                    {{ filters.area_id || filters.nivel_id ? 'No se encontraron preguntas con los filtros aplicados.' : 'Comienza creando la primera pregunta del sistema.' }}
                </p>
                <button @click="showCreateModal" class="btn-primary">
                    <i class="fas fa-plus"></i>
                    Crear Primera Pregunta
                </button>
            </div>

            <!-- Questions Grid -->
            <div v-else class="questions-grid">
                <div v-for="pregunta in preguntas" :key="pregunta.id" class="question-card">
                    <div class="card-header">
                        <div class="question-id">#{{ pregunta.id }}</div>
                        <div class="question-status">
                            <span :class="['status-badge', pregunta.is_active ? 'active' : 'inactive']">
                                <i :class="pregunta.is_active ? 'fas fa-check-circle' : 'fas fa-pause-circle'"></i>
                                {{ pregunta.is_active ? 'Activa' : 'Inactiva' }}
                            </span>
                        </div>
                    </div>

                    <div class="card-content">
                        <h3 class="question-text">{{ pregunta.pregunta }}</h3>
                        
                        <div class="question-meta">
                            <div class="meta-item">
                                <i class="fas fa-building"></i>
                                <span>{{ getAreaName(pregunta.area_id) }}</span>
                            </div>
                            <div class="meta-item">
                                <i class="fas fa-layer-group"></i>
                                <span>{{ getNivelName(pregunta.niveles_calificacion_id) }}</span>
                            </div>
                        </div>

                        <div class="question-details">
                            <span :class="['type-badge', getTipoBadgeClass(pregunta.tipo)]">
                                <i :class="getTipoIcon(pregunta.tipo)"></i>
                                {{ getTipoText(pregunta.tipo) }}
                            </span>
                            <span v-if="pregunta.tipo !== 'texto_libre'" class="options-count">
                                <i class="fas fa-list-ul"></i>
                                {{ pregunta.opciones_count || 0 }} opciones
                            </span>
                        </div>
                    </div>

                    <div class="card-actions">
                       <button @click="editPregunta(pregunta)" class="action-btn edit" title="Editar">
    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="18px" height="18px" fill="currentColor">
        <path d="M3 17.25V21h3.75L17.81 9.94l-3.75-3.75L3 17.25zM20.71 7.04c.39-.39.39-1.02 0-1.41l-2.34-2.34c-.39-.39-1.02-.39-1.41 0l-1.83 1.83 3.75 3.75 1.83-1.83z"/>
    </svg>
</button>
       <button @click="togglePreguntaStatus(pregunta)" 
        :title="pregunta.is_active ? 'Desactivar' : 'Activar'"
        :class="['action-btn', pregunta.is_active ? 'deactivate' : 'activate']">
    <div class="toggle-switch" :class="{ active: pregunta.is_active }">
        <div class="toggle-slider"></div>
    </div>
</button>
                        <!-- <button @click="manageOpciones(pregunta)" 
        v-if="pregunta.tipo !== 'texto_libre'"
        class="action-btn manage" title="Gestionar Opciones">
    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="18px" height="18px" fill="currentColor">
        <path d="M19.14 12.94c.04-.3.06-.61.06-.94c0-.32-.02-.64-.07-.94l2.03-1.58c.18-.13.27-.36.27-.59V6.56c0-.69-.56-1.25-1.25-1.25H16.5c-.33 0-.64.06-.94.14L14.08 3.07c-.35-.25-.81-.25-1.16 0L11.44 5.44c-.3.08-.61.14-.94.14H7.06c-.69 0-1.25.56-1.25 1.25v1.38c0 .23.09.46.27.59l2.03 1.58c-.05.3-.07.62-.07.94c0 .32.02.64.07.94L5.03 14.06c-.18.13-.27.36-.27.59V18.03c0 .69.56 1.25 1.25 1.25h3.44c.33 0 .64-.06.94-.14l1.48 2.37c.35.25.81.25 1.16 0l1.48-2.37c.3-.08.61-.14.94-.14h3.44c.69 0 1.25-.56 1.25-1.25v-1.38c0-.23-.09-.46-.27-.59L19.14 12.94zM12 15.5c1.33 0 2.5-1.17 2.5-2.5s-1.17-2.5-2.5-2.5s-2.5 1.17-2.5 2.5s1.17 2.5 2.5 2.5z"/>
    </svg>
</button> -->
                        <button @click="deletePregunta(pregunta)" class="action-btn delete" title="Eliminar">
    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="18px" height="18px" fill="currentColor">
        <path d="M6 19c0 1.1.9 2 2 2h8c1.1 0 2-.9 2-2V7H6v12zM19 4h-3.5l-1-1h-5l-1 1H5v2h14V4z"/>
    </svg>
</button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Create/Edit Modal -->
        <div v-if="showModal" class="modal-overlay" @click.self="closeModal">
            <div class="modal-container">
                <div class="modal-header">
                    <h2 class="modal-title">
                        <i :class="editingPregunta ? 'fas fa-edit' : 'fas fa-plus'"></i>
                        {{ editingPregunta ? 'Editar Pregunta' : 'Nueva Pregunta' }}
                    </h2>
                    <button @click="closeModal" class="modal-close">
                        <i class="fas fa-times"></i>
                    </button>
                </div>

                <form @submit.prevent="savePregunta" class="modal-form">
                    <div class="form-section">
                        <div class="form-group full-width">
                            <label class="form-label">
                                <i class="fas fa-question"></i>
                                Pregunta *
                            </label>
                            <textarea 
                                v-model="preguntaForm.pregunta" 
                                rows="3"
                                placeholder="Escribe la pregunta que los estudiantes responderán..."
                                class="form-textarea"
                                required
                            ></textarea>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label class="form-label">
                                    <i class="fas fa-building"></i>
                                    Área *
                                </label>
                                <select v-model="preguntaForm.area_id" class="form-select" required>
                                    <option value="">Seleccionar área</option>
                                    <option v-for="area in areas" :key="area.id" :value="area.id">
                                        {{ area.nombre }}
                                    </option>
                                </select>
                            </div>

                            <div class="form-group">
                                <label class="form-label">
                                    <i class="fas fa-layer-group"></i>
                                    Nivel de Calificación *
                                </label>
                                <select v-model="preguntaForm.niveles_calificacion_id" class="form-select" required>
                                    <option value="">Seleccionar nivel</option>
                                    <option v-for="nivel in nivelesCalificacion" :key="nivel.id" :value="nivel.id">
                                        {{ nivel.nombre }}
                                    </option>
                                </select>
                            </div>
                        </div>

                        <div class="form-group">
                            <label class="form-label">
                                <i class="fas fa-list"></i>
                                Tipo de Pregunta *
                            </label>
                            <select v-model="preguntaForm.tipo" @change="onTipoChange" class="form-select" required>
                                <option value="">Seleccionar tipo</option>
                                <option value="opcion_unica">Opción Única</option>
                                <option value="opcion_multiple">Opción Múltiple</option>
                                <option value="texto_libre">Texto Libre</option>
                            </select>
                        </div>

                        <!-- Options Section -->
                        <div v-if="preguntaForm.tipo !== 'texto_libre'" class="form-group full-width">
                            <label class="form-label">
                                <i class="fas fa-list-ul"></i>
                                Opciones de respuesta *
                            </label>
                            <div class="options-container">
                                <div v-for="(opcion, index) in preguntaForm.opciones" :key="index" class="option-input-group">
                                    <div class="option-number">{{ index + 1 }}</div>
                                    <input 
                                        type="text"
                                        v-model="preguntaForm.opciones[index]"
                                        :placeholder="'Opción ' + (index + 1)"
                                        class="option-input"
                                        required
                                    >
                                    <button 
                                        type="button" 
                                        @click="removeOpcion(index)"
                                        class="option-remove"
                                        v-if="preguntaForm.opciones.length > 2"
                                        title="Eliminar opción"
                                    >
                                        <i class="fas fa-times"></i>
                                    </button>
                                </div>
                                <button type="button" @click="addOpcion" class="add-option-btn">
                                    <i class="fas fa-plus"></i>
                                    Agregar Opción
                                </button>
                            </div>
                        </div>

                        <div class="form-group">
                            <label class="checkbox-container">
                                <input type="checkbox" v-model="preguntaForm.is_active">
                                <span class="checkbox-checkmark"></span>
                                <span class="checkbox-label">Pregunta activa</span>
                            </label>
                        </div>
                    </div>

                    <div class="modal-actions">
                        <button type="button" @click="closeModal" class="btn-secondary">
                            <i class="fas fa-times"></i>
                            Cancelar
                        </button>
                        <button type="submit" :disabled="savingPregunta" class="btn-primary">
                            <i v-if="savingPregunta" class="fas fa-spinner fa-spin"></i>
                            <i v-else :class="editingPregunta ? 'fas fa-save' : 'fas fa-plus'"></i>
                            {{ savingPregunta ? 'Guardando...' : (editingPregunta ? 'Actualizar' : 'Crear') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Options Management Modal -->
        <div v-if="showOpcionesModal" class="modal-overlay" @click.self="closeOpcionesModal">
            <div class="modal-container small">
                <div class="modal-header">
                    <h3 class="modal-title">
                        <i class="fas fa-cog"></i>
                        Gestionar Opciones
                    </h3>
                    <button @click="closeOpcionesModal" class="modal-close">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
                <div class="modal-content">
                    <div class="info-message">
                        <i class="fas fa-info-circle"></i>
                        <div>
                            <h4>{{ preguntaSeleccionada?.pregunta }}</h4>
                            <p>Las opciones se gestionan desde el formulario de edición de la pregunta.</p>
                        </div>
                    </div>
                </div>
                <div class="modal-actions">
                    <button @click="closeOpcionesModal" class="btn-primary">
                        <i class="fas fa-check"></i>
                        Entendido
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>

<script>
export default {
    name: 'PreguntasManagement',
    data() {
        return {
            preguntas: [],
            areas: [],
            nivelesCalificacion: [],
            loadingPreguntas: false,
            filters: {
                area_id: '',
                nivel_id: ''
            },
            showModal: false,
            showOpcionesModal: false,
            editingPregunta: null,
            preguntaSeleccionada: null,
            savingPregunta: false,
            preguntaForm: {
                pregunta: '',
                area_id: '',
                niveles_calificacion_id: '',
                tipo: '',
                opciones: ['', ''],
                is_active: true
            }
        }
    },
    async mounted() {
        await this.loadAreas();
        await this.loadNivelesCalificacion();
        await this.loadPreguntas();
    },
    methods: {
        async loadAreas() {
            try {
                console.log('Cargando áreas...');
                const response = await fetch('/api/areas');
                if (response.ok) {
                    this.areas = await response.json();
                    console.log('Áreas cargadas:', this.areas);
                } else {
                    console.error('Error cargando áreas:', response.status);
                }
            } catch (error) {
                console.error('Error loading areas:', error);
            }
        },

        async loadNivelesCalificacion() {
            try {
                console.log('Cargando niveles...');
                const response = await fetch('/api/niveles-calificacion');
                if (response.ok) {
                    this.nivelesCalificacion = await response.json();
                    console.log('Niveles cargados:', this.nivelesCalificacion);
                } else {
                    console.error('Error cargando niveles:', response.status);
                }
            } catch (error) {
                console.error('Error loading niveles calificacion:', error);
            }
        },

        async loadPreguntas() {
            this.loadingPreguntas = true;
            try {
                let url = '/api/preguntas';
                const params = new URLSearchParams();
                
                if (this.filters.area_id) params.append('area_id', this.filters.area_id);
                if (this.filters.nivel_id) params.append('nivel_id', this.filters.nivel_id);
                
                if (params.toString()) url += '?' + params.toString();
                
                console.log('Cargando preguntas desde:', url);
                const response = await fetch(url);
                
                if (response.ok) {
                    this.preguntas = await response.json();
                    console.log('Preguntas cargadas:', this.preguntas);
                } else {
                    console.error('Error cargando preguntas:', response.status);
                    alert('Error al cargar las preguntas');
                }
            } catch (error) {
                console.error('Error loading preguntas:', error);
                alert('Error al cargar las preguntas: ' + error.message);
            } finally {
                this.loadingPreguntas = false;
            }
        },

        getAreaName(areaId) {
            const area = this.areas.find(a => a.id === areaId);
            return area ? area.nombre : 'N/A';
        },

        getNivelName(nivelId) {
            const nivel = this.nivelesCalificacion.find(n => n.id === nivelId);
            return nivel ? nivel.nombre : 'N/A';
        },

        getTipoText(tipo) {
            const tipos = {
                'opcion_unica': 'Opción Única',
                'opcion_multiple': 'Opción Múltiple',
                'texto_libre': 'Texto Libre'
            };
            return tipos[tipo] || tipo;
        },

        getTipoBadgeClass(tipo) {
            const clases = {
                'opcion_unica': 'primary',
                'opcion_multiple': 'info',
                'texto_libre': 'secondary'
            };
            return clases[tipo] || 'secondary';
        },

        getTipoIcon(tipo) {
            const iconos = {
                'opcion_unica': 'fas fa-dot-circle',
                'opcion_multiple': 'fas fa-check-square',
                'texto_libre': 'fas fa-keyboard'
            };
            return iconos[tipo] || 'fas fa-question';
        },

        showCreateModal() {
            this.editingPregunta = null;
            this.preguntaForm = {
                pregunta: '',
                area_id: '',
                niveles_calificacion_id: '',
                tipo: '',
                opciones: ['', ''],
                is_active: true
            };
            this.showModal = true;
        },

        async editPregunta(pregunta) {
            this.editingPregunta = pregunta;
            
            let opciones = [];
            if (pregunta.tipo !== 'texto_libre' && pregunta.opciones) {
                opciones = pregunta.opciones.map(op => op.opcion);
            }
            
            if (opciones.length === 0 && pregunta.tipo !== 'texto_libre') {
                opciones = ['', ''];
            }

            this.preguntaForm = {
                pregunta: pregunta.pregunta,
                area_id: pregunta.area_id,
                niveles_calificacion_id: pregunta.niveles_calificacion_id,
                tipo: pregunta.tipo,
                opciones: opciones,
                is_active: pregunta.is_active
            };
            this.showModal = true;
        },

        async savePregunta() {
            if (!this.validateForm()) {
                return;
            }

            this.savingPregunta = true;
            try {
                const url = this.editingPregunta 
                    ? `/api/preguntas/${this.editingPregunta.id}`
                    : '/api/preguntas';
                
                const method = this.editingPregunta ? 'PUT' : 'POST';
                
                const dataToSend = {
                    pregunta: this.preguntaForm.pregunta,
                    area_id: this.preguntaForm.area_id,
                    niveles_calificacion_id: this.preguntaForm.niveles_calificacion_id,
                    tipo: this.preguntaForm.tipo,
                    is_active: this.preguntaForm.is_active
                };

                if (this.preguntaForm.tipo !== 'texto_libre') {
                    dataToSend.opciones = this.preguntaForm.opciones.filter(op => op.trim() !== '');
                }
                
                console.log('Enviando datos:', dataToSend);
                
                const response = await fetch(url, {
                    method: method,
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                    },
                    body: JSON.stringify(dataToSend)
                });

                if (response.ok) {
                    this.closeModal();
                    await this.loadPreguntas();
                    alert(this.editingPregunta ? 'Pregunta actualizada correctamente' : 'Pregunta creada correctamente');
                } else {
                    const errorData = await response.json();
                    throw new Error(errorData.error || errorData.message || 'Error al guardar');
                }
            } catch (error) {
                console.error('Error saving pregunta:', error);
                alert('Error: ' + error.message);
            } finally {
                this.savingPregunta = false;
            }
        },

        validateForm() {
            if (!this.preguntaForm.pregunta.trim()) {
                alert('Por favor ingresa la pregunta');
                return false;
            }

            if (!this.preguntaForm.area_id) {
                alert('Por favor selecciona un área');
                return false;
            }

            if (!this.preguntaForm.niveles_calificacion_id) {
                alert('Por favor selecciona un nivel de calificación');
                return false;
            }

            if (!this.preguntaForm.tipo) {
                alert('Por favor selecciona un tipo de pregunta');
                return false;
            }

            if (this.preguntaForm.tipo !== 'texto_libre') {
                const opcionesValidas = this.preguntaForm.opciones.filter(op => op.trim() !== '');
                if (opcionesValidas.length < 2) {
                    alert('Debe haber al menos 2 opciones válidas');
                    return false;
                }
            }

            return true;
        },

        async togglePreguntaStatus(pregunta) {
            if (!confirm(`¿Estás seguro de ${pregunta.is_active ? 'desactivar' : 'activar'} esta pregunta?`)) {
                return;
            }

            try {
                const response = await fetch(`/api/preguntas/${pregunta.id}/toggle`, {
                    method: 'PUT',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                    }
                });

                if (response.ok) {
                    await this.loadPreguntas();
                    //alert(`Pregunta ${pregunta.is_active ? 'desactivada' : 'activada'} correctamente`);
                } else {
                    throw new Error('Error al cambiar estado');
                }
            } catch (error) {
                console.error('Error toggling pregunta:', error);
                alert('Error al cambiar el estado de la pregunta');
            }
        },

        async deletePregunta(pregunta) {
            if (!confirm('¿Estás seguro de eliminar esta pregunta? Esta acción no se puede deshacer.')) {
                return;
            }

            try {
                const response = await fetch(`/api/preguntas/${pregunta.id}`, {
                    method: 'DELETE',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                    }
                });

                if (response.ok) {
                    await this.loadPreguntas();
                    alert('Pregunta eliminada correctamente');
                } else {
                    const errorData = await response.json();
                    throw new Error(errorData.message || 'Error al eliminar');
                }
            } catch (error) {
                console.error('Error deleting pregunta:', error);
                alert('Error al eliminar la pregunta: ' + error.message);
            }
        },

        manageOpciones(pregunta) {
            this.preguntaSeleccionada = pregunta;
            this.showOpcionesModal = true;
        },

        onTipoChange() {
            if (this.preguntaForm.tipo === 'texto_libre') {
                this.preguntaForm.opciones = [];
            } else if (this.preguntaForm.opciones.length === 0) {
                this.preguntaForm.opciones = ['', ''];
            }
        },

        addOpcion() {
            this.preguntaForm.opciones.push('');
        },

        removeOpcion(index) {
            this.preguntaForm.opciones.splice(index, 1);
        },

        closeModal() {
            this.showModal = false;
            this.editingPregunta = null;
            this.preguntaForm = {
                pregunta: '',
                area_id: '',
                niveles_calificacion_id: '',
                tipo: '',
                opciones: ['', ''],
                is_active: true
            };
        },

        closeOpcionesModal() {
            this.showOpcionesModal = false;
            this.preguntaSeleccionada = null;
        }
    }
}
</script>

<style scoped>
/* Layout Principal */
.preguntas-management {
    min-height: 100vh;
    background: #f8fafc;
    padding: 2rem;
}

/* Header Section */
.header-section {
    background: #ffffff;
    border-radius: 12px;
    box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.1), 0 1px 2px 0 rgba(0, 0, 0, 0.06);
    margin-bottom: 2rem;
    overflow: hidden;
}

.header-content {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 2rem;
    background: linear-gradient(135deg, #1e40af 0%, #1d4ed8 100%);
    color: white;
}

.header-info .page-title {
    font-size: 2rem;
    font-weight: 700;
    margin: 0 0 0.5rem 0;
    display: flex;
    align-items: center;
    gap: 0.75rem;
    color: rgb(255, 255, 255);
}

.header-info .page-subtitle {
    margin: 0;
    opacity: 0.95;
    font-size: 1.1rem;
    color: rgb(255, 255, 255);
}

/* Filters Section */
.filters-section {
    background: #ffffff;
    border-radius: 12px;
    box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.1), 0 1px 2px 0 rgba(0, 0, 0, 0.06);
    margin-bottom: 2rem;
    padding: 1.5rem;
}

.filters-container {
    display: flex;
    gap: 1.5rem;
    align-items: end;
    flex-wrap: wrap;
}

.filter-group {
    flex: 1;
    min-width: 200px;
}

.filter-label {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    font-weight: 600;
    color: #0f172a;
    margin-bottom: 0.5rem;
    font-size: 0.9rem;
}

.filter-select {
    width: 100%;
    padding: 0.75rem 1rem;
    border: 2px solid #e2e8f0;
    border-radius: 8px;
    background: #ffffff;
    color: #0f172a;
    font-size: 0.95rem;
    transition: all 0.2s ease;
}

.filter-select:focus {
    outline: none;
    border-color: #1e40af;
    box-shadow: 0 0 0 3px rgba(30, 64, 175, 0.1);
}

.filter-stats {
    display: flex;
    align-items: center;
    padding: 0.75rem 1rem;
    background: #f8fafc;
    border-radius: 8px;
    border: 2px solid #e2e8f0;
}

.stats-item {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    font-weight: 600;
    color: #0f172a;
}

/* Content Section */
.content-section {
    min-height: 400px;
}

/* Loading State */
.loading-container {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    padding: 4rem;
    background: #ffffff;
    border-radius: 12px;
    box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.1), 0 1px 2px 0 rgba(0, 0, 0, 0.06);
}

.loading-spinner {
    width: 48px;
    height: 48px;
    border: 4px solid #e2e8f0;
    border-top: 4px solid #1e40af;
    border-radius: 50%;
    animation: spin 1s linear infinite;
    margin-bottom: 1rem;
}

.loading-text {
    color: #0f172a;
    font-size: 1.1rem;
    margin: 0;
    font-weight: 500;
}

@keyframes spin {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
}

/* Empty State */
.empty-container {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    padding: 4rem;
    background: #ffffff;
    border-radius: 12px;
    box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.1), 0 1px 2px 0 rgba(0, 0, 0, 0.06);
    text-align: center;
}

.empty-icon {
    width: 80px;
    height: 80px;
    background: #f8fafc;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    margin-bottom: 1.5rem;
}

.empty-icon i {
    font-size: 2rem;
    color: #334155;
}

.empty-title {
    font-size: 1.5rem;
    font-weight: 600;
    color: #0f172a;
    margin: 0 0 0.5rem 0;
}

.empty-description {
    color: #334155;
    margin: 0 0 2rem 0;
    max-width: 400px;
    line-height: 1.6;
}

/* Questions Grid */
.questions-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(400px, 1fr));
    gap: 1.5rem;
}

.question-card {
    background: #ffffff;
    border-radius: 12px;
    box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.1), 0 1px 2px 0 rgba(0, 0, 0, 0.06);
    overflow: hidden;
    transition: all 0.2s ease;
    border: 2px solid transparent;
}

.question-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
    border-color: #1e40af;
}

.card-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 1rem 1.5rem;
    background: #f8fafc;
    border-bottom: 1px solid #e2e8f0;
}

.question-id {
    font-weight: 700;
    color: #0f172a;
    font-size: 1rem;
}

.status-badge {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    padding: 0.4rem 0.8rem;
    border-radius: 20px;
    font-size: 0.85rem;
    font-weight: 600;
}

.status-badge.active {
    background: rgba(5, 150, 105, 0.15);
    color: #059669;
    border: 1px solid rgba(5, 150, 105, 0.3);
}

.status-badge.inactive {
    background: rgba(220, 38, 38, 0.15);
    color: #dc2626;
    border: 1px solid rgba(220, 38, 38, 0.3);
}

.card-content {
    padding: 1.5rem;
}

.question-text {
    font-size: 1.1rem;
    font-weight: 600;
    color: #0f172a;
    margin: 0 0 1rem 0;
    line-height: 1.5;
}

.question-meta {
    display: flex;
    gap: 1rem;
    margin-bottom: 1rem;
}

.meta-item {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    color: #0f172a;
    font-size: 0.9rem;
    font-weight: 500;
}

.question-details {
    display: flex;
    gap: 0.75rem;
    align-items: center;
    flex-wrap: wrap;
}

.type-badge {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    padding: 0.5rem 0.75rem;
    border-radius: 8px;
    font-size: 0.85rem;
    font-weight: 600;
    border: 1px solid;
}

.type-badge.primary {
    background: rgba(30, 64, 175, 0.15);
    color: #1e40af;
    border-color: rgba(30, 64, 175, 0.3);
}

.type-badge.info {
    background: rgba(2, 132, 199, 0.15);
    color: #0284c7;
    border-color: rgba(2, 132, 199, 0.3);
}

.type-badge.secondary {
    background: rgba(55, 65, 81, 0.15);
    color: #1f2937;
    border-color: rgba(55, 65, 81, 0.3);
}

.options-count {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    color: #0f172a;
    font-size: 0.85rem;
    font-weight: 500;
}

.card-actions {
    display: flex;
    gap: 0.5rem;
    padding: 1rem 1.5rem;
    background: #f8fafc;
    border-top: 1px solid #e2e8f0;
}

.action-btn {
    width: 40px;
    height: 40px;
    border: none;
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: all 0.2s ease;
    font-size: 0.9rem;
    border: 1px solid;
}

.action-btn.edit {
    background: rgba(30, 64, 175, 0.15);
    color: #1e40af;
    border-color: rgba(30, 64, 175, 0.3);
}

.action-btn.edit:hover {
    background: #1e40af;
    color: white;
    border-color: #1e40af;
}

.action-btn.activate {
    background: rgba(5, 150, 105, 0.15);
    color: #059669;
    border-color: rgba(5, 150, 105, 0.3);
}

.action-btn.activate:hover {
    background: #059669;
    color: white;
    border-color: #059669;
}

.action-btn.deactivate {
    background: rgba(217, 119, 6, 0.15);
    color: #d97706;
    border-color: rgba(217, 119, 6, 0.3);
}

.action-btn.deactivate:hover {
    background: #d97706;
    color: white;
    border-color: #d97706;
}

.action-btn.manage {
    background: rgba(55, 65, 81, 0.15);
    color: #1f2937;
    border-color: rgba(55, 65, 81, 0.3);
}

.action-btn.manage:hover {
    background: #1f2937;
    color: white;
    border-color: #1f2937;
}

.action-btn.delete {
    background: rgba(220, 38, 38, 0.15);
    color: #dc2626;
    border-color: rgba(220, 38, 38, 0.3);
}

.action-btn.delete:hover {
    background: #dc2626;
    color: white;
    border-color: #dc2626;
}

/* Buttons */
.btn-primary {
    background: #1e40af;
    color: rgb(255, 255, 255);
    border: none;
    padding: 0.75rem 1.5rem;
    border-radius: 8px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.2s ease;
    display: flex;
    align-items: center;
    gap: 0.5rem;
    font-size: 0.95rem;
}

.btn-primary:hover {
    background: #1d4ed8;
    transform: translateY(-1px);
}

.btn-primary:disabled {
    opacity: 0.6;
    cursor: not-allowed;
    transform: none;
}

.btn-secondary {
    background: #ffffff;
    color: #0f172a;
    border: 2px solid #e2e8f0;
    padding: 0.75rem 1.5rem;
    border-radius: 8px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.2s ease;
    display: flex;
    align-items: center;
    gap: 0.5rem;
    font-size: 0.95rem;
}

.btn-secondary:hover {
    border-color: #1e40af;
    color: #1e40af;
}

/* Modal Styles */
.modal-overlay {
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: rgba(0, 0, 0, 0.5);
    display: flex;
    align-items: center;
    justify-content: center;
    z-index: 1000;
    padding: 1rem;
}

.modal-container {
    background: #ffffff;
    border-radius: 12px;
    box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
    width: 100%;
    max-width: 800px;
    max-height: 90vh;
    overflow-y: auto;
}

.modal-container.small {
    max-width: 500px;
}

.modal-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 1.5rem;
    border-bottom: 1px solid #e2e8f0;
    background: #f8fafc;
}

.modal-title {
    font-size: 1.5rem;
    font-weight: 700;
    color: #0f172a;
    margin: 0;
    display: flex;
    align-items: center;
    gap: 0.75rem;
}

.modal-close {
    width: 40px;
    height: 40px;
    border: none;
    background: rgba(239, 68, 68, 0.1);
    color: #dc2626;
    border-radius: 8px;
    cursor: pointer;
    transition: all 0.2s ease;
    display: flex;
    align-items: center;
    justify-content: center;
}

.modal-close:hover {
    background: #dc2626;
    color: white;
}

.modal-form {
    padding: 1.5rem;
}

.modal-content {
    padding: 1.5rem;
}

.form-section {
    display: flex;
    flex-direction: column;
    gap: 1.5rem;
}

.form-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 1rem;
}

.form-group {
    display: flex;
    flex-direction: column;
}

.form-group.full-width {
    grid-column: 1 / -1;
}

.form-label {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    font-weight: 600;
    color: #0f172a;
    margin-bottom: 0.5rem;
    font-size: 0.9rem;
}

.form-textarea,
.form-select {
    padding: 0.75rem 1rem;
    border: 2px solid #e2e8f0;
    border-radius: 8px;
    background: #ffffff;
    color: #0f172a;
    font-size: 0.95rem;
    transition: all 0.2s ease;
    font-family: inherit;
}

.form-textarea {
    resize: vertical;
    min-height: 100px;
}

.form-textarea:focus,
.form-select:focus {
    outline: none;
    border-color: #1e40af;
    box-shadow: 0 0 0 3px rgba(30, 64, 175, 0.1);
}

/* Options Container */
.options-container {
    display: flex;
    flex-direction: column;
    gap: 0.75rem;
}

.option-input-group {
    display: flex;
    align-items: center;
    gap: 0.75rem;
}

.option-number {
    width: 32px;
    height: 32px;
    background: #1e40af;
    color: white;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 600;
    font-size: 0.8rem;
    flex-shrink: 0;
}

.option-input {
    flex: 1;
    padding: 0.75rem 1rem;
    border: 2px solid #e2e8f0;
    border-radius: 8px;
    background: #ffffff;
    color: #0f172a;
    font-size: 0.95rem;
    transition: all 0.2s ease;
}

.option-input:focus {
    outline: none;
    border-color: #1e40af;
    box-shadow: 0 0 0 3px rgba(30, 64, 175, 0.1);
}

.option-remove {
    width: 32px;
    height: 32px;
    background: rgba(239, 68, 68, 0.1);
    color: #dc2626;
    border: none;
    border-radius: 8px;
    cursor: pointer;
    transition: all 0.2s ease;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}

.option-remove:hover {
    background: #dc2626;
    color: white;
}

.add-option-btn {
    background: rgba(16, 185, 129, 0.1);
    color: #059669;
    border: 2px dashed #059669;
    padding: 0.75rem 1rem;
    border-radius: 8px;
    cursor: pointer;
    transition: all 0.2s ease;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 0.5rem;
    font-weight: 600;
}

.add-option-btn:hover {
    background: #059669;
    color: white;
    border-color: #059669;
}

/* Checkbox */
.checkbox-container {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    cursor: pointer;
    user-select: none;
}

.checkbox-container input[type="checkbox"] {
    display: none;
}

.checkbox-checkmark {
    width: 20px;
    height: 20px;
    border: 2px solid #e2e8f0;
    border-radius: 4px;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: all 0.2s ease;
    position: relative;
}

.checkbox-container input[type="checkbox"]:checked + .checkbox-checkmark {
    background: #1e40af;
    border-color: #1e40af;
}

.checkbox-container input[type="checkbox"]:checked + .checkbox-checkmark::after {
    content: '✓';
    color: white;
    font-weight: bold;
    font-size: 12px;
}

.checkbox-label {
    font-weight: 600;
    color: #0f172a;
}

/* Modal Actions */
.modal-actions {
    display: flex;
    gap: 1rem;
    justify-content: flex-end;
    padding: 1.5rem;
    border-top: 1px solid #e2e8f0;
    background: #f8fafc;
}

/* Info Message */
.info-message {
    display: flex;
    gap: 1rem;
    padding: 1rem;
    background: rgba(6, 182, 212, 0.1);
    border: 1px solid rgba(6, 182, 212, 0.2);
    border-radius: 8px;
    color: #0284c7;
}

.info-message i {
    font-size: 1.5rem;
    flex-shrink: 0;
    margin-top: 0.25rem;
}

.info-message h4 {
    margin: 0 0 0.5rem 0;
    font-weight: 600;
    color: #0f172a;
}

.info-message p {
    margin: 0;
    color: #334155;
    line-height: 1.5;
}

/* Responsive Design */
@media (max-width: 1024px) {
    .questions-grid {
        grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
    }
}

@media (max-width: 768px) {
    .preguntas-management {
        padding: 1rem;
    }
    
    .header-content {
        flex-direction: column;
        gap: 1rem;
        text-align: center;
    }
    
    .filters-container {
        flex-direction: column;
        align-items: stretch;
    }
    
    .filter-group {
        min-width: auto;
    }
    
    .questions-grid {
        grid-template-columns: 1fr;
    }
    
    .form-row {
        grid-template-columns: 1fr;
    }
    
    .modal-container {
        margin: 0.5rem;
        max-width: calc(100vw - 1rem);
    }
    
    .modal-actions {
        flex-direction: column-reverse;
    }
    
    .option-input-group {
        flex-direction: column;
        align-items: stretch;
    }
    
    .option-number {
        align-self: flex-start;
    }
}

@media (max-width: 480px) {
    .header-info .page-title {
        font-size: 1.5rem;
    }
    
    .card-actions {
        flex-wrap: wrap;
    }
    
    .question-meta {
        flex-direction: column;
        gap: 0.5rem;
    }
}

.toggle-switch {
  width: 34px;
  height: 18px;
  background: rgba(226, 232, 240, 1); /* gris */
  border-radius: 20px;
  position: relative;
  transition: background 0.3s ease;
  display: flex;
  align-items: center;
  padding: 2px;
}

.toggle-switch.active {
  background: #059669; /* verde cuando está activo */
}

.action-btn.deactivate .toggle-switch.active {
  background: #d97706; /* naranja cuando se desactiva */
}

.toggle-slider {
  width: 14px;
  height: 14px;
  background: white;
  border-radius: 50%;
  transition: transform 0.3s ease;
  transform: translateX(0);
}

.toggle-switch.active .toggle-slider {
  transform: translateX(16px);
}

</style>
