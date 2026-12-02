let livekitPromise = null;
function loadLivekit() {
    if (!livekitPromise) {
        livekitPromise = import('livekit-client');
    }
    return livekitPromise;
}

function parseUserError(error, context = 'camera') {
    const name = error?.name || '';
    if (name === 'NotAllowedError' || name === 'PermissionDeniedError') {
        return {
            status: 'denied',
            message:
                context === 'camera'
                    ? 'Izin kamera ditolak oleh browser. Aktifkan izin kamera pada ikon gembok di bilah alamat browser.'
                    : 'Berbagi layar dibatalkan atau izin ditolak.',
        };
    }

    if (name === 'NotFoundError' || name === 'DevicesNotFoundError') {
        return {
            status: 'error',
            message: 'Perangkat kamera tidak ditemukan pada komputer ini.',
        };
    }

    if (name === 'NotReadableError' || name === 'TrackStartError') {
        return {
            status: 'error',
            message: 'Kamera sedang digunakan oleh aplikasi lain. Tutup aplikasi tersebut lalu coba lagi.',
        };
    }

    return {
        status: 'error',
        message: error?.message || 'Gagal mengakses perangkat media browser.',
    };
}

export function createStudentMediaController() {
    let config = null;
    let room = null;
    let cameraStream = null;
    let cameraTrack = null;
    let screenStream = null;
    let screenTrack = null;

    const getEl = (id) => (id ? document.getElementById(id) : null);

    const getStorageKey = () => (config?.examId ? `examvision_cam_exam_${config.examId}` : null);

    const setCameraConsent = (enabled) => {
        const key = getStorageKey();
        if (!key) return;
        try {
            if (enabled) {
                window.sessionStorage.setItem(key, '1');
            } else {
                window.sessionStorage.removeItem(key);
            }
        } catch {
            // Ignore restricted storage contexts
        }
    };

    const hasCameraConsent = () => {
        const key = getStorageKey();
        if (!key) return false;
        try {
            return window.sessionStorage.getItem(key) === '1';
        } catch {
            return false;
        }
    };

    const setStatusBadge = (text, tone = 'neutral') => {
        const badge = getEl(config?.statusElId);
        if (!badge) return;

        const isCompact = badge.dataset.compact === '1';
        badge.textContent = text;
        badge.className = isCompact
            ? 'inline-flex items-center justify-center gap-1 rounded-full border px-2 py-0.5 text-[10px] font-semibold whitespace-nowrap '
            : 'inline-flex items-center gap-1.5 rounded-full border px-2.5 py-0.5 text-[11px] font-semibold ';

        if (tone === 'live') {
            badge.className += 'border-emerald-300 bg-emerald-50 text-emerald-800';
        } else if (tone === 'local') {
            badge.className += 'border-sky-300 bg-sky-50 text-sky-800';
        } else if (tone === 'error') {
            badge.className += 'border-rose-300 bg-rose-50 text-rose-800';
        } else {
            badge.className += 'border-slate-200 bg-slate-100 text-slate-700';
        }
    };

    const setHint = (text, isError = false) => {
        const hint = getEl(config?.hintElId);
        if (!hint) return;

        hint.textContent = text;
        hint.className = isError
            ? 'mt-2 text-xs font-medium text-rose-700'
            : 'mt-2 text-[11px] leading-relaxed text-slate-500';
    };

    const syncButtons = () => {
        const camBtn = getEl(config?.cameraBtnId);
        const screenBtn = getEl(config?.screenBtnId);
        const placeholder = getEl(config?.placeholderElId);
        const videoEl = getEl(config?.videoElId);

        const camActive = Boolean(cameraStream);
        const screenActive = Boolean(screenStream);

        if (videoEl && placeholder) {
            videoEl.classList.toggle('hidden', !camActive);
            placeholder.classList.toggle('hidden', camActive);
        }

        if (camBtn) {
            const isCompact = camBtn.dataset.compact === '1';
            const hideWhenActive = camBtn.dataset.hideWhenActive === '1';
            const sizeClasses = isCompact
                ? 'w-full rounded-lg px-2.5 py-1 text-[11px] font-semibold transition'
                : 'w-full rounded-xl px-3 py-2 text-xs font-semibold transition';

            if (hideWhenActive && camActive) {
                camBtn.className = 'hidden';
            } else {
                camBtn.textContent = camActive ? 'Matikan Kamera' : 'Aktifkan Kamera';
                camBtn.className = camActive
                    ? `${sizeClasses} border border-slate-300 bg-white text-slate-700 hover:bg-slate-50`
                    : `${sizeClasses} bg-blue-700 text-white hover:bg-blue-800`;
            }
        }

        if (screenBtn) {
            const isCompact = screenBtn.dataset.compact === '1';
            const sizeClasses = isCompact
                ? 'w-full rounded-lg px-2.5 py-1 text-[11px] font-semibold transition'
                : 'w-full rounded-xl px-3 py-2 text-xs font-semibold transition';

            screenBtn.textContent = screenActive ? 'Hentikan Berbagi' : 'Bagikan Layar';
            screenBtn.className = screenActive
                ? `${sizeClasses} border border-rose-300 bg-rose-50 text-rose-700 hover:bg-rose-100`
                : `${sizeClasses} border border-slate-300 bg-white text-slate-700 hover:bg-slate-50`;
        }
    };

    const notifyBackend = async ({ cameraStatus = null, screenShareStatus = null, message = null }) => {
        if (window.Livewire && cameraStatus !== null) {
            window.Livewire.dispatch('exam-camera-status-changed', {
                status: cameraStatus,
                message,
            });
        }

        if (window.Livewire && screenShareStatus !== null) {
            window.Livewire.dispatch('exam-screen-status-changed', {
                status: screenShareStatus,
                message,
            });
        }

        if (config?.heartbeatUrl && window.axios) {
            try {
                await window.axios.post(config.heartbeatUrl, {
                    ...(cameraStatus ? { camera_status: cameraStatus } : {}),
                    ...(screenShareStatus ? { screen_share_status: screenShareStatus } : {}),
                });
            } catch {
                // Livewire dispatch already attempts sync; heartbeat failure will retry on poll.
            }
        }
    };

    const ensureLivekitConnected = async () => {
        if (!config?.livekitEnabled || !config?.tokenUrl || !config?.examId) {
            return null;
        }

        if (room && room.state === 'connected') {
            return room;
        }

        const { Room, RoomEvent } = await loadLivekit();
        const { data } = await window.axios.post(config.tokenUrl, {
            exam_id: config.examId,
        });

        room = new Room({
            adaptiveStream: true,
            dynacast: true,
        });

        room.on(RoomEvent.Disconnected, () => {
            if (cameraStream) {
                setStatusBadge('Kamera Lokal Aktif (LiveKit terputus)', 'local');
            }
        });

        await room.connect(data.url, data.token);

        return room;
    };

    const checkBrowserMediaSupport = () => {
        if (!window.isSecureContext || !navigator.mediaDevices?.getUserMedia) {
            const origin = window.location.origin;
            const msg = `Browser memblokir akses kamera di ${origin}. Buka aplikasi melalui http://127.0.0.1:8000, http://localhost:8000, atau HTTPS.`;
            setStatusBadge('Butuh HTTPS / localhost', 'error');
            setHint(msg, true);
            return false;
        }

        return true;
    };

    const startCamera = async () => {
        if (!getEl(config?.videoElId)) {
            return;
        }

        if (!checkBrowserMediaSupport()) {
            return;
        }

        try {
            setStatusBadge('Meminta izin kamera...', 'neutral');
            cameraStream = await navigator.mediaDevices.getUserMedia({
                video: {
                    width: { ideal: 640 },
                    height: { ideal: 360 },
                    frameRate: { ideal: 15, max: 24 },
                },
                audio: false,
            });
            setCameraConsent(true);

            const videoEl = getEl(config?.videoElId);
            if (videoEl) {
                videoEl.srcObject = cameraStream;
                videoEl.muted = true;
                videoEl.playsInline = true;
                await videoEl.play().catch(() => {});
            }

            const rawTrack = cameraStream.getVideoTracks()[0];
            rawTrack.addEventListener('ended', () => {
                stopCamera();
            });

            syncButtons();

            if (config?.livekitEnabled) {
                try {
                    const { LocalVideoTrack, Track, VideoPresets } = await loadLivekit();
                    const lkRoom = await ensureLivekitConnected();
                    if (lkRoom) {
                        cameraTrack = new LocalVideoTrack(rawTrack, undefined, true);
                        await lkRoom.localParticipant.publishTrack(cameraTrack, {
                            source: Track.Source.Camera,
                            videoEncoding: VideoPresets.h360.encoding,
                            simulcast: true,
                            videoSimulcastLayers: [VideoPresets.h90, VideoPresets.h180],
                        });
                        setStatusBadge('Kamera Live (LiveKit)', 'live');
                        setHint('Kamera aktif dan terhubung ke ruang pengawasan LiveKit.');
                        await notifyBackend({
                            cameraStatus: 'ready',
                            message: 'Kamera aktif dan terhubung ke LiveKit.',
                        });
                        return;
                    }
                } catch (lkErr) {
                    setStatusBadge('Kamera Lokal Aktif', 'local');
                    setHint(
                        `Kamera lokal menyala, namun server LiveKit belum merespons (${lkErr?.message || 'cek LIVEKIT_URL'}).`,
                        true
                    );
                    await notifyBackend({
                        cameraStatus: 'ready',
                        message: 'Kamera lokal aktif (server LiveKit belum terhubung).',
                    });
                    return;
                }
            }

            setStatusBadge('Kamera Lokal Aktif', 'local');
            setHint(
                'Kamera lokal aktif di browser Anda. Untuk mengirim stream ke dashboard guru, aktifkan LiveKit Server (LIVEKIT_ENABLED=true).'
            );
            await notifyBackend({
                cameraStatus: 'ready',
                message: 'Kamera browser siswa aktif.',
            });
        } catch (err) {
            const parsed = parseUserError(err, 'camera');
            cameraStream = null;
            setCameraConsent(false);
            syncButtons();
            setStatusBadge(parsed.status === 'denied' ? 'Izin Kamera Ditolak' : 'Kamera Error', 'error');
            setHint(parsed.message, true);
            await notifyBackend({
                cameraStatus: parsed.status,
                message: parsed.message,
            });
        }
    };

    const stopCamera = async () => {
        setCameraConsent(false);
        if (room && cameraTrack) {
            try {
                await room.localParticipant.unpublishTrack(cameraTrack, true);
            } catch {
                // Ignore if already disconnected
            }
        }

        if (cameraTrack) {
            cameraTrack.stop();
            cameraTrack = null;
        }

        if (cameraStream) {
            cameraStream.getTracks().forEach((track) => track.stop());
            cameraStream = null;
        }

        const videoEl = getEl(config?.videoElId);
        if (videoEl) {
            videoEl.srcObject = null;
        }

        syncButtons();
        setStatusBadge('Kamera Nonaktif', 'neutral');
        setHint('Kamera dimatikan. Klik "Aktifkan Kamera" untuk menyalakan kembali.');
        await notifyBackend({
            cameraStatus: 'not_requested',
            message: 'Kamera dimatikan oleh siswa.',
        });
    };

    const toggleCamera = async () => {
        if (cameraStream) {
            await stopCamera();
        } else {
            await startCamera();
        }
    };

    const startScreenShare = async () => {
        if (!window.isSecureContext || !navigator.mediaDevices?.getDisplayMedia) {
            setHint(
                'Screen share memerlukan http://127.0.0.1:8000, http://localhost:8000, atau HTTPS.',
                true
            );
            return;
        }

        try {
            screenStream = await navigator.mediaDevices.getDisplayMedia({
                video: {
                    frameRate: { ideal: 10, max: 15 },
                },
                audio: false,
            });

            const rawTrack = screenStream.getVideoTracks()[0];
            rawTrack.addEventListener('ended', () => {
                stopScreenShare();
            });

            syncButtons();

            if (config?.livekitEnabled) {
                try {
                    const { LocalVideoTrack, Track, VideoPresets } = await loadLivekit();
                    const lkRoom = await ensureLivekitConnected();
                    if (lkRoom) {
                        screenTrack = new LocalVideoTrack(rawTrack, undefined, true);
                        await lkRoom.localParticipant.publishTrack(screenTrack, {
                            source: Track.Source.ScreenShare,
                            videoEncoding: VideoPresets.h720.encoding,
                        });
                    }
                } catch (lkErr) {
                    setHint(
                        `Berbagi layar aktif di browser, namun LiveKit belum terhubung (${lkErr?.message || 'cek server'}).`,
                        true
                    );
                }
            }

            await notifyBackend({
                screenShareStatus: 'active',
                message: 'Berbagi layar aktif melalui izin browser.',
            });
        } catch (err) {
            const parsed = parseUserError(err, 'screen');
            screenStream = null;
            syncButtons();
            setHint(parsed.message, true);
        }
    };

    const stopScreenShare = async () => {
        if (room && screenTrack) {
            try {
                await room.localParticipant.unpublishTrack(screenTrack, true);
            } catch {
                // Ignore if already disconnected
            }
        }

        if (screenTrack) {
            screenTrack.stop();
            screenTrack = null;
        }

        if (screenStream) {
            screenStream.getTracks().forEach((track) => track.stop());
            screenStream = null;
        }

        syncButtons();
        await notifyBackend({
            screenShareStatus: 'stopped',
            message: 'Berbagi layar dihentikan.',
        });
    };

    const toggleScreenShare = async () => {
        if (screenStream) {
            await stopScreenShare();
        } else {
            await startScreenShare();
        }
    };

    const cleanup = () => {
        cameraStream?.getTracks().forEach((t) => t.stop());
        screenStream?.getTracks().forEach((t) => t.stop());
        cameraStream = null;
        screenStream = null;
        if (room) {
            room.disconnect();
            room = null;
        }
    };

    const init = (options) => {
        cleanup();
        config = options;
        syncButtons();
        window.addEventListener('pagehide', cleanup, { once: true });

        if (Boolean(options?.autoStartIfReady) || hasCameraConsent()) {
            startCamera();
        }
    };

    return {
        init,
        startCamera,
        stopCamera,
        toggleCamera,
        startScreenShare,
        stopScreenShare,
        toggleScreenShare,
        cleanup,
    };
}
