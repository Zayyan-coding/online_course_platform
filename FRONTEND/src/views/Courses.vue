<script setup>
import { ref, onMounted } from 'vue'
import api from '../api'
import { rupiah } from '../format'

const courses = ref([])
const cari = ref('')
const kategori = ref('')
const pesan = ref('')
const galat = ref('')

async function ambilData() {
    const params = {}
    if (cari.value) params.search = cari.value
    if (kategori.value) params.category = kategori.value

    try {
        const res = await api.get('/courses', {params})
        courses.value = res.data.data.courses
    } catch (e) {
        galat.value = e.response?.data?.message || 'Failed to load courses'
    }
}

onMounted(ambilData)

function filter() {
    pesan.value = ''
    galat.value = ''
    ambilData()
}

async function enroll(course) {
    pesan.value = ''
    galat.value = ''
    try {
        const res = await api.post('/enrollments', { course_id: course.id })
        pesan.value =  res.data.message
        await ambilData()
    } catch (e) {
        galat.value = e.response?.data?.message || 'Something went wrong'
    }
    window.scrollTo(0, 0)
}
</script>

<template>
    <div class="container py-4">
        <h4 class="mb-3">Courses</h4>

        <div v-if="pesan" class="alert alert-success">{{ pesan }}</div>
        <div v-if="galat" class="alert alert-danger">{{ galat }}</div>

        <form class="card card-body mb-4" @submit.prevent="filter">
            <div class="row g-2">
                <div class="col-md-6">
                    <label for="search" class="visually-hidden">Search</label>
                    <input id="search" type="text" class="form-control" placeholder="Search title or author..." v-model="cari">
                </div>
                <div class="col-md-4">
                    <label for="category" class="visually-hidden">Category</label>
                    <select id="category" class="form-select" v-model="kategori">
                        <option value="">All Categories</option>
                        <option value="programming">programming</option>
                        <option value="marketing">marketing</option>
                        <option value="design">design</option>
                        <option value="business">business</option>
                    </select>
                </div>
                <div class="col-md-2 d-grid">
                    <button type="submit" class="btn btn-primary">Filter</button>
                </div>
            </div>
        </form>

        <div class="row row-cols-1 row-cols-md-3 g-3">
            <div class="col" v-for="c in courses" :key="c.id">
                <div class="card h-100">
                    <div class="card-body">
                        <h6 class="mb-1">{{ c.title }}</h6>
                        <div class="small text-muted mb-2">{{ c.author }}</div>
                        <span class="badge bg-secondary mb-2">{{ c.category }}</span>

                        <div class="small mb-1">
                            <span v-if="c.average_rating !== null">
                                 ★ {{ Number(c.average_rating).toFixed(1)  }} ({{ c.total_reviews }} review)
                            </span>
                            <span v-else class="text-muted">No reviews yet</span>
                        </div>

                        <div class="fw-bold text-primary">{{ rupiah(c.price) }}</div>
                        <div class="small">{{ c.total_lessons }} lessons</div>
                        <div class="small fw-semibold" :class="c.quota > 0 ? 'text-success' : 'text-danger'">
                            Quota: {{ c.quota }}
                        </div>
                    </div>
                    <div class="card-footer bg-white d-flex gap-2">
                        <router-link :to="'/courses/' + c.id" class="btn btn-outline-primary btn-sm flex-fill">Detail</router-link>
                        <button v-if="c.quota > 0" type="button" class="btn btn-primary btn-sm flex-fill" @click="enroll(c)">Enroll</button>
                        <button v-else type="button" class="btn btn-secondary btn-sm flex-fill" disabled>Full</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>