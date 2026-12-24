/*
 * Shop homepage interactions.
 * Alpine is provided by the project's existing Livewire frontend runtime;
 * this module only registers small, page-specific data providers.
 */

document.addEventListener('alpine:init', () => {
    Alpine.data('shopHeroSlider', (slides = []) => ({
        slides,
        activeIndex: 0,
        intervalId: null,
        paused: false,

        init() {
            this.start();
        },

        start() {
            this.stop();

            if (window.matchMedia('(prefers-reduced-motion: reduce)').matches || this.slides.length < 2) {
                return;
            }

            this.intervalId = window.setInterval(() => {
                if (!this.paused) this.next();
            }, 6000);
        },

        stop() {
            if (this.intervalId !== null) {
                window.clearInterval(this.intervalId);
                this.intervalId = null;
            }
        },

        next() {
            this.activeIndex = (this.activeIndex + 1) % this.slides.length;
        },

        previous() {
            this.activeIndex = (this.activeIndex - 1 + this.slides.length) % this.slides.length;
        },

        goTo(index) {
            this.activeIndex = index;
        },

        pause() {
            this.paused = true;
        },

        resume() {
            this.paused = false;
        },

        destroy() {
            this.stop();
        },
    }));

    Alpine.data('shopTheme', () => ({
        dark: false,

        init() {
            const savedTheme = window.localStorage.getItem('shop-theme');
            this.dark = savedTheme === 'dark';
            this.apply();
        },

        toggle() {
            this.dark = !this.dark;
            this.apply();
        },

        apply() {
            const theme = this.dark ? 'dark' : 'light';
            document.documentElement.dataset.theme = theme;
            window.localStorage.setItem('shop-theme', theme);
        },
    }));

    Alpine.data('shopFlashCountdown', (initialSeconds = 0) => ({
        secondsRemaining: initialSeconds,
        intervalId: null,

        get formatted() {
            const hours = Math.floor(this.secondsRemaining / 3600);
            const minutes = Math.floor((this.secondsRemaining % 3600) / 60);
            const seconds = this.secondsRemaining % 60;

            return [hours, minutes, seconds]
                .map((value) => String(value).padStart(2, '0'))
                .join(' : ');
        },

        init() {
            this.intervalId = window.setInterval(() => {
                if (this.secondsRemaining > 0) this.secondsRemaining -= 1;
                else window.clearInterval(this.intervalId);
            }, 1000);
        },

        destroy() {
            if (this.intervalId !== null) window.clearInterval(this.intervalId);
        },
    }));
});
