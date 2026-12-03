<script setup>
// Informasi Menginap: isi mengikuti aturan yang sudah berjalan di sistem
// (jam check-in/out, pembayaran Midtrans, pembatalan pending/confirmed).
const items = [
    {
        title: 'Check-in',
        value: '14:00 WIB',
        text: 'Kamar siap ditempati mulai pukul 14:00. Permintaan early check-in dapat ditulis pada catatan reservasi.',
        tone: 'amber',
        icon: 'M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4M10 17l5-5-5-5M15 12H3',
    },
    {
        title: 'Check-out',
        value: '12:00 WIB',
        text: 'Check-out paling lambat pukul 12:00. Reservasi yang melewati batas ini akan di-check-out otomatis oleh sistem.',
        tone: 'rose',
        icon: 'M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9',
    },
    {
        title: 'Pemesanan',
        value: 'Perlu akun tamu',
        text: 'Katalog bebas dilihat. Untuk memesan, masuk atau daftar sebagai tamu. Unit yang dipilih langsung terkunci di tanggal tersebut.',
        tone: 'sky',
        icon: 'M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2M12 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8z',
    },
    {
        title: 'Pembayaran',
        value: 'Online',
        text: 'Setelah reservasi dibuat, pembayaran dilakukan secara online lewat halaman detail reservasi dan statusnya tercatat otomatis.',
        tone: 'emerald',
        icon: 'M3 7h18v12H3zM3 11h18M7 15h3',
    },
    {
        title: 'Pembatalan',
        value: 'Pending & Confirmed',
        text: 'Reservasi dapat dibatalkan dari halaman detail selama statusnya masih Pending atau Confirmed.',
        tone: 'stone',
        icon: 'M12 22a10 10 0 1 0 0-20 10 10 0 0 0 0 20zM15 9l-6 6M9 9l6 6',
    },
    {
        title: 'Bantuan',
        value: 'Concierge 24 jam',
        text: 'Resepsionis siap membantu kebutuhan tambahan selama Anda menginap, kapan pun dibutuhkan.',
        tone: 'violet',
        icon: 'M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z',
    },
];

const tones = {
    amber: 'bg-amber-300/15 text-amber-200 border-amber-300/30',
    rose: 'bg-rose-300/15 text-rose-200 border-rose-300/30',
    sky: 'bg-sky-300/15 text-sky-200 border-sky-300/30',
    emerald: 'bg-emerald-300/15 text-emerald-200 border-emerald-300/30',
    stone: 'bg-stone-300/15 text-stone-200 border-stone-300/30',
    violet: 'bg-violet-300/15 text-violet-200 border-violet-300/30',
};
</script>

<template>
    <section id="informasi-menginap" class="scroll-mt-20 bg-[#3a2c22] border-t border-amber-200/10">
        <div class="stay-wrap py-20 lg:py-24">
            <div class="max-w-3xl">
                <p class="text-xs font-semibold uppercase tracking-[0.22em] text-amber-300">Sebelum Memesan</p>
                <h2 class="font-editorial text-4xl sm:text-5xl mt-2 leading-tight text-amber-50">Informasi Menginap</h2>
                <p class="mt-3 text-[15px] leading-relaxed text-stone-300">
                    Hal-hal yang perlu Anda ketahui sebelum memilih kamar, mulai dari jam menginap sampai pembayaran dan pembatalan.
                </p>
            </div>

            <div class="mt-10 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                <div
                    v-for="item in items"
                    :key="item.title"
                    class="rounded-2xl bg-white/[0.06] ring-1 ring-white/10 p-6 hover:ring-amber-200/30 transition"
                >
                    <div class="flex items-center gap-3">
                        <span class="w-11 h-11 rounded-xl border flex items-center justify-center shrink-0" :class="tones[item.tone]">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
                                <path :d="item.icon" />
                            </svg>
                        </span>
                        <div class="min-w-0">
                            <p class="text-[11px] font-semibold uppercase tracking-[0.16em] text-stone-400">{{ item.title }}</p>
                            <p class="font-editorial text-2xl leading-tight text-amber-50">{{ item.value }}</p>
                        </div>
                    </div>
                    <p class="mt-4 text-[13px] leading-relaxed text-stone-300">{{ item.text }}</p>
                </div>
            </div>
        </div>
    </section>
</template>

<style scoped>
.stay-wrap {
    width: 100%;
    padding-left: clamp(1.25rem, 4vw, 4.5rem);
    padding-right: clamp(1.25rem, 4vw, 4.5rem);
}
</style>
