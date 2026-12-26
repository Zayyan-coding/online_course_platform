<script setup>
import { ref, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import api from '../api'
import { setAuth, flash } from '../auth'

const router = useRouter()
const form = ref({ email: '', password: '' })
const errors = ref({})
const pesanError = ref('')
const pesanSukses = ref('')
const loading = ref(false)

onMounted(() => {
    pesanSukses.value = flash.message
    flash.message = ''
})

async function login() {
    errors.value = {}
    pesanError.value = ''
    pesanSukses.value = ''
    loading.value = true
    try {
        const res = await api.post('/login', form.value)
        const d = res.data.data
        setAuth(d.token, { id: d.id, name: d.name, email: d.email, role: d.role })
        router.push('/dashboard')
    } catch (e) {
        const body = e.response?.data
        if (body?.errors) {
            errors.value = body.errors
        } else {
            pesanError.value = body?.message || 'Something went wrong'
        }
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
                    <h5 class="text-center mb-3">Login</h5>

                    <div v-if="pesanSukses" class="alert alert-success py-2">{{ pesanSukses }}</div>
                    <div v-if="pesanError" class="alert alert-danger py-2">{{ pesanError }}</div>

                    <form @submit.prevent="login" novalidate>
                        <div class="mb-3">
                            <label for="email" class="form-label">Email</label>
                            <input id="email" type="email" class="form-control" :class="{ 'is-invalid': errors.email }" v-model="form.email" placeholder="email@mail.com">
                            <div class="invalid-feedback">{{ errors.email?.[0] }}</div>
                        </div>

                        <div class="mb-3">
                            <label for="password" class="form-label">Password</label>
                            <input id="password" type="password" class="form-control" :class="{ 'is-invalid': errors.password }" v-model="form.password" placeholder="Password">
                            <div class="invalid-feedback">{{ errors.password?.[0] }}</div>
                        </div>

                        <button type="submit" class="btn btn-primary w-100" :disabled="loading">Login</button>
                    </form>

                    <p class="text-center small mt-3 mb-0">
                        Don't have an account? <router-link to="/register">Register here</router-link>
                    </p>
                </div>
            </div>
        </div>
    </div>
</template>