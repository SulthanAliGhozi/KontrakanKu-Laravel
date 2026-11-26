<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDOException;

class Poll
{
    /**
     * Create a new poll.
     */
    public static function create(array $data): string
    {
        $id = 'poll_' . bin2hex(random_bytes(6));

        // Format options into a clean JSON array
        $rawOptions = $data['options'] ?? [];
        if (is_string($rawOptions)) {
            $decoded = json_decode($rawOptions, true);
            $rawOptions = is_array($decoded) ? $decoded : explode("\n", $rawOptions);
        }

        $cleanOptions = [];
        foreach ($rawOptions as $opt) {
            $opt = trim((string)$opt);
            if ($opt !== '') {
                $cleanOptions[] = $opt;
            }
        }
        $cleanOptions = array_values($cleanOptions);

        $optionsJson = json_encode($cleanOptions, JSON_UNESCAPED_UNICODE);

        $sql = "INSERT INTO polls (id, house_id, creator_id, title, description, options, is_active, created_at)
                VALUES (:id, :house_id, :creator_id, :title, :description, :options, :is_active, NOW())";

        Database::execute($sql, [
            'id' => $id,
            'house_id' => $data['house_id'],
            'creator_id' => $data['creator_id'],
            'title' => trim((string)$data['title']),
            'description' => !empty($data['description']) ? trim((string)$data['description']) : null,
            'options' => $optionsJson,
            'is_active' => isset($data['is_active']) ? (int)$data['is_active'] : 1,
        ]);

        return $id;
    }

    /**
     * Get all polls for a house with calculated voting statistics and user vote state.
     */
    public static function getAllByHouse(string $houseId, ?string $currentUserId = null): array
    {
        $sql = "SELECT p.*, 
                       u.name AS creator_name, 
                       u.avatar_url AS creator_avatar,
                       u.role AS creator_role
                FROM polls p
                LEFT JOIN users u ON p.creator_id = u.uid
                WHERE p.house_id = :house_id
                ORDER BY p.is_active DESC, p.created_at DESC";

        $polls = Database::fetchAll($sql, ['house_id' => $houseId]);

        foreach ($polls as &$poll) {
            $options = json_decode((string)$poll['options'], true);
            if (!is_array($options)) {
                $options = [];
            }

            // Fetch vote counts for each option
            $votesSql = "SELECT option_index, COUNT(*) AS vote_count 
                         FROM poll_votes 
                         WHERE poll_id = :poll_id 
                         GROUP BY option_index";
            $voteRows = Database::fetchAll($votesSql, ['poll_id' => $poll['id']]);

            $countsByIndex = [];
            $totalVotes = 0;
            foreach ($voteRows as $vRow) {
                $idx = (int)$vRow['option_index'];
                $count = (int)$vRow['vote_count'];
                $countsByIndex[$idx] = $count;
                $totalVotes += $count;
            }

            // Structure options with counts and percentages
            $structuredOptions = [];
            foreach ($options as $idx => $label) {
                $count = $countsByIndex[$idx] ?? 0;
                $pct = $totalVotes > 0 ? round(($count / $totalVotes) * 100, 1) : 0.0;
                $structuredOptions[] = [
                    'index' => $idx,
                    'text' => $label,
                    'count' => $count,
                    'percentage' => $pct,
                ];
            }

            $poll['options_list'] = $structuredOptions;
            $poll['total_votes'] = $totalVotes;

            // Check if current user voted
            $poll['user_voted'] = false;
            $poll['user_vote_index'] = null;

            if ($currentUserId !== null) {
                $userVoteSql = "SELECT option_index FROM poll_votes 
                                WHERE poll_id = :poll_id AND user_id = :user_id LIMIT 1";
                $userVote = Database::fetchOne($userVoteSql, [
                    'poll_id' => $poll['id'],
                    'user_id' => $currentUserId,
                ]);

                if ($userVote !== null) {
                    $poll['user_voted'] = true;
                    $poll['user_vote_index'] = (int)$userVote['option_index'];
                }
            }
        }
        unset($poll);

        return $polls;
    }

    /**
     * Record a vote for a user in a poll. Prevents double-voting.
     */
    public static function vote(string $pollId, string $userId, int $optionIndex, ?string $houseId = null): bool
    {
        // 1. Verify poll exists and is active
        $params = ['id' => $pollId];
        $houseCheck = '';
        if ($houseId !== null) {
            $houseCheck = ' AND house_id = :house_id';
            $params['house_id'] = $houseId;
        }

        $poll = Database::fetchOne("SELECT * FROM polls WHERE id = :id {$houseCheck} LIMIT 1", $params);
        if (!$poll || (int)$poll['is_active'] !== 1) {
            return false;
        }

        // 2. Verify option index is valid
        $options = json_decode((string)$poll['options'], true);
        if (!is_array($options) || !isset($options[$optionIndex])) {
            return false;
        }

        // 3. Check if user has already voted
        $existing = Database::fetchOne(
            "SELECT id FROM poll_votes WHERE poll_id = :poll_id AND user_id = :user_id LIMIT 1",
            ['poll_id' => $pollId, 'user_id' => $userId]
        );
        if ($existing !== null) {
            return false;
        }

        // 4. Record the vote
        try {
            return Database::execute(
                "INSERT INTO poll_votes (poll_id, user_id, option_index, created_at) VALUES (:poll_id, :user_id, :option_index, NOW())",
                [
                    'poll_id' => $pollId,
                    'user_id' => $userId,
                    'option_index' => $optionIndex,
                ]
            ) > 0;
        } catch (PDOException $e) {
            // Duplicate key constraint or database error
            return false;
        }
    }

    /**
     * Get aggregated results and voter details for a specific poll.
     */
    public static function getResults(string $pollId): array
    {
        $poll = Database::fetchOne("SELECT * FROM polls WHERE id = :id LIMIT 1", ['id' => $pollId]);
        if (!$poll) {
            return [];
        }

        $options = json_decode((string)$poll['options'], true);
        if (!is_array($options)) {
            $options = [];
        }

        // Aggregate counts per option
        $votesSql = "SELECT option_index, COUNT(*) AS vote_count 
                     FROM poll_votes 
                     WHERE poll_id = :poll_id 
                     GROUP BY option_index";
        $voteRows = Database::fetchAll($votesSql, ['poll_id' => $pollId]);

        $countsByIndex = [];
        $totalVotes = 0;
        foreach ($voteRows as $vRow) {
            $idx = (int)$vRow['option_index'];
            $count = (int)$vRow['vote_count'];
            $countsByIndex[$idx] = $count;
            $totalVotes += $count;
        }

        $results = [];
        foreach ($options as $idx => $label) {
            $count = $countsByIndex[$idx] ?? 0;
            $pct = $totalVotes > 0 ? round(($count / $totalVotes) * 100, 1) : 0.0;
            $results[] = [
                'index' => $idx,
                'text' => $label,
                'count' => $count,
                'percentage' => $pct,
            ];
        }

        // Fetch detailed voter logs
        $votersSql = "SELECT pv.option_index, pv.created_at, u.uid, u.name AS user_name, u.avatar_url
                      FROM poll_votes pv
                      LEFT JOIN users u ON pv.user_id = u.uid
                      WHERE pv.poll_id = :poll_id
                      ORDER BY pv.created_at ASC";
        $voters = Database::fetchAll($votersSql, ['poll_id' => $pollId]);

        return [
            'poll' => $poll,
            'total_votes' => $totalVotes,
            'options' => $results,
            'voters' => $voters,
        ];
    }

    /**
     * Find poll by ID and house.
     */
    public static function findById(string $id, string $houseId): ?array
    {
        $sql = "SELECT p.*, u.name AS creator_name 
                FROM polls p 
                LEFT JOIN users u ON p.creator_id = u.uid 
                WHERE p.id = :id AND p.house_id = :house_id 
                LIMIT 1";

        return Database::fetchOne($sql, [
            'id' => $id,
            'house_id' => $houseId,
        ]);
    }

    /**
     * Delete a poll and all its associated votes.
     */
    public static function delete(string $id, string $houseId): bool
    {
        // First delete votes for this poll
        Database::execute("DELETE FROM poll_votes WHERE poll_id = :id", ['id' => $id]);

        // Then delete the poll itself
        $sql = "DELETE FROM polls WHERE id = :id AND house_id = :house_id";
        return Database::execute($sql, [
            'id' => $id,
            'house_id' => $houseId,
        ]) > 0;
    }

    /**
     * Toggle poll active status (open/close).
     */
    public static function toggleStatus(string $id, string $houseId): bool
    {
        $sql = "UPDATE polls 
                SET is_active = CASE WHEN is_active = true THEN false ELSE true END 
                WHERE id = :id AND house_id = :house_id";

        return Database::execute($sql, [
            'id' => $id,
            'house_id' => $houseId,
        ]) > 0;
    }
}
