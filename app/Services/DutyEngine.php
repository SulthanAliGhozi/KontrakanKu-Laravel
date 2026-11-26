<?php
declare(strict_types=1);

namespace App\Services;

/**
 * DutyEngine
 * Manages communal task rotation and member duty selection for household needs:
 * - Galon   : Fair single-person round-robin.
 * - Minyak  : Subgroup rotation (people who cook, e.g. 4-5 people).
 * - Gas     : Pair rotation (2 people assigned simultaneously).
 * - Listrik : Token groups (rotating between groups of occupants).
 */
class DutyEngine
{
    /**
     * Calculate duty execution score and statistics for members.
     *
     * @param array<string> $memberIds
     * @param array<array<string, mixed>> $dutyHistory
     * @param string|null $needId Filter logs for a specific need
     * @return array<string, array{
     *     memberId: string,
     *     assignedCount: int,
     *     executedCount: int,
     *     skippedCount: int,
     *     lastExecutedAt: ?string,
     *     score: int
     * }>
     */
    public static function calculateRotationScores(
        array $memberIds,
        array $dutyHistory,
        ?string $needId = null
    ): array {
        $scores = [];
        foreach ($memberIds as $id) {
            $scores[$id] = [
                'memberId' => $id,
                'assignedCount' => 0,
                'executedCount' => 0,
                'skippedCount' => 0,
                'lastExecutedAt' => null,
                'score' => 0,
            ];
        }

        // Sort history chronologically
        $logs = $dutyHistory;
        usort($logs, function (array $a, array $b): int {
            $timeA = strtotime((string)($a['created_at'] ?? $a['createdAt'] ?? '1970-01-01'));
            $timeB = strtotime((string)($b['created_at'] ?? $b['createdAt'] ?? '1970-01-01'));
            return $timeA <=> $timeB;
        });

        foreach ($logs as $entry) {
            $entryNeedId = $entry['need_id'] ?? $entry['needId'] ?? null;
            if ($needId !== null && $entryNeedId !== null && (string)$entryNeedId !== (string)$needId) {
                continue;
            }

            $memberId = (string)($entry['member_id'] ?? $entry['memberId'] ?? '');
            if (!isset($scores[$memberId])) {
                continue;
            }

            $action = strtoupper((string)($entry['action'] ?? 'EXECUTE'));
            $createdAt = (string)($entry['created_at'] ?? $entry['createdAt'] ?? date('Y-m-d H:i:s'));

            switch ($action) {
                case 'ASSIGN':
                    $scores[$memberId]['assignedCount']++;
                    break;
                case 'EXECUTE':
                case 'REPLACE':
                    $scores[$memberId]['executedCount']++;
                    $scores[$memberId]['lastExecutedAt'] = $createdAt;
                    break;
                case 'SKIP':
                    $scores[$memberId]['skippedCount']++;
                    break;
                case 'TRANSFER':
                    $targetId = (string)($entry['transfer_to_member_id'] ?? $entry['transferToMemberId'] ?? '');
                    if ($targetId !== '' && isset($scores[$targetId])) {
                        $scores[$targetId]['assignedCount']++;
                    }
                    break;
            }
        }

        // The rotation score: lowest executed count has the highest turn priority
        foreach ($scores as $id => &$record) {
            $record['score'] = $record['executedCount'];
        }

        return $scores;
    }

    /**
     * Backward-compatible alias for calculateRotationScores.
     */
    public static function calculateDutyBalances(
        array $memberIds,
        array $dutyHistory,
        ?string $needId = null
    ): array {
        return self::calculateRotationScores($memberIds, $dutyHistory, $needId);
    }

    /**
     * Check if a member is available on the specified target date.
     * Members marked AWAY or BUSY within active periods are excluded.
     *
     * @param array<array<string, mixed>> $availabilityPeriods
     */
    public static function isMemberAvailable(
        string $memberId,
        string $targetDate,
        array $availabilityPeriods
    ): bool {
        $targetTime = strtotime($targetDate);
        if ($targetTime === false) {
            $targetTime = time();
        }

        foreach ($availabilityPeriods as $period) {
            $pMemberId = (string)($period['member_id'] ?? $period['memberId'] ?? '');
            if ($pMemberId !== $memberId) {
                continue;
            }

            $status = strtoupper((string)($period['status'] ?? 'ACTIVE'));
            if ($status === 'ACTIVE') {
                continue;
            }

            $startStr = (string)($period['start_date'] ?? $period['startDate'] ?? '');
            $endStr = (string)($period['end_date'] ?? $period['endDate'] ?? '');
            $startTime = strtotime($startStr);
            $endTime = strtotime($endStr);

            if ($startTime !== false && $endTime !== false) {
                if ($targetTime >= $startTime && $targetTime <= $endTime) {
                    return false; // Member is AWAY or BUSY
                }
            }
        }

        return true;
    }

    /**
     * Select the next member(s) responsible for a communal need.
     *
     * Rotation logic:
     * - Galon        : 1 member (fair round-robin across all house members).
     * - Minyak       : 1 member from the cooking subgroup (e.g. 4-5 participants).
     * - Gas          : 2 members simultaneously (pair rotation).
     * - Listrik      : 1 or 2 members rotating between token groups.
     *
     * @param array<string, mixed> $need Need details
     * @param array<string|array<string, mixed>> $allMembers List of member IDs or member objects
     * @param array<array<string, mixed>> $dutyHistory List of duty history records
     * @param array<array<string, mixed>> $availabilityPeriods List of member leaves/away periods
     * @param string|null $targetDate Target check date (defaults to now)
     * @return array<string> Array of 1 or 2 member IDs selected for the next duty
     */
    public static function selectNextDutyMembers(
        array $need,
        array $allMembers,
        array $dutyHistory,
        array $availabilityPeriods = [],
        ?string $targetDate = null
    ): array {
        $targetDate = $targetDate ?? date('Y-m-d H:i:s');

        // Extract normalized string member IDs
        $normalizedAllMembers = [];
        foreach ($allMembers as $member) {
            if (is_string($member)) {
                $normalizedAllMembers[] = $member;
            } elseif (is_array($member)) {
                $id = $member['uid'] ?? $member['id'] ?? $member['userId'] ?? null;
                if ($id !== null) {
                    $normalizedAllMembers[] = (string)$id;
                }
            }
        }
        $normalizedAllMembers = array_values(array_unique($normalizedAllMembers));

        if (empty($normalizedAllMembers)) {
            return [];
        }

        // Determine need properties
        $needId = isset($need['id']) ? (string)$need['id'] : null;
        $needName = strtolower((string)($need['name'] ?? ''));
        $rotationType = (string)($need['rotation_type'] ?? $need['rotationType'] ?? $need['rotationLogic'] ?? 'individual');

        // Extract participants if specified
        $participants = $need['rotation_participants'] ?? $need['rotationParticipants'] ?? [];
        if (is_string($participants)) {
            $participants = json_decode($participants, true) ?: [];
        }

        // Step 1: Candidate Pool Selection based on Need type
        $candidateIds = [];

        // Check if Minyak or subgroup rotation
        if ($rotationType === 'subgroup' || str_contains($needName, 'minyak')) {
            // Cooking subgroup (e.g. 4-5 people who cook)
            if (!empty($participants)) {
                $candidateIds = array_intersect($normalizedAllMembers, $participants);
            } else {
                $candidateIds = $normalizedAllMembers;
            }
        } elseif ($rotationType === 'token_group' || str_contains($needName, 'listrik')) {
            // Listrik: rotate between 2 groups (e.g. 3 people per token group)
            if (!empty($participants)) {
                // If participants are grouped (e.g. [groupA, groupB] or flat list)
                if (isset($participants[0]) && is_array($participants[0])) {
                    // Two explicit groups: pick group with lowest average execution count
                    $candidateIds = self::selectTokenSubgroup($participants, $dutyHistory, $needId);
                } else {
                    $candidateIds = array_intersect($normalizedAllMembers, $participants);
                }
            } else {
                // Split house into 2 token groups if large enough
                if (count($normalizedAllMembers) >= 4) {
                    $mid = (int)ceil(count($normalizedAllMembers) / 2);
                    $groupA = array_slice($normalizedAllMembers, 0, $mid);
                    $groupB = array_slice($normalizedAllMembers, $mid);
                    $candidateIds = self::selectTokenSubgroup([$groupA, $groupB], $dutyHistory, $needId);
                } else {
                    $candidateIds = $normalizedAllMembers;
                }
            }
        } elseif (!empty($participants)) {
            // Explicit custom participants
            $candidateIds = array_intersect($normalizedAllMembers, $participants);
        } else {
            // Default to all house members (Galon, etc.)
            $candidateIds = $normalizedAllMembers;
        }

        $candidateIds = array_values(array_unique($candidateIds));
        if (empty($candidateIds)) {
            $candidateIds = $normalizedAllMembers;
        }

        // Step 2: Filter by Member Availability
        $availableIds = [];
        foreach ($candidateIds as $cid) {
            if (self::isMemberAvailable($cid, $targetDate, $availabilityPeriods)) {
                $availableIds[] = $cid;
            }
        }

        // If everyone in the group is away, fallback to all candidates to prevent deadlock
        $effectivePool = !empty($availableIds) ? $availableIds : $candidateIds;

        // Step 3: Score candidates by execution history
        $scores = self::calculateRotationScores($effectivePool, $dutyHistory, $needId);

        // Sort candidates:
        // 1. Lowest executedCount (score)
        // 2. Oldest lastExecutedAt (never executed comes first)
        // 3. Stable tie-breaker on member ID
        usort($effectivePool, function (string $a, string $b) use ($scores): int {
            $recA = $scores[$a];
            $recB = $scores[$b];

            if ($recA['score'] !== $recB['score']) {
                return $recA['score'] <=> $recB['score'];
            }

            // If one never executed, they take priority
            if ($recA['lastExecutedAt'] === null && $recB['lastExecutedAt'] !== null) {
                return -1;
            }
            if ($recA['lastExecutedAt'] !== null && $recB['lastExecutedAt'] === null) {
                return 1;
            }
            if ($recA['lastExecutedAt'] !== null && $recB['lastExecutedAt'] !== null) {
                $timeA = strtotime($recA['lastExecutedAt']);
                $timeB = strtotime($recB['lastExecutedAt']);
                if ($timeA !== $timeB) {
                    return $timeA <=> $timeB;
                }
            }

            return strcmp($a, $b);
        });

        // Step 4: Determine how many members to return
        // Gas or 'pair': 2 people simultaneously
        $isPair = ($rotationType === 'pair' || str_contains($needName, 'gas'));
        $countNeeded = $isPair ? 2 : 1;

        return array_slice($effectivePool, 0, min($countNeeded, count($effectivePool)));
    }

    /**
     * Backward-compatible helper returning a single member ID or null.
     */
    public static function selectNextDutyMember(
        array $need,
        array $allMembers,
        array $dutyHistory,
        array $availabilityPeriods = [],
        ?string $targetDate = null
    ): ?string {
        $selected = self::selectNextDutyMembers($need, $allMembers, $dutyHistory, $availabilityPeriods, $targetDate);
        return $selected[0] ?? null;
    }

    /**
     * Helper to select which token subgroup's turn it is based on historical turn executions.
     *
     * @param array<array<string>> $groups
     * @param array<array<string, mixed>> $dutyHistory
     * @param string|null $needId
     * @return array<string> Member IDs of the selected group
     */
    private static function selectTokenSubgroup(array $groups, array $dutyHistory, ?string $needId): array
    {
        $bestGroupIndex = 0;
        $lowestGroupAvg = PHP_FLOAT_MAX;

        foreach ($groups as $idx => $members) {
            if (empty($members)) {
                continue;
            }
            $scores = self::calculateRotationScores($members, $dutyHistory, $needId);
            $totalExec = 0;
            foreach ($scores as $sc) {
                $totalExec += $sc['executedCount'];
            }
            $avgExec = $totalExec / count($members);

            if ($avgExec < $lowestGroupAvg) {
                $lowestGroupAvg = $avgExec;
                $bestGroupIndex = $idx;
            }
        }

        return $groups[$bestGroupIndex] ?? [];
    }
}
