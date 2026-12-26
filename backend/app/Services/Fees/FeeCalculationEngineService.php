<?php

namespace App\Services\Fees;

use App\Models\ClassFeeStructure;
use App\Models\ClassFeeStructureItem;
use App\Models\FeeComponent;
use App\Models\FeeStructureInstalment;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;

class FeeCalculationEngineService
{
    /**
     * Calculate summary totals for a fee structure based on its included items.
     *
     * Rules:
     * - Recurring Total (R): Sum of included recurring components for one term.
     * - Annual One-Time Total (A): Sum of included annual one-time components (billed in Term 1 only).
     * - Total Annual Fee: (R * N) + A
     * - Term 1: R + A
     * - Terms 2..N: R
     */
    public function calculateTotals(iterable $items, int $instalmentCount = 4): array
    {
        $instalmentCount = max(1, min(12, $instalmentCount));

        $recurringTotal = 0.00;
        $annualTotal = 0.00;
        $admissionTotal = 0.00;
        $conditionalRecurringTotal = 0.00;

        foreach ($items as $item) {
            $entry = is_array($item) ? (object) $item : $item;
            if (!($entry->is_included ?? true)) {
                continue;
            }

            $amount = (float) ($entry->term_1_amount ?? 0);
            $billingType = $entry->billing_type ?? 'recurring';
            $reqType = $entry->requirement_type ?? 'mandatory';

            if ($reqType === 'mandatory') {
                match ($billingType) {
                    'recurring' => $recurringTotal += $amount,
                    'annual_one_time' => $annualTotal += $amount,
                    'admission_only' => $admissionTotal += $amount,
                    default => null,
                };
            } elseif ($reqType === 'conditional' && $billingType === 'recurring') {
                $conditionalRecurringTotal += $amount;
            }
        }

        $term1Total = $recurringTotal + $annualTotal;
        $totalAnnualFee = ($recurringTotal * $instalmentCount) + $annualTotal;

        return [
            'instalment_count' => $instalmentCount,
            'recurring_total' => round($recurringTotal, 2),
            'annual_total' => round($annualTotal, 2),
            'admission_fee_total' => round($admissionTotal, 2),
            'conditional_recurring_total' => round($conditionalRecurringTotal, 2),
            'term_1_total' => round($term1Total, 2),
            'subsequent_terms_total' => round($recurringTotal, 2),
            'total_annual_fee' => round($totalAnnualFee, 2),
        ];
    }

    /**
     * Generate dynamic schedule preview for N terms.
     */
    public function generateSchedulePreview(iterable $items, int $instalmentCount = 4): array
    {
        $totals = $this->calculateTotals($items, $instalmentCount);
        $schedule = [];

        for ($i = 1; $i <= $instalmentCount; $i++) {
            $isTerm1 = ($i === 1);
            $annualAmount = $isTerm1 ? $totals['annual_total'] : 0.00;
            $recurringAmount = $totals['recurring_total'];
            $totalAmount = $recurringAmount + $annualAmount;

            $schedule[] = [
                'instalment_number' => $i,
                'title' => 'Term ' . $i,
                'recurring_amount' => $recurringAmount,
                'annual_amount' => $annualAmount,
                'total_amount' => round($totalAmount, 2),
                'annual_charges_applied' => $isTerm1,
                'description' => $isTerm1
                    ? 'Includes termly recurring tuition/levies plus full annual one-time development & facility charges'
                    : 'Termly recurring tuition & operational charges (annual one-time levies excluded)',
            ];
        }

        return [
            'summary' => $totals,
            'instalments' => $schedule,
        ];
    }

    /**
     * Save or update draft fee structure with items.
     */
    public function saveDraft(int $schoolId, int $classId, string $year, array $itemsData, int $instalmentCount = 4, ?string $notes = null): ClassFeeStructure
    {
        return DB::transaction(function () use ($schoolId, $classId, $year, $itemsData, $instalmentCount, $notes) {
            $totals = $this->calculateTotals($itemsData, $instalmentCount);

            $structure = ClassFeeStructure::firstOrNew([
                'school_id' => $schoolId,
                'my_class_id' => $classId,
                'year' => $year,
                'status' => 'draft',
            ]);

            $structure->instalment_count = $instalmentCount;
            $this->assignTotals($structure, $totals);
            $structure->notes = $notes;
            $structure->save();

            $componentIds = array_values(array_unique(array_column($itemsData, 'fee_component_id')));
            $components = $componentIds !== []
                ? FeeComponent::whereIn('id', $componentIds)->get()->keyBy('id')
                : collect();

            // Sync items
            $existingItemIds = [];
            foreach ($itemsData as $data) {
                $componentId = $data['fee_component_id'];
                $component = $components->get($componentId);
                if (!$component) {
                    throw (new ModelNotFoundException())->setModel(FeeComponent::class, [$componentId]);
                }

                $item = ClassFeeStructureItem::firstOrNew([
                    'class_fee_structure_id' => $structure->id,
                    'fee_component_id' => $componentId,
                ]);

                $item->term_1_amount = (float) ($data['term_1_amount'] ?? $component->default_amount);
                $item->requirement_type = $data['requirement_type'] ?? $component->requirement_type;
                $item->billing_type = $data['billing_type'] ?? $component->billing_type;
                $item->is_included = isset($data['is_included']) ? (bool) $data['is_included'] : true;
                $item->applicable_condition = $data['applicable_condition'] ?? null;
                $item->save();

                $existingItemIds[] = $item->id;
            }

            // Remove unreferenced items in draft
            ClassFeeStructureItem::where('class_fee_structure_id', $structure->id)
                ->whereNotIn('id', $existingItemIds)
                ->delete();

            return $structure->fresh(['items.component']);
        });
    }

    /**
     * Publish fee structure:
     * - Archives any previous published version for this class & year.
     * - Freezes current structure into immutable snapshot with version number.
     * - Generates the N instalment records (pending Bursar term publishing).
     */
    public function publishStructure(ClassFeeStructure $structure, int $publisherUserId): ClassFeeStructure
    {
        return DB::transaction(function () use ($structure, $publisherUserId) {
            // Find existing published version if any and archive it
            $existingPublished = ClassFeeStructure::where('school_id', $structure->school_id)
                ->where('my_class_id', $structure->my_class_id)
                ->where('year', $structure->year)
                ->where('status', 'published')
                ->where('id', '!=', $structure->id)
                ->first();

            $nextVersion = 1;
            if ($existingPublished) {
                $nextVersion = $existingPublished->version + 1;
                $existingPublished->status = 'archived';
                $existingPublished->save();
            }

            // Recalculate and freeze totals
            $totals = $this->calculateTotals($structure->items, $structure->instalment_count);
            $this->assignTotals($structure, $totals);
            $structure->version = $nextVersion;
            $structure->status = 'published';
            $structure->published_by = $publisherUserId;
            $structure->published_at = now();
            $structure->save();

            // Generate instalments
            $preview = $this->generateSchedulePreview($structure->items, $structure->instalment_count);
            foreach ($preview['instalments'] as $instData) {
                FeeStructureInstalment::updateOrCreate(
                    [
                        'class_fee_structure_id' => $structure->id,
                        'instalment_number' => $instData['instalment_number'],
                    ],
                    [
                        'title' => $instData['title'],
                        'recurring_amount' => $instData['recurring_amount'],
                        'annual_amount' => $instData['annual_amount'],
                        'total_amount' => $instData['total_amount'],
                        'status' => 'draft', // ready for Bursar publishing
                    ]
                );
            }

            return $structure->fresh(['items.component', 'instalments']);
        });
    }

    /**
     * Clone fee structure from a source class to target class as a new draft.
     */
    public function cloneToClass(ClassFeeStructure $sourceStructure, int $targetClassId, int $schoolId): ClassFeeStructure
    {
        return DB::transaction(function () use ($sourceStructure, $targetClassId, $schoolId) {
            $draft = ClassFeeStructure::create([
                'school_id' => $schoolId,
                'my_class_id' => $targetClassId,
                'year' => $sourceStructure->year,
                'version' => 1,
                'status' => 'draft',
                'instalment_count' => $sourceStructure->instalment_count,
                'recurring_total' => $sourceStructure->recurring_total,
                'annual_total' => $sourceStructure->annual_total,
                'total_annual_fee' => $sourceStructure->total_annual_fee,
                'admission_fee_total' => $sourceStructure->admission_fee_total,
                'notes' => 'Cloned from class ' . ($sourceStructure->my_class?->name ?? $sourceStructure->my_class_id),
            ]);

            foreach ($sourceStructure->items as $item) {
                ClassFeeStructureItem::create([
                    'class_fee_structure_id' => $draft->id,
                    'fee_component_id' => $item->fee_component_id,
                    'term_1_amount' => $item->term_1_amount,
                    'requirement_type' => $item->requirement_type,
                    'billing_type' => $item->billing_type,
                    'is_included' => $item->is_included,
                    'applicable_condition' => $item->applicable_condition,
                ]);
            }

            return $draft->fresh(['items.component']);
        });
    }

    private function assignTotals(ClassFeeStructure $structure, array $totals): void
    {
        $structure->recurring_total = $totals['recurring_total'];
        $structure->annual_total = $totals['annual_total'];
        $structure->total_annual_fee = $totals['total_annual_fee'];
        $structure->admission_fee_total = $totals['admission_fee_total'];
    }
}
