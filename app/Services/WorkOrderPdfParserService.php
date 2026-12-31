<?php

namespace App\Services;

use Carbon\Carbon;
use Smalot\PdfParser\Parser;
use Throwable;

class WorkOrderPdfParserService
{
    private const MONTH_MAP = [
        'jan' => 1, 'januari' => 1, 'january' => 1,
        'feb' => 2, 'februari' => 2, 'february' => 2,
        'mar' => 3, 'maret' => 3, 'march' => 3,
        'apr' => 4, 'april' => 4,
        'mei' => 5, 'may' => 5,
        'jun' => 6, 'juni' => 6, 'june' => 6,
        'jul' => 7, 'juli' => 7, 'july' => 7,
        'agu' => 8, 'ags' => 8, 'agustus' => 8, 'aug' => 8, 'august' => 8,
        'sep' => 9, 'sept' => 9, 'september' => 9,
        'okt' => 10, 'oktober' => 10, 'oct' => 10, 'october' => 10,
        'nov' => 11, 'november' => 11,
        'des' => 12, 'desember' => 12, 'dec' => 12, 'december' => 12,
    ];

    /**
     * @return array<string, mixed>
     */
    public function parsePdfFile(string $absolutePath): array
    {
        try {
            $parser = new Parser();
            $pdf = $parser->parseFile($absolutePath);
            $text = trim((string) $pdf->getText());
        } catch (Throwable) {
            $text = '';
        }

        if (mb_strlen($text) < 30) {
            return [
                'is_scanned' => true,
                'raw_text' => $text,
                'items' => [],
            ];
        }

        $parsed = $this->parseText($text);
        $parsed['is_scanned'] = false;
        $parsed['raw_text'] = $text;

        return $parsed;
    }

    /**
     * @return array<string, mixed>
     */
    public function parseText(string $text): array
    {
        $normalized = str_replace(["\r\n", "\r"], "\n", $text);
        $lines = array_values(array_filter(array_map(
            fn (string $line) => trim((string) preg_replace('/[\t\x{00A0}]+/u', ' ', $line)),
            explode("\n", $normalized)
        ), fn (string $line) => $line !== ''));

        $woNumber = $this->matchField($normalized, '/WO\s*Number\s*:\s*([^\n\r]+)/i');
        $woCategory = $this->matchField($normalized, '/WO\s*Category\s*:\s*([A-Z0-9_\-\s]+?)(?=\s+Request|\n|$)/i');
        $requestDateRaw = $this->matchField($normalized, '/Request\s*Date\s*:\s*([^\n\r]+?)(?=\s+Estimated\s*Completion|\n|$)/i');
        $estDateRaw = $this->matchField($normalized, '/Estimated\s*Completion\s*Date\s*:\s*([^\n\r]+)/i');

        $remark = $this->extractRemark($lines);
        $revisedRemark = $this->matchField($normalized, '/Revise(?:d)?\s*Remark\s*:\s*([^\n\r]*)/i');
        $settledKmRaw = $this->matchField($normalized, '/Settled\s*Km\s*:\s*([\d.,]+)/i');

        $customerName = $this->extractCustomerName($lines, $normalized);
        $vehicleType = $this->matchField($normalized, '/\bType\s*:\s*([^\n\r]+?)(?=\s+Client\s*:|\n|$)/i');
        $endUserClient = $this->matchField($normalized, '/\bClient\s*:\s*([^\n\r]+)/i');
        $plateNumber = $this->matchField($normalized, '/License\s*Plate\s*:\s*([A-Z0-9\s\-]+?)(?=\s+Name\s*:|\n|$)/i');
        $driverName = $this->matchField($normalized, '/(?<!Cp\.\s)(?<!Cp\.)\bName\s*:\s*([^\n\r]+?)(?=\s+Phone\s*:|\n|$)/i');
        $chassisNumber = $this->matchField($normalized, '/Chassis\s*Number\s*:\s*([A-Z0-9\-]+?)(?=\s+Phone\s*:|\s+Year\s*:|\n|$)/i');
        $driverPhone = $this->extractDriverPhone($lines);
        $engineNumber = $this->matchField($normalized, '/Machine\s*Number\s*:\s*([A-Z0-9\-]+?)(?=\s+Year\s*:|\n|$)/i');
        $yearRaw = $this->matchField($normalized, '/\bYear\s*:\s*(\d{4})/i');
        $color = $this->matchField($normalized, '/\bColor\s*:\s*([^\n\r]+)/i');

        [$approvedByClient, $executedByClient, $executedByPhone] = $this->extractSignatories($lines);

        $odometer = $settledKmRaw ? (int) preg_replace('/\D/', '', $settledKmRaw) : 0;
        if ($odometer === 0 && $remark && preg_match('/km\s*([\d.,]+)/i', $remark, $m)) {
            $odometer = (int) preg_replace('/\D/', '', $m[1]);
        }

        [$brand, $model] = $this->splitVehicleType($vehicleType);

        $items = array_merge(
            $this->extractServiceItems($lines),
            $this->extractSparepartItems($lines)
        );

        return [
            'wo_number' => $woNumber ? trim($woNumber) : null,
            'wo_category' => $woCategory ? strtoupper(trim($woCategory)) : 'NORMAL',
            'request_date' => $this->parseFlexibleDate($requestDateRaw),
            'estimated_completion_date' => $this->parseFlexibleDate($estDateRaw),
            'remark' => $remark ?: null,
            'revised_remark' => ($revisedRemark && ! str_starts_with(strtolower($revisedRemark), 'settled')) ? trim($revisedRemark) : null,
            'odometer' => $odometer,
            'customer_name' => $customerName,
            'end_user_client' => $endUserClient ? trim($endUserClient) : null,
            'vehicle_type' => $vehicleType ? trim($vehicleType) : null,
            'brand' => $brand,
            'model' => $model,
            'plate_number' => $plateNumber ? strtoupper(trim((string) preg_replace('/\s+/', ' ', $plateNumber))) : null,
            'chassis_number' => $chassisNumber ? strtoupper(trim($chassisNumber)) : null,
            'engine_number' => $engineNumber ? strtoupper(trim($engineNumber)) : null,
            'year' => $yearRaw ? (int) $yearRaw : null,
            'color' => $color ? trim($color) : null,
            'driver_name' => $driverName ? trim($driverName) : null,
            'driver_phone' => $driverPhone ? trim($driverPhone) : null,
            'approved_by_client' => $approvedByClient,
            'executed_by_client' => $executedByClient,
            'executed_by_phone' => $executedByPhone,
            'items' => $items,
        ];
    }

    private function matchField(string $text, string $pattern): ?string
    {
        if (preg_match($pattern, $text, $matches)) {
            $val = trim((string) $matches[1]);

            return $val !== '' ? $val : null;
        }

        return null;
    }

    /**
     * @param  array<int, string>  $lines
     */
    private function extractRemark(array $lines): ?string
    {
        $collected = [];
        $capturing = false;

        foreach ($lines as $line) {
            if (! $capturing && preg_match('/^Remark\s*:\s*(.*)$/i', $line, $m)) {
                $capturing = true;
                if (trim($m[1]) !== '') {
                    $collected[] = trim($m[1]);
                }

                continue;
            }

            if ($capturing) {
                if (preg_match('/^(Revise|Settled\s*Km|Vendor|Type|License)/i', $line)) {
                    break;
                }
                $collected[] = $line;
            }
        }

        return ! empty($collected) ? implode(' - ', $collected) : null;
    }

    /**
     * @param  array<int, string>  $lines
     */
    private function extractCustomerName(array $lines, string $fullText): ?string
    {
        foreach ($lines as $line) {
            if (preg_match('/^(?:Customer|Klien)\s*:\s*(.+)$/i', $line, $m)) {
                $candidate = trim($m[1]);
                if ($candidate !== '' && stripos($candidate, 'KURNIA MANDIRI') === false) {
                    return $candidate;
                }
            }
        }

        foreach (array_slice($lines, 0, 8) as $line) {
            if (preg_match('/^(PT|CV)\.?\s+[A-Za-z0-9\s.,]+$/i', $line) && stripos($line, 'KURNIA MANDIRI') === false) {
                return trim($line);
            }
        }

        if (preg_match('/dengan\s+nama\s+(PT\.?\s+[A-Z0-9\s.,]+?)(?:\(|$|\n)/i', $fullText, $m)) {
            return trim(rtrim($m[1], ' ,'));
        }

        return null;
    }

    /**
     * @param  array<int, string>  $lines
     */
    private function extractDriverPhone(array $lines): ?string
    {
        foreach ($lines as $line) {
            if (preg_match('/Chassis\s*Number/i', $line) && preg_match('/Phone\s*:\s*([+\d\-\s]+)/i', $line, $m)) {
                return trim($m[1]);
            }
        }

        return null;
    }

    /**
     * @param  array<int, string>  $lines
     * @return array{0: ?string, 1: ?string, 2: ?string}
     */
    private function extractSignatories(array $lines): array
    {
        $approved = null;
        $executed = null;
        $executedPhone = null;

        foreach ($lines as $idx => $line) {
            if (preg_match('/Approved\s*by\s*,.*Executed\s*by/i', $line)) {
                for ($offset = 1; $offset <= 4; $offset++) {
                    $next = $lines[$idx + $offset] ?? '';
                    if ($next === '' || preg_match('/^Notes\s*:/i', $next)) {
                        break;
                    }
                    if (! $approved && preg_match('/^([a-zA-Z0-9._\-]+)\s+([a-zA-Z0-9._\-]+)/', $next, $m)) {
                        $approved = $m[1];
                        $executed = $m[2];
                    }
                    if (! $executedPhone && preg_match('/(\+62[\d\-\s]{7,}|08[\d\-\s]{7,})/', $next, $pm)) {
                        if (str_replace([' ', '-'], '', $pm[1]) !== '082277662112') {
                            $executedPhone = trim($pm[1]);
                        }
                    }
                }
                break;
            }
        }

        return [$approved, $executed, $executedPhone];
    }

    /**
     * @param  array<int, string>  $lines
     * @return array<int, array<string, mixed>>
     */
    private function extractServiceItems(array $lines): array
    {
        $items = [];
        $inSection = false;
        $buffer = '';

        foreach ($lines as $line) {
            if (! $inSection) {
                if (preg_match('/^No\s+Service\s*\/\s*Sparepart/i', $line)) {
                    $inSection = true;
                }

                continue;
            }

            if (preg_match('/^No\s+Sparepart/i', $line) || preg_match('/^Total\b/i', $line)) {
                if ($buffer !== '') {
                    $parsed = $this->parseServiceRow($buffer);
                    if ($parsed) {
                        $items[] = $parsed;
                    }
                    $buffer = '';
                }
                if (preg_match('/^No\s+Sparepart/i', $line)) {
                    break;
                }

                continue;
            }

            if (preg_match('/^\d+\s+/', $line)) {
                if ($buffer !== '') {
                    $parsed = $this->parseServiceRow($buffer);
                    if ($parsed) {
                        $items[] = $parsed;
                    }
                }
                $buffer = $line;
            } elseif ($buffer !== '') {
                $buffer .= ' ' . $line;
            }
        }

        return $items;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function parseServiceRow(string $row): ?array
    {
        $clean = trim((string) preg_replace('/^\d+\s+/', '', $row));
        if ($clean === '') {
            return null;
        }

        $unitPrice = 0.0;
        if (preg_match('/^(.*?)\s+([\d.,]+)\s+([\d.,]+)$/', $clean, $m)) {
            $clean = trim($m[1]);
            $unitPrice = $this->parseMoney($m[2]);
        } elseif (preg_match('/^(.*?)\s+([\d.,]+)$/', $clean, $m)) {
            $clean = trim($m[1]);
            $unitPrice = $this->parseMoney($m[2]);
        }

        $code = 'JASA-WO';
        if (preg_match('/^\[([^\]]+)\]\s*(.+)$/', $clean, $cm)) {
            $code = strtoupper(trim($cm[1]));
            $desc = trim($cm[2]);
        } else {
            $desc = $clean;
            $code = strtoupper(mb_substr((string) preg_replace('/[^A-Za-z0-9\-]+/', '-', $desc), 0, 24));
        }

        return [
            'item_type' => 'jasa',
            'supplied_by' => 'WORKSHOP',
            'item_code' => trim($code, '-') ?: 'JASA-WO',
            'item_description' => $desc,
            'qty' => '1',
            'unit' => 'JASA',
            'unit_price' => (string) $unitPrice,
        ];
    }

    /**
     * @param  array<int, string>  $lines
     * @return array<int, array<string, mixed>>
     */
    private function extractSparepartItems(array $lines): array
    {
        $items = [];
        $inSection = false;
        $buffer = '';

        foreach ($lines as $line) {
            if (! $inSection) {
                if (preg_match('/^No\s+Sparepart\b/i', $line)) {
                    $inSection = true;
                }

                continue;
            }

            if (preg_match('/^Total\b/i', $line) || preg_match('/^Approved\s*by/i', $line)) {
                if ($buffer !== '') {
                    $parsed = $this->parseSparepartRow($buffer);
                    if ($parsed) {
                        $items[] = $parsed;
                    }
                    $buffer = '';
                }
                break;
            }

            if (preg_match('/^\d+\s+/', $line)) {
                if ($buffer !== '') {
                    $parsed = $this->parseSparepartRow($buffer);
                    if ($parsed) {
                        $items[] = $parsed;
                    }
                }
                $buffer = $line;
            } elseif ($buffer !== '') {
                $buffer .= ' ' . $line;
            }
        }

        return $items;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function parseSparepartRow(string $row): ?array
    {
        $clean = trim((string) preg_replace('/^\d+\s+/', '', $row));
        if ($clean === '') {
            return null;
        }

        $suppliedBy = 'WORKSHOP';
        $qty = 1;
        $unitPrice = 0.0;

        if (preg_match('/^(.*?)\s+(WORKSHOP|CLIENT|VENDOR|CUSTOMER)\s+([\d.,]+)\s+([\d.,]+)\s+([\d.,]+)$/i', $clean, $m)) {
            $clean = trim($m[1]);
            $suppliedBy = strtoupper(trim($m[2]));
            $qty = max(1, (int) round($this->parseMoney($m[3])));
            $unitPrice = $this->parseMoney($m[4]);
        } elseif (preg_match('/^(.*?)\s+([\d.,]+)\s+([\d.,]+)\s+([\d.,]+)$/', $clean, $m)) {
            $clean = trim($m[1]);
            $qty = max(1, (int) round($this->parseMoney($m[2])));
            $unitPrice = $this->parseMoney($m[3]);
        }

        // Remove duplicate part name concatenated with ' - ' if identical
        $desc = trim((string) preg_replace('/\s+/', ' ', $clean));
        $code = 'PART-WO';

        if (preg_match('/^\[[^\]]+\]\s*([A-Z0-9\-]+(?:\s+\d+[\-\d]*)?)\s*[-–]\s*(.+)$/i', $desc, $cm)) {
            $code = strtoupper(trim($cm[1]));
        } elseif (preg_match('/^\[([^\]]+)\]\s*(.+)$/', $desc, $cm)) {
            $code = strtoupper(trim($cm[1]));
        } else {
            $code = strtoupper(mb_substr((string) preg_replace('/[^A-Za-z0-9\-]+/', '-', $desc), 0, 28));
        }

        return [
            'item_type' => 'sparepart',
            'supplied_by' => $suppliedBy,
            'item_code' => mb_substr(trim($code, '-'), 0, 50) ?: 'PART-WO',
            'item_description' => mb_substr($desc, 0, 255),
            'qty' => (string) $qty,
            'unit' => 'PCS',
            'unit_price' => (string) $unitPrice,
        ];
    }

    private function parseMoney(string $raw): float
    {
        $val = trim($raw);
        if ($val === '') {
            return 0.0;
        }

        // e.g. 2,550,000.0 or 2,550,000.00
        if (preg_match('/^\d{1,3}(,\d{3})+(\.\d+)?$/', $val)) {
            return round((float) str_replace(',', '', $val), 2);
        }

        // e.g. 2.550.000 or 2.550.000,00
        if (preg_match('/^\d{1,3}(\.\d{3})+(,\d+)?$/', $val)) {
            $val = str_replace('.', '', $val);
            $val = str_replace(',', '.', $val);

            return round((float) $val, 2);
        }

        return round((float) str_replace(',', '', $val), 2);
    }

    private function parseFlexibleDate(?string $raw): ?string
    {
        if (! $raw) {
            return null;
        }

        $clean = trim((string) preg_replace('/^[A-Za-z]+,\s*/', '', $raw));

        if (preg_match('/(\d{4})-(\d{2})-(\d{2})/', $clean, $m)) {
            return "{$m[1]}-{$m[2]}-{$m[3]}";
        }

        if (preg_match('/(\d{1,2})[\s\-\/]([A-Za-z]+)[\s\-\/](\d{4})/', $clean, $m)) {
            $day = (int) $m[1];
            $monthKey = strtolower($m[2]);
            $year = (int) $m[3];
            $month = self::MONTH_MAP[$monthKey] ?? null;

            if ($month && checkdate($month, $day, $year)) {
                return Carbon::createFromDate($year, $month, $day)->toDateString();
            }
        }

        return null;
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function splitVehicleType(?string $vehicleType): array
    {
        if (! $vehicleType) {
            return ['Kendaraan', 'Unit'];
        }

        $parts = preg_split('/\s+/', trim($vehicleType), 2);

        return [
            $parts[0] ?? 'Kendaraan',
            $parts[1] ?? $parts[0] ?? 'Unit',
        ];
    }
}
