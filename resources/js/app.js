import './bootstrap';
import {
    bindConnectionListeners,
    createExamTimer,
    formatRemainingSeconds,
} from './monitoring/exam-client';
import { createStudentMediaController } from './livekit/student-media';
import { createTeacherMonitorController } from './livekit/teacher-monitor';
import { createMonitoringRealtimeController } from './monitoring/realtime';
import './echo';

window.ExamVision = {
    createExamTimer,
    bindConnectionListeners,
    formatRemainingSeconds,
};

window.ExamVisionMedia = createStudentMediaController();
window.ExamVisionTeacherMonitor = createTeacherMonitorController();
window.ExamVisionRealtime = createMonitoringRealtimeController();
