<?php

namespace App\Services;

use App\Models\Address;
use App\Models\Atoll;
use App\Models\Island;
use App\Models\Party;
use App\Models\StagedConflict;
use App\Models\Voter;
use App\Models\VoterBox;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;
use PhpOffice\PhpSpreadsheet\Worksheet\MemoryDrawing;

class VoterImporterService
{
    protected int $created = 0;
    protected int $skipped = 0;
    protected int $conflicts = 0;
    protected string $batchId;
    protected array $warnings = [];

    /** Fields compared for conflict detection (now using resolved values) */
    protected const COMPARE_FIELDS = ['name', 'mobile'];

    /** Map of possible header variations → canonical field names */
    protected const HEADER_MAP = [
        'voter_id'          => 'voter_id',
        'voterid'           => 'voter_id',
        'voter id'          => 'voter_id',
        'id'                => 'voter_id',
        'id_number'         => 'voter_id',
        'id number'         => 'voter_id',
        'idcard'            => 'voter_id',
        'id_card'           => 'voter_id',
        'id card'           => 'voter_id',
        'name'              => 'name',
        'full_name'         => 'name',
        'full name'         => 'name',
        'voter_name'        => 'name',
        'voter name'        => 'name',
        'photo'             => 'photo',
        'image'             => 'photo',
        'picture'           => 'photo',
        'gender'            => 'gender',
        'sex'               => 'gender',
        'mobile'            => 'mobile',
        'phone'             => 'mobile',
        'telephone'         => 'mobile',
        'contact'           => 'mobile',
        'mobile_number'     => 'mobile',
        'mobile number'     => 'mobile',
        'phone_number'      => 'mobile',
        'phone number'      => 'mobile',
        'party'             => 'party',
        'political_party'   => 'party',
        'age'               => 'age',
        'atoll'             => 'atoll',
        'island'            => 'island',
        'house'             => 'house',
        'address'           => 'house',
        'house_name'        => 'house',
        'house name'        => 'house',
        'consit'            => 'consit',
        'constituency'      => 'consit',
        'box_name'          => 'box_name',
        'box name'          => 'box_name',
        'box'               => 'box_name',
        'voting_box'        => 'box_name',
        'voting box'        => 'box_name',
        'final box name'    => 'box_name',
    ];

    /** Cache for resolved FK records */
    protected array $partyCache = [];
    protected array $atollCache = [];
    protected array $islandCache = [];
    protected array $voterBoxCache = [];
    protected array $addressCache = [];

    public function import(UploadedFile $file): array
    {
        $this->batchId = Str::uuid()->toString();
        $this->created = 0;
        $this->skipped = 0;
        $this->conflicts = 0;
        $this->warnings = [];
        $this->partyCache = [];
        $this->atollCache = [];
        $this->islandCache = [];
        $this->voterBoxCache = [];
        $this->addressCache = [];

        $tempPath = $file->getRealPath();
        $spreadsheet = IOFactory::load($tempPath);
        $sheet = $spreadsheet->getActiveSheet();

        // Collect all images in visual order (top-to-bottom), but don't save yet
        $drawings = $this->collectDrawings($sheet);

        // Parse rows with flexible header mapping
        $rows = $this->parseSheet($sheet);

        Log::info("VoterImporter: Parsed {$this->countRows($rows)} rows from file", [
            'batch_id' => $this->batchId,
            'filename' => $file->getClientOriginalName(),
            'images_found' => count($drawings),
        ]);

        // Assign drawings to data rows sequentially (defer saving until needed)
        $drawingIndex = 0;
        foreach ($rows as $rowIndex => $row) {
            $drawing = null;
            if ($drawingIndex < count($drawings) && empty($row['photo'])) {
                $drawing = $drawings[$drawingIndex];
                $drawingIndex++;
            }
            $this->processRow($row, $drawing);
        }

        return [
            'batch_id' => $this->batchId,
            'created' => $this->created,
            'skipped' => $this->skipped,
            'conflicts' => $this->conflicts,
            'warnings' => $this->warnings,
        ];
    }

    protected function parseSheet(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet): array
    {
        $highestRow = $sheet->getHighestRow();
        $highestCol = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::columnIndexFromString($sheet->getHighestColumn());

        // Read raw headers from row 1
        $rawHeaders = [];
        for ($col = 1; $col <= $highestCol; $col++) {
            $rawHeaders[$col] = trim((string) $sheet->getCellByColumnAndRow($col, 1)->getValue());
        }

        // Map headers to canonical field names
        $headerMap = [];
        foreach ($rawHeaders as $col => $rawHeader) {
            $normalized = strtolower(trim($rawHeader));
            // Remove special chars except underscore/space
            $normalized = preg_replace('/[^a-z0-9_ ]/', '', $normalized);
            $normalized = trim($normalized);

            if (isset(self::HEADER_MAP[$normalized])) {
                $headerMap[$col] = self::HEADER_MAP[$normalized];
            } else {
                // Try matching with underscores replaced by spaces and vice versa
                $withSpaces = str_replace('_', ' ', $normalized);
                $withUnderscores = str_replace(' ', '_', $normalized);

                if (isset(self::HEADER_MAP[$withSpaces])) {
                    $headerMap[$col] = self::HEADER_MAP[$withSpaces];
                } elseif (isset(self::HEADER_MAP[$withUnderscores])) {
                    $headerMap[$col] = self::HEADER_MAP[$withUnderscores];
                }
            }
        }

        Log::info("VoterImporter: Header mapping", [
            'raw_headers' => $rawHeaders,
            'mapped_headers' => $headerMap,
        ]);

        // Parse data rows
        $rows = [];
        for ($row = 2; $row <= $highestRow; $row++) {
            $mapped = [];
            $hasData = false;

            for ($col = 1; $col <= $highestCol; $col++) {
                if (!isset($headerMap[$col])) {
                    continue;
                }
                $value = $sheet->getCellByColumnAndRow($col, $row)->getValue();
                if ($value !== null && $value !== '') {
                    $hasData = true;
                }
                $mapped[$headerMap[$col]] = $value;
            }

            if ($hasData && !empty($mapped['voter_id'])) {
                $rows[$row] = $mapped;
            }
        }

        return $rows;
    }

    /**
     * Collect all drawings from the sheet, sorted by vertical position (top to bottom).
     * Does NOT save to disk — saving is deferred until we know the record needs it.
     */
    protected function collectDrawings(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet): array
    {
        $drawings = $sheet->getDrawingCollection();
        if (count($drawings) === 0) {
            return [];
        }

        $items = [];
        foreach ($drawings as $drawing) {
            $coords = $drawing->getCoordinates();
            preg_match('/(\d+)$/', $coords, $matches);
            $anchorRow = (int) ($matches[1] ?? 0);
            $offsetY = $drawing->getOffsetY();

            $items[] = [
                'drawing' => $drawing,
                'sort_key' => ($anchorRow * 100000) + $offsetY,
            ];
        }

        usort($items, fn($a, $b) => $a['sort_key'] <=> $b['sort_key']);

        Log::info("VoterImporter: Found " . count($items) . " images in visual order");
        return array_column($items, 'drawing');
    }

    protected function saveDrawing(MemoryDrawing|Drawing $drawing): ?string
    {
        $targetWidth = $drawing->getWidth();
        $targetHeight = $drawing->getHeight();
        $hasGd = \function_exists('imagecreatefromstring');

        if (!$hasGd) {
            $this->addWarning('Voter photos may appear distorted because the GD extension is not installed on the server. Please contact your developer or system administrator to resolve this.');
        }

        Storage::disk('public')->makeDirectory('voter-photos');

        if ($drawing instanceof MemoryDrawing) {
            $gdImage = $drawing->getImageResource();
            if ($hasGd) {
                $gdImage = $this->fixAspectRatio($gdImage, $targetWidth, $targetHeight);
            }

            $ext = match ($drawing->getMimeType()) {
                MemoryDrawing::MIMETYPE_PNG => 'png',
                MemoryDrawing::MIMETYPE_JPEG => 'jpg',
                default => 'png',
            };

            ob_start();
            call_user_func($drawing->getRenderingFunction(), $gdImage);
            $imageData = ob_get_clean();

            $filename = 'voter-photos/' . Str::uuid() . '.' . $ext;
            Storage::disk('public')->put($filename, $imageData);
            return '/storage/' . $filename;
        }

        if ($drawing instanceof Drawing && $drawing->getPath()) {
            $srcPath = $drawing->getPath();
            $imageData = @\file_get_contents($srcPath);
            if ($imageData !== false) {
                $ext = strtolower(\pathinfo(\parse_url($srcPath, PHP_URL_PATH) ?? $srcPath, PATHINFO_EXTENSION)) ?: 'png';

                if ($hasGd) {
                    $gdImage = @\imagecreatefromstring($imageData);
                    if ($gdImage !== false) {
                        $gdImage = $this->fixAspectRatio($gdImage, $targetWidth, $targetHeight);
                        ob_start();
                        match ($ext) {
                            'jpg', 'jpeg' => \imagejpeg($gdImage, null, 90),
                            default => \imagepng($gdImage),
                        };
                        $imageData = ob_get_clean();
                    }
                }

                $filename = 'voter-photos/' . Str::uuid() . '.' . $ext;
                Storage::disk('public')->put($filename, $imageData);
                return '/storage/' . $filename;
            }
        }

        return null;
    }

    /**
     * Fix aspect ratio to match the drawing's display ratio without downscaling.
     * Keeps the source resolution but adjusts dimensions to the target aspect ratio.
     */
    protected function fixAspectRatio(\GdImage $gdImage, int $targetWidth, int $targetHeight): \GdImage
    {
        $srcWidth = \imagesx($gdImage);
        $srcHeight = \imagesy($gdImage);

        if ($targetWidth <= 0 || $targetHeight <= 0) {
            return $gdImage;
        }

        $targetRatio = $targetWidth / $targetHeight;
        $srcRatio = $srcWidth / $srcHeight;

        // If the aspect ratios already match (within tolerance), no change needed
        if (abs($targetRatio - $srcRatio) < 0.01) {
            return $gdImage;
        }

        // Calculate new dimensions at full resolution matching the target aspect ratio
        if ($srcRatio > $targetRatio) {
            // Source is wider than target ratio — keep width, increase height
            $newWidth = $srcWidth;
            $newHeight = (int) round($srcWidth / $targetRatio);
        } else {
            // Source is taller than target ratio — keep height, increase width
            $newWidth = (int) round($srcHeight * $targetRatio);
            $newHeight = $srcHeight;
        }

        $corrected = \imagecreatetruecolor($newWidth, $newHeight);
        \imagealphablending($corrected, false);
        \imagesavealpha($corrected, true);
        \imagecopyresampled($corrected, $gdImage, 0, 0, 0, 0, $newWidth, $newHeight, $srcWidth, $srcHeight);

        return $corrected;
    }

    protected function addWarning(string $message): void
    {
        if (!in_array($message, $this->warnings, true)) {
            $this->warnings[] = $message;
        }
    }

    protected function processRow(array $row, MemoryDrawing|Drawing|null $drawing = null): void
    {
        $voterId = trim((string) ($row['voter_id'] ?? ''));
        if (empty($voterId)) {
            return;
        }

        // Resolve FKs
        $partyId = $this->resolveParty($row['party'] ?? null);
        $islandId = $this->resolveIsland($row['atoll'] ?? null, $row['island'] ?? null);
        $voterBoxId = $this->resolveVoterBox($row['consit'] ?? null, $row['box_name'] ?? null, $islandId);

        // Smart address lookup using house name + island_id
        $houseName = $this->normalizeValue($row['house'] ?? null);
        $addressResult = $this->resolveAddress($houseName, $islandId);

        $existing = Voter::find($voterId);

        if (!$existing) {
            // Only save the image to disk when actually creating a new record
            $photo = $row['photo'] ?? null;
            if (!$photo && $drawing) {
                $photo = $this->saveDrawing($drawing);
            }

            $gender = strtoupper(trim((string) ($row['gender'] ?? 'M')));
            if (!in_array($gender, ['M', 'F'])) {
                $gender = 'M';
            }

            $addressId = $addressResult['address_id'];

            Voter::create([
                'voter_id' => $voterId,
                'name' => trim((string) ($row['name'] ?? '')),
                'photo' => $photo,
                'gender' => $gender,
                'mobile' => $this->normalizeValue($row['mobile'] ?? null),
                'party_id' => $partyId,
                'age' => isset($row['age']) ? (int) $row['age'] : null,
                'island_id' => $islandId,
                'address_id' => $addressId,
                'voter_box_id' => $voterBoxId,
            ]);
            $this->created++;

            // If address was ambiguous, stage a conflict for the newly created voter
            if ($addressResult['ambiguous']) {
                StagedConflict::create([
                    'voter_id' => $voterId,
                    'field' => 'address_id',
                    'current_value' => null,
                    'imported_value' => $houseName,
                    'batch_id' => $this->batchId,
                    'meta' => $addressResult['candidates'],
                ]);
                $this->conflicts++;
                $this->created--; // Don't double-count: created but also has conflict
            }

            return;
        }

        // Conflict detection
        $hasConflict = false;
        $compareData = [
            'name' => trim((string) ($row['name'] ?? '')),
            'mobile' => $this->normalizeValue($row['mobile'] ?? null) ?? '',
        ];

        foreach (self::COMPARE_FIELDS as $field) {
            $currentVal = trim((string) ($existing->{$field} ?? ''));
            $importedVal = trim((string) ($compareData[$field] ?? ''));

            if ($currentVal !== $importedVal && $importedVal !== '') {
                StagedConflict::create([
                    'voter_id' => $voterId,
                    'field' => $field,
                    'current_value' => $currentVal,
                    'imported_value' => $importedVal,
                    'batch_id' => $this->batchId,
                ]);
                $hasConflict = true;
            }
        }

        // Also check FK changes as conflicts (using human-readable labels)
        if ($partyId !== $existing->party_id && $partyId !== null) {
            $currentPartyName = $existing->party?->name ?? '';
            $importedPartyName = $row['party'] ?? '';
            StagedConflict::create([
                'voter_id' => $voterId,
                'field' => 'party',
                'current_value' => $currentPartyName,
                'imported_value' => trim((string) $importedPartyName),
                'batch_id' => $this->batchId,
            ]);
            $hasConflict = true;
        }

        // Check address change
        if ($houseName !== null) {
            if ($addressResult['ambiguous']) {
                // Multiple matches — stage for manual resolution
                $currentAddressName = $existing->address?->name ?? '';
                StagedConflict::create([
                    'voter_id' => $voterId,
                    'field' => 'address_id',
                    'current_value' => $existing->address_id,
                    'imported_value' => $houseName,
                    'batch_id' => $this->batchId,
                    'meta' => $addressResult['candidates'],
                ]);
                $hasConflict = true;
            } elseif ($addressResult['address_id'] !== null && $addressResult['address_id'] !== $existing->address_id) {
                // Single match but different from current — stage as conflict
                $currentAddressName = $existing->address?->name ?? '';
                $importedAddressName = $houseName;
                StagedConflict::create([
                    'voter_id' => $voterId,
                    'field' => 'address_id',
                    'current_value' => $currentAddressName,
                    'imported_value' => $importedAddressName,
                    'batch_id' => $this->batchId,
                ]);
                $hasConflict = true;
            }
        }

        if ($hasConflict) {
            $this->conflicts++;
        } else {
            $this->skipped++;
        }
    }

    /**
     * Smart address lookup: match house name against addresses on the same island.
     *
     * @return array{address_id: ?string, ambiguous: bool, candidates: ?string}
     */
    protected function resolveAddress(?string $houseName, ?int $islandId): array
    {
        if (empty($houseName) || $islandId === null) {
            return ['address_id' => null, 'ambiguous' => false, 'candidates' => null];
        }

        $cacheKey = "{$islandId}|{$houseName}";
        if (isset($this->addressCache[$cacheKey])) {
            return $this->addressCache[$cacheKey];
        }

        // First try exact case-insensitive match on the same island
        $matches = Address::where('island_id', $islandId)
            ->where(function ($q) use ($houseName) {
                $q->whereRaw('LOWER(name) = LOWER(?)', [$houseName])
                  ->orWhereRaw('LOWER(name_dv) = ?', [$houseName]);
            })
            ->limit(10)
            ->get(['id', 'name', 'name_dv']);

        // If no exact match, try trigram similarity fallback
        if ($matches->isEmpty()) {
            $matches = Address::where('island_id', $islandId)
                ->where(function ($q) use ($houseName) {
                    $q->whereRaw('name % ?', [$houseName])
                      ->orWhereRaw('name_dv % ?', [$houseName]);
                })
                ->orderByRaw('similarity(name, ?) DESC', [$houseName])
                ->limit(10)
                ->get(['id', 'name', 'name_dv']);
        }

        // If still no match, try without island constraint (address may have different island_id)
        if ($matches->isEmpty()) {
            $matches = Address::where(function ($q) use ($houseName) {
                    $q->whereRaw('LOWER(name) = LOWER(?)', [$houseName])
                      ->orWhereRaw('LOWER(name_dv) = ?', [$houseName]);
                })
                ->limit(10)
                ->get(['id', 'name', 'name_dv']);
        }

        if ($matches->count() === 1) {
            $result = ['address_id' => $matches->first()->id, 'ambiguous' => false, 'candidates' => null];
        } elseif ($matches->count() > 1) {
            // Multiple matches — encode candidate IDs + names for conflict resolution UI
            $candidates = $matches->map(fn (Address $a) => [
                'id' => $a->id,
                'name' => $a->name,
                'name_dv' => $a->name_dv,
            ])->toJson();
            $result = ['address_id' => null, 'ambiguous' => true, 'candidates' => $candidates];
        } else {
            $result = ['address_id' => null, 'ambiguous' => false, 'candidates' => null];
        }

        return $this->addressCache[$cacheKey] = $result;
    }

    protected function resolveParty(?string $name): ?int
    {
        if (empty($name = trim((string) $name))) {
            return null;
        }

        if (isset($this->partyCache[$name])) {
            return $this->partyCache[$name];
        }

        $party = Party::firstOrCreate(['name' => $name]);
        return $this->partyCache[$name] = $party->id;
    }

    protected function resolveIsland(?string $atollCode, ?string $islandName): ?int
    {
        $atollCode = trim((string) $atollCode);
        $islandName = trim((string) $islandName);

        if (empty($atollCode) || empty($islandName)) {
            return null;
        }

        $cacheKey = "{$atollCode}|{$islandName}";
        if (isset($this->islandCache[$cacheKey])) {
            return $this->islandCache[$cacheKey];
        }

        // Resolve atoll
        if (!isset($this->atollCache[$atollCode])) {
            $atoll = Atoll::firstOrCreate(
                ['code' => $atollCode],
                ['name' => $atollCode, 'name_dv' => null]
            );
            $this->atollCache[$atollCode] = $atoll->id;
        }

        $island = Island::firstOrCreate(
            ['atoll_id' => $this->atollCache[$atollCode], 'name' => $islandName],
            ['name_dv' => null]
        );

        return $this->islandCache[$cacheKey] = $island->id;
    }

    protected function resolveVoterBox(?string $consit, ?string $boxName, ?int $islandId): ?int
    {
        $consit = trim((string) $consit);
        if (empty($consit)) {
            return null;
        }

        if (isset($this->voterBoxCache[$consit])) {
            return $this->voterBoxCache[$consit];
        }

        $voterBox = VoterBox::firstOrCreate(
            ['consit' => $consit],
            [
                'island_id' => $islandId ?? 0,
                'box_name' => trim((string) $boxName) ?: $consit,
            ]
        );

        return $this->voterBoxCache[$consit] = $voterBox->id;
    }

    protected function normalizeValue(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }
        $trimmed = trim((string) $value);
        return $trimmed === '' ? null : $trimmed;
    }

    protected function countRows(array $rows): int
    {
        return count($rows);
    }
}
