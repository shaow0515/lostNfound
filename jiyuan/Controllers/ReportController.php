<?php
// Module owner: Yang Ji Yuan.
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

    private function editable(string $uid): LostReport
    {
        $query = LostReport::query();
        if (currentUser()?->role !== 'Administrator') { $query->where('user_id', $uid); }
        $report = $query->find($this->id());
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
        \App\Services\ReportLifecycle::refresh();
        $uid = requireUser();
        $mine = requestString($_GET, 'mine') === '1';
        $admin = currentUser()?->role === 'Administrator';
        $q = requestString($_GET, 'q');
        $category = requestString($_GET, 'category');
        $status = requestString($_GET, 'status');
        $pageText = requestString($_GET, 'page', '1');
        if (mb_strlen($q) > 100 || !ctype_digit($pageText) || (int) $pageText < 1 || (int) $pageText > 10000 || ($category && !in_array($category, ReportValidator::CATEGORIES, true)) || ($status && !in_array($status, ['Open', 'Withdrawn', 'In progress', 'Recovered'], true))) {
            throw new HttpException(422, 'Invalid search filters.');
        }
        $query = LostReport::query();
        $userIds = $admin ? DB::table('users')->where('role', '!=', 'Administrator')->pluck('user_id')->all() : [];
        if ($mine) { $admin ? $query->whereIn('user_id', $userIds) : $query->where('user_id', $uid); }
        elseif (!$admin) { $query->where('status', 'Open'); }
        if ($q !== '') {
            // Literal substring: escape LIKE wildcards, using ! as the escape character.
            $term = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $q) . '%';
            $query->where(function ($sub) use ($term) {
                $sub->whereRaw("title LIKE ? ESCAPE '!'", [$term])->orWhereRaw("description LIKE ? ESCAPE '!'", [$term])->orWhereRaw("location LIKE ? ESCAPE '!'", [$term]);
            });
        }
        if ($category) { $query->where('category', $category); }
        if (($mine || $admin) && $status) { $query->where('status', $status); }
        $total = (clone $query)->count();
        $perPage = 10;
        $pages = max(1, (int) ceil($total / $perPage));
        $page = min((int) $pageText, $pages);
        $reports = $query->orderByDesc('created_at')->orderByDesc('id')->skip(($page - 1) * $perPage)->take($perPage)->get();
        $stats = [
            'all' => $admin ? LostReport::count() : LostReport::where('status', 'Open')->count(),
            'mine' => $admin ? LostReport::whereIn('user_id', $userIds)->count() : LostReport::where('user_id', $uid)->count(),
            'open' => ($admin ? LostReport::query() : LostReport::where('user_id', $uid))->where('status', 'Open')->count(),
            'withdrawn' => ($admin ? LostReport::query() : LostReport::where('user_id', $uid))->where('status', 'Withdrawn')->count(),
            'In progress' => ($admin ? LostReport::query() : LostReport::where('user_id', $uid))->where('status', 'In progress')->count(),
            'Recovered' => ($admin ? LostReport::query() : LostReport::where('user_id', $uid))->where('status', 'Recovered')->count(),
        ];
        $dashboardQuery = $this->dashboardQuery();
        view('reports/index', compact('reports', 'mine', 'q', 'category', 'status', 'page', 'pages', 'total', 'perPage', 'stats', 'dashboardQuery', 'admin'));
    }

    public function show(): void
    {
        \App\Services\ReportLifecycle::refresh();
        $uid = requireUser();
        $report = LostReport::find($this->id());
        if (!$report || ($report->status !== 'Open' && $report->user_id !== $uid && currentUser()?->role !== 'Administrator')) { throw new HttpException(404, 'Report not found.'); }
        $owner = $report->user_id === $uid;
        $admin = currentUser()?->role === 'Administrator';
        $reportClaim = \App\Services\ReportLifecycle::claimFor((int) $report->id);
        if ($owner || $admin) { $report->load('events'); }
        $dashboardQuery = $this->dashboardQuery();
        $saved = $_SESSION['tulfms_report_saved'] ?? null;
        $saveMessage = null;
        if (($owner || $admin) && is_array($saved) && ($saved['id'] ?? null) === $report->getKey()
            && ($saved['user_id'] ?? null) === $uid) {
            $saveMessage = ($saved['edit'] ?? false)
                ? (!empty($saved['admin_edit']) ? 'Report details have been updated.' : 'Your report has been updated.')
                : 'Your lost-item report has been submitted.';
            unset($_SESSION['tulfms_report_saved']);
        }
        $linkedItems = [];
        $linkedItemsUnavailable = false;
        if (($owner || $admin) && in_array($report->status, ['Open', 'In progress', 'Recovered'], true) && \Shared\Settings::enabled()) {
            $client = curl_init(\Shared\Settings::publicUrl('/api/found-items/linked/' . $report->id));
            curl_setopt_array($client, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_CONNECTTIMEOUT => 2,
                CURLOPT_TIMEOUT => 5,
                CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . \Shared\Settings::serviceKey(), 'Accept: application/json'],
                CURLOPT_FOLLOWLOCATION => false,
            ]);
            $body = curl_exec($client);
            $status = curl_getinfo($client, CURLINFO_RESPONSE_CODE);
            curl_close($client);
            $response = is_string($body) ? json_decode($body, true) : null;
            if ($status === 200 && is_array($response['data'] ?? null)) {
                $dismissed = $report->events->where('action', 'Match dismissed')->pluck('message')->all();
                $linkedItems = array_values(array_filter($response['data'], static fn(array $item): bool =>
                    !in_array('Found item #' . $item['id'] . ' marked as not mine.', $dismissed, true)));
            } else {
                $linkedItemsUnavailable = true;
            }
        }
        view('reports/show', compact('report', 'owner', 'dashboardQuery', 'saveMessage', 'linkedItems', 'linkedItemsUnavailable', 'admin', 'reportClaim'));
    }

    public function dismissMatch(): void
    {
        $uid = requireUser();
        verifyCsrf();
        $this->owned($uid);
        \App\Services\ReportLifecycle::assertMutable($this->id());
        $itemId = requestString($_POST, 'found_item_id');
        if (!ctype_digit($itemId) || (int) $itemId < 1 || strlen($itemId) > 10) {
            throw new HttpException(422, 'Invalid found item.');
        }
        DB::connection()->transaction(function () use ($uid, $itemId): void {
            $report = LostReport::where('user_id', $uid)->lockForUpdate()->find($this->id());
            if (!$report || $report->status !== 'Open') { throw new HttpException(404, 'Open report not found.'); }
            $message = 'Found item #' . $itemId . ' marked as not mine.';
            if (!$report->events()->where('action', 'Match dismissed')->where('message', $message)->exists()) {
                $report->events()->create(['action' => 'Match dismissed', 'message' => $message]);
            }
        });
        flash('This item has been removed from your report.');
        redirect('reports/show', ['id' => $this->id()]);
    }

    public function foundPhoto(): never
    {
        $uid = requireUser();
        $report = LostReport::find($this->id());
        if (!$report || ($report->user_id !== $uid && currentUser()?->role !== 'Administrator')) {
            throw new HttpException(404, 'Report not found.');
        }
        $itemId = requestString($_GET, 'found_id');
        $photo = requestString($_GET, 'photo');
        if (!ctype_digit($itemId) || strlen($itemId) > 10 || !preg_match('/^[A-Za-z0-9_-]{1,80}$/D', $photo)) {
            throw new HttpException(404, 'Photo not found.');
        }
        $client = curl_init(\Shared\Settings::publicUrl('/api/found-items/linked-photo/' . $report->id . '/' . $itemId . '/' . rawurlencode($photo)));
        curl_setopt_array($client, [
            CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 2, CURLOPT_TIMEOUT => 5,
            CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . \Shared\Settings::serviceKey()],
            CURLOPT_FOLLOWLOCATION => false,
        ]);
        $body = curl_exec($client);
        $status = curl_getinfo($client, CURLINFO_RESPONSE_CODE);
        $mime = (string) curl_getinfo($client, CURLINFO_CONTENT_TYPE);
        curl_close($client);
        if ($status !== 200 || !is_string($body) || strlen($body) > 4194304 || !in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
            throw new HttpException(404, 'Photo not found.');
        }
        header('Content-Type: ' . $mime);
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, no-store');
        echo $body;
        exit;
    }

    public function form(bool $edit): void
    {
        \App\Services\ReportLifecycle::refresh();
        $uid = requireUser();
        $admin = currentUser()?->role === 'Administrator';
        $report = $edit ? $this->editable($uid) : null;
        if ($report) { \App\Services\ReportLifecycle::assertMutable((int) $report->id); }
        if ($report && !$report->state()->canEdit()) { throw new HttpException(409, 'Withdrawn reports cannot be edited.'); }
        $errors = [];
        $submissionKey = null;
        $ownerUid = $report ? (string) $report->user_id : $uid;
        if (!$edit && $_SERVER['REQUEST_METHOD'] !== 'POST') {
            $submissionKey = bin2hex(random_bytes(16));
            $submissions = $_SESSION['tulfms_lost_submissions'] ?? [];
            $submissions[$submissionKey] = ['user_id' => $uid, 'report_id' => null];
            $_SESSION['tulfms_lost_submissions'] = array_slice($submissions, -100, null, true);
        }
        $data = $report ? $report->only(['title', 'category', 'description', 'location']) + ['lost_date' => $report->lost_date->format('Y-m-d')] : ['lost_date' => date('Y-m-d')];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            verifyCsrf();
            if (!$edit) {
                $submissionKey = requestString($_POST, 'submission_key');
                $submission = $_SESSION['tulfms_lost_submissions'][$submissionKey] ?? null;
                if (($submission['user_id'] ?? null) !== $uid) {
                    throw new HttpException(409, 'Open a new report form and try again.');
                }
                if ($submission['report_id'] !== null) {
                    redirect('reports/show', ['id' => $submission['report_id']]);
                }
            }
            [$data, $errors] = (new ReportValidator())->validate($_POST, $report?->lost_date->format('Y-m-d'));
            if (!$edit && $admin) {
                $data['user_name'] = requestString($_POST, 'user_name');
                $data['user_email'] = requestString($_POST, 'user_email');
                $target = \Shared\Identity::registrationUser($data['user_name'], $data['user_email']);
                if (!$target) { $errors['user_email'] = 'No active user account matches this username and email.'; }
                else { $ownerUid = $target['user_id']; }
            }
            $removePhoto = requestString($_POST, 'remove_photo') === '1';
            if (!$errors) {
                // Real mode makes an HTTP request here; demo mode returns a labelled fixture.
                try {
                    $profile = (new UserApiClient())->fetch($ownerUid);
                } catch (HttpException $error) {
                    if (!in_array($error->status, [502, 503], true)) {
                        throw $error;
                    }
                    http_response_code($error->status);
                    $errors['user_service'] = $error->getMessage();
                    view('reports/form', compact('report', 'data', 'errors', 'edit', 'submissionKey'));
                    return;
                }
                $photos = new PhotoService();
                $newPhoto = null;
                $oldPhoto = null;
                try {
                    $file = $_FILES['photo'] ?? null;
                    if ($file !== null && !is_array($file)) { throw new HttpException(422, 'Invalid photograph upload.'); }
                    $newPhoto = $photos->upload($file);
                    [$report, $eventId] = DB::connection()->transaction(function () use ($edit, $uid, $ownerUid, $admin, $profile, $data, $newPhoto, $removePhoto, &$oldPhoto) {
                        $reporter = Reporter::updateOrCreate(['user_id' => $ownerUid], ['name' => $profile['userName']]);
                        if ($edit) {
                            $record = LostReport::where('user_id', $ownerUid)->lockForUpdate()->find($this->id());
                            if (!$record) { throw new HttpException(404, 'Report not found.'); }
                            if (!$record->state()->canEdit()) { throw new HttpException(409, 'This report is no longer editable.'); }
                            if ($data['lost_date'] !== $record->lost_date->format('Y-m-d')
                                && !\Shared\DateWindow::containsRecentDate($data['lost_date'])) {
                                throw new HttpException(409, 'The report date changed. Reload the report and try again.');
                            }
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
                            'message' => $edit
                                ? (($admin && $ownerUid !== $uid) ? 'Report details updated by administrator ' . $uid . '.' : 'Report details were updated.')
                                : ($ownerUid !== $uid ? 'Submitted by administrator ' . $uid . ' on behalf of the report owner.' : 'Lost-item report submitted and open for matching.'),
                        ]);
                        return [$record, !$edit || $changed ? $event->getKey() : null];
                    });
                } catch (\Throwable $error) {
                    $photos->delete($newPhoto);
                    if ($error instanceof HttpException && $error->status === 422) { $errors['photo'] = $error->getMessage(); }
                    else { throw $error; }
                }
                if (!$errors) {
                    if (!$edit) {
                        // PHP keeps this session locked until the response ends.
                        $_SESSION['tulfms_lost_submissions'][$submissionKey]['report_id'] = $report->getKey();
                    }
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
                        'admin_edit' => $admin && $ownerUid !== $uid,
                    ];
                    redirect('reports/show', ['id' => $report->id]);
                }
            }
        }
        view('reports/form', compact('report', 'data', 'errors', 'edit', 'submissionKey'));
    }

    public function withdraw(): void
    {
        \App\Services\ReportLifecycle::refresh();
        $uid = requireUser();
        verifyCsrf();
        $reason = requestString($_POST, 'reason');
        if (mb_strlen($reason) < 5 || mb_strlen($reason) > 500) { throw new HttpException(422, 'Withdrawal reason must contain 5–500 characters.'); }
        $admin = currentUser()?->role === 'Administrator';
        if (!$admin) {
            $this->owned($uid);
            \App\Services\ReportLifecycle::assertMutable($this->id());
        }
        [$reportId, $eventId] = DB::connection()->transaction(function () use ($uid, $reason, $admin) {
            $query = LostReport::query();
            if (!$admin) { $query->where('user_id', $uid); }
            $record = $query->lockForUpdate()->find($this->id());
            if (!$record) { throw new HttpException(404, 'Report not found.'); }
            if ($record->status === 'Withdrawn') { return [$record->id, null]; }
            if ($record->status === 'Recovered') { throw new HttpException(409, 'Recovered reports cannot be withdrawn.'); }
            if ($admin) {
                $record->status = 'Withdrawn';
            } else {
                $record->withdraw();
            }
            $record->withdrawal_reason = $reason;
            $record->save();
            $event = $record->events()->create(['action' => 'Withdrawn', 'message' => $admin ? mb_substr('Administrator ' . $uid . ': ' . $reason, 0, 500) : $reason]);
            return [$record->id, $event->getKey()];
        });
        if ($eventId !== null) {
            \Shared\NotificationPublisher::send(
                'lost_reporting', 'lost.withdrawn', 'lost_report', (string) $reportId,
                (string) $eventId,
            );
            flash('Report withdrawn.');
        } else {
            flash('This report has already been withdrawn.');
        }
        redirect('reports/show', ['id' => $this->id()]);
    }

    public function photo(): never
    {
        \App\Services\ReportLifecycle::refresh();
        $uid = requireUser();
        $report = LostReport::find($this->id());
        if (!$report || !$report->photo_path || ($report->status !== 'Open' && $report->user_id !== $uid && currentUser()?->role !== 'Administrator')) { throw new HttpException(404, 'Photograph not found.'); }
        (new PhotoService())->send($report->photo_path);
    }
}
