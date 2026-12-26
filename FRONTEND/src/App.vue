<script setup> 
import { useRoute, useRouter } from 'vue-router'
import { auth, clearAuth } from './auth'
import api from './api'

const route = useRoute()
const router = useRouter()

async function logout() {
  try {
    await api.post('/logout')
  } catch (e) {

  }
  clearAuth()
  router.push('/login')
}
</script>

<template>
  <nav v-if="auth.token && route.name !== 'learn'" class="navbar navbar-expand navbar-dark bg-primary">
    <div class="container">
      <span class="navbar-brand">Online Course</span>

      <ul class="navbar-nav me-auto">
        <li class="nav-item">
          <router-link class="nav-link" to="/dashboard">Dashboard</router-link>
        </li>
        <li class="nav-item">
          <router-link class="nav-link" to="/courses">Courses</router-link>
        </li>
      </ul>

    <span class="navbar-text text-white me-3">{{ auth.user?.name }}</span>
    <button type="button" class="btn btn-outline-light btn-sm" @click="logout">Logout</button>
    </div>
  </nav>

  <router-view />
</template>