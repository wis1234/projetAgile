<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WhatsAppMessage extends Model
{
    protected $table = 'whatsapp_messages';

    protected $fillable = [
        'wa_message_id',
        'webhook_event_id',
        'candidate_id',
        'application_id',
        'document_id',
        'direction',
        'sender_phone',
        'normalized_phone',
        'sender_name',
        'message_type',
        'body',
        'media_id',
        'media_mime_type',
        'media_filename',
        'media_sha256',
        'media_download_status',
        'processing_status',
        'processing_error',
        'received_at',
        'processed_at',
        'metadata',
    ];

    protected $casts = [
        'received_at' => 'datetime',
        'processed_at' => 'datetime',
        'metadata' => 'array',
    ];

    public function webhookEvent(): BelongsTo
    {
        return $this->belongsTo(WhatsAppWebhookEvent::class, 'webhook_event_id');
    }

    public function candidate(): BelongsTo
    {
        return $this->belongsTo(RecruitmentCandidate::class, 'candidate_id');
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(RecruitmentIntakeApplication::class, 'application_id');
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(RecruitmentDocument::class, 'document_id');
    }
}
