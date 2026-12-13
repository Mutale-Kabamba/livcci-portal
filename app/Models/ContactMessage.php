<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class ContactMessage extends Model
{
    public const SUBJECTS = [
        'membership' => 'Membership',
        'events' => 'Events & workshops',
        'advocacy' => 'Policy & advocacy',
        'partnership' => 'Partnerships',
        'directory' => 'Member directory',
        'general' => 'General inquiry',
    ];

    protected $fillable = ['name', 'email', 'phone', 'subject', 'message', 'ip_address', 'read_at'];

    protected function casts(): array
    {
        return ['read_at' => 'datetime'];
    }

    public function scopeUnread(Builder $query): Builder
    {
        return $query->whereNull('read_at');
    }

    public function getSubjectLabelAttribute(): string
    {
        return self::SUBJECTS[$this->subject] ?? ucfirst((string) $this->subject);
    }
}
