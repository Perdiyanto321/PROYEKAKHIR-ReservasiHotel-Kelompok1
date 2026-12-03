<script setup>
import { computed, onMounted, onUnmounted, ref } from 'vue';
import { usePage } from '@inertiajs/vue3';

const props = defineProps({
    roomTypes: { type: Array, default: () => [] },
});

const page = usePage();
const authUser = computed(() => page.props.auth?.user || null);

/*
 * FOTO HOTEL
 * Taruh foto hotel (lobi / bangunan) di: public/images/hotel/hero.jpg
 * Jika file itu belum ada, halaman memakai foto kamar lokal sebagai cadangan.
 */
const heroPhoto = '/images/hotel/hero.jpg';
const aboutPhoto = '/images/hotel/lobby.jpg';
const roomImg = '/images/rooms/svara-room.jpg';
const fallbackImg = roomImg;
const roomFallbackImg = roomImg;

/*
 * CERITA HOTEL (contoh teks, silakan sesuaikan dengan data hotel Anda)
 */
const about = {
    since: 2015,
    story: [
        'Svara Hotel & Suites bermula dari sebuah penginapan kecil bernuansa keluarga yang dibuka pada tahun 2015. Kami ingin tamu merasa seperti pulang ke rumah: tenang, bersih, dan dilayani dengan ramah.',
        'Seiring waktu, kami menata ulang kamar demi kamar dengan bahan hangat, pencahayaan lembut, dan perabot yang nyaman. Tujuannya sederhana, supaya tamu bisa benar-benar beristirahat, baik saat bekerja maupun berlibur.',
        'Hari ini Svara melayani tamu dari berbagai kota. Pemesanan dilakukan secara online, dan tim resepsionis kami tetap siap membantu langsung selama 24 jam.',
    ],
};

const menuOpen = ref(false);
const scrolled = ref(false);
const onScroll = () => {
    scrolled.value = window.scrollY > 24;
};
onMounted(() => {
    onScroll();
    window.addEventListener('scroll', onScroll, { passive: true });
});
onUnmounted(() => window.removeEventListener('scroll', onScroll));

const suites = computed(() =>
    props.roomTypes.map((type) => {
        const rooms = Array.isArray(type.rooms) ? type.rooms : [];
        return {
            id: type.id,
            name: type.name,
            rate: Number(type.nightly_rate ?? type.base_price ?? 0),
            capacity: Number(type.capacity || 2),
            cover_url: type.photo_url || roomImg,
            available_count: typeof type.rooms_count === 'number' ? type.rooms_count : rooms.length,
            first_room_id: rooms[0]?.id || null,
            facilities: Array.isArray(type.facilities) ? type.facilities.map((f) => f.name) : [],
        };
    })
);

// Landing hanya menampilkan 3 tipe kamar. Seluruhnya ada di halaman katalog (/explore).
const featured = computed(() => suites.value.slice(0, 3));

const formatRupiah = (value) => 'Rp ' + Math.round(Number(value || 0)).toLocaleString('id-ID');

const swapTo = (src) => (event) => {
    event.target.onerror = null;
    event.target.src = src;
};

// Belum login -> middleware 'auth' mengalihkan ke login, lalu kembali ke form reservasi.
const bookingUrl = (suite) =>
    suite.first_room_id ? `/reservations/create?room_id=${suite.first_room_id}` : '/reservations/create';

const detailUrl = (suite) => `/explore?room=${suite.id}`;
</script>

<template>
    <div class="min-h-screen flex flex-col bg-[#181512] text-stone-100">
        <!-- NAVIGASI (gelap solid, gaya footer) -->
        <header class="sticky top-0 z-40 bg-[#0f0d0b] border-b border-white/10">
            <div class="svara-wrap h-[72px] flex items-center justify-between gap-4">
                <a href="/" class="flex items-center gap-3 shrink-0">
                    <span class="w-9 h-9 rounded-lg bg-amber-200/10 border border-amber-300/50 text-amber-200 font-editorial text-xl flex items-center justify-center">S</span>
                    <span class="font-editorial text-[22px] leading-none text-amber-50">Svara Hotel &amp; Suites</span>
                </a>

                <nav class="hidden md:flex items-center gap-10 text-sm font-semibold text-stone-100">
                    <a href="#beranda" class="py-2 border-b-2 border-transparent hover:text-amber-300 hover:border-amber-300/70 transition">Beranda</a>
                    <a href="#katalog" class="py-2 border-b-2 border-transparent hover:text-amber-300 hover:border-amber-300/70 transition">Katalog Kamar</a>
                    <a href="#tentang" class="py-2 border-b-2 border-transparent hover:text-amber-300 hover:border-amber-300/70 transition">Tentang Hotel</a>
                </nav>

                <div class="flex items-center gap-2 shrink-0">
                    <a v-if="authUser" href="/dashboard" class="svara-btn svara-btn-gold hidden md:inline-flex">Dashboard</a>
                    <a v-else href="/login" class="svara-btn svara-btn-gold hidden md:inline-flex">Masuk</a>

                    <button
                        type="button"
                        class="md:hidden p-2 rounded-lg border border-white/30 text-white"
                        :aria-expanded="menuOpen"
                        aria-label="Buka menu"
                        @click="menuOpen = !menuOpen"
                    >
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path v-if="!menuOpen" stroke-linecap="round" d="M4 7h16M4 12h16M4 17h16" />
                            <path v-else stroke-linecap="round" d="M6 6l12 12M18 6L6 18" />
                        </svg>
                    </button>
                </div>
            </div>

            <div v-if="menuOpen" class="md:hidden border-t border-white/10">
                <div class="svara-wrap py-3 flex flex-col text-sm font-semibold text-stone-100">
                    <a href="#beranda" class="py-2.5" @click="menuOpen = false">Beranda</a>
                    <a href="#katalog" class="py-2.5" @click="menuOpen = false">Katalog Kamar</a>
                    <a href="#tentang" class="py-2.5" @click="menuOpen = false">Tentang Hotel</a>
                    <a v-if="authUser" href="/dashboard" class="py-2.5 text-amber-300">Dashboard</a>
                    <a v-else href="/login" class="py-2.5 text-amber-300">Masuk</a>
                </div>
            </div>
        </header>

        <!-- BERANDA: HERO -->
        <section id="beranda" class="relative min-h-[calc(100vh-72px)] flex items-end bg-[#0f0d0b] overflow-hidden scroll-mt-[72px]">
            <img :src="heroPhoto" alt="Svara Hotel &amp; Suites" class="absolute inset-0 w-full h-full object-cover" @error="swapTo(fallbackImg)($event)" />
            <div class="absolute inset-0 bg-gradient-to-t from-[#0f0d0b] via-[#0f0d0b]/40 to-transparent"></div>
            <div class="absolute inset-0 bg-gradient-to-r from-[#0f0d0b]/75 via-[#0f0d0b]/20 to-transparent"></div>

            <div class="svara-wrap relative z-10 w-full pb-16 sm:pb-24 pt-32">
                <p class="text-xs font-semibold uppercase tracking-[0.3em] text-amber-300">Svara Hotel &amp; Suites</p>
                <h1 class="font-editorial text-[3rem] sm:text-7xl lg:text-[5.75rem] leading-[1.02] mt-5 text-white max-w-4xl">
                    Selamat Datang di Svara Hotel &amp; Suites
                </h1>
                <p class="mt-6 text-base sm:text-lg leading-relaxed text-stone-200 max-w-xl">
                    Tempat menginap yang tenang dan hangat untuk perjalanan bisnis maupun liburan keluarga.
                    Pilih kamar yang sesuai, lihat fasilitasnya, lalu pesan langsung secara online.
                </p>
            </div>
        </section>

        <!-- KATALOG KAMAR -->
        <section id="katalog" class="bg-[#181512] scroll-mt-[72px]">
            <div class="svara-wrap py-20 lg:py-28">
                <div class="flex flex-wrap items-end justify-between gap-5 mb-12">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-[0.25em] text-amber-400">Pilihan Kamar</p>
                        <h2 class="font-editorial text-5xl sm:text-6xl mt-3 text-amber-50 leading-tight">Katalog Kamar</h2>
                    </div>
                    <a href="/explore" class="svara-btn svara-btn-outline">Lihat Informasi Lain &rarr;</a>
                </div>

                <div v-if="featured.length === 0" class="rounded-2xl border border-dashed border-stone-600 p-12 text-center text-sm text-stone-400">
                    Belum ada tipe kamar yang tersedia saat ini.
                </div>

                <div v-else class="grid gap-7 md:grid-cols-2 xl:grid-cols-3">
                    <article
                        v-for="suite in featured"
                        :key="suite.id"
                        class="group flex flex-col rounded-[1.75rem] overflow-hidden bg-[#231d18] ring-1 ring-white/10 hover:ring-amber-300/40 shadow-2xl shadow-black/40 transition"
                    >
                        <div class="relative aspect-[4/3] bg-stone-800 overflow-hidden">
                            <img
                                :src="suite.cover_url"
                                :alt="suite.name"
                                class="w-full h-full object-cover object-[center_62%] group-hover:scale-105 transition-transform duration-700"
                                @error="swapTo(roomFallbackImg)($event)"
                            />
                            <div class="absolute inset-0 bg-gradient-to-t from-[#231d18] via-black/10 to-transparent"></div>

                            <span
                                class="absolute top-4 left-4 px-3 py-1 rounded-full text-[10px] font-semibold uppercase tracking-wider tabular-nums backdrop-blur"
                                :class="suite.available_count > 0 ? 'bg-emerald-950/85 text-emerald-200' : 'bg-rose-950/85 text-rose-200'"
                            >
                                {{ suite.available_count > 0 ? `Tersedia ${suite.available_count} Unit` : 'Penuh Sementara' }}
                            </span>
                            <span class="absolute top-4 right-4 px-3 py-1 rounded-full bg-black/55 backdrop-blur text-amber-50 text-[11px] font-semibold tabular-nums border border-white/15">
                                Maks. {{ suite.capacity }} Tamu
                            </span>

                            <h3 class="absolute bottom-4 left-6 right-6 font-editorial text-[2rem] leading-tight text-white">{{ suite.name }}</h3>
                        </div>

                        <div class="p-6 flex flex-col flex-1">
                            <div class="flex flex-wrap gap-1.5 min-h-[3.75rem] content-start">
                                <span
                                    v-for="fac in suite.facilities.slice(0, 4)"
                                    :key="fac"
                                    class="px-2.5 py-1 rounded-full border border-amber-200/20 bg-amber-200/10 text-[11px] font-semibold text-amber-100"
                                >{{ fac }}</span>
                                <span
                                    v-if="suite.facilities.length > 4"
                                    class="px-2.5 py-1 rounded-full bg-white/5 border border-white/10 text-[11px] font-semibold text-stone-300"
                                >+{{ suite.facilities.length - 4 }} lainnya</span>
                            </div>

                            <div class="mt-5 pt-5 border-t border-white/10 flex items-end justify-between gap-3 tabular-nums">
                                <div>
                                    <p class="text-[11px] uppercase tracking-[0.16em] text-stone-400">Mulai dari</p>
                                    <p class="font-editorial text-4xl leading-none mt-1 text-amber-200">{{ formatRupiah(suite.rate) }}</p>
                                </div>
                                <p class="text-xs text-stone-400 pb-1">/ malam</p>
                            </div>

                            <div class="mt-auto pt-6 grid grid-cols-2 gap-2.5">
                                <a :href="detailUrl(suite)" class="svara-btn svara-btn-ghost justify-center">Lihat Detail</a>
                                <a
                                    :href="bookingUrl(suite)"
                                    class="svara-btn svara-btn-gold justify-center"
                                    :class="suite.available_count === 0 ? 'pointer-events-none opacity-45' : ''"
                                >{{ suite.available_count > 0 ? 'Pesan Sekarang' : 'Unit Penuh' }}</a>
                            </div>
                        </div>
                    </article>
                </div>
            </div>
        </section>

        <!-- TENTANG HOTEL (gelap, sedikit berbeda dari katalog) -->
        <section id="tentang" class="bg-[#221c17] border-t border-white/5 scroll-mt-[72px]">
            <div class="svara-wrap py-20 lg:py-28 grid lg:grid-cols-12 gap-12 lg:gap-16 items-center">
                <div class="lg:col-span-6">
                    <div class="relative">
                        <div class="aspect-[4/3] rounded-3xl overflow-hidden bg-stone-800 ring-1 ring-white/10">
                            <img :src="aboutPhoto" alt="Suasana Svara Hotel &amp; Suites" class="w-full h-full object-cover object-[28%_center]" @error="swapTo(fallbackImg)($event)" />
                        </div>
                        <div class="absolute -bottom-6 right-4 sm:-right-4 bg-[#c6a15b] text-[#181512] rounded-2xl px-6 py-5 shadow-xl">
                            <p class="text-[10px] font-semibold uppercase tracking-[0.22em]">Berdiri sejak</p>
                            <p class="font-editorial text-5xl leading-none mt-1 tabular-nums">{{ about.since }}</p>
                        </div>
                    </div>
                </div>

                <div class="lg:col-span-6">
                    <p class="text-xs font-semibold uppercase tracking-[0.25em] text-amber-400">Tentang Hotel</p>
                    <h2 class="font-editorial text-5xl sm:text-6xl mt-3 leading-[1.05] text-amber-50">
                        Dari penginapan kecil, menjadi rumah kedua bagi para tamu.
                    </h2>
                    <div class="mt-8 space-y-5 text-[15px] leading-[1.8] text-stone-300 max-w-2xl">
                        <p v-for="(p, idx) in about.story" :key="idx">{{ p }}</p>
                    </div>

                    <div class="mt-10 grid grid-cols-3 gap-4 max-w-xl">
                        <div class="rounded-2xl bg-white/[0.04] ring-1 ring-white/10 p-4">
                            <p class="font-editorial text-4xl text-amber-200 tabular-nums">{{ suites.length }}</p>
                            <p class="text-[11px] uppercase tracking-wider text-stone-400 mt-1">Tipe Kamar</p>
                        </div>
                        <div class="rounded-2xl bg-white/[0.04] ring-1 ring-white/10 p-4">
                            <p class="font-editorial text-4xl text-amber-200">24 Jam</p>
                            <p class="text-[11px] uppercase tracking-wider text-stone-400 mt-1">Concierge</p>
                        </div>
                        <div class="rounded-2xl bg-white/[0.04] ring-1 ring-white/10 p-4">
                            <p class="font-editorial text-4xl text-amber-200 tabular-nums">14:00</p>
                            <p class="text-[11px] uppercase tracking-wider text-stone-400 mt-1">Check-in</p>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <footer class="bg-[#0f0d0b] text-stone-500">
            <div class="svara-wrap py-6 flex flex-col sm:flex-row items-center justify-between gap-2 text-xs">
                <span class="font-editorial text-xl text-amber-50">Svara Hotel &amp; Suites</span>
                <span>&copy; {{ new Date().getFullYear() }} Svara Hotel &amp; Suites. Seluruh hak cipta dilindungi.</span>
            </div>
        </footer>
    </div>
</template>

<style scoped>
/* Rata tepi: konten mengikuti sisi kiri/kanan layar, tanpa kolom tengah sempit */
.svara-wrap {
    width: 100%;
    padding-left: clamp(1.25rem, 4vw, 4.5rem);
    padding-right: clamp(1.25rem, 4vw, 4.5rem);
}

.svara-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 0.7rem 1.35rem;
    border-radius: 9999px;
    font-size: 0.82rem;
    font-weight: 700;
    white-space: nowrap;
    border: 1px solid transparent;
    transition: background-color 0.2s ease, border-color 0.2s ease, color 0.2s ease;
}
.svara-btn-gold { background: #c6a15b; color: #181512; }
.svara-btn-gold:hover { background: #d8b673; }
.svara-btn-outline { background: transparent; color: #fde68a; border-color: rgba(253, 230, 138, 0.45); }
.svara-btn-outline:hover { background: rgba(253, 230, 138, 0.1); }
.svara-btn-ghost { background: rgba(255, 255, 255, 0.05); color: #f5f5f4; border-color: rgba(255, 255, 255, 0.18); }
.svara-btn-ghost:hover { background: rgba(255, 255, 255, 0.1); border-color: rgba(253, 230, 138, 0.45); }
</style>
