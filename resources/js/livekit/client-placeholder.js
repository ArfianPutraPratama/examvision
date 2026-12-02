/**
 * LiveKit Client SDK Placeholder (Tahap 3)
 *
 * Modul ini sengaja belum menghubungkan WebRTC/LiveKit SFU pada Tahap 1.
 * Kamera dan screen share siswa pada UI Tahap 1 ditandai eksplisit sebagai DEMO placeholder.
 */

export const LiveKitStageStatus = {
    enabled: false,
    stage: 'Tahap 3',
    notice: 'LiveKit WebRTC belum terpasang. Tidak ada video kamera atau layar nyata yang ditransmisikan.',
};

export async function requestRoomTokenPlaceholder(examId) {
    const response = await window.axios.post('/api/livekit/token', {
        exam_id: examId,
    });

    return response.data;
}
