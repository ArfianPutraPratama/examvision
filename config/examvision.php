<?php

return [
    'app_display_name' => env('EXAMVISION_DISPLAY_NAME', 'ExamVision'),

    'demo_mode' => (bool) env('EXAMVISION_DEMO_MODE', true),

    'exam' => [
        'max_students_per_room' => (int) env('EXAMVISION_MAX_STUDENTS_PER_ROOM', 2),
        'autosave_debounce_ms' => (int) env('EXAMVISION_AUTOSAVE_DEBOUNCE_MS', 400),
        'monitoring_poll_seconds' => (int) env('EXAMVISION_MONITORING_POLL_SECONDS', 5),
        'offline_threshold_seconds' => (int) env('EXAMVISION_OFFLINE_THRESHOLD_SECONDS', 45),
    ],

    'livekit' => [
        'enabled' => (bool) env('LIVEKIT_ENABLED', false),
        'url' => env('LIVEKIT_URL', 'ws://127.0.0.1:7880'),
        'api_key' => env('LIVEKIT_API_KEY'),
        'api_secret' => env('LIVEKIT_API_SECRET'),
        'room_prefix' => env('LIVEKIT_ROOM_PREFIX', 'examvision-room-'),
        'token_ttl_seconds' => (int) env('LIVEKIT_TOKEN_TTL_SECONDS', 3600),
    ],

    'ai_service' => [
        'enabled' => (bool) env('AI_SERVICE_ENABLED', false),
        'url' => env('AI_SERVICE_URL', 'http://127.0.0.1:8001'),
        'shared_secret' => env('AI_SERVICE_SHARED_SECRET'),
        'sample_interval_seconds' => (int) env('AI_SAMPLE_INTERVAL_SECONDS', 5),
        'default_model_key' => env('AI_DEFAULT_MODEL_KEY', 'vggface-fer2013'),
        'models' => [
            'vggface-fer2013' => [
                'name' => 'VGG-Face FER2013',
                'dataset' => 'FER2013',
                'available' => true,
            ],
            'vggface-rafdb' => [
                'name' => 'VGG-Face Balanced RAF-DB',
                'dataset' => 'Balanced RAF-DB',
                'available' => true,
            ],
        ],
        'class_names' => [
            'angry',
            'disgust',
            'fear',
            'happy',
            'neutral',
            'sad',
            'surprise',
        ],
    ],

    'privacy' => [
        'record_video_by_default' => false,
        'allow_automated_cheating_decisions' => false,
        'expression_label_notice' => 'Perkiraan ekspresi wajah bersifat informatif dan tidak digunakan untuk penilaian, hukuman, atau keputusan otomatis.',
    ],
];
