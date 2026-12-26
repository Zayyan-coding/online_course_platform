import { createRouter, createWebHistory } from "vue-router"
import { auth } from '../auth'
import Register from '../views/Register.vue'
import Login from '../views/Login.vue'
import Dashboard from '../views/Dashboard.vue'
import Courses from '../views/Courses.vue'
import CourseDetail from '../views/CourseDetail.vue'
import LessonReader from '../views/LessonReader.vue'

const router = createRouter({
    history: createWebHistory(),
    routes: [
        { path: '/', redirect: '/dashboard' },
        { path: '/register', name: 'register', component: Register, meta: { title: 'Register', guest: true } },
        { path: '/login', name: 'login', component: Login, meta: { title: 'Login', guest: true } },
        { path: '/dashboard', name: 'dashboard', component: Dashboard, meta: { title: 'Dashboard', auth: true } },
        { path: '/courses', name: 'courses', component: Courses, meta: { title: 'Courses', auth: true } },
        { path: '/courses/:id', name: 'course-detail', component: CourseDetail, meta: { title: 'Course Detail', auth: true } },
        { path: '/learn/:enrollmentId', name: 'learn', component: LessonReader, meta: { title: 'Lesson Reader', auth: true } },
        { path: '/:pathMatch(.*)*', redirect: '/dashboard' },
    ],
})

router.beforeEach((to) => {
    document.title = to.meta.title || 'Online Course'

    if ( to.meta.auth && !auth.token) return '/login'

    if ( to.meta.guest && auth.token) return '/dashboard'
})

export default router