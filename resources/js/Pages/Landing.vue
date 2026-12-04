<script setup>
import { computed, onMounted, onUnmounted, ref } from 'vue';
import { usePage } from '@inertiajs/vue3';

const props = defineProps({
    roomTypes: { type: Array, default: () => [] },
});

const page = usePage();
const authUser = computed(() => page.props.auth?.user || null);
const logoError = ref(false);

const logoImg = '/images/logo.jpg';
const heroPhoto = '/images/hotel/hero.jpg';
const aboutPhoto = '/images/hotel/lobby.jpg';
const roomImg = '/images/rooms/svara-room.jpg';
const fallbackImg = roomImg;
const roomFallbackImg = roomImg;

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
    scrolled.value = window.scrollY > 36;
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

const featured = computed(() => suites.value.slice(0, 3));

const formatRupiah = (value) => 'Rp ' + Math.round(Number(value || 0)).toLocaleString('id-ID');

const swapTo = (src) => (event) => {
    event.target.onerror = null;
    event.target.src = src;
};

const bookingUrl = (suite) =>
    suite.first_room_id ? `/reservations/create?room_id=${suite.first_room_id}` : '/reservations/create';

const detailUrl = (suite) => `/explore?room=${suite.id}`;
</script>

<template>
    <div class="min-h-screen flex flex-col bg-[#181512] text-stone-100">
        <!-- NAVIGASI TRANSPARAN -> GELAP SAAT SCROLL -->
        <header
            class="fixed top-0 inset-x-0 z-40 transition-all duration-300"
            :class="scrolled || menuOpen
                ? 'bg-[#0f0d0b]/92 backdrop-blur-md border-b border-white/10 shadow-xl shadow-black/40'
                : 'bg-gradient-to-b from-black/75 via-black/35 to-transparent border-b border-white/10'"
        >
            <div class="svara-wrap h-[74px] flex items-center justify-between gap-4">
                <!-- Brand & Logo -->
                <a href="/" class="flex items-center gap-3 shrink-0 group">
                    <span class="w-9 h-9 rounded-lg bg-amber-200/10 border border-amber-300/50 text-amber-200 font-editorial text-xl flex items-center justify-center overflow-hidden shadow-sm">
                        <img
                            v-if="!logoError"
                            :src="logoImg"
                            alt="Logo Svara Hotel & Suites"
                            class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300"
                            @error="logoError = true"
                        />
                        <span v-else>S</span>
                    </span>
                    <div>
                        <span class="font-editorial text-[22px] leading-none text-amber-50 block">Svara Hotel &amp; Suites</span>
                        <span class="hidden sm:block text-[9px] uppercase tracking-[0.22em] text-amber-200/75 mt-1">Sanctuary of Quiet Luxury</span>
                    </div>
                </a>

                <!-- Menu Tengah Desktop dengan SVG -->
                <nav class="hidden lg:flex items-center gap-8 text-sm font-semibold text-stone-100">
                    <a href="#beranda" class="inline-flex items-center gap-2 py-2 border-b-2 border-transparent hover:text-amber-300 hover:border-amber-300/70 transition">
                        <svg class="w-4 h-4 text-amber-300/80" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 10.5L12 3l9 7.5V20a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1v-9.5z" />
                        </svg>
                        <span>Beranda</span>
                    </a>
                    <a href="#katalog" class="inline-flex items-center gap-2 py-2 border-b-2 border-transparent hover:text-amber-300 hover:border-amber-300/70 transition">
                        <svg class="w-4 h-4 text-amber-300/80" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2 20v-8a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v8M4 10V6a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2v4M2 16h20" />
                        </svg>
                        <span>Katalog Kamar</span>
                    </a>
                    <a href="#tentang" class="inline-flex items-center gap-2 py-2 border-b-2 border-transparent hover:text-amber-300 hover:border-amber-300/70 transition">
                        <svg class="w-4 h-4 text-amber-300/80" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 21h18M5 21V7l7-4 7 4v14M9 9h1M14 9h1M9 13h1M14 13h1" />
                        </svg>
                        <span>Tentang Hotel</span>
                    </a>
                </nav>

                <!-- Tombol Aksi Kanan (Masuk, Daftar / Dashboard) -->
                <div class="flex items-center gap-2.5 shrink-0">
                    <template v-if="authUser">
                        <a href="/dashboard" class="svara-btn svara-btn-gold hidden md:inline-flex gap-2">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <rect x="3" y="3" width="7" height="7" rx="1.5" />
                                <rect x="14" y="3" width="7" height="7" rx="1.5" />
                                <rect x="14" y="14" width="7" height="7" rx="1.5" />
                                <rect x="3" y="14" width="7" height="7" rx="1.5" />
                            </svg>
                            <span>Dashboard</span>
                        </a>
                    </template>

                    <template v-else>
                        <a href="/login" class="svara-btn svara-btn-glass hidden md:inline-flex gap-2">
                            <svg class="w-4 h-4 text-amber-300" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4M10 17l5-5-5-5M15 12H3" />
                            </svg>
                            <span>Masuk</span>
                        </a>

                        <a href="/register" class="svara-btn svara-btn-gold hidden md:inline-flex gap-2">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2" />
                                <circle cx="8.5" cy="7" r="4" />
                                <line x1="20" y1="8" x2="20" y2="14" />
                                <line x1="23" y1="11" x2="17" y2="11" />
                            </svg>
                            <span>Daftar</span>
                        </a>
                    </template>

                    <!-- Tombol Hamburger Mobile -->
                    <button
                        type="button"
                        class="lg:hidden p-2 rounded-lg bg-white/10 backdrop-blur border border-white/20 text-white hover:bg-white/20 transition"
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

            <!-- Dropdown Menu Mobile -->
            <div v-if="menuOpen" class="lg:hidden border-t border-white/10 bg-[#0f0d0b]/95 backdrop-blur-md">
                <div class="svara-wrap py-4 flex flex-col gap-1 text-sm font-semibold text-stone-100">
                    <a href="#beranda" class="py-2.5 flex items-center gap-2.5 hover:text-amber-300" @click="menuOpen = false">
                        <svg class="w-4 h-4 text-amber-300" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 10.5L12 3l9 7.5V20a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1v-9.5z" />
                        </svg>
                        <span>Beranda</span>
                    </a>
                    <a href="#katalog" class="py-2.5 flex items-center gap-2.5 hover:text-amber-300" @click="menuOpen = false">
                        <svg class="w-4 h-4 text-amber-300" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2 20v-8a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v8M4 10V6a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2v4M2 16h20" />
                        </svg>
                        <span>Katalog Kamar</span>
                    </a>
                    <a href="#tentang" class="py-2.5 flex items-center gap-2.5 hover:text-amber-300" @click="menuOpen = false">
                        <svg class="w-4 h-4 text-amber-300" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 21h18M5 21V7l7-4 7 4v14" />
                        </svg>
                        <span>Tentang Hotel</span>
                    </a>

                    <div class="pt-3 mt-2 border-t border-white/10 grid grid-cols-2 gap-2.5">
                        <template v-if="authUser">
                            <a href="/dashboard" class="col-span-2 svara-btn svara-btn-gold justify-center gap-2">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <rect x="3" y="3" width="7" height="7" rx="1.5" />
                                    <rect x="14" y="3" width="7" height="7" rx="1.5" />
                                    <rect x="14" y="14" width="7" height="7" rx="1.5" />
                                    <rect x="3" y="14" width="7" height="7" rx="1.5" />
                                </svg>
                                <span>Dashboard</span>
                            </a>
                        </template>
                        <template v-else>
                            <a href="/login" class="svara-btn svara-btn-glass justify-center gap-2">
                                <svg class="w-4 h-4 text-amber-300" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4M10 17l5-5-5-5M15 12H3" />
                                </svg>
                                <span>Masuk</span>
                            </a>
                            <a href="/register" class="svara-btn svara-btn-gold justify-center gap-2">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2" />
                                    <circle cx="8.5" cy="7" r="4" />
                                    <line x1="20" y1="8" x2="20" y2="14" />
                                    <line x1="23" y1="11" x2="17" y2="11" />
                                </svg>
                                <span>Daftar</span>
                            </a>
                        </template>
                    </div>
                </div>
            </div>
        </header>

        <!-- BERANDA: HERO FULLSCREEN DI BELAKANG NAVBAR TRANSPARAN -->
        <section id="beranda" class="relative min-h-screen flex items-end bg-[#0f0d0b] overflow-hidden">
            <img :src="heroPhoto" alt="Svara Hotel &amp; Suites" class="absolute inset-0 w-full h-full object-cover" @error="swapTo(fallbackImg)($event)" />
            <div class="absolute inset-0 bg-gradient-to-t from-[#0f0d0b] via-[#0f0d0b]/55 to-black/30"></div>
            <div class="absolute inset-0 bg-gradient-to-r from-[#0f0d0b]/85 via-[#0f0d0b]/40 to-transparent"></div>

            <div class="svara-wrap relative z-10 w-full pb-16 sm:pb-24 pt-36">
                <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-amber-300/10 backdrop-blur-md border border-amber-300/30 text-amber-200 text-[11px] font-semibold uppercase tracking-[0.24em]">
                    <svg class="w-3.5 h-3.5 text-amber-300" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2" />
                    </svg>
                    <span>Svara Hotel &amp; Suites</span>
                </div>

                <h1 class="font-editorial text-[2.85rem] sm:text-6xl lg:text-[5rem] leading-[1.04] mt-5 text-white max-w-3xl drop-shadow-[0_4px_20px_rgba(0,0,0,0.65)]">
                    Selamat Datang di Svara Hotel &amp; Suites
                </h1>

                <p class="mt-5 text-sm sm:text-base lg:text-lg leading-relaxed text-stone-200 max-w-xl">
                    Tempat menginap yang tenang dan hangat untuk perjalanan bisnis maupun liburan keluarga.
                    Pilih kamar yang sesuai, lihat fasilitasnya, lalu pesan langsung secara online.
                </p>

                <div class="mt-8 flex flex-wrap items-center gap-3.5">
                    <a href="#katalog" class="svara-btn svara-btn-gold gap-2.5">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2 20v-8a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v8M4 10V6a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2v4M2 16h20" />
                        </svg>
                        <span>Jelajahi Kamar</span>
                    </a>
                    <a href="/explore" class="svara-btn svara-btn-glass gap-2">
                        <svg class="w-4 h-4 text-amber-300" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <rect x="3" y="4" width="18" height="18" rx="2" />
                            <path d="M16 2v4M8 2v4M3 10h18" />
                        </svg>
                        <span>Cek Ketersediaan Unit</span>
                    </a>
                </div>
            </div>
        </section>

        <!-- KATALOG KAMAR -->
        <section id="katalog" class="bg-[#181512] scroll-mt-[74px]">
            <div class="svara-wrap py-16 lg:py-20">
                <div class="max-w-6xl mx-auto">
                    <div class="flex flex-wrap items-end justify-between gap-4 mb-8">
                        <div>
                            <p class="text-[11px] font-semibold uppercase tracking-[0.25em] text-amber-400">Pilihan Kamar</p>
                            <h2 class="font-editorial text-3xl sm:text-4xl mt-1.5 text-amber-50 leading-tight">Katalog Kamar</h2>
                        </div>
                        <a href="/explore" class="svara-btn svara-btn-outline !py-2 !px-4 !text-xs gap-2">
                            <span>Lihat Informasi Lain</span>
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14M13 5l7 7-7 7" />
                            </svg>
                        </a>
                    </div>

                    <div v-if="featured.length === 0" class="rounded-2xl border border-dashed border-stone-600 p-10 text-center text-sm text-stone-400">
                        Belum ada tipe kamar yang tersedia saat ini.
                    </div>

                    <div v-else class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                        <article
                            v-for="suite in featured"
                            :key="suite.id"
                            class="group flex flex-col rounded-2xl overflow-hidden bg-[#231d18] ring-1 ring-white/10 hover:ring-amber-300/45 shadow-lg shadow-black/40 transition"
                        >
                            <!-- Tinggi gambar ringkas (176px) -->
                            <div class="relative h-44 bg-stone-800 overflow-hidden">
                                <img
                                    :src="suite.cover_url"
                                    :alt="suite.name"
                                    class="w-full h-full object-cover object-center group-hover:scale-105 transition-transform duration-700"
                                    @error="swapTo(roomFallbackImg)($event)"
                                />
                                <div class="absolute inset-0 bg-gradient-to-t from-[#231d18] via-black/15 to-transparent"></div>

                                <span
                                    class="absolute top-2.5 left-2.5 inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full text-[9px] font-semibold uppercase tracking-wider tabular-nums backdrop-blur-md"
                                    :class="suite.available_count > 0 ? 'bg-emerald-950/85 text-emerald-200 border border-emerald-500/30' : 'bg-rose-950/85 text-rose-200 border border-rose-500/30'"
                                >
                                    <span class="w-1.5 h-1.5 rounded-full" :class="suite.available_count > 0 ? 'bg-emerald-400' : 'bg-rose-400'"></span>
                                    {{ suite.available_count > 0 ? `Tersedia ${suite.available_count} Unit` : 'Penuh' }}
                                </span>

                                <span class="absolute top-2.5 right-2.5 inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-black/60 backdrop-blur-md text-amber-50 text-[10px] font-semibold tabular-nums border border-white/15">
                                    <svg class="w-3 h-3 text-amber-300" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2" />
                                        <circle cx="9" cy="7" r="4" />
                                    </svg>
                                    <span>{{ suite.capacity }} Tamu</span>
                                </span>

                                <h3 class="absolute bottom-2.5 left-4 right-4 font-editorial text-xl leading-tight text-white truncate">
                                    {{ suite.name }}
                                </h3>
                            </div>

                            <div class="p-4 flex flex-col flex-1">
                                <div class="flex flex-wrap gap-1 min-h-[1.85rem] content-start">
                                    <span
                                        v-for="fac in suite.facilities.slice(0, 3)"
                                        :key="fac"
                                        class="px-2 py-0.5 rounded-full border border-amber-200/20 bg-amber-200/10 text-[10px] font-medium text-amber-100"
                                    >{{ fac }}</span>
                                    <span
                                        v-if="suite.facilities.length > 3"
                                        class="px-2 py-0.5 rounded-full bg-white/5 border border-white/10 text-[10px] font-medium text-stone-300"
                                    >+{{ suite.facilities.length - 3 }}</span>
                                </div>

                                <div class="mt-3 pt-3 border-t border-white/10 flex items-end justify-between gap-2 tabular-nums">
                                    <div>
                                        <p class="text-[9px] uppercase tracking-[0.16em] text-stone-400">Mulai dari</p>
                                        <p class="font-editorial text-2xl leading-none mt-1 text-amber-200">{{ formatRupiah(suite.rate) }}</p>
                                    </div>
                                    <p class="text-[11px] text-stone-400 pb-0.5">/ malam</p>
                                </div>

                                <div class="mt-auto pt-4 grid grid-cols-2 gap-2">
                                    <a :href="detailUrl(suite)" class="svara-btn svara-btn-ghost justify-center gap-1.5 !py-2 !px-3 !text-[11px]">
                                        <svg class="w-3.5 h-3.5 text-amber-300" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z" />
                                            <circle cx="12" cy="12" r="3" />
                                        </svg>
                                        <span>Detail</span>
                                    </a>
                                    <a
                                        :href="bookingUrl(suite)"
                                        class="svara-btn svara-btn-gold justify-center gap-1.5 !py-2 !px-3 !text-[11px]"
                                        :class="suite.available_count === 0 ? 'pointer-events-none opacity-45' : ''"
                                    >
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                            <rect x="3" y="4" width="18" height="18" rx="2" />
                                            <path d="M16 2v4M8 2v4M3 10h18" />
                                        </svg>
                                        <span>{{ suite.available_count > 0 ? 'Pesan' : 'Penuh' }}</span>
                                    </a>
                                </div>
                            </div>
                        </article>
                    </div>
                </div>
            </div>
        </section>

        <!-- TENTANG HOTEL -->
        <section id="tentang" class="bg-[#221c17] border-t border-white/5 scroll-mt-[74px]">
            <div class="svara-wrap py-20 lg:py-24 grid lg:grid-cols-12 gap-12 lg:gap-16 items-center">
                <div class="lg:col-span-6">
                    <div class="relative">
                        <div class="aspect-[16/11] rounded-2xl overflow-hidden bg-stone-800 ring-1 ring-white/10">
                            <img :src="aboutPhoto" alt="Suasana Svara Hotel &amp; Suites" class="w-full h-full object-cover object-[28%_center]" @error="swapTo(fallbackImg)($event)" />
                        </div>
                        <div class="absolute -bottom-5 right-4 sm:-right-4 bg-[#c6a15b] text-[#181512] rounded-2xl px-6 py-4 shadow-xl">
                            <p class="text-[10px] font-semibold uppercase tracking-[0.22em]">Berdiri sejak</p>
                            <p class="font-editorial text-4xl sm:text-5xl leading-none mt-1 tabular-nums">{{ about.since }}</p>
                        </div>
                    </div>
                </div>

                <div class="lg:col-span-6">
                    <p class="text-xs font-semibold uppercase tracking-[0.25em] text-amber-400">Tentang Hotel</p>
                    <h2 class="font-editorial text-4xl sm:text-5xl mt-3 leading-[1.08] text-amber-50">
                        Dari penginapan kecil, menjadi rumah kedua bagi para tamu.
                    </h2>
                    <div class="mt-6 space-y-4 text-sm sm:text-[15px] leading-[1.8] text-stone-300 max-w-2xl">
                        <p v-for="(p, idx) in about.story" :key="idx">{{ p }}</p>
                    </div>

                    <div class="mt-8 grid grid-cols-3 gap-4 max-w-xl">
                        <div class="rounded-2xl bg-white/[0.04] ring-1 ring-white/10 p-4">
                            <p class="font-editorial text-3xl sm:text-4xl text-amber-200 tabular-nums">{{ suites.length }}</p>
                            <p class="text-[11px] uppercase tracking-wider text-stone-400 mt-1">Tipe Kamar</p>
                        </div>
                        <div class="rounded-2xl bg-white/[0.04] ring-1 ring-white/10 p-4">
                            <p class="font-editorial text-3xl sm:text-4xl text-amber-200">24 Jam</p>
                            <p class="text-[11px] uppercase tracking-wider text-stone-400 mt-1">Concierge</p>
                        </div>
                        <div class="rounded-2xl bg-white/[0.04] ring-1 ring-white/10 p-4">
                            <p class="font-editorial text-3xl sm:text-4xl text-amber-200 tabular-nums">14:00</p>
                            <p class="text-[11px] uppercase tracking-wider text-stone-400 mt-1">Check-in</p>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- FOOTER PROFESIONAL MULTI-KOLOM -->
        <footer class="bg-[#0f0d0b] text-stone-400 border-t border-white/10 mt-auto">
            <div class="svara-wrap py-14 grid grid-cols-1 md:grid-cols-2 lg:grid-cols-12 gap-10">
                <!-- Kolom 1: Identitas & Kontak Hotel -->
                <div class="lg:col-span-5 space-y-4">
                    <a href="/" class="inline-flex items-center gap-3">
                        <span class="w-9 h-9 rounded-lg bg-amber-200/10 border border-amber-300/45 text-amber-200 font-editorial text-xl flex items-center justify-center overflow-hidden shrink-0">
                            <img
                                v-if="!logoError"
                                :src="logoImg"
                                alt="Logo Svara Hotel & Suites"
                                class="w-full h-full object-cover"
                                @error="logoError = true"
                            />
                            <span v-else>S</span>
                        </span>
                        <div>
                            <span class="font-editorial text-2xl text-amber-50 leading-none block">Svara Hotel &amp; Suites</span>
                            <span class="text-[9px] uppercase tracking-[0.22em] text-amber-300/75 mt-1 block">Sanctuary of Quiet Luxury</span>
                        </div>
                    </a>

                    <p class="text-xs sm:text-sm text-stone-400 leading-relaxed max-w-md">
                        Akomodasi boutique modern yang dirancang untuk ketenangan istirahat dan kemudahan reservasi langsung tanpa perantara.
                    </p>

                    <div class="pt-1 space-y-2 text-xs text-stone-300">
                        <div class="flex items-start gap-2.5">
                            <svg class="w-4 h-4 text-amber-400 shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 21s-7-5.686-7-11a7 7 0 1 1 14 0c0 5.314-7 11-7 11z" />
                                <circle cx="12" cy="10" r="2.5" />
                            </svg>
                            <span>Jl. Raya Dharmawangsa No. 88, Surabaya — Jawa Timur</span>
                        </div>
                        <div class="flex items-center gap-2.5 tabular-nums">
                            <svg class="w-4 h-4 text-amber-400 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.127.96.361 1.903.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0 1 22 16.92z" />
                            </svg>
                            <span>(031) 555-0192</span>
                        </div>
                        <div class="flex items-center gap-2.5">
                            <svg class="w-4 h-4 text-amber-400 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z" />
                                <polyline points="22,6 12,13 2,6" />
                            </svg>
                            <span>concierge@svarahotel.id</span>
                        </div>
                    </div>
                </div>

                <!-- Kolom 2: Navigasi -->
                <div class="lg:col-span-3 space-y-3">
                    <p class="text-[11px] font-bold uppercase tracking-[0.2em] text-amber-300">Navigasi</p>
                    <ul class="space-y-2.5 text-xs sm:text-sm">
                        <li><a href="#beranda" class="hover:text-amber-200 transition">Beranda</a></li>
                        <li><a href="#katalog" class="hover:text-amber-200 transition">Katalog Kamar Pilihan</a></li>
                        <li><a href="/explore" class="hover:text-amber-200 transition">Eksplorasi Semua Suites</a></li>
                        <li><a href="#tentang" class="hover:text-amber-200 transition">Tentang Svara Hotel</a></li>
                    </ul>
                </div>

                <!-- Kolom 3: Informasi Menginap & Portal -->
                <div class="lg:col-span-4 space-y-3">
                    <p class="text-[11px] font-bold uppercase tracking-[0.2em] text-amber-300">Informasi &amp; Portal Tamu</p>
                    <div class="p-4 rounded-2xl bg-white/[0.03] border border-white/10 space-y-2.5 text-xs">
                        <div class="flex items-center justify-between tabular-nums">
                            <span class="text-stone-400">Waktu Check-In</span>
                            <span class="font-semibold text-amber-100">14:00 WIB</span>
                        </div>
                        <div class="flex items-center justify-between tabular-nums">
                            <span class="text-stone-400">Waktu Check-Out</span>
                            <span class="font-semibold text-amber-100">12:00 WIB</span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-stone-400">Layanan Resepsionis</span>
                            <span class="font-semibold text-emerald-300">24 Jam Aktif</span>
                        </div>

                        <div class="pt-3 border-t border-white/10 flex items-center gap-2.5">
                            <template v-if="authUser">
                                <a href="/dashboard" class="w-full svara-btn svara-btn-gold !py-2 !text-xs justify-center">
                                    Buka Dashboard Akun
                                </a>
                            </template>
                            <template v-else>
                                <a href="/login" class="flex-1 svara-btn svara-btn-glass !py-2 !px-3 !text-xs justify-center">
                                    Masuk
                                </a>
                                <a href="/register" class="flex-1 svara-btn svara-btn-gold !py-2 !px-3 !text-xs justify-center">
                                    Daftar Tamu
                                </a>
                            </template>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Baris Hak Cipta Bawah -->
            <div class="border-t border-white/10">
                <div class="svara-wrap py-5 flex flex-col sm:flex-row items-center justify-between gap-2 text-xs text-stone-500">
                    <span>&copy; {{ new Date().getFullYear() }} Svara Hotel &amp; Suites. Seluruh hak cipta dilindungi.</span>
                    <span>Hospitality &amp; Online Reservation System</span>
                </div>
            </div>
        </footer>
    </div>
</template>

<style scoped>
.svara-wrap {
    width: 100%;
    padding-left: clamp(1.25rem, 4vw, 4.5rem);
    padding-right: clamp(1.25rem, 4vw, 4.5rem);
}

.svara-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 0.65rem 1.3rem;
    border-radius: 9999px;
    font-size: 0.82rem;
    font-weight: 700;
    white-space: nowrap;
    border: 1px solid transparent;
    transition: all 0.2s ease;
}
.svara-btn-gold {
    background: #c6a15b;
    color: #181512;
}
.svara-btn-gold:hover {
    background: #d8b673;
}
.svara-btn-glass {
    background: rgba(255, 255, 255, 0.08);
    backdrop-filter: blur(8px);
    color: #f5f5f4;
    border-color: rgba(255, 255, 255, 0.22);
}
.svara-btn-glass:hover {
    background: rgba(255, 255, 255, 0.16);
    border-color: rgba(253, 230, 138, 0.5);
    color: #fde68a;
}
.svara-btn-outline {
    background: transparent;
    color: #fde68a;
    border-color: rgba(253, 230, 138, 0.45);
}
.svara-btn-outline:hover {
    background: rgba(253, 230, 138, 0.1);
}
.svara-btn-ghost {
    background: rgba(255, 255, 255, 0.05);
    color: #f5f5f4;
    border-color: rgba(255, 255, 255, 0.18);
}
.svara-btn-ghost:hover {
    background: rgba(255, 255, 255, 0.1);
    border-color: rgba(253, 230, 138, 0.45);
}
</style>