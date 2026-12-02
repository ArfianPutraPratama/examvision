export function createMonitoringRealtimeController() {
    let activeExamId = null;

    const updatePrediction = (prediction) => {
        const studentId = String(prediction.student_id);
        const emotionConfidence = Number(prediction.emotion_confidence);
        const hasEmotionConfidence =
            prediction.emotion_confidence !== null && Number.isFinite(emotionConfidence);
        const faceLabel = prediction.face_detected
            ? `${prediction.emotion || 'Ekspresi'}${hasEmotionConfidence ? ` · ${(emotionConfidence * 100).toFixed(1)}%` : ''}`
            : '';

        document.querySelectorAll(`[data-ai-prediction="${studentId}"]`).forEach((panel) => {
            const label = panel.querySelector('[data-ai-label]');
            const confidence = panel.querySelector('[data-ai-confidence]');
            const state = panel.querySelector('[data-ai-state]');

            if (label) {
                label.textContent = prediction.face_detected
                    ? prediction.emotion || 'Tidak tersedia'
                    : 'Wajah tidak terdeteksi';
            }
            if (confidence) {
                confidence.textContent =
                    prediction.face_detected && prediction.emotion_confidence !== null
                        ? `${(Number(prediction.emotion_confidence) * 100).toFixed(1)}%`
                        : '—';
            }
            if (state) {
                state.textContent = prediction.face_detected ? 'Wajah terdeteksi' : 'Tidak ada wajah';
            }
        });

        document.querySelectorAll(`[data-ai-face-box="${studentId}"]`).forEach((box) => {
            const bounds = prediction.bounding_box;
            const imageWidth = Number(prediction.image_width);
            const imageHeight = Number(prediction.image_height);
            const overlayLabel = box.querySelector('[data-ai-face-label]');
            const previewStage = box.closest('[data-preview-stage]');
            if (overlayLabel) {
                overlayLabel.textContent = faceLabel;
            }
            if (!prediction.face_detected || !bounds || !imageWidth || !imageHeight) {
                box.classList.add('hidden');
                return;
            }

            previewStage?.style.setProperty('--preview-ratio', `${imageWidth / imageHeight}`);
            box.style.left = `${(bounds.x / imageWidth) * 100}%`;
            box.style.top = `${(bounds.y / imageHeight) * 100}%`;
            box.style.width = `${(bounds.width / imageWidth) * 100}%`;
            box.style.height = `${(bounds.height / imageHeight) * 100}%`;
            box.classList.remove('hidden');
        });
    };

    const connect = (examId) => {
        const id = examId ? Number(examId) : null;
        if (!window.Echo || !id || id === activeExamId) return;

        if (activeExamId) {
            window.Echo.leave(`exam.${activeExamId}.monitoring`);
        }

        activeExamId = id;
        window.Echo.private(`exam.${id}.monitoring`)
            .listen('.ai.prediction.updated', (event) => {
                updatePrediction(event);
                window.Livewire?.dispatch('exam-monitoring-updated', { examId: id });
            })
            .listen('.attempt.monitoring.updated', () => {
                window.Livewire?.dispatch('exam-monitoring-updated', { examId: id });
            });
    };

    const disconnect = () => {
        if (activeExamId && window.Echo) {
            window.Echo.leave(`exam.${activeExamId}.monitoring`);
        }
        activeExamId = null;
    };

    return { connect, disconnect };
}
