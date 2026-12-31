<?php

declare(strict_types=1);

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

final class AnalyticsService
{
    /**
     * Menghitung ringkasan eksekutif, kinerja per divisi, dan akurasi IndoBERT langsung di SQL engine.
     *
     * @return array<string, mixed>
     */
    public function getExecutiveSummary(?string $fromDate = null, ?string $toDate = null): array
    {
        $fromTs = $fromDate !== null && $fromDate !== ''
            ? Carbon::parse($fromDate)->startOfDay()->toDateTimeString()
            : null;
        $toTs = $toDate !== null && $toDate !== ''
            ? Carbon::parse($toDate)->endOfDay()->toDateTimeString()
            : null;

        $frtExpr = $this->minuteDiffExpression('created_at', 'first_responded_at');
        $resExpr = $this->minuteDiffExpression('created_at', 'completed_at');

        $overall = DB::table('requests')
            ->when($fromTs !== null, static fn ($q) => $q->where('created_at', '>=', $fromTs))
            ->when($toTs !== null, static fn ($q) => $q->where('created_at', '<=', $toTs))
            ->selectRaw("
                COUNT(*) as total_tiket,
                COALESCE(SUM(CASE WHEN status IN ('diajukan','diverifikasi') THEN 1 ELSE 0 END), 0) as menunggu,
                COALESCE(SUM(CASE WHEN status = 'diproses' THEN 1 ELSE 0 END), 0) as diproses,
                COALESCE(SUM(CASE WHEN status IN ('selesai','ditutup') THEN 1 ELSE 0 END), 0) as selesai,
                COALESCE(SUM(CASE WHEN status = 'ditolak' THEN 1 ELSE 0 END), 0) as ditolak,
                AVG(CASE WHEN first_responded_at IS NOT NULL THEN {$frtExpr} END) as avg_respons_menit,
                AVG(CASE WHEN completed_at IS NOT NULL THEN {$resExpr} END) as avg_penyelesaian_menit,
                AVG(rating) as avg_rating,
                COUNT(rating) as total_dirating
            ")
            ->first();

        $reqFrtExpr = $this->minuteDiffExpression('requests.created_at', 'requests.first_responded_at');
        $reqResExpr = $this->minuteDiffExpression('requests.created_at', 'requests.completed_at');

        $divisionRows = DB::table('categories')
            ->leftJoin('services', 'services.category_id', '=', 'categories.id')
            ->leftJoin('requests', static function ($join) use ($fromTs, $toTs): void {
                $join->on('requests.service_id', '=', 'services.id');
                if ($fromTs !== null) {
                    $join->where('requests.created_at', '>=', $fromTs);
                }
                if ($toTs !== null) {
                    $join->where('requests.created_at', '<=', $toTs);
                }
            })
            ->groupBy('categories.id', 'categories.kode', 'categories.nama')
            ->orderBy('categories.id')
            ->selectRaw("
                categories.id as category_id,
                categories.kode,
                categories.nama,
                COUNT(requests.id) as total_tiket,
                COALESCE(SUM(CASE WHEN requests.status IN ('diajukan','diverifikasi') THEN 1 ELSE 0 END), 0) as menunggu,
                COALESCE(SUM(CASE WHEN requests.status = 'diproses' THEN 1 ELSE 0 END), 0) as diproses,
                COALESCE(SUM(CASE WHEN requests.status IN ('selesai','ditutup') THEN 1 ELSE 0 END), 0) as selesai,
                COALESCE(SUM(CASE WHEN requests.status = 'ditolak' THEN 1 ELSE 0 END), 0) as ditolak,
                AVG(CASE WHEN requests.first_responded_at IS NOT NULL THEN {$reqFrtExpr} END) as avg_respons_menit,
                AVG(CASE WHEN requests.completed_at IS NOT NULL THEN {$reqResExpr} END) as avg_penyelesaian_menit,
                AVG(requests.rating) as avg_rating,
                COUNT(requests.rating) as total_dirating
            ")
            ->get();

        $aiRow = DB::table('ai_classifications')
            ->when($fromTs !== null, static fn ($q) => $q->where('created_at', '>=', $fromTs))
            ->when($toTs !== null, static fn ($q) => $q->where('created_at', '<=', $toTs))
            ->selectRaw("
                COUNT(*) as total_klasifikasi,
                COALESCE(SUM(CASE WHEN review_status = 'menunggu' THEN 1 ELSE 0 END), 0) as menunggu,
                COALESCE(SUM(CASE WHEN review_status = 'sesuai' THEN 1 ELSE 0 END), 0) as sesuai,
                COALESCE(SUM(CASE WHEN review_status = 'dikoreksi' THEN 1 ELSE 0 END), 0) as dikoreksi,
                AVG(confidence) as avg_confidence
            ")
            ->first();

        $sesuai = (int) ($aiRow->sesuai ?? 0);
        $dikoreksi = (int) ($aiRow->dikoreksi ?? 0);
        $reviewed = $sesuai + $dikoreksi;

        return [
            'periode' => [
                'from' => $fromDate ?: null,
                'to'   => $toDate ?: null,
            ],
            'ringkasan' => [
                'total_tiket'                   => (int) ($overall->total_tiket ?? 0),
                'menunggu'                      => (int) ($overall->menunggu ?? 0),
                'diproses'                      => (int) ($overall->diproses ?? 0),
                'selesai'                       => (int) ($overall->selesai ?? 0),
                'ditolak'                       => (int) ($overall->ditolak ?? 0),
                'rata_rata_respons_menit'       => $this->roundNullable($overall->avg_respons_menit ?? null, 1),
                'rata_rata_penyelesaian_menit'  => $this->roundNullable($overall->avg_penyelesaian_menit ?? null, 1),
                'rata_rata_rating'              => $this->roundNullable($overall->avg_rating ?? null, 2),
                'total_dirating'                => (int) ($overall->total_dirating ?? 0),
            ],
            'per_divisi' => $divisionRows->map(fn (object $row): array => [
                'category_id'                   => (int) $row->category_id,
                'kode'                          => (string) $row->kode,
                'nama'                          => (string) $row->nama,
                'total_tiket'                   => (int) $row->total_tiket,
                'menunggu'                      => (int) $row->menunggu,
                'diproses'                      => (int) $row->diproses,
                'selesai'                       => (int) $row->selesai,
                'ditolak'                       => (int) $row->ditolak,
                'rata_rata_respons_menit'       => $this->roundNullable($row->avg_respons_menit ?? null, 1),
                'rata_rata_penyelesaian_menit'  => $this->roundNullable($row->avg_penyelesaian_menit ?? null, 1),
                'rata_rata_rating'              => $this->roundNullable($row->avg_rating ?? null, 2),
                'total_dirating'                => (int) $row->total_dirating,
            ])->all(),
            'kinerja_ai' => [
                'total_klasifikasi'      => (int) ($aiRow->total_klasifikasi ?? 0),
                'menunggu'               => (int) ($aiRow->menunggu ?? 0),
                'sesuai'                 => $sesuai,
                'dikoreksi'              => $dikoreksi,
                'tingkat_akurasi_persen' => $reviewed > 0 ? round(($sesuai / $reviewed) * 100, 1) : null,
                'rata_rata_confidence'   => $this->roundNullable($aiRow->avg_confidence ?? null, 3),
            ],
        ];
    }

    private function minuteDiffExpression(string $startColumn, string $endColumn): string
    {
        if (DB::getDriverName() === 'sqlite') {
            return "(julianday({$endColumn}) - julianday({$startColumn})) * 1440.0";
        }

        return "TIMESTAMPDIFF(MINUTE, {$startColumn}, {$endColumn})";
    }

    private function roundNullable(mixed $value, int $precision): ?float
    {
        return $value !== null ? round((float) $value, $precision) : null;
    }
}
