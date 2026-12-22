<?php

    namespace App\Models;

    use Illuminate\Database\Eloquent\Casts\Attribute;
    use Illuminate\Database\Eloquent\Factories\HasFactory;
    use Illuminate\Database\Eloquent\Model;

    /**
     * @mixin IdeHelperLegacyDocument
     */
    class LegacyDocument extends Model
    {
        use HasFactory;

        protected $casts = [
            'journal_date' => 'immutable_date',
            'upload_date' => 'immutable_date',
            'cheque_date' => 'immutable_date',
            'particulars' => 'array',
            'other_details' => 'array',
        ];

        public static function stripCodeMask(?string $code): string
        {
            return preg_replace('/^(\d{3})-(\d{0,2})-?(\d{0,2})-?/', '$1$2$3', $code ?? '');
        }

        public function scanned_documents()
        {
            return $this->morphMany(ScannedDocument::class, 'documentable');
        }

        public function fund_cluster()
        {
            return $this->belongsTo(FundCluster::class);
        }

        public function uploader()
        {
            return $this->belongsTo(User::class, 'uploader_id');
        }
    }
