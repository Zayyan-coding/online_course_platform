<script setup>
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import api from '../api'
import { flash } from '../auth'

const router = useRouter()
const form = ref({ name: '', email: '', password: ''})
const errors = ref({})
const loading = ref(false)

async function register() {
    errors.value = {}
    loading.value = true
    try {
        await api.post('/register', form.value)
        flash.message = 'Registration successful'
        router.push('/login')
    } catch (e) {
        errors.value = e.response?.data?.errors || {}
    } finally {
        loading.value = false
    }
}
</script>

<template>
    <div class="d-flex align-items-center justify-content-center min-vh-100 bg-light">
        <div style="width: 360px">
            <div class="text-center fw-semibold mb-3">Online Course</div>

            <div class="card shadow-sm">
                <div class="card-body">
                    <h5 class="text-center mb-3">Register</h5>

                    <form @submit.prevent="register" novalidate>
                        <div class="mb-3">
                            <label for="name" class="form-label">Name</label>
                            <input id="name" type="text" class="form-control" :class="{ 'is-invalid': errors.name }" v-model="form.name">
                            <div class="invalid-feedback">{{ errors.name?.[0] }}</div>
                        </div>

                        <div class="mb-3">
                            <label for="email" class="form-label">Email</label>
                            <input id="email" type="email" class="form-control" :class="{ 'is-invalid': errors.email }" v-model="form.email">
                            <div class="invalid-feedback">{{ errors.email?.[0] }}</div>
                        </div>

                        <div class="mb-3">
                            <label for="password" class="form-label">Password</label>
                            <input id="password" type="password" class="form-control" :class="{ 'is-invalid': errors.password }" v-model="form.password">
                            <div class="invalid-feedback">{{ errors.password?.[0] }}</div>
                        </div>

                        <button type="submit" class="btn btn-primary w-100" :disabled="loading">Register</button>
                    </form>

                    <p class="text-center small mt-3 mb-0">
                        Already have an account? <router-link to="/login">Login here</router-link>
                    </p>
                </div>
            </div>
        </div>
    </div>
</template>