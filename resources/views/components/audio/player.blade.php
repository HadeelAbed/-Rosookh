@props(['ayahId' => null, 'surahId' => null, 'reciter' => null, 'autoPlay' => false, 'showProgress' => true, 'showTime' => true, 'class' => ''])

@php
    $reciter = $reciter ?? config('quran.default.reciter');
    $audioId = 'audio-' . uniqid();
@endphp

<div class="audio-player {{ $class }}" data-audio-id="{{ $audioId }}" data-ayah-id="{{ $ayahId }}" data-surah-id="{{ $surahId }}" data-reciter="{{ $reciter }}">
    <button class="audio-player-btn" id="play-{{ $audioId }}" aria-label="تشغيل">
        <svg class="w-6 h-6" fill="currentColor" viewBox="0 0 24 24"><path d="M8 5v14l11-7z"/></svg>
    </button>
    <button class="audio-player-btn hidden" id="pause-{{ $audioId }}" aria-label="إيقاف مؤقت">
        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 9v6m4-6v6m7-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
    </button>

    @if ($showProgress)
        <div class="audio-progress flex-1" id="progress-{{ $audioId }}">
            <div class="audio-progress-bar" id="progress-fill-{{ $audioId }}" style="width: 0%"></div>
        </div>
    @endif

    @if ($showTime)
        <div class="flex items-center gap-1 text-xs text-rosookh-textMuted">
            <span id="current-{{ $audioId }}">0:00</span>
            <span>/</span>
            <span id="duration-{{ $audioId }}">0:00</span>
        </div>
    @endif
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const audioId = '{{ $audioId }}';
    const ayahId = '{{ $ayahId }}';
    const surahId = '{{ $surahId }}';
    const reciter = '{{ $reciter }}';
    const autoPlay = {{ $autoPlay ? 'true' : 'false' }};

    const audio = document.createElement('audio');
    audio.preload = 'metadata';

    const playBtn = document.getElementById(`play-${audioId}`);
    const pauseBtn = document.getElementById(`pause-${audioId}`);
    const progressBar = document.getElementById(`progress-${audioId}`);
    const progressFill = document.getElementById(`progress-fill-${audioId}`);
    const currentTimeEl = document.getElementById(`current-${audioId}`);
    const durationEl = document.getElementById(`duration-${audioId}`);

    async function loadAudio() {
        const url = ayahId
            ? `/api/quran/audio/${ayahId}/${reciter}`
            : `/api/quran/surah/${surahId}/audio`;

        try {
            const response = await fetch(url);
            const data = await response.json();

            let audioUrl = null;
            if (ayahId) {
                audioUrl = data?.file_path;
            } else {
                const recitations = data;
                audioUrl = recitations[reciter]?.[0]?.url || Object.values(recitations)[0]?.[0]?.url;
            }

            if (audioUrl) {
                audio.src = audioUrl;
                if (autoPlay) {
                    audio.play().catch(() => {});
                }
            }
        } catch (err) {
            console.error('Audio load error:', err);
        }
    }

    audio.addEventListener('loadedmetadata', () => {
        if (durationEl) durationEl.textContent = formatTime(audio.duration);
    });

    audio.addEventListener('timeupdate', () => {
        if (progressBar && progressFill) {
            const percent = (audio.currentTime / audio.duration) * 100;
            progressFill.style.width = `${percent}%`;
        }
        if (currentTimeEl) currentTimeEl.textContent = formatTime(audio.currentTime);
    });

    audio.addEventListener('ended', () => {
        playBtn.classList.remove('hidden');
        pauseBtn.classList.add('hidden');
        if (progressFill) progressFill.style.width = '0%';
        audio.currentTime = 0;
    });

    playBtn?.addEventListener('click', () => {
        audio.play().catch(() => {});
    });

    pauseBtn?.addEventListener('click', () => {
        audio.pause();
    });

    playBtn?.addEventListener('click', () => {
        playBtn.classList.add('hidden');
        pauseBtn.classList.remove('hidden');
    });

    pauseBtn?.addEventListener('click', () => {
        playBtn.classList.remove('hidden');
        pauseBtn.classList.add('hidden');
    });

    progressBar?.addEventListener('click', (e) => {
        const rect = progressBar.getBoundingClientRect();
        const percent = (e.clientX - rect.left) / rect.width;
        audio.currentTime = percent * audio.duration;
    });

    function formatTime(seconds) {
        if (!seconds || isNaN(seconds)) return '0:00';
        const mins = Math.floor(seconds / 60);
        const secs = Math.floor(seconds % 60);
        return `${mins}:${secs.toString().padStart(2, '0')}`;
    }

    loadAudio();
});
</script>
