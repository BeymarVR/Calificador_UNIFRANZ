<template>
    <div class="location-requester">
        <div class="modal-overlay">
            <div class="modal-content">
                <h2>Activar Ubicación</h2>
                <p>Para continuar, necesitamos conocer tu ubicación para asignarte a la sede correcta.</p>
                
                <div v-if="error" class="error-message">
                    {{ error }}
                </div>

                <div v-if="sedes.length > 0" class="sedes-list">
                    <!-- <h3>Selecciona tu sede:</h3>
                    <div class="sede-options">
                        <button 
                            v-for="sede in sedes" 
                            :key="sede.id"
                            @click="selectSede(sede)"
                            class="sede-btn"
                        >
                            {{ sede.nombre }}
                        </button>
                    </div> -->
                </div>

                <div class="actions">
                    <button @click="getLocation" class="btn-primary">
                        📍 Detectar Automáticamente
                    </button>
                    <!-- <button @click="manualSelection" class="btn-secondary">
                        Seleccionar Manualmente
                    </button> -->
                </div>
            </div>
        </div>
    </div>
</template>

<script>
import axios from 'axios';

export default {
    name: 'LocationRequester',
    data() {
        return {
            sedes: [],
            error: null,
            isLoading: false
        }
    },
    async mounted() {
        await this.loadSedes();
    },
    methods: {
        async loadSedes() {
            try {
                const response = await axios.get('/api/sedes');
                this.sedes = response.data;
            } catch (error) {
                this.error = 'Error al cargar las sedes';
            }
        },

        async getLocation() {
            this.isLoading = true;
            this.error = null;

            if (!navigator.geolocation) {
                this.error = 'Tu navegador no soporta geolocalización';
                this.isLoading = false;
                return;
            }

            navigator.geolocation.getCurrentPosition(
                async (position) => {
                    try {
                        // Enviar coordenadas al servidor para determinar la sede
                        const response = await axios.post('/api/detect-sede', {
                            lat: position.coords.latitude,
                            lng: position.coords.longitude
                        });

                        if (response.data.sede) {
                            await this.assignSede(response.data.sede);
                        } else {
                            this.error = 'No se pudo determinar tu sede automáticamente. Permite la Ubicacion en el Navegador.';
                        }
                    } catch (error) {
                        this.error = 'Error al detectar la sede';
                    }
                    this.isLoading = false;
                },
                (error) => {
                    switch(error.code) {
                        case error.PERMISSION_DENIED:
                            this.error = 'Permiso de ubicación denegado. Permite la Ubicacion en el Navegador.';
                            break;
                        case error.POSITION_UNAVAILABLE:
                            this.error = 'Información de ubicación no disponible.';
                            break;
                        case error.TIMEOUT:
                            this.error = 'Tiempo de espera agotado.';
                            break;
                    }
                    this.isLoading = false;
                },
                {
                    timeout: 10000,
                    enableHighAccuracy: true
                }
            );
        },

        // manualSelection() {
        //     // Mostrar lista de sedes si no está visible
        //     if (this.sedes.length > 0) {
        //         this.error = 'Por favor selecciona tu sede de la lista arriba.';
        //     }
        // },

async selectSede(sede) {
  this.isLoading = true;
  try {
    // Guardar en localStorage para invitados
    localStorage.setItem('sede_seleccionada', sede.nombre);

    // Si luego implementas auth, aquí manejas el caso admin
    // if (this.currentUser?.role === 'admin') {
    //   await axios.post('/api/user/sede', { sede_id: sede.id });
    //   this.$router.push('/admin/dashboard');
    //   return;
    // }

    // Redirigir directo a áreas
    this.$router.push('/areas');
  } catch (error) {
    console.error('Error asignando sede:', error.response?.data || error);
    this.error = 'Error al asignar la sede';
  } finally {
    this.isLoading = false;
  }
},


async assignSede(sede) {
  // Invitados → solo guardan en localStorage
  localStorage.setItem('sede_seleccionada', sede.nombre);
  this.$router.push('/areas');
}


    }
}
</script>

<style scoped>
.location-requester {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.8);
    display: flex;
    justify-content: center;
    align-items: center;
    z-index: 1000;
}

.modal-content {
    background: white;
    padding: 2rem;
    border-radius: 10px;
    max-width: 500px;
    text-align: center;
}

.error-message {
    color: red;
    margin: 1rem 0;
}

.sedes-list {
    margin: 1.5rem 0;
}

.sede-options {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 1rem;
    margin-top: 1rem;
}

.sede-btn {
    padding: 1rem;
    border: 2px solid #ddd;
    background: white;
    border-radius: 5px;
    cursor: pointer;
    transition: all 0.3s;
}

.sede-btn:hover {
    border-color: #4ADE80;
    background: #f0fff4;
}

.actions {
    display: flex;
    flex-direction: column;
    gap: 1rem;
    margin-top: 1.5rem;
}

.btn-primary, .btn-secondary {
    padding: 1rem;
    border: none;
    border-radius: 5px;
    cursor: pointer;
    font-size: 1rem;
}

.btn-primary {
    background: #4ADE80;
    color: white;
}

.btn-secondary {
    background: #e2e8f0;
    color: #4a5568;
}
</style>