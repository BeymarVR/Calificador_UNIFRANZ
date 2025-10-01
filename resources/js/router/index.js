import { createRouter, createWebHistory } from 'vue-router';
import Login from '../components/Login.vue';
import LocationRequester from '../components/LocationRequester.vue';
import Areas from '../components/Areas.vue';
import Calificacion from '../components/Calificacion.vue';
import AdminDashboard from '../components/AdminDashboard.vue';

const routes = [
    {
        path: '/login',
        name: 'login',
        component: Login,
        meta: { requiresAuth: false }
    },
    {
        path: '/ubicacion',
        name: 'ubicacion',
        component: LocationRequester,
        meta: { requiresAuth: false } // Invitados también necesitan ubicación
    },
    {
        path: '/areas',
        name: 'areas',
        component: Areas,
        meta: { requiresAuth: false, requiresLocation: true }
    },
    {
        path: '/calificar/:areaId',
        name: 'calificar',
        component: Calificacion,
        meta: { requiresAuth: false, requiresLocation: true }
    },
    {
        path: '/admin/dashboard',
        name: 'admin.dashboard',
        component: AdminDashboard,
        meta: { requiresAuth: true, requiresAdmin: true }
    },
    {
        path: '/',
        redirect: '/login'
    }
];

const router = createRouter({
    history: createWebHistory(),
    routes
});

// Guard de navegación
router.beforeEach(async (to, from, next) => {
    const isAuthenticated = await checkAuth();
    
    if (to.meta.requiresAuth && !isAuthenticated) {
        next('/login');
        return;
    }

    if (to.meta.requiresAdmin && !(await checkAdmin())) {
        next('/areas'); // 👈 si no es admin lo mandamos a areas
        return;
    }

    if (to.meta.requiresLocation && !(await checkLocation(isAuthenticated))) {
        next('/ubicacion');
        return;
    }

    next();
});

async function checkAuth() {
    try {
        const response = await fetch('/api/user');
        return response.ok;
    } catch (error) {
        return false;
    }
}

async function checkAdmin() {
    try {
        const response = await fetch('/api/user');
        const user = await response.json();
        return user.role === 'admin';
    } catch (error) {
        return false;
    }
}

async function checkLocation() {
    try {
        const response = await fetch('/api/user');
        if (response.ok) {
            const user = await response.json();
            return user.sede_id !== null;
        }
    } catch (error) {
        // Ignorar error de auth
    }

    // Si no está autenticado, revisar localStorage
    const sedeGuardada = localStorage.getItem('sede_seleccionada');
    return !!sedeGuardada;
}


export default router;
