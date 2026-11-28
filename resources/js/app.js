// ROSOOKH - Main JavaScript Entry Point

// Alpine.js store for global state
document.addEventListener('alpine:init', () => {
    Alpine.store('userMenu', {
        open: false,
        toggle() { this.open = !this.open; },
        close() { this.open = false; }
    });

    Alpine.store('sidebar', {
        open: false,
        toggle() { this.open = !this.open; },
        close() { this.open = false; }
    });

    Alpine.store('notifications', {
        items: [],
        add(message, type = 'info') {
            this.items.push({ id: Date.now(), message, type });
            setTimeout(() => this.remove(this.items[0].id), 5000);
        },
        remove(id) {
            this.items = this.items.filter(item => item.id !== id);
        }
    });

    Alpine.store('audioPlayer', {
        current: null,
        playing: false,
        play(ayah, recitation) {
            this.current = { ayah, recitation };
            this.playing = true;
        },
        pause() { this.playing = false; },
        stop() { this.current = null; this.playing = false; }
    });
});

// Global utilities
window.Rosookh = {
    // Format duration
    formatDuration(seconds) {
        if (!seconds) return '0:00';
        const mins = Math.floor(seconds / 60);
        const secs = seconds % 60;
        return `${mins}:${secs.toString().padStart(2, '0')}`;
    },

    // Format Arabic number
    toArabicNumber(num) {
        const arabic = ['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩'];
        return num.toString().split('').map(d => arabic[d]).join('');
    },

    // Debounce
    debounce(fn, delay) {
        let timeoutId;
        return (...args) => {
            clearTimeout(timeoutId);
            timeoutId = setTimeout(() => fn.apply(this, args), delay);
        };
    },

    // Throttle
    throttle(fn, limit) {
        let inThrottle;
        return (...args) => {
            if (!inThrottle) {
                fn.apply(this, args);
                inThrottle = true;
                setTimeout(() => inThrottle = false, limit);
            }
        };
    },

    // Copy to clipboard
    async copyToClipboard(text) {
        try {
            await navigator.clipboard.writeText(text);
            return true;
        } catch (err) {
            console.error('Copy failed:', err);
            return false;
        }
    },

    // Local storage helpers
    storage: {
        get(key, defaultValue = null) {
            try {
                const item = localStorage.getItem(key);
                return item ? JSON.parse(item) : defaultValue;
            } catch {
                return defaultValue;
            }
        },
        set(key, value) {
            try {
                localStorage.setItem(key, JSON.stringify(value));
                return true;
            } catch {
                return false;
            }
        },
        remove(key) {
            localStorage.removeItem(key);
        }
    },

    // Audio recording (MVP: local only)
    audioRecorder: {
        mediaRecorder: null,
        chunks: [],
        stream: null,

        async start() {
            try {
                this.stream = await navigator.mediaDevices.getUserMedia({ audio: true });
                this.mediaRecorder = new MediaRecorder(this.stream);
                this.chunks = [];

                this.mediaRecorder.ondataavailable = (e) => {
                    if (e.data.size > 0) this.chunks.push(e.data);
                };

                this.mediaRecorder.start();
                return true;
            } catch (err) {
                console.error('Recording failed:', err);
                return false;
            }
        },

        stop() {
            return new Promise((resolve) => {
                if (!this.mediaRecorder) return resolve(null);

                this.mediaRecorder.onstop = () => {
                    const blob = new Blob(this.chunks, { type: 'audio/webm' });
                    const url = URL.createObjectURL(blob);
                    this.stream?.getTracks().forEach(track => track.stop());
                    resolve({ blob, url });
                };

                this.mediaRecorder.stop();
            });
        },

        cancel() {
            this.mediaRecorder?.stop();
            this.stream?.getTracks().forEach(track => track.stop());
            this.mediaRecorder = null;
            this.chunks = [];
            this.stream = null;
        }
    },

    // Quran utilities
    quran: {
        // Get surah info from number
        getSurahInfo(number) {
            const surahs = window.Rosookh.quran.surahsData || [];
            return surahs.find(s => s.number === number) || null;
        },

        // Get juz for page
        getJuzForPage(page) {
            if (page >= 1 && page <= 20) return Math.ceil(page / 20 * 30); // Approximation
            return Math.min(30, Math.max(1, Math.ceil(page / 20)));
        },

        // Format ayah reference
        formatReference(surahName, ayahNumber) {
            return `${surahName} : ${this.toArabicNumber(ayahNumber)}`;
        },

        toArabicNumber(num) {
            const arabic = ['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩'];
            return num.toString().split('').map(d => arabic[d]).join('');
        }
    },

    // Gamification helpers
    gamification: {
        calculateLevel(points, isChild = false) {
            const levels = isChild
                ? (window.gamificationConfig?.child_levels || {})
                : (window.gamificationConfig?.levels || {});

            let level = 1;
            for (const [l, minPoints] of Object.entries(levels)) {
                if (points >= minPoints) level = parseInt(l);
                else break;
            }
            return level;
        },

        getLevelName(level, isChild = false) {
            const names = isChild
                ? (window.gamificationConfig?.child_level_names || {})
                : (window.gamificationConfig?.level_titles || {});

            return names[level] || `مستوى ${level}`;
        },

        getNextLevelProgress(points, isChild = false) {
            const levels = isChild
                ? (window.gamificationConfig?.child_levels || {})
                : (window.gamificationConfig?.levels || {});

            const currentLevel = this.calculateLevel(points, isChild);
            const currentMin = levels[currentLevel] || 0;
            const nextMin = levels[currentLevel + 1] || currentMin + 100;

            if (nextMin <= currentMin) return 100;
            return Math.min(100, ((points - currentMin) / (nextMin - currentMin)) * 100);
        }
    }
};

// Initialize on DOM ready
document.addEventListener('DOMContentLoaded', () => {
    // Add global event listeners
    document.addEventListener('click', (e) => {
        // Close dropdowns on outside click
        if (!e.target.closest('[x-show]') && !e.target.closest('[x-data]')) {
            document.dispatchEvent(new CustomEvent('close-user-menu'));
            document.dispatchEvent(new CustomEvent('close-sidebar'));
        }
    });

    // Keyboard shortcuts
    document.addEventListener('keydown', (e) => {
        // Escape to close modals/dropdowns
        if (e.key === 'Escape') {
            document.dispatchEvent(new CustomEvent('close-user-menu'));
            document.dispatchEvent(new CustomEvent('close-sidebar'));
        }
    });

    console.log('🌱 ROSOOKH initialized');
});

// Export for modules
export default window.Rosookh;