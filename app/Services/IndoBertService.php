<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\AiClassification;
use App\Models\Category;
use App\Models\ComplaintTicket;
use App\Models\Service;
use Carbon\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

final class IndoBertService
{
    /**
     * Memanggil layanan inferensi IndoBERT (atau mode mock lokal) dengan fail-safe timeout <= 3 detik.
     *
     * @return array<string, mixed>|null
     */
    public function predict(string $judul, string $deskripsi): ?array
    {
        if ((bool) config('services.indobert.mock', true)) {
            return $this->mockPredict($judul, $deskripsi);
        }

        $url = (string) config('services.indobert.url', 'http://127.0.0.1:8001/api/v1/predict');
        $timeout = max(1, min((int) config('services.indobert.timeout', 3), 3));

        try {
            $response = Http::timeout($timeout)
                ->acceptJson()
                ->post($url, [
                    'judul'     => $judul,
                    'deskripsi' => $deskripsi,
                ]);

            if (!$response->successful()) {
                Log::warning('IndoBERT API mengembalikan status gagal.', [
                    'status' => $response->status(),
                ]);

                return null;
            }

            $payload = $response->json();

            if (!is_array($payload) || ($payload['status'] ?? null) !== 'success') {
                Log::warning('IndoBERT API mengembalikan payload tidak valid.');

                return null;
            }

            $categoryId = isset($payload['predicted_category_id']) ? (int) $payload['predicted_category_id'] : null;
            $serviceId = isset($payload['predicted_service_id']) ? (int) $payload['predicted_service_id'] : null;
            $priority = $this->normalizePriority($payload['predicted_priority'] ?? null);
            $confidence = isset($payload['confidence'])
                ? max(0.0, min(1.0, round((float) $payload['confidence'], 3)))
                : null;

            return [
                'model_name'            => (string) ($payload['model_name'] ?? 'indobert-telkomplain-v1'),
                'predicted_category_id' => $categoryId,
                'predicted_service_id'  => $serviceId,
                'predicted_priority'    => $priority,
                'confidence'            => $confidence,
                'raw_response'          => $payload['raw_response'] ?? $payload,
            ];
        } catch (\Throwable $e) {
            Log::warning('IndoBERT API tidak dapat dijangkau atau timeout, beralih ke fallback manual.', [
                'exception' => $e->getMessage(),
            ]);

            return null;
        }
    }

    /**
     * Menyimpan hasil klasifikasi AI ke tabel ai_classifications.
     *
     * @param array<string, mixed> $prediction
     */
    public function saveClassification(ComplaintTicket $ticket, array $prediction): AiClassification
    {
        return AiClassification::create([
            'request_id'            => $ticket->id,
            'model_name'            => (string) ($prediction['model_name'] ?? 'indobert-telkomplain-v1'),
            'predicted_category_id' => $prediction['predicted_category_id'] ?? null,
            'predicted_service_id'  => $prediction['predicted_service_id'] ?? null,
            'predicted_priority'    => $prediction['predicted_priority'] ?? 'sedang',
            'confidence'            => $prediction['confidence'] ?? null,
            'raw_response'          => $prediction['raw_response'] ?? null,
            'review_status'         => 'menunggu',
            'created_at'            => Carbon::now(),
        ]);
    }

    /**
     * Simulasi klasifikasi lokal berbasis kata kunci untuk pengujian dan pengembangan tanpa service Python.
     *
     * @return array<string, mixed>
     */
    private function mockPredict(string $judul, string $deskripsi): array
    {
        $text = strtolower($judul . ' ' . $deskripsi);

        $rules = [
            'IT' => [
                'keywords'   => ['wifi', 'wi-fi', 'internet', 'jaringan', 'sso', 'igracias', 'i-gracias', 'celoe', 'lms', 'login', 'komputer', 'pc', 'lan', 'server', 'e-library', 'error'],
                'services'   => [
                    ['keywords' => ['wifi', 'wi-fi', 'internet', 'jaringan', 'sinyal'], 'match' => 'Wi-Fi'],
                    ['keywords' => ['sso', 'igracias', 'i-gracias', 'login', 'password', 'akun'], 'match' => 'SSO'],
                    ['keywords' => ['celoe', 'lms', 'tugas', 'ujian', '500'], 'match' => 'CeLOE'],
                    ['keywords' => ['komputer', 'pc', 'lab', 'lan', 'keyboard'], 'match' => 'Komputer'],
                ],
                'confidence' => 0.920,
            ],
            'FAS' => [
                'keywords'   => ['ac', 'pendingin', 'proyektor', 'lcd', 'hdmi', 'lampu', 'listrik', 'stopkontak', 'meja', 'kursi', 'pintu', 'lift', 'eskalator', 'bocor'],
                'services'   => [
                    ['keywords' => ['ac', 'pendingin', 'bocor', 'listrik', 'stopkontak', 'lampu'], 'match' => 'AC'],
                    ['keywords' => ['proyektor', 'lcd', 'hdmi', 'layar'], 'match' => 'Proyektor'],
                    ['keywords' => ['meja', 'kursi', 'pintu'], 'match' => 'Meja'],
                    ['keywords' => ['lift', 'eskalator'], 'match' => 'Lift'],
                ],
                'confidence' => 0.910,
            ],
            'KBR' => [
                'keywords'   => ['toilet', 'wc', 'kotor', 'sampah', 'bau', 'sabun', 'taman', 'rumput', 'becek', 'genangan', 'kebersihan', 'saluran', 'mampet'],
                'services'   => [
                    ['keywords' => ['toilet', 'wc', 'air mati', 'saluran', 'mampet'], 'match' => 'Toilet'],
                    ['keywords' => ['sampah', 'bau'], 'match' => 'Sampah'],
                    ['keywords' => ['becek', 'genangan', 'basah', 'hujan'], 'match' => 'Basah'],
                    ['keywords' => ['taman', 'rumput', 'pohon'], 'match' => 'Taman'],
                ],
                'confidence' => 0.895,
            ],
            'KMN' => [
                'keywords'   => ['hilang', 'kehilangan', 'pencurian', 'curi', 'helm', 'motor', 'parkir', 'satpam', 'keamanan', 'mencurigakan', 'tertinggal', 'dompet'],
                'services'   => [
                    ['keywords' => ['hilang', 'kehilangan', 'tertinggal', 'dompet', 'gawai'], 'match' => 'Barang Hilang'],
                    ['keywords' => ['curi', 'pencurian', 'helm', 'motor'], 'match' => 'Pencurian'],
                    ['keywords' => ['parkir', 'akses'], 'match' => 'Parkir'],
                    ['keywords' => ['mencurigakan', 'keributan', 'satpam'], 'match' => 'Mencurigakan'],
                ],
                'confidence' => 0.905,
            ],
            'AKD' => [
                'keywords'   => ['dosen', 'nilai', 'krs', 'jadwal', 'kuliah', 'presensi', 'absen', 'tata usaha', 'legalisir', 'ijazah', 'akademik', 'fakultas'],
                'services'   => [
                    ['keywords' => ['dosen', 'terlambat', 'tidak hadir'], 'match' => 'Dosen'],
                    ['keywords' => ['nilai', 'ipk'], 'match' => 'Nilai'],
                    ['keywords' => ['krs', 'registrasi', 'jadwal', 'bentrok'], 'match' => 'Registrasi'],
                    ['keywords' => ['tata usaha', 'tu', 'legalisir', 'ijazah', 'loket'], 'match' => 'Administrasi'],
                ],
                'confidence' => 0.885,
            ],
        ];

        $matchedKode = 'ANM';
        $matchedServiceHint = null;
        $confidence = 0.780;

        foreach ($rules as $kode => $rule) {
            foreach ($rule['keywords'] as $kw) {
                if (str_contains($text, $kw)) {
                    $matchedKode = $kode;
                    $confidence = $rule['confidence'];

                    foreach ($rule['services'] as $serviceRule) {
                        foreach ($serviceRule['keywords'] as $skw) {
                            if (str_contains($text, $skw)) {
                                $matchedServiceHint = $serviceRule['match'];
                                break 2;
                            }
                        }
                    }

                    break 2;
                }
            }
        }

        $category = Category::where('kode', $matchedKode)->where('is_active', true)->first();
        $service = null;

        if ($category) {
            $serviceQuery = Service::where('category_id', $category->id)->where('is_active', true);

            if ($matchedServiceHint !== null) {
                $service = (clone $serviceQuery)->where('nama', 'like', '%' . $matchedServiceHint . '%')->first();
            }

            $service ??= $serviceQuery->orderBy('id')->first();
        }

        $priority = 'sedang';
        if (preg_match('/bocor|darurat|pencurian|mencurigakan|mati total|macet|hilang|bahaya|error 500/', $text) === 1) {
            $priority = 'tinggi';
        } elseif (preg_match('/rumput|taman|lambat|saran|rapikan/', $text) === 1) {
            $priority = 'rendah';
        }

        return [
            'model_name'            => 'indobert-telkomplain-v1-mock',
            'predicted_category_id' => $category?->id,
            'predicted_service_id'  => $service?->id,
            'predicted_priority'    => $priority,
            'confidence'            => $confidence,
            'raw_response'          => [
                'status'                => 'success',
                'mode'                  => 'mock',
                'label'                 => $matchedKode,
                'category_nama'         => $category?->nama,
                'service_nama'          => $service?->nama,
                'predicted_category_id' => $category?->id,
                'predicted_service_id'  => $service?->id,
                'predicted_priority'    => $priority,
                'confidence'            => $confidence,
            ],
        ];
    }

    private function normalizePriority(mixed $value): string
    {
        $priority = strtolower((string) $value);

        return in_array($priority, ['rendah', 'sedang', 'tinggi'], true) ? $priority : 'sedang';
    }
}
