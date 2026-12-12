<?php
// Module owner: Yang Ji Yuan.
// Generated educational scaffold. Contributor: ChatGPT; student author to review.
declare(strict_types=1);
namespace App\Services;

use App\Core\HttpException;
use Shared\UserProfileApiClient;
use Shared\UserProfileApiFailure;

class UserApiClient
{
    public function fetch(string $id): array
    {
        if (config('app.demo_mode') && in_array($id, ['DEMO001', 'DEMO002'], true)) {
            return match ($id) {
                'DEMO001' => ['userId' => $id, 'userName' => 'Demo Student A'],
                'DEMO002' => ['userId' => $id, 'userName' => 'Demo Student B'],
            };
        }

        try {
            return (new UserProfileApiClient(
                (string) config('services.user_api_url'),
                (string) config('services.user_api_key'),
            ))->fetch($id);
        } catch (UserProfileApiFailure $error) {
            throw new HttpException($error->getCode(), $error->getMessage());
        }
    }
}
