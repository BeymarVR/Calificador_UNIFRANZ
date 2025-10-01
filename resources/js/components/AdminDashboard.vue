<template>
    <div class="admin-dashboard">
        <!-- Header -->
       <header class="admin-header">
            <div class="header-content">
                <div class="logo">
                    <i class="fas fa-university"></i>
                    <h1>UNIFRANZ - Panel Admin</h1>
                </div>
                <div class="admin-info">
                    <div class="user-dropdown">
                        <button class="user-toggle" @click="toggleUserMenu">
                            <img :src="user.avatar || '/images/default-avatar.png'" :alt="user.name" class="user-avatar">
                            <span class="user-name">{{ user.name }}</span>
                            <i class="fas fa-chevron-down" :class="{ 'rotate': showUserMenu }"></i>
                        </button>
                        
                        <div v-if="showUserMenu" class="dropdown-menu">
                            <div class="dropdown-header">
                                <strong>{{ user.name }}</strong>
                                <br>
                                <small>{{ user.email }}</small>
                            </div>
                            <div class="dropdown-divider"></div>
                            <button @click="logout" class="dropdown-item logout-item">
                                <i class="fas fa-sign-out-alt"></i>
                                Cerrar Sesión
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </header>

        <!-- Main Content -->
        <main class="admin-main">
            <!-- Sidebar -->
            <nav class="admin-sidebar">
                <div class="sidebar-menu">
                    <button 
                        v-for="tab in tabs" 
                        :key="tab.id"
                        @click="activeTab = tab.id"
                        :class="['menu-item', { active: activeTab === tab.id }]"
                    >
                        <i :class="tab.icon"></i>
                        <span>{{ tab.name }}</span>
                    </button>
                </div>
            </nav>

            <!-- Content Area -->
            <div class="admin-content">
                <!-- Dashboard Overview -->
                <div v-if="activeTab === 'dashboard'" class="tab-content">
                    <div class="stats-grid">
                        <div class="stat-card">
                            <div class="stat-icon total-califications">
                                <i class="fas fa-chart-bar"></i>
                            </div>
                            <div class="stat-info">
                                <h3>{{ stats.totalCalificaciones }}</h3>
                                <p>Total Calificaciones</p>
                            </div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-icon total-areas">
                                <i class="fas fa-th-large"></i>
                            </div>
                            <div class="stat-info">
                                <h3>{{ stats.totalAreas }}</h3>
                                <p>Áreas Activas</p>
                            </div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-icon total-preguntas">
                                <i class="fas fa-question-circle"></i>
                            </div>
                            <div class="stat-info">
                                <h3>{{ stats.totalPreguntas }}</h3>
                                <p>Preguntas Configuradas</p>
                            </div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-icon avg-rating">
                                <i class="fas fa-star"></i>
                            </div>
                            <div class="stat-info">
                                <h3>{{ stats.promedioCalificacion }}/5</h3>
                                <p>Calificación Promedio</p>
                            </div>
                        </div>
                    </div>

                    <!-- Recent Activity -->
                    <div class="recent-activity">
                        <h3>Actividad Reciente</h3>
                        <div class="activity-list">
                            <div v-for="activity in recentActivity" :key="activity.id" class="activity-item">
                                <div class="activity-icon">
                                    <i :class="activity.icon"></i>
                                </div>
                                <div class="activity-content">
                                    <p>{{ activity.message }}</p>
                                    <small>{{ activity.time }}</small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Preguntas Management -->
                <div v-if="activeTab === 'preguntas'" class="tab-content">
                    <PreguntasManagement />
                </div>

                <!-- Otras pestañas -->
                <div v-if="activeTab === 'areas'" class="tab-content">
                    <h2>Gestión de Áreas</h2>
                    <p>Próximamente...</p>
                </div>

                <div v-if="activeTab === 'reportes'" class="tab-content">
                    <h2>Reportes y Estadísticas</h2>
                    <p>Próximamente...</p>
                </div>
            </div>
        </main>

        <!-- User Menu Overlay -->
        <div v-if="showUserMenu" class="overlay" @click="showUserMenu = false"></div>
    </div>
</template>

<script>
import PreguntasManagement from './PreguntasManagement.vue';

export default {
    name: 'AdminDashboard',
    components: {
        PreguntasManagement
    },
    data() {
        return {
            user: {
                name: 'Cargando...',
                email: '',
                avatar: ''
            },
            activeTab: 'dashboard',
            tabs: [
                { id: 'dashboard', name: 'Dashboard', icon: 'fas fa-tachometer-alt' },
                { id: 'preguntas', name: 'Preguntas', icon: 'fas fa-question-circle' },
                { id: 'areas', name: 'Áreas', icon: 'fas fa-th-large' },
                { id: 'reportes', name: 'Reportes', icon: 'fas fa-chart-bar' }
            ],
            stats: {
                totalCalificaciones: 0,
                totalAreas: 0,
                totalPreguntas: 0,
                promedioCalificacion: 0
            },
            recentActivity: [],
            showUserMenu: false
        }
    },
    async mounted() {
        await this.loadUserData();
        await this.loadStats();
        
        // Cerrar menú al hacer clic en cualquier parte del documento
        document.addEventListener('click', this.closeUserMenu);
    },
    beforeUnmount() {
        document.removeEventListener('click', this.closeUserMenu);
    },
    methods: {
        async loadUserData() {
            try {
                const response = await fetch('/api/user');
                if (response.ok) {
                    this.user = await response.json();
                } else {
                    this.$router.push('/login');
                }
            } catch (error) {
                this.$router.push('/login');
            }
        },

        async loadStats() {
            try {
                const response = await fetch('/api/admin/stats');
                if (response.ok) {
                    this.stats = await response.json();
                }
            } catch (error) {
                this.stats = {
                    totalCalificaciones: 1250,
                    totalAreas: 4,
                    totalPreguntas: 45,
                    promedioCalificacion: 4.2
                };
            }

            this.recentActivity = [
                {
                    id: 1,
                    icon: 'fas fa-check-circle',
                    message: 'Nueva calificación registrada en ARCA',
                    time: 'Hace 5 minutos'
                },
                {
                    id: 2,
                    icon: 'fas fa-user',
                    message: 'Usuario invitado completó evaluación en CAJAS',
                    time: 'Hace 15 minutos'
                },
                {
                    id: 3,
                    icon: 'fas fa-question-circle',
                    message: 'Pregunta actualizada en nivel Excelente',
                    time: 'Hace 1 hora'
                }
            ];
        },

        toggleUserMenu(event) {
            event.stopPropagation(); // Importante: prevenir que el evento se propague
            this.showUserMenu = !this.showUserMenu;
        },

        closeUserMenu() {
            this.showUserMenu = false;
        },

        async logout(event) {
            event.stopPropagation(); // Importante: prevenir que el evento se propague
            try {
                this.showUserMenu = false;
                
                const response = await fetch('/logout', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                    }
                });

                if (response.ok) {
                    localStorage.removeItem('sede_seleccionada');
                    localStorage.removeItem('area_seleccionada');
                    window.location.href = '/login';
                } else {
                    throw new Error('Error al cerrar sesión');
                }
            } catch (error) {
                window.location.href = '/logout';
            }
        }
    }
}
</script>

<style scoped>
/* Estilos existentes del AdminDashboard */

.admin-dashboard {
    min-height: 100vh;
    background: #f8fafc;
    position: relative;
}

.admin-header {
    background: white;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    position: sticky;
    top: 0;
    z-index: 100;
}

.header-content {
    max-width: 1400px;
    margin: 0 auto;
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 1rem 2rem;
}

.logo {
    display: flex;
    align-items: center;
    gap: 1rem;
}

.logo i {
    font-size: 2rem;
    color: #4f46e5;
}

.logo h1 {
    font-size: 1.5rem;
    color: #1f2937;
    margin: 0;
}

.admin-info {
    display: flex;
    align-items: center;
}

/* User Dropdown Styles */
.user-dropdown {
    position: relative;
}

.user-toggle {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    background: none;
    border: none;
    padding: 0.5rem 1rem;
    border-radius: 8px;
    cursor: pointer;
    transition: background-color 0.3s;
}

.user-toggle:hover {
    background: #f3f4f6;
}

.user-avatar {
    width: 32px;
    height: 32px;
    border-radius: 50%;
    object-fit: cover;
}

.user-name {
    font-weight: 500;
    color: #374151;
}

.user-toggle i {
    font-size: 0.875rem;
    color: #6b7280;
    transition: transform 0.3s;
}

.user-toggle i.rotate {
    transform: rotate(180deg);
}

.dropdown-menu {
    position: absolute;
    top: 100%;
    right: 0;
    margin-top: 0.5rem;
    background: white;
    border: 1px solid #e5e7eb;
    border-radius: 8px;
    box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
    min-width: 200px;
    z-index: 110;
}

.dropdown-header {
    padding: 1rem;
    border-bottom: 1px solid #f3f4f6;
}

.dropdown-header strong {
    display: block;
    color: #1f2937;
    margin-bottom: 0.25rem;
}

.dropdown-header small {
    color: #6b7280;
    font-size: 0.875rem;
}

.dropdown-divider {
    height: 1px;
    background: #e5e7eb;
    margin: 0.5rem 0;
}

.dropdown-item {
    width: 100%;
    padding: 0.75rem 1rem;
    background: none;
    border: none;
    text-align: left;
    cursor: pointer;
    display: flex;
    align-items: center;
    gap: 0.75rem;
    color: #374151;
    transition: background-color 0.3s;
}

.dropdown-item:hover {
    background: #f3f4f6;
}

.dropdown-item.logout-item {
    color: #dc2626;
}

.dropdown-item.logout-item:hover {
    background: #fef2f2;
    color: #b91c1c;
}

.overlay {
  pointer-events: none;
}

/* Main Content Styles */
.admin-main {
    display: flex;
    max-width: 1400px;
    margin: 0 auto;
    min-height: calc(100vh - 80px);
}

.admin-sidebar {
    width: 250px;
    background: white;
    box-shadow: 2px 0 4px rgba(0,0,0,0.1);
}

.sidebar-menu {
    padding: 1.5rem 0;
}

.menu-item {
    width: 100%;
    padding: 1rem 1.5rem;
    border: none;
    background: none;
    text-align: left;
    cursor: pointer;
    display: flex;
    align-items: center;
    gap: 0.75rem;
    color: #6b7280;
    transition: all 0.3s;
}

.menu-item:hover {
    background: #f3f4f6;
    color: #4f46e5;
}

.menu-item.active {
    background: #4f46e5;
    color: white;
    border-right: 3px solid #3730a3;
}

.menu-item i {
    width: 20px;
    text-align: center;
}

.admin-content {
    flex: 1;
    padding: 2rem;
    background: #f8fafc;
}

/* Stats Grid */
.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 1.5rem;
    margin-bottom: 2rem;
}

.stat-card {
    background: white;
    padding: 1.5rem;
    border-radius: 10px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    display: flex;
    align-items: center;
    gap: 1rem;
}

.stat-icon {
    width: 60px;
    height: 60px;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.5rem;
    color: white;
}

.stat-icon.total-califications { background: #4f46e5; }
.stat-icon.total-areas { background: #059669; }
.stat-icon.total-preguntas { background: #dc2626; }
.stat-icon.avg-rating { background: #d97706; }

.stat-info h3 {
    font-size: 2rem;
    margin: 0;
    color: #1f2937;
}

.stat-info p {
    margin: 0;
    color: #6b7280;
    font-size: 0.875rem;
}

/* Recent Activity */
.recent-activity {
    background: white;
    padding: 1.5rem;
    border-radius: 10px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

.recent-activity h3 {
    margin-bottom: 1rem;
    color: #1f2937;
}

.activity-item {
    display: flex;
    align-items: center;
    gap: 1rem;
    padding: 1rem 0;
    border-bottom: 1px solid #e5e7eb;
}

.activity-item:last-child {
    border-bottom: none;
}

.activity-icon {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    background: #f3f4f6;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #4f46e5;
}

.activity-content p {
    margin: 0;
    color: #1f2937;
}

.activity-content small {
    color: #6b7280;
}

.tab-content {
    min-height: 500px;
}

/* Responsive */
@media (max-width: 1024px) {
    .admin-main {
        flex-direction: column;
    }
    
    .admin-sidebar {
        width: 100%;
        order: 2;
    }
    
    .admin-content {
        order: 1;
    }
    
    .sidebar-menu {
        display: flex;
        overflow-x: auto;
        padding: 1rem;
    }
    
    .menu-item {
        white-space: nowrap;
        flex-shrink: 0;
    }
}

@media (max-width: 768px) {
    .header-content {
        flex-direction: column;
        gap: 1rem;
        text-align: center;
        padding: 1rem;
    }
    
    .stats-grid {
        grid-template-columns: 1fr;
    }
    
    .user-name {
        display: none;
    }
    
    .admin-content {
        padding: 1rem;
    }
}

@media (max-width: 480px) {
    .logo h1 {
        font-size: 1.25rem;
    }
    
    .dropdown-menu {
        min-width: 180px;
        right: -50%;
    }
}
</style>