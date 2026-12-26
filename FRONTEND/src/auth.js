import { reactive } from "vue"

export const auth = reactive({
    token: localStorage.getItem('token'),
    user: JSON.parse(localStorage.getItem('user') || 'null'),
})

export const flash = reactive ({ message: '' })

export function setAuth(token, user) {
    auth.token = token
    auth.user = user
    localStorage.setItem('token', token)
    localStorage.setItem('user', JSON.stringify(user))
}

export function clearAuth() {
    auth.token = null
    auth.user = null
    localStorage.removeItem('token')
    localStorage.removeItem('user')
}