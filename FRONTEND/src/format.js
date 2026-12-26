export function rupiah(angka) {
    return 'Rp ' + String(angka).replace(/\B(?=(\d{3})+(?!\d))/g, '.')
}

const namaBulan = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec']

export function tanggal(teks) {
    if (!teks) return '-'
    const [thn, bln, hari] = teks.split('-')
    return Number(hari) + ' ' + namaBulan[Number(bln) - 1] + ' ' + thn
}