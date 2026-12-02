let livekitPromise = null;
function loadLivekit() {
    if (!livekitPromise) {
        livekitPromise = import('livekit-client');
    }
    return livekitPromise;
}

if (typeof document !== 'undefined') {
    document.addEventListener('click', (event) => {
        const button = event.target.closest('[data-preview-fullscreen]');
        if (!button) return;

        const preview = button.closest('[data-preview-container]');
        if (!preview) return;

        const action = document.fullscreenElement === preview
            ? document.exitFullscreen()
            : preview.requestFullscreen();

        action.catch((error) => {
            console.error('Unable to toggle the monitoring preview fullscreen mode.', error);
        });
    });
}

export function createTeacherMonitorController() {
    let room = null;
    let currentExamId = null;
    let focusedStudentId = null;
    let livekitEnabled = false;
    let tokenUrl = '/api/livekit/token';
    let trackSourceEnum = null;
    let videoQualityEnum = null;
    let visibilityObserver = null;

    const visibleStudentIds = new Set();
    const subscribedCameraTracks = new Map(); // studentId -> Track
    const subscribedScreenTracks = new Map(); // studentId -> Track

    const extractStudentId = (identity) => {
        if (!identity || !identity.startsWith('student-')) {
            return null;
        }
        return identity.replace('student-', '');
    };

    const setBadge = (text, tone = 'neutral') => {
        const el = document.getElementById('teacher-livekit-badge');
        if (!el) return;

        el.textContent = text;
        el.className = 'inline-flex items-center gap-1.5 rounded-full border px-2.5 py-0.5 text-xs font-semibold ';
        if (tone === 'live') {
            el.className += 'border-emerald-300 bg-emerald-50 text-emerald-800';
        } else if (tone === 'error') {
            el.className += 'border-rose-300 bg-rose-50 text-rose-800';
        } else {
            el.className += 'border-amber-300 bg-amber-50 text-amber-800';
        }
    };

    const mountTrackIntoSlot = (slot, track) => {
        if (!slot || !track) return;

        const existingVideo = slot.querySelector('video[data-lk-attached="1"]');
        if (existingVideo && existingVideo.dataset.lkTrackSid === track.sid) {
            return;
        }

        slot.querySelectorAll('video[data-lk-attached="1"]').forEach((node) => node.remove());

        const placeholder = slot.querySelector('[data-lk-placeholder]');
        if (placeholder) {
            placeholder.classList.add('hidden');
        }

        const videoEl = track.attach();
        videoEl.dataset.lkAttached = '1';
        videoEl.dataset.lkTrackSid = track.sid || '';
        videoEl.autoplay = true;
        videoEl.playsInline = true;
        videoEl.muted = true;
        videoEl.className = 'h-full w-full rounded-xl object-cover';
        const previewStage = slot.closest('[data-preview-stage]');
        const updatePreviewRatio = () => {
            if (previewStage && videoEl.videoWidth && videoEl.videoHeight) {
                previewStage.style.setProperty('--preview-ratio', `${videoEl.videoWidth / videoEl.videoHeight}`);
            }
        };
        videoEl.addEventListener('loadedmetadata', updatePreviewRatio);
        slot.appendChild(videoEl);
        updatePreviewRatio();
    };

    const clearSlot = (slot) => {
        if (!slot) return;
        slot.querySelectorAll('video[data-lk-attached="1"]').forEach((node) => node.remove());
        const placeholder = slot.querySelector('[data-lk-placeholder]');
        if (placeholder) {
            placeholder.classList.remove('hidden');
        }
    };

    const syncAllVisibleSlots = () => {
        observeVisibleSlots();

        document.querySelectorAll('[data-lk-student-cam]').forEach((slot) => {
            const studentId = slot.dataset.lkStudentCam;
            const track = subscribedCameraTracks.get(studentId);
            if (track) {
                mountTrackIntoSlot(slot, track);
            }
        });

        document.querySelectorAll('[data-lk-focus-cam]').forEach((slot) => {
            const studentId = slot.dataset.lkFocusCam;
            const track = subscribedCameraTracks.get(studentId);
            if (track) {
                mountTrackIntoSlot(slot, track);
            }
        });

        document.querySelectorAll('[data-lk-focus-screen]').forEach((slot) => {
            const studentId = slot.dataset.lkFocusScreen;
            const track = subscribedScreenTracks.get(studentId);
            if (track) {
                mountTrackIntoSlot(slot, track);
            }
        });
    };

    const shouldSubscribeCamera = (studentId) => {
        const isFocused = focusedStudentId !== null && String(focusedStudentId) === studentId;
        if (isFocused) {
            return true;
        }

        // Subscribe only to cards visible near/inside viewport to cap decoder & bandwidth load on 50-student grids.
        return visibleStudentIds.has(studentId);
    };

    const applyCameraQuality = (publication, studentId) => {
        if (!videoQualityEnum || !publication.isSubscribed) return;

        const isFocused = focusedStudentId !== null && String(focusedStudentId) === studentId;
        publication.setVideoQuality(isFocused ? videoQualityEnum.HIGH : videoQualityEnum.LOW);
        publication.setVideoFPS(isFocused ? 15 : 8);
    };

    const syncSelectiveSubscriptions = () => {
        if (!room || !trackSourceEnum) return;

        room.remoteParticipants.forEach((participant) => {
            const studentId = extractStudentId(participant.identity);
            if (!studentId) return;

            const isFocused = focusedStudentId !== null && String(focusedStudentId) === studentId;

            participant.trackPublications.forEach((publication) => {
                if (publication.source === trackSourceEnum.Camera) {
                    const wantCam = shouldSubscribeCamera(studentId);
                    if (publication.isSubscribed !== wantCam) {
                        publication.setSubscribed(wantCam);
                    }
                    if (wantCam) {
                        applyCameraQuality(publication, studentId);
                    }
                } else if (publication.source === trackSourceEnum.ScreenShare) {
                    if (publication.isSubscribed !== isFocused) {
                        publication.setSubscribed(isFocused);
                    }
                }
            });
        });
    };

    const observeVisibleSlots = () => {
        if (typeof window.IntersectionObserver === 'undefined') {
            document.querySelectorAll('[data-lk-student-cam]').forEach((slot) => {
                visibleStudentIds.add(slot.dataset.lkStudentCam);
            });
            return;
        }

        if (!visibilityObserver) {
            visibilityObserver = new window.IntersectionObserver(
                (entries) => {
                    let changed = false;
                    entries.forEach((entry) => {
                        const studentId = entry.target.dataset.lkStudentCam;
                        if (!studentId) return;

                        if (entry.isIntersecting) {
                            if (!visibleStudentIds.has(studentId)) {
                                visibleStudentIds.add(studentId);
                                changed = true;
                            }
                        } else if (visibleStudentIds.has(studentId)) {
                            visibleStudentIds.delete(studentId);
                            changed = true;
                        }
                    });

                    if (changed) {
                        syncSelectiveSubscriptions();
                    }
                },
                {
                    rootMargin: '150px 0px',
                    threshold: 0.01,
                }
            );
        }

        visibilityObserver.disconnect();
        const activeIdsInDom = new Set();

        document.querySelectorAll('[data-lk-student-cam]').forEach((slot) => {
            const studentId = slot.dataset.lkStudentCam;
            if (!studentId) return;
            activeIdsInDom.add(studentId);
            visibilityObserver.observe(slot);
        });

        // Unsubscribe cameras for cards filtered out of the DOM
        Array.from(visibleStudentIds).forEach((id) => {
            if (!activeIdsInDom.has(id)) {
                visibleStudentIds.delete(id);
            }
        });
    };

    const connectExamRoom = async (examId) => {
        if (room) {
            room.disconnect();
            room = null;
        }

        subscribedCameraTracks.clear();
        subscribedScreenTracks.clear();
        currentExamId = examId;

        if (!livekitEnabled || !examId) {
            return;
        }

        try {
            setBadge('Menyambungkan LiveKit...', 'neutral');
            const { Room, RoomEvent, Track, VideoQuality } = await loadLivekit();
            trackSourceEnum = Track.Source;
            videoQualityEnum = VideoQuality;

            const { data } = await window.axios.post(tokenUrl, { exam_id: examId });

            room = new Room({
                adaptiveStream: true,
                dynacast: true,
            });

            room.on(RoomEvent.ParticipantConnected, () => {
                observeVisibleSlots();
                syncSelectiveSubscriptions();
            });

            room.on(RoomEvent.TrackPublished, (publication, participant) => {
                const studentId = extractStudentId(participant.identity);
                if (!studentId) return;

                if (publication.source === trackSourceEnum.Camera) {
                    if (shouldSubscribeCamera(studentId)) {
                        publication.setSubscribed(true);
                        applyCameraQuality(publication, studentId);
                    }
                } else if (
                    publication.source === trackSourceEnum.ScreenShare &&
                    focusedStudentId !== null &&
                    String(focusedStudentId) === studentId
                ) {
                    publication.setSubscribed(true);
                }
            });

            room.on(RoomEvent.TrackSubscribed, (track, publication, participant) => {
                const studentId = extractStudentId(participant.identity);
                if (!studentId) return;

                if (publication.source === trackSourceEnum.Camera) {
                    subscribedCameraTracks.set(studentId, track);
                    applyCameraQuality(publication, studentId);
                } else if (publication.source === trackSourceEnum.ScreenShare) {
                    subscribedScreenTracks.set(studentId, track);
                }

                syncAllVisibleSlots();
            });

            room.on(RoomEvent.TrackUnsubscribed, (track, publication, participant) => {
                const studentId = extractStudentId(participant.identity);
                if (!studentId) return;

                track.detach();

                if (publication.source === trackSourceEnum.Camera) {
                    subscribedCameraTracks.delete(studentId);
                    clearSlot(document.querySelector(`[data-lk-student-cam="${studentId}"]`));
                    clearSlot(document.querySelector(`[data-lk-focus-cam="${studentId}"]`));
                } else if (publication.source === trackSourceEnum.ScreenShare) {
                    subscribedScreenTracks.delete(studentId);
                    clearSlot(document.querySelector(`[data-lk-focus-screen="${studentId}"]`));
                }
            });

            room.on(RoomEvent.Disconnected, () => {
                setBadge('LiveKit Terputus', 'error');
            });

            await room.connect(data.url, data.token, { autoSubscribe: false });
            observeVisibleSlots();
            syncSelectiveSubscriptions();
            setBadge('LiveKit Terhubung', 'live');
        } catch (err) {
            setBadge('Gagal Konek LiveKit', 'error');
            console.warn('ExamVision LiveKit monitor warning:', err);
        }
    };

    const setFocusedStudent = (studentId) => {
        focusedStudentId = studentId ?? null;
        observeVisibleSlots();
        syncSelectiveSubscriptions();
        window.setTimeout(syncAllVisibleSlots, 50);
    };

    const init = ({ enabled, examId, endpoint }) => {
        livekitEnabled = Boolean(enabled);
        tokenUrl = endpoint || '/api/livekit/token';

        observeVisibleSlots();

        if (!livekitEnabled) {
            setBadge('LiveKit Nonaktif (.env)', 'neutral');
            return;
        }

        if (examId !== currentExamId) {
            connectExamRoom(examId);
        } else {
            syncSelectiveSubscriptions();
            syncAllVisibleSlots();
        }
    };

    const disconnect = () => {
        visibilityObserver?.disconnect();
        visibilityObserver = null;
        if (room) {
            room.disconnect();
            room = null;
        }
    };

    return {
        init,
        setFocusedStudent,
        syncAllVisibleSlots,
        disconnect,
    };
}
