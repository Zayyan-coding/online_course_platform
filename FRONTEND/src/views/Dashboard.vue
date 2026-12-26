<script setup>
import { ref, computed, onMounted } from 'vue'
import api from '../api'
import { rupiah, tanggal } from '../format'

const semua = ref([])
const pesan = ref('')
const galat = ref('')

const modal = ref('')
const dipilih = ref(null)
const galatModal = ref('')
const proses = ref(false)

const rating = ref('')
const komentar = ref('')
const galatRating = ref('')

const aktif = computed(() => semua.value.filter((e) => e.status === 'active'))
const riwayat = computed(() => semua.value.filter((e) => e.status !== 'active'))

async function ambilData() {
    try {
        const res = await api.get('/enrollments')
        semua.value = res.data.data.enrollments
    } catch (e) {
        galat.value = e.response?.data?.message || 'Failed to load data'
    }
}

onMounted(ambilData)

function bukaModal(jenis, enrollment) {
    dipilih.value = enrollment
    modal.value = jenis
    galatModal.value = ''
    galatRating.value = ''
    rating.value = ''
    komentar.value = ''
}

function tutupModal() {
    modal.value = ''
    dipilih.value = null
}

async function selesaikan() {
    proses.value = true
    galatModal.value = ''
    try {
        const res = await api.post('/enrollments/' + dipilih.value.id + '/complete')
        pesan.value = res.data.message
        galat.value = ''
        tutupModal()
        await ambilData()
    } catch (e) {
        galatModal.value = e.response?.data?.message || 'Something went wrong'
    } finally {
        proses.value = false
    }
}

async function lepas() {
    proses.value = true
    galatModal.value = ''
    try {
        const res = await api.post('/enrollments/' + dipilih.value.id + '/drop')
        pesan.value = res.data.message + '. Refund: ' + rupiah(res.data.data.refund)
        galat.value = ''
        tutupModal()
        await ambilData()
    } catch (e) {
        galatModal.value = e.response?.data?.message || 'Something went wrong'
    } finally {
        proses.value = false
    }
}

async function kirimReview() {
    proses.value = true
    galatModal.value = ''
    galatRating.value = ''
    try {
        const res = await api.post('/courses/' + dipilih.value.course.id + '/reviews', {
            rating: rating.value,
            comment: komentar.value,
        })
        pesan.value = res.data.message
        galat.value = ''
        tutupModal()
        await ambilData()
    } catch (e) {
        const body = e.response?.data
        if (body?.errors) {
            galatRating.value = body.errors.rating?.[0] || ''
        } else {
            galatModal.value = body?.message || 'Something went wrong'
        } 
    } finally {
        proses.value = false
    }
}
</script>

<template>
    <div class="container py-4">
        <h4 class="mb-3">Dashboard</h4>

        <div v-if="pesan" class="alert alert-success">{{ pesan }}</div>
        <div v-if="galat" class="alert alert-danger">{{ galat }}</div>

        <div class="card mb-4">
            <div class="card-header d-flex justify-content-between">
                <span>Active Courses</span>
                <span class="badge bg-primary">{{ aktif.length }}</span>
            </div>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Course</th>
                            <th>Author</th>
                            <th>Enrolled Date</th>
                            <th>Progress</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="e in aktif" :key="e.id">
                            <td>{{ e.course.title }}</td>
                            <td>{{ e.course.author }}</td>
                            <td>{{ tanggal(e.enrolled_at) }}</td>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <div class="progress" style="width: 100px">
                                        <div class="progress-bar" :style="{ width: e.progress_percentage + '%' }"></div>
                                    </div>
                                    <span class="small">
                                        {{ e.completed_lessons }}/{{ e.course.total_lessons }} lessons ({{ e.progress_percentage }}%)
                                    </span>
                                </div>
                            </td>
                            <td class="text-nowrap">
                                <router-link :to="'/learn/' + e.id" class="btn btn-info btn-sm text-white">Read Lessons</router-link>
                                <button
                                  type="button"
                                  class=" btn btn-success btn-sm ms-1"
                                  :disabled="e.completed_lessons < e.course.total_lessons"
                                  @click="bukaModal('complete', e)"
                                >Complete</button>
                                <button type="button" class="btn btn-danger btn-sm ms-1" @click="bukaModal('drop', e)">Drop</button>
                            </td>
                        </tr>
                        <tr v-if="aktif.length === 0 ">
                            <td colspan="5" class="text-center text-muted">No active courses</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card">
            <div class="card-header">Course History</div>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Course</th>
                            <th>Author</th>
                            <th>Enrolled Date</th>
                            <th>End Date</th>
                            <th>Status</th>
                            <th>Refund</th>
                            <th>Review</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="e in riwayat" :key="e.id">
                            <td>{{ e.course.title }}</td>
                            <td>{{ e.course.author }}</td>
                            <td>{{ tanggal(e.enrolled_at) }}</td>
                            <td>{{ tanggal(e.completed_at || e.dropped_at) }}</td>
                            <td>
                                <span class="badge" :class="e.status === 'completed' ? 'bg-success' : 'bg-secondary'">
                                    {{ e.status === 'completed' ? 'Completed' : 'Dropped' }}
                                </span>
                            </td>
                            <td>{{ rupiah(e.refund) }}</td>
                            <td>
                                <span v-if="e.status !== 'completed'">-</span>
                                <span v-else-if="e.is_reviewed" class="text-muted">Reviewed</span>
                                <button v-else type="button" class="btn btn-outline-primary btn-sm" @click="bukaModal('review', e)">
                                    Write Review
                                </button>
                            </td>
                        </tr>
                        <tr v-if="riwayat.length === 0">
                            <td colspan="7" class="text-center text-muted">No course history</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div v-if="modal" class="modal d-block" tabindex="-1" style="background: rgba(0, 0, 0, 0.5)">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">

                    <template v-if="modal === 'complete'">
                        <div class="modal-header">
                            <h5 class="modal-title">Confirm Completion</h5>
                            <button type="button" class="btn-close" aria-label="Close" @click="tutupModal"></button>
                        </div>
                        <div class="modal-body">
                            <div v-if="galatModal" class="alert alert-danger py-2">{{ galatModal }}</div>
                            <p class="mb-1">Are you sure you want to complete <strong>{{ dipilih.course.title }}</strong>?</p>
                            <p class="small text-muted mb-0">After completing it, you can review this course.</p>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" @click="tutupModal">Cancel</button>
                            <button type="button" class="btn btn-success" :disabled="proses" @click="selesaikan">Complete Course</button>
                        </div>
                    </template>

                    <template v-if="modal === 'drop'">
                        <div class="modal-header">
                            <h5 class="modal-title">Confirm Drop</h5>
                            <button type="button" class="btn-close" aria-label="Close" @click="tutupModal"></button>
                        </div>
                        <div class="modal-body">
                            <div v-if="galatModal" class="alert alert-danger py-2">{{ galatModal }}</div>
                            <p>Are you sure you want to drop <strong>{{ dipilih.course.title }}</strong>?</p>
                            <div class="alert alert-info py-2 small mb-0">
                                You get a 50% refund if you drop within 7 days of enrolling and have completed less than 20% of
                                the lessons. Otherwise there is no refund.
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" @click="tutupModal">Cancel</button>
                            <button type="button" class="btn btn-danger" :disabled="proses" @click="lepas">Drop Course</button>
                        </div>
                    </template>

                    <template v-if="modal === 'review'">
                        <div class="modal-header">
                            <h5 class="modal-title">Write a Review</h5>
                            <button type="button" class="btn-close" aria-label="Close" @click="tutupModal"></button>
                        </div>
                        <div class="modal-body">
                            <div v-if="galatModal" class="alert alert-danger py-2">{{ galatModal }}</div>
                            <p class="small">Course: <strong>{{ dipilih.course.title }}</strong></p>

                            <div class="mb-3">
                                <label for="rating" class="form-label">Rating</label>
                                <select id="rating" class="form-select" :class="{ 'is-invalid': galatRating }" v-model="rating">
                                    <option value="">Choose a rating</option>
                                    <option v-for="n in 5" :key="n" :value="n">{{ n }}</option>
                                </select>
                                <div class="invalid-feedback">{{ galatRating }}</div>
                            </div>

                            <div class="mb-3">
                                <label for="comment" class="form-label">Comment</label>
                                <textarea id="comment" class="form-control" rows="3" placeholder="Share your experience (optional)" v-model="komentar"></textarea>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" @click="tutupModal">Cancel</button>
                            <button type="button" class="btn btn-primary" :disabled="proses" @click="kirimReview">Submit Review</button>
                        </div>
                    </template>

                </div>
            </div>
        </div>
    </div>
</template>