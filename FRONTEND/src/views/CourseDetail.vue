<script setup>
import { ref, onMounted } from 'vue'
import { useRoute } from 'vue-router'
import api from '../api'
import { rupiah, tanggal } from '../format'

const route = useRoute()
const course = ref(null)
const pesan = ref('')
const galat = ref('')

async function ambilData() {
    try {
        const res = await api.get('/courses/' + route.params.id)
        course.value = res.data.data
    } catch (e) {
        galat.value = e.response?.data?.message || 'Failed to load course'
    }
}

onMounted(ambilData)

async function enroll() {
    pesan.value = ''
    galat.value = ''
    try {
        const res = await api.post('/enrollments', { course_id: course.value.id })
        pesan.value = res.data.message
        await ambilData()
    } catch (e) {
        galat.value = e.response?.data?.message || 'Something went wrong'
    }
}

function bintang(n) {
    return '★'.repeat(n) + '☆'.repeat(5-n)
}
</script>

<template>
    <div class="container py-4">
        <h4 class="mb-3">Course Detail</h4>

        <div v-if="pesan" class="alert alert-success">{{ pesan }}</div>
        <div v-if="galat" class="alert alert-danger">{{ galat }}</div>

        <div v-if="course" class="row g-4">
            <div class="col-md-8">
                <h4>{{ course.title }}</h4>
                <div class="small text-muted mb-2">{{ course.author }}</div>
                <p>{{ course.description }}</p>

                <h5 class="mt-4">Lessons</h5>
                <div class="card mb-3" v-for="s in course.sections" :key="s.id">
                    <div class="card-header d-flex justify-content-between">
                        <strong>{{ s.title }}</strong>
                        <span class="badge bg-primary">{{ s.lessons.length }} lessons</span>
                    </div>
                    <ul class="list-group list-group-flush">
                        <li class="list-group-item small" v-for="(l, i) in s.lessons" :key="l.id">
                            {{ i + 1 }}. {{ l.title }}
                        </li>
                    </ul>
                </div>

                <h5 class="mt-4">Review</h5>
                <p v-if="course.reviews.length === 0" class="text-muted">No reviews yet</p>
                <div class="card mb-2" v-for="r in course.reviews" :key="r.id">
                    <div class="card-body py-2">
                        <div class="d-flex justify-content-between">
                            <strong>{{ r.user.name }}</strong>
                            <span class="text-warning">{{ bintang(r.rating) }}</span>
                        </div>
                        <div>{{ r.comment }}</div>
                        <div class="small text-muted">{{ tanggal(r.created_at) }}</div>
                    </div>
                </div>
            </div>
            
            <div class="col-md-4">
                <div class="card">
                    <div class="card-body">
                        <h5 class="text-primary">{{ rupiah(course.price) }}</h5>
                        <div class="small">Category: {{ course.category }}</div>
                        <div class="small">Quota: {{ course.quota }}</div>
                        <div class="small">{{ course.total_lessons }} lessons</div>
                        <div class="small">
                            Prerequisite: {{ course.prerequisite_course ? course.prerequisite_course.title : 'None' }}
                        </div>
                        <div class="small mb-3">
                            Rating:
                            <span v-if="course.average_rating !== null">
                                {{ Number(course.average_rating).toFixed(1) }} ({{ course.total_reviews }} review)
                            </span>
                            <span v-else>No reviews yet</span>
                        </div>

                        <div class="d-grid">
                            <button v-if="course.quota > 0" type="button" class="btn btn-primary" @click="enroll">Enroll</button>
                            <button v-else type="button" class="btn btn-secondary" disabled>Full</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>