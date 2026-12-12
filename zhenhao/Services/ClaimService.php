<?php
// Module owner: Liew Zheng Hao.

/**
 * TULFMS — Ownership Claim Verification and Handover Management
 * Creates ownership claims, stores evidence and requests notifications.
 *
 * Author: [Your Full Name]
 * Module: BMIT3173 Integrative Programming — Module 4
 */

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Models\ClaimStatusHistory;
use App\Integration\Models\FoundItem;
use App\Models\OwnershipClaim;
use App\Integration\Models\User;
use DomainException;
use Throwable;

class ClaimService
{
    private FoundItemApiClient $foundItems;
    private FileUploadService $uploads;
    private ClaimNotifier $notifier;

    public function __construct(
        ?FoundItemApiClient $foundItems = null,
        ?FileUploadService $uploads = null,
        ?ClaimNotifier $notifier = null
    ) {
        $this->foundItems = $foundItems ?? new FoundItemApiClient();
        $this->uploads = $uploads ?? new FileUploadService();
        $this->notifier = $notifier ?? new ClaimNotifier();
    }

    /**
     * @param array<string, mixed> $data
     * @param array<int, array<string, mixed>> $files
     */
    public function submitReport(User $user, int $foundItemId): OwnershipClaim
    {
        if ($user->isAdmin()) { throw new DomainException('Administrators cannot submit ownership claims.'); }
        require_once dirname(__DIR__, 2) . '/shared/TeamApi.php';
        $item = $this->foundItems->fetch($foundItemId);
        $reportId = (string) ($item['linkedReportId'] ?? '');
        if (!ctype_digit($reportId) || (int) ($item['linkedClaimantId'] ?? 0) !== (int) $user->id) {
            throw new DomainException('Only the linked Lost Report owner can use this action.');
        }
        try {
            $context = (new \Shared\TeamApi())->request(\Shared\Settings::teamUrl('api/lost-reports', [
                'reportId' => $reportId, 'context' => '1', 'requestID' => bin2hex(random_bytes(12)),
            ]))['data'];
        } catch (\RuntimeException $error) {
            throw new DomainException('Your original report is temporarily unavailable. Please try again.');
        }
        if ((int) ($context['claimantId'] ?? 0) !== (int) $user->id
            || ($context['status'] ?? '') !== 'Open'
            || in_array((string) $foundItemId, $context['dismissed'] ?? [], true)) {
            throw new DomainException('This item is no longer linked to an open report of yours.');
        }
        $existing = OwnershipClaim::query()->where('found_item_id', $foundItemId)
            ->where('claimant_id', $user->id)->whereIn('status', ['submitted', 'under_review', 'approved', 'collection_arranged'])->first();
        if ($existing instanceof OwnershipClaim) { return $existing; }
        $report = $context['report'];
        return $this->create($user, $foundItemId, [
            'claimant_description' => $report['description'],
            'proof_details' => 'Claim submitted from original Lost Report #' . $reportId . '. Original description, date, location and attached photograph are available to the administrator at ' . \Shared\Settings::teamUrl('reports/show', ['id' => $reportId]),
            'lost_date' => $report['lostDate'],
            'lost_location' => mb_substr((string) $report['location'], 0, 150),
            'contact_phone' => (string) ($context['contactPhone'] ?? ''),
        ], [], true);
    }

    public function submit(User $user, int $foundItemId, array $data, array $files): OwnershipClaim
    {
        if ($user->isAdmin()) { throw new DomainException('Administrators cannot submit ownership claims.'); }
        return $this->create($user, $foundItemId, $data, $files);
    }

    private function create(User $user, int $foundItemId, array $data, array $files, bool $fromReport = false): OwnershipClaim
    {
        if ($foundItemId <= 0) {
            throw new DomainException('Please select a found item to claim.');
        }

        $item = $this->foundItems->fetch($foundItemId);

        if (($item['status'] ?? '') !== 'unclaimed') {
            throw new DomainException('This found item is no longer available for ownership claims.');
        }

        $localItem = FoundItem::find($foundItemId);

        if ($localItem instanceof FoundItem
            && $localItem->registered_by !== null
            && (int) $localItem->registered_by === (int) $user->id
        ) {
            throw new DomainException('You cannot submit an ownership claim for an item you registered.');
        }

        $existing = OwnershipClaim::query()
            ->where('found_item_id', $foundItemId)
            ->where('claimant_id', $user->id)
            ->whereIn('status', ['submitted', 'under_review', 'approved', 'collection_arranged'])
            ->first();

        if ($existing instanceof OwnershipClaim) {
            throw new DomainException(
                'You already have an active claim for this item (' . $existing->claim_reference . ').'
            );
        }

        $claimantDescription = trim((string) ($data['claimant_description'] ?? ''));
        $proofDetails = trim((string) ($data['proof_details'] ?? ''));
        $contactPhone = trim((string) ($data['contact_phone'] ?? ''));
        $lostDate = trim((string) ($data['lost_date'] ?? ''));
        $lostLocation = trim((string) ($data['lost_location'] ?? ''));

        if (mb_strlen($claimantDescription) < ($fromReport ? 1 : 10) || mb_strlen($claimantDescription) > 2000) {
            throw new DomainException('The item description must be between 10 and 2000 characters.');
        }

        if (mb_strlen($proofDetails) < 10 || mb_strlen($proofDetails) > 3000) {
            throw new DomainException('The ownership proof details must be between 10 and 3000 characters.');
        }

        if ((!$fromReport && $contactPhone === '') || mb_strlen($contactPhone) > 30) {
            throw new DomainException('A contact phone number is required.');
        }

        if ($lostDate !== '' && strtotime($lostDate) === false) {
            throw new DomainException('The lost date is invalid.');
        }

        if (mb_strlen($lostLocation) > 150) {
            throw new DomainException('The lost location may not exceed 150 characters.');
        }

        $validFiles = array_values(array_filter(
            $files,
            static fn (array $file): bool => (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE
        ));

        $maxFiles = (int) config('app.upload.max_files', 3);

        if (!$fromReport && $validFiles === []) {
            throw new DomainException('Please upload at least one supporting document.');
        }

        if (count($validFiles) > $maxFiles) {
            throw new DomainException('You may upload a maximum of ' . $maxFiles . ' evidence files.');
        }

        $storedEvidence = [];

        try {
            $claim = Database::transaction(function () use (
                $user,
                $foundItemId,
                $item,
                $claimantDescription,
                $proofDetails,
                $contactPhone,
                $lostDate,
                $lostLocation,
                $validFiles,
                &$storedEvidence
            ): OwnershipClaim {
                $lockedItem = ClaimRecordLock::foundItem($foundItemId);
                if ($lockedItem->status !== 'unclaimed') {
                    throw new DomainException('This found item is no longer available for ownership claims.');
                }
                if ($lockedItem->registered_by !== null && (int) $lockedItem->registered_by === (int) $user->id) {
                    throw new DomainException('You cannot submit an ownership claim for an item you registered.');
                }
                $duplicate = OwnershipClaim::query()->where('found_item_id', $foundItemId)
                    ->where('claimant_id', $user->id)
                    ->whereIn('status', ['submitted', 'under_review', 'approved', 'collection_arranged'])->first();
                if ($duplicate instanceof OwnershipClaim) {
                    throw new DomainException('You already have an active claim for this item (' . $duplicate->claim_reference . ').');
                }
                $claim = OwnershipClaim::create([
                    'claim_reference' => null,
                    'found_item_id' => $foundItemId,
                    'claimant_id' => $user->id,
                    'status' => 'submitted',
                    'item_name' => mb_substr((string) ($item['itemName'] ?? 'Found item'), 0, 150),
                    'item_description' => (string) ($item['description'] ?? ''),
                    'found_location' => mb_substr((string) ($item['foundLocation'] ?? ''), 0, 150),
                    'found_date' => ($item['foundDate'] ?? '') !== '' ? (string) $item['foundDate'] : null,
                    'claimant_description' => $claimantDescription,
                    'proof_details' => $proofDetails,
                    'lost_date' => $lostDate !== '' ? $lostDate : null,
                    'lost_location' => $lostLocation !== '' ? $lostLocation : null,
                    'contact_phone' => $contactPhone,
                ]);

                $claim->claim_reference = 'CLM-' . date('Y') . '-' . str_pad((string) $claim->id, 5, '0', STR_PAD_LEFT);
                $claim->save();

                foreach ($validFiles as $file) {
                    $storedEvidence[] = $this->uploads->storeUploadedFile(
                        $file,
                        (int) $claim->id,
                        (int) $user->id
                    );
                }

                ClaimStatusHistory::create([
                    'claim_id' => $claim->id,
                    'from_status' => null,
                    'to_status' => 'submitted',
                    'changed_by' => $user->id,
                    'remarks' => 'Ownership claim submitted with ' . count($storedEvidence) . ' evidence file(s).',
                ]);

                return $claim;
            });
        } catch (Throwable $e) {
            foreach ($storedEvidence as $evidence) {
                $this->uploads->deleteStored($evidence);
            }

            throw $e;
        }

        $this->notifier->notify(
            $user,
            'Ownership claim submitted',
            'We received your ownership claim ' . $claim->claim_reference . ' for "' . $claim->item_name . '". An administrator will review it.',
            'claim_submitted',
            (string) $claim->claim_reference
        );

        $this->notifier->notifyAdmins(
            'New ownership claim',
            $user->name . ' submitted claim ' . $claim->claim_reference . ' for "' . $claim->item_name . '".',
            'admin_alert',
            (string) $claim->claim_reference
        );

        return $claim;
    }
}
