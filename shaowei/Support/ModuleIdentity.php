<?php
// Module owner: Ng Shao Wei. Local demo adapter; Lim owns production authentication.
namespace App\Support;


class ModuleIdentity
{
    public static function demoEnabled(): bool
    {
        return !\Shared\Settings::enabled() &&
            config('found.demo_mode') &&
            in_array(\Shared\Settings::get('APP_ENV', 'production'), ['local', 'testing'], true);
    }

    public static function choices(): array
    {
        return [
            'demo-ng' => [
                'id' => 'demo-ng',
                'name' => 'Ng Shao Wei',
                'role' => 'student',
            ],
            'demo-other' => [
                'id' => 'demo-other',
                'name' => 'Demo student',
                'role' => 'student',
            ],
            'demo-admin' => [
                'id' => 'demo-admin',
                'name' => 'Demo administrator',
                'role' => 'admin',
            ],
        ];
    }

    public function current(bool $useProfileApi = false): array
    {
        if (self::demoEnabled()) {
            return self::choices()[session('found_actor', 'demo-ng')] ??
                self::choices()['demo-ng'];
        }
        if (\Shared\Settings::enabled()) {
            $user = \Shared\Identity::validate($_SESSION);
            if (!$user) {
                abort(401, 'Sign in through the campus account.');
            }
            $name = $user['full_name'];
            if ($useProfileApi) {
                try {
                    $profile = (new \Shared\UserProfileApiClient(
                        \Shared\UserProfileApiClient::configuredUrl(),
                        \Shared\Settings::get('SHARED_USER_API_KEY'),
                    ))->fetch($user['user_id']);
                    $name = $profile['userName'];
                } catch (\Shared\UserProfileApiFailure $error) {
                    abort($error->getCode(), $error->getMessage());
                }
            }
            return [
                'id' => (string) \Shared\Identity::claimId($user),
                'name' => $name,
                'role' => \Shared\Identity::role($user),
            ];
        }
        abort(401, 'Sign in through the User Management module.');
    }
}
