<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** The Treasurer's report to the AGM: narrative written by the Treasurer, figures from the books. */
class TreasurerReport extends Model
{
    public const DRAFT = 'draft';
    public const FINAL = 'final';

    public const STATUSES = [self::DRAFT => 'Draft', self::FINAL => 'Final'];

    /** Narrative sections in the order they are printed. */
    public const SECTIONS = [
        'introduction' => 'Introduction',
        'highlights' => 'Financial highlights',
        'challenges' => 'Challenges',
        'outlook' => 'Outlook for the coming year',
        'recommendations' => 'Recommendations to the AGM',
    ];

    protected $fillable = ['financial_year_id', 'status', 'presented_on', 'presented_by', 'introduction', 'highlights', 'challenges', 'outlook', 'recommendations', 'created_by'];

    protected $casts = ['presented_on' => 'date'];

    public function financialYear(): BelongsTo
    {
        return $this->belongsTo(FinancialYear::class);
    }
}
