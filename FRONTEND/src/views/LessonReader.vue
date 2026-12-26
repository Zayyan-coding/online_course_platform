<script setup>
import { ref, computed, onMounted } from 'vue'
import { useRoute } from 'vue-router'
import api from '../api'

const route = useRoute()
const enrollmentId = route.params.enrollmentId

const info = ref(null)
const lesson = ref(null)
const galat = ref('')
const proses = ref(false)

const semuaLesson = computed(() => {
    if (!info.value) return []
    return info.value.sections.flatMap((s) => s.lessons)
})

async function ambilInfo() {
    const res = await api.get('/enrollments/' + enrollmentId + '/lessons')
    info.value = res.data.data
}

async function bukaLesson(id) {
    galat.value = ''
    try {
        const res = await api.get('/enrollments/' + enrollmentId + '/lessons/' + id)
        lesson.value = res.data.data
    } catch (e) {
        galat.value = e.response?.data?.message || 'Something went wrong'
    }
}

onMounted(async () => {
    try {
        await ambilInfo()
        const awal = semuaLesson.value.find((l) => !l.is_completed) || semuaLesson.value[0]
        if (awal) await bukaLesson(awal.id)
    } catch (e) {
      galat.value = e.response?.data?.message || 'Something went wrong'
    }
})

async function tandaiSelesai() {
    proses.value = true
    galat.value = ''
    try {
        await api.post('/enrollments/' + enrollmentId + '/lessons/' + lesson.value.id + '/complete')
        lesson.value.is_completed = true
        await ambilInfo() 
    } catch (e) {
        galat.value = e.response?.data?.message || 'Something went wrong'
    } finally {
        proses.value = false
    }
}
</script>

<template>
    <div class="d-flex flex-column vh-100">
        <div class="bg-primary px-3 py-3">
            <router-link to="/dashboard" class="text-white text-decoration-none">← Back to Dashboard</router-link>
        </div>

        <div v-if="!info && galat" class="container mt-4">
            <div class="alert alert-danger">{{ galat }}</div>
        </div>

        <div v-else-if="info" class="d-flex flex-grow-1 overflow-hidden">

            <aside class="border-end bg-white overflow-auto p-3" style="width: 300px; flex-shrink: 0">
                <div class="fw-semibold">{{ info.course.title }}</div>
                <div class="small text-muted mb-2">{{ info.course.author }}</div>

                <div class="d-flex align-items-center gap-2 mb-3">
                    <div class="progress flex-grow-1" style="height: 8px">
                        <div class="progress-bar bg-success" :style="{ width: info.progress_percentage + '%'}"></div>
                    </div>
                    <span class="small fw-semibold text-nowrap">{{ info.completed_lessons }}/{{ info.total_lessons }} lessons</span>
                </div>

                <div v-for="s in info.sections" :key="s.id" class="mb-3">
                    <div class="small fw-semibold text-muted mb-1">▼ {{ s.title }}</div>
                    <div class="list-group list-group-flush">
                        <button
                         v-for="l in s.lessons"
                         :key="l.id"
                         type="button"
                         class="list-group-item list-group-item-action small border-0 px-2"
                         :class="{ active: lesson && lesson.id === l.id }"
                         @click="bukaLesson(l.id)"
                        >
                         <i v-if="l.is_completed" class="bi bi-check-circle-fill text-success"></i>
                         <i v-else class="bi bi-circle"></i>
                         {{ l.title }}
                        </button>
                    </div>
                </div>
            </aside>

            <main class="flex-grow-1 d-flex flex-column bg-light overflow-hidden">
                <div class="flex-grow-1 overflow-auto p-4">
                    <div v-if="galat" class="alert alert-danger">{{ galat }}</div>

                    <div v-if="lesson">
                        <div class="small text-muted">{{ lesson.section.title }}</div>
                        <h3>{{ lesson.title }}</h3>
                        <hr>
                        <div v-html="lesson.content"></div>
                    </div>
                </div>

                <div v-if="lesson" class="border-top bg-white p-3 d-flex justify-content-between align-items-center">
                    <button
                     type="button"
                     class="btn btn-outline-primary btn-sm"
                     :disabled="!lesson.prev_lesson_id"
                     @click="bukaLesson(lesson.prev_lesson_id)"
                    >&lt; Previous Lesson</button>

                    <span v-if="lesson.is_completed" class="text-success">✓ Lesson completed</span>
                    <button v-else type="button" class="btn btn-success btn-sm" :disabled="proses" @click="tandaiSelesai">
                         ✓ Mark as Completed
                    </button>

                    <button
                      type="button"
                      class="btn btn-primary btn-sm"
                      :disabled="!lesson.next_lesson_id || !lesson.is_completed"
                      @click="bukaLesson(lesson.next_lesson_id)"
                    >Next Lesson &gt;</button>
                </div>
            </main>
        </div>
    </div>
</template>