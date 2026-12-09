<?php
// Generated educational scaffold. Contributor: ChatGPT; student author to review.
declare(strict_types=1);
namespace App\Controllers;

use App\Core\HttpException;
use App\Models\LostReport;
use App\Models\Reporter;
use App\Services\PhotoService;
use App\Services\ReportValidator;
use App\Services\UserApiClient;
use Illuminate\Database\Capsule\Manager as DB;

class ReportController
{
    private function id(): int
    {
        $id = requestString($_GET, 'id');
        if (!ctype_digit($id) || (int) $id < 1 || strlen($id) > 9) { throw new HttpException(404, 'Report not found.'); }
        return (int) $id;
    }

    private function owned(string $uid): LostReport
    {
        // Owner is taken from the server session, never from submitted fields.
        $report = LostReport::where('user_id', $uid)->find($this->id());
        if (!$report) { throw new HttpException(404, 'Report not found.'); }
        return $report;
    }

    private function dashboardQuery(): array
    {
        $source = $_GET['from_dashboard'] ?? null;
        return \Shared\Settings::adminDashboardUrl($source) !== null
            && currentUser()?->role === 'Administrator'
            ? ['from_dashboard' => $source]
            : [];
    }

    public function index(): void
    {
        $uid = requireUser();
        $mine = requestString($_GET, 'mine') === '1';
        $q = requestString($_GET, 'q');
        $category = requestString($_GET, 'category');
        $status = requestString($_GET, 'status');
        $pageText = requestString($_GET, 'page', '1');
        if (mb_strlen($q) > 100 || !ctype_digit($pageText) || (int) $pageText < 1 || (int) $pageText > 10000 || ($category && !in_array($category, ReportValidator::CATEGORIES, true)) || ($status && !in_array($status, ['Open', 'Withdrawn'], true))) {
            throw new HttpException(422, 'Invalid search filters.');
        }
        $query = LostReport::query();
        if ($mine) { $query->where('user_id', $uid); }
        else { $query->where('status', 'Open'); }
        if ($q !== '') {
            // Literal substring: escape LIKE wildcards, using ! as the escape character.
            $term = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $q) . '%';
            $query->where(function ($sub) use ($term) {
                $sub->whereRaw("title LIKE ? ESCAPE '!'", [$term])->orWhereRaw("description LIKE ? ESCAPE '!'", [$term])->orWhereRaw("location LIKE ? ESCAPE '!'", [$term]);
            });
        }
        if ($category) { $query->where('category', $category); }
        if ($mine && $status) { $query->where('status', $status); }
        $total = (clone $query)->count();
        $perPage = 10;
        $pages = max(1, (int) ceil($total / $perPage));
        $page = min((int) $pageText, $pages);
        $reports = $query->orderByDesc('created_at')->orderByDesc('id')->skip(($page - 1) * $perPage)->take($perPage)->get();
        $stats = [
            'all' => LostReport::where('status', 'Open')->count(),
            'mine' => LostReport::where('user_id', $uid)->count(),
            'open' => LostReport::where('user_id', $uid)->where('status', 'Open')->count(),
        ];
        $dashboardQuery = $this->dashboardQuery();
        view('reports/index', compact('reports', 'mine', 'q', 'category', 'status', 'page', 'pages', 'total', 'perPage', 'stats', 'dashboardQuery'));
    }

    public function show(): void
    {
        $uid = requireUser();
        $report = LostReport::find($this->id());
        if (!$report || ($report->status !== 'Open' && $report->user_id !== $uid)) { throw new HttpException(404, 'Report not found.'); }
        $owner = $report->user_id === $uid;
        if ($owner) { $report->load('events'); }
        $dashboardQuery = $this->dashboardQuery();
        $saved = $_SESSION['tulfms_report_saved'] ?? null;
        $saveMessage = null;
        if ($owner && is_array($saved) && ($saved['id'] ?? null) === $report->getKey()
            && ($saved['user_id'] ?? null) === $uid) {
            $saveMessage = ($saved['edit'] ?? false)
                ? 'Your report has been updated.'
                : 'Your lost-item report has been submitted.';
            unset($_SESSION['tulfms_report_saved']);
        }
        view('reports/show', compact('report', 'owner', 'dashboardQuery', 'saveMessage'));
    }

    public function form(bool $edit): void
    {
        $uid = requireUser();
        $report = $edit ? $this->owned($uid) : null;
        if ($report && !$report->state()->canEdit()) { throw new HttpException(409, 'Withdrawn reports cannot be edited.'); }
        $errors = [];
        $data = $report ? $report->only(['title', 'category', 'description', 'location']) + ['lost_date' => $report->lost_date->format('Y-m-d')] : ['lost_date' => date('Y-m-d')];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            verifyCsrf();
            [$data, $errors] = (new ReportValidator())->validate($_POST);
            $removePhoto = requestString($_POST, 'remove_photo') === '1';
            if (!$errors) {
                // Real mode makes an HTTP request here; demo mode returns a labelled fixture.
                try {
                    $profile = (new UserApiClient())->fetch($uid);
                } catch (HttpException $error) {
                    if (!in_array($error->status, [502, 503], true)) {
                        throw $error;
                    }
                    http_response_code($error->status);
                    $errors['user_service'] = $error->getMessage();
                    view('reports/form', compact('report', 'data', 'errors', 'edit'));
                    return;
                }
                $photos = new PhotoService();
                $newPhoto = null;
                $oldPhoto = null;
                try {
                    $file = $_FILES['photo'] ?? null;
                    if ($file !== null && !is_array($file)) { throw new HttpException(422, 'Invalid photograph upload.'); }
                    $newPhoto = $photos->upload($file);
                    [$report, $eventId] = DB::connection()->transaction(function () use ($edit, $uid, $profile, $data, $newPhoto, $removePhoto, &$oldPhoto) {
                        $reporter = Reporter::updateOrCreate(['user_id' => $uid], ['name' => $profile['userName']]);
                        if ($edit) {
                            $record = LostReport::where('user_id', $uid)->lockForUpdate()->find($this->id());
                            if (!$record) { throw new HttpException(404, 'Report not found.'); }
                            if (!$record->state()->canEdit()) { throw new HttpException(409, 'This report is no longer editable.'); }
                        } else {
                            $record = new LostReport();
                            $record->reporter()->associate($reporter);
                            $record->status = 'Open';
                        }
                        $record->fill($data);
                        if ($newPhoto !== null || $removePhoto) {
                            $oldPhoto = $record->photo_path;
                            $record->photo_path = $newPhoto;
                        }
                        $changed = $record->isDirty() || $newPhoto !== null || $removePhoto;
                        $record->save();
                        $event = $record->events()->create([
                            'action' => $edit ? 'Updated' : 'Submitted',
                            'message' => $edit ? 'Report details were updated.' : 'Lost-item report submitted and open for matching.',
                        ]);
                        return [$record, !$edit || $changed ? $event->getKey() : null];
                    });
                } catch (\Throwable $error) {
                    $photos->delete($newPhoto);
                    if ($error instanceof HttpException && $error->status === 422) { $errors['photo'] = $error->getMessage(); }
                    else { throw $error; }
                }
                if (!$errors) {
                    $photos->delete($oldPhoto);
                    if ($eventId !== null) {
                        \Shared\NotificationPublisher::send(
                            'lost_reporting', $edit ? 'lost.updated' : 'lost.submitted',
                            'lost_report', (string) $report->id, (string) $eventId,
                        );
                    }
                    $_SESSION['tulfms_report_saved'] = [
                        'id' => $report->getKey(),
                        'user_id' => $uid,
                        'edit' => $edit,
                    ];
                    redirect('reports/show', ['id' => $report->id]);
                }
            }
        }
        view('reports/form', compact('report', 'data', 'errors', 'edit'));
    }

    public function withdraw(): void
    {
        $uid = requireUser();
        verifyCsrf();
        $reason = requestString($_POST, 'reason');
        if (mb_strlen($reason) < 5 || mb_strlen($reason) > 500) { throw new HttpException(422, 'Withdrawal reason must contain 5–500 characters.'); }
        [$reportId, $eventId] = DB::connection()->transaction(function () use ($uid, $reason) {
            $record = LostReport::where('user_id', $uid)->lockForUpdate()->find($this->id());
            if (!$record) { throw new HttpException(404, 'Report not found.'); }
            $record->withdraw();
            $record->withdrawal_reason = $reason;
            $record->save();
            $event = $record->events()->create(['action' => 'Withdrawn', 'message' => $reason]);
            return [$record->id, $event->getKey()];
        });
        \Shared\NotificationPublisher::send(
            'lost_reporting', 'lost.withdrawn', 'lost_report', (string) $reportId,
            (string) $eventId,
        );
        flash('Report withdrawn. It is retained in My Reports for your records.');
        redirect('reports/show', ['id' => $this->id()]);
    }

    public function photo(): never
    {
        $uid = requireUser();
        $report = LostReport::find($this->id());
        if (!$report || !$report->photo_path || ($report->status !== 'Open' && $report->user_id !== $uid)) { throw new HttpException(404, 'Photograph not found.'); }
        (new PhotoService())->send($report->photo_path);
    }
}
