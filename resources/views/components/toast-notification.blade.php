@php
    $toastData = null;

    if ($errors->any()) {
        $firstError = $errors->first();
        $extraCount = $errors->count() - 1;
        $toastData = [
            'type' => 'error',
            'title' => 'Periksa Kembali Isian Anda',
            'message' => $extraCount > 0 ? "{$firstError} (+{$extraCount} kesalahan lainnya)" : $firstError,
            'duration' => 10,
        ];
    } elseif (session('error')) {
        $toastData = [
            'type' => 'error',
            'title' => 'Ups! Terjadi Kesalahan',
            'message' => session('error'),
            'duration' => 8,
        ];
    } elseif (session('warning')) {
        $toastData = [
            'type' => 'warning',
            'title' => 'Perhatian',
            'message' => session('warning'),
            'duration' => 8,
        ];
    } elseif (session('success')) {
        $toastData = [
            'type' => 'success',
            'title' => 'Berhasil Disimpan',
            'message' => session('success'),
            'duration' => 6,
        ];
    } elseif (session('status') || session('info')) {
        $toastData = [
            'type' => 'info',
            'title' => 'Informasi Sistem',
            'message' => session('status') ?? session('info'),
            'duration' => 6,
        ];
    }
@endphp

<div
    x-data="toastPopup(@js($toastData))"
    x-on:notify.window="showToast($event.detail)"
    class="print:hidden"
    style="position: fixed; bottom: 20px; right: 20px; z-index: 9999; width: 325px; max-width: calc(100vw - 32px); pointer-events: none;"
>
    <template x-if="visible">
        <div
            x-show="visible"
            x-transition:enter="transition ease-out duration-300"
            x-transition:enter-start="opacity-0 translate-y-3 scale-95"
            x-transition:enter-end="opacity-100 translate-y-0 scale-100"
            x-transition:leave="transition ease-in duration-200"
            x-transition:leave-start="opacity-100 translate-y-0 scale-100"
            x-transition:leave-end="opacity-0 translate-y-2 scale-95"
            x-on:mouseenter="paused = true"
            x-on:mouseleave="paused = false"
            :style="outerStyle"
            role="alert"
            aria-live="assertive"
        >
            <!-- Kartu Putih Bagian Dalam -->
            <div style="background-color: #ffffff; border-radius: 12px; padding: 10px 12px; display: flex; align-items: flex-start; gap: 10px; box-shadow: 0 1px 2px rgba(24, 21, 18, 0.05);">
                <!-- Ikon Bulat Pastel -->
                <div :style="iconBadgeStyle">
                    <template x-if="type === 'error'">
                        <svg style="width: 15px; height: 15px;" fill="none" stroke="currentColor" stroke-width="2.1" viewBox="0 0 24 24">
                            <circle cx="12" cy="12" r="9" />
                            <line x1="12" y1="8" x2="12" y2="12" />
                            <line x1="12" y1="16" x2="12.01" y2="16" />
                        </svg>
                    </template>

                    <template x-if="type === 'success'">
                        <svg style="width: 15px; height: 15px;" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                            <circle cx="12" cy="12" r="9" />
                            <polyline points="9 12 11 14 15 10" />
                        </svg>
                    </template>

                    <template x-if="type === 'warning'">
                        <svg style="width: 15px; height: 15px;" fill="none" stroke="currentColor" stroke-width="2.1" viewBox="0 0 24 24">
                            <path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z" />
                            <line x1="12" y1="9" x2="12" y2="13" />
                            <line x1="12" y1="17" x2="12.01" y2="17" />
                        </svg>
                    </template>

                    <template x-if="type === 'info'">
                        <svg style="width: 15px; height: 15px;" fill="none" stroke="currentColor" stroke-width="2.1" viewBox="0 0 24 24">
                            <circle cx="12" cy="12" r="9" />
                            <line x1="12" y1="16" x2="12" y2="12" />
                            <line x1="12" y1="8" x2="12.01" y2="8" />
                        </svg>
                    </template>
                </div>

                <!-- Judul & Isi Pesan -->
                <div style="flex: 1; min-width: 0;">
                    <p style="font-size: 12px; font-weight: 700; color: #1c1917; line-height: 1.35; margin: 0;" x-text="title"></p>
                    <p style="font-size: 11px; color: #78716c; line-height: 1.4; margin: 2px 0 0 0; word-break: break-word;" x-text="message"></p>
                </div>

                <!-- Tombol Tutup Bulat -->
                <button
                    type="button"
                    x-on:click="close()"
                    aria-label="Tutup notifikasi"
                    style="width: 24px; height: 24px; border-radius: 9999px; border: 1px solid #e7e5e4; background-color: #ffffff; color: #78716c; display: flex; align-items: center; justify-content: center; flex-shrink: 0; cursor: pointer;"
                >
                    <svg style="width: 12px; height: 12px;" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                        <line x1="18" y1="6" x2="6" y2="18" />
                        <line x1="6" y1="6" x2="18" y2="18" />
                    </svg>
                </button>
            </div>

            <!-- Bar Hitung Mundur Bagian Bawah -->
            <div style="padding: 5px 8px 1px 8px; text-align: center;">
                <p style="font-size: 10.5px; color: #78716c; line-height: 1.25; margin: 0;">
                    Pesan ini akan tertutup otomatis dalam
                    <span :style="countdownTextStyle" x-text="seconds + ' dtk'"></span>
                </p>
            </div>
        </div>
    </template>
</div>

<script>
function toastPopup(initialData = null) {
    return {
        visible: false,
        paused: false,
        type: 'info',
        title: '',
        message: '',
        seconds: 6,
        timer: null,

        init() {
            if (initialData && initialData.message) {
                this.showToast(initialData);
            }
        },

        showToast(payload) {
            if (!payload || !payload.message) return;

            this.type = payload.type || 'info';
            this.title = payload.title || this.defaultTitle(this.type);
            this.message = payload.message;
            this.seconds = Number(payload.duration) || (this.type === 'error' ? 8 : 6);
            this.paused = false;
            this.visible = true;

            this.startTimer();
        },

        defaultTitle(type) {
            return {
                success: 'Berhasil',
                error: 'Terjadi Kesalahan',
                warning: 'Perhatian',
                info: 'Informasi',
            }[type] || 'Notifikasi';
        },

        startTimer() {
            if (this.timer) clearInterval(this.timer);
            this.timer = setInterval(() => {
                if (this.paused) return;
                if (this.seconds <= 1) {
                    this.close();
                } else {
                    this.seconds -= 1;
                }
            }, 1000);
        },

        close() {
            this.visible = false;
            if (this.timer) {
                clearInterval(this.timer);
                this.timer = null;
            }
        },

        get outerStyle() {
            const palettes = {
                error: 'background-color: #FDE8E8; border-color: #FBD5D5;',
                success: 'background-color: #DEF7EC; border-color: #BCF0DA;',
                warning: 'background-color: #FEF3C7; border-color: #FDE68A;',
                info: 'background-color: #E0F2FE; border-color: #BAE6FD;',
            };
            const base = 'pointer-events: auto; padding: 5px; border-radius: 16px; border-width: 1px; border-style: solid; box-shadow: 0 12px 28px -6px rgba(24, 21, 18, 0.14), 0 4px 10px -2px rgba(24, 21, 18, 0.06);';
            return base + (palettes[this.type] || palettes.info);
        },

        get iconBadgeStyle() {
            const palettes = {
                error: 'background-color: #FEE2E2; color: #DC2626;',
                success: 'background-color: #D1FAE5; color: #059669;',
                warning: 'background-color: #FEF3C7; color: #D97706;',
                info: 'background-color: #E0F2FE; color: #0284C7;',
            };
            const base = 'width: 28px; height: 28px; border-radius: 9999px; display: flex; align-items: center; justify-content: center; flex-shrink: 0; margin-top: 1px;';
            return base + (palettes[this.type] || palettes.info);
        },

        get countdownTextStyle() {
            const palettes = {
                error: 'color: #DC2626;',
                success: 'color: #059669;',
                warning: 'color: #B45309;',
                info: 'color: #0284C7;',
            };
            return 'font-weight: 700; font-variant-numeric: tabular-nums; ' + (palettes[this.type] || palettes.info);
        },
    };
}
</script>