<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Core\View;
use App\Models\MaintenanceTask;
use App\Models\User;

class MaintenanceController
{
    public function index(Request $request): Response
    {
        $houseId = Auth::houseId();
        $tasks = MaintenanceTask::getAllByHouse($houseId);
        $members = User::getMembersByHouse($houseId);

        return Response::html(View::render('maintenance/index', [
            'tasks' => $tasks,
            'members' => $members,
            'isAdmin' => Auth::isAdmin(),
            'currentUid' => Auth::uid(),
            'success' => $request->get('success'),
            'error' => $request->get('error'),
        ]));
    }

    public function store(Request $request): Response
    {
        $houseId = Auth::houseId();
        $title = trim((string)$request->get('title', ''));
        $category = (string)$request->get('category', 'PLUMBING');
        $description = trim((string)$request->get('description', ''));
        $costEstimate = (int)$request->get('cost_estimate', 0);
        $assigneeId = $request->get('assignee_id') ?: null;
        $date = (string)$request->get('date', date('Y-m-d'));

        if (empty($title)) {
            return Response::redirect('/maintenance?error=Judul keluhan fasilitas wajib diisi');
        }

        MaintenanceTask::create([
            'house_id' => $houseId,
            'title' => $title,
            'category' => $category,
            'description' => $description,
            'cost_estimate' => $costEstimate,
            'reporter_id' => Auth::uid(),
            'assignee_id' => $assigneeId,
            'date' => $date,
        ]);

        return Response::redirect('/maintenance?success=Laporan perbaikan fasilitas berhasil dikirim!');
    }

    public function updateStatus(Request $request): Response
    {
        $houseId = Auth::houseId();
        $id = (string)$request->get('task_id', '');
        $status = strtoupper((string)$request->get('status', 'OPEN'));
        $actualCost = (int)$request->get('actual_cost', 0);

        $task = MaintenanceTask::findById($id, $houseId);
        if (!$task) {
            return Response::redirect('/maintenance?error=Laporan perbaikan tidak ditemukan');
        }

        if (!in_array($status, ['OPEN', 'PENDING', 'IN_PROGRESS', 'RESOLVED', 'CANCELLED'], true)) {
            $status = 'OPEN';
        }

        if ($actualCost < 0 || $actualCost > 500_000_000) {
            return Response::redirect('/maintenance?error=Biaya aktual tidak valid (harus positif)');
        }

        MaintenanceTask::updateStatus($id, $status, $actualCost);
        return Response::redirect('/maintenance?success=Status penanganan perbaikan berhasil diupdate!');
    }

    public function update(Request $request): Response
    {
        $houseId = Auth::houseId();
        $id = (string)$request->get('task_id', '');
        $task = MaintenanceTask::findById($id, $houseId);

        if (!$task) {
            return Response::redirect('/maintenance?error=Data laporan tidak ditemukan');
        }

        // Only Admin or the reporter can edit
        if (!Auth::isAdmin() && $task['reporter_id'] !== Auth::uid()) {
            return Response::redirect('/maintenance?error=Hanya Admin atau pelapor yang dapat mengubah laporan ini');
        }

        $title = trim((string)$request->get('title', $task['title']));
        $category = (string)$request->get('category', $task['category']);
        $description = trim((string)$request->get('description', $task['description'] ?? ''));
        $costEstimate = (int)$request->get('cost_estimate', $task['cost_estimate']);
        $actualCost = (int)$request->get('actual_cost', $task['actual_cost']);
        $status = (string)$request->get('status', $task['status']);
        $assigneeId = $request->get('assignee_id') ?: null;
        $date = (string)$request->get('date', $task['date']);

        if (empty($title)) {
            return Response::redirect('/maintenance?error=Judul laporan tidak boleh kosong');
        }

        MaintenanceTask::update($id, $houseId, [
            'title' => $title,
            'category' => $category,
            'description' => $description,
            'cost_estimate' => $costEstimate,
            'actual_cost' => $actualCost,
            'status' => in_array($status, ['OPEN', 'IN_PROGRESS', 'RESOLVED'], true) ? $status : 'OPEN',
            'assignee_id' => $assigneeId,
            'date' => $date,
        ]);

        return Response::redirect('/maintenance?success=Laporan perbaikan fasilitas berhasil diperbarui');
    }

    public function delete(Request $request): Response
    {
        $houseId = Auth::houseId();
        $id = (string)$request->get('task_id', '');
        $task = MaintenanceTask::findById($id, $houseId);

        if (!$task) {
            return Response::redirect('/maintenance?error=Data laporan tidak ditemukan');
        }

        // Only Admin or the reporter can delete
        if (!Auth::isAdmin() && $task['reporter_id'] !== Auth::uid()) {
            return Response::redirect('/maintenance?error=Hanya Admin atau pelapor yang dapat menghapus laporan ini');
        }

        MaintenanceTask::delete($id, $houseId);
        return Response::redirect('/maintenance?success=Laporan perbaikan ' . urlencode($task['title']) . ' berhasil dihapus');
    }
}
