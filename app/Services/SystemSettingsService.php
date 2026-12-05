<?php
declare(strict_types=1);
namespace App\Services;
use App\Core\HttpException;
use App\Models\SystemSetting;
use Illuminate\Database\Capsule\Manager as DB;

class SystemSettingsService
{
    public const KEYS = ['registration_enabled', 'maintenance_enabled', 'maintenance_text'];

    public function validate(array $input): array
    {
        if (array_diff(array_keys($input), array_merge(self::KEYS, ['csrf'])) || array_diff(self::KEYS, array_keys($input))) {
            throw new HttpException(422, 'Invalid settings fields.');
        }
        foreach (['registration_enabled', 'maintenance_enabled'] as $key) {
            if (!is_string($input[$key]) || !in_array($input[$key], ['0', '1'], true)) { throw new HttpException(422, 'Invalid settings value.'); }
        }
        if (!is_string($input['maintenance_text']) || !mb_check_encoding($input['maintenance_text'], 'UTF-8')) { throw new HttpException(422, 'Invalid notice text.'); }
        $text = trim($input['maintenance_text']);
        if (mb_strlen($text) > 1000 || preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', $text) || ($input['maintenance_enabled'] === '1' && $text === '')) { throw new HttpException(422, 'Notice text must be 1–1000 characters when enabled.'); }
        return ['registration_enabled' => $input['registration_enabled'], 'maintenance_enabled' => $input['maintenance_enabled'], 'maintenance_text' => $text];
    }

    public function get(bool $lock = false): array
    {
        $query = SystemSetting::query()->whereIn('setting_key', self::KEYS)->orderBy('setting_key');
        if ($lock) { $query->lockForUpdate(); }
        $values = $query->pluck('setting_value', 'setting_key')->all();
        if (count($values) !== count(self::KEYS)) { throw new \RuntimeException('System settings are incomplete.'); }
        return $this->validate($values);
    }

    public function update(array $values, string $actor): void
    {
        $values = $this->validate($values);
        DB::connection()->transaction(function () use ($values, $actor): void {
            $previous = $this->get(true);
            if ($previous === $values) { return; }
            $announce = $values['maintenance_enabled'] === '1'
                && ($previous['maintenance_enabled'] !== '1' || $previous['maintenance_text'] !== $values['maintenance_text']);
            foreach ($values as $key => $value) {
                SystemSetting::query()->where('setting_key', $key)->update(['setting_value' => $value, 'updated_at' => date('Y-m-d H:i:s')]);
            }
            (new ActivityLogService())->record($actor, 'system.settings_updated');
            if ($announce) { (new MaintenanceAnnouncementService())->send($values['maintenance_text']); }
        });
    }
}
