<?php
// Module owner: Ng Shao Wei. Feature tests never connect to a database or touch demo records.
namespace Tests\Feature;

use App\Integrations\LostItemApiClient;
use App\Services\FoundItemService;
use App\Services\ItemMatchingService;
use App\Strategies\AttributeMatchingStrategy;
use App\Strategies\StrictMatchingStrategy;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FoundItemModuleTest extends TestCase
{
    private string $store;
    protected function setUp(): void
    {
        parent::setUp();
        $this->store = storage_path(
            'framework/testing/items-' .
                bin2hex(random_bytes(6)) .
                '.json',
        );
        config([
            'found.store' => $this->store,
            'found.demo_mode' => true,
            'found.retention_days' => 30,
            'found.lost_api_url' => '',
            'database.default' => 'disabled',
            'session.path' => '/',
        ]);
        Storage::fake('local');
    }
    protected function tearDown(): void
    {
        if (file_exists($this->store)) {
            unlink($this->store);
        }
        parent::tearDown();
    }
    private function data(array $changes = []): array
    {
        return array_merge(
            [
                'name' => 'A navy umbrella',
                'category' => 'Accessories',
                'colour' => 'Blue',
                'description' =>
                    'A folding navy umbrella with a wooden handle.',
                'location' => 'Library',
                'location_detail' => 'Level two reading desk',
                'found_date' => now()->toDateString(),
                'storage_location' => 'Service desk cabinet A',
            ],
            $changes,
        );
    }
    public function test_pages_and_search_render_without_a_database(): void
    {
        $this->get('/')->assertRedirect('/found-items');
        $this->get('/found-items')
            ->assertOk()
            ->assertSee('Navy folding umbrella')
            ->assertSee('Local demo');
        $this->get('/found-items?q=headphones')
            ->assertOk()
            ->assertSee('Wireless over-ear headphones')
            ->assertDontSee('Navy folding umbrella');
        $this->get('/found-items?category=Keys')
            ->assertOk()
            ->assertSee('Keys with a red fabric tag')
            ->assertDontSee('Brown zip wallet');
        $this->get('/found-items?to=' . now()->toDateString())
            ->assertOk()
            ->assertSee('Navy folding umbrella');
        $this->get('/found-items?q=not-a-real-item')
            ->assertOk()
            ->assertSee('No items found');
        $this->get('/module-guide')->assertOk();
    }
    public function test_valid_item_and_photo_persist_and_photo_is_served(): void
    {
        $file = UploadedFile::fake()->image('umbrella.jpg', 100, 100);
        $this->post(
            '/found-items',
            $this->data(['photos' => [$file]]),
        )->assertRedirect();
        $item = collect(
            app(FoundItemService::class)->all(),
        )->firstWhere('name', 'A navy umbrella');
        $this->assertNotNull($item);
        $this->assertCount(1, $item['photos']);
        Storage::disk('local')->assertExists(
            $item['photos'][0]['path'],
        );
        $this->get('/found-items/' . $item['id'])
            ->assertOk()
            ->assertSee('A navy umbrella');
        $this->get(
            '/found-items/' .
                $item['id'] .
                '/photos/' .
                $item['photos'][0]['id'],
        )
            ->assertOk()
            ->assertHeader('Content-Type', 'image/jpeg');
        $this->assertSame(
            $item['id'],
            app(FoundItemService::class)->find($item['id'])['id'],
        );
    }
    public function test_future_dates_and_fake_images_are_rejected(): void
    {
        $this->post(
            '/found-items',
            $this->data([
                'found_date' => now()->addDay()->toDateString(),
            ]),
        )->assertSessionHasErrors('found_date');
        $this->post(
            '/found-items',
            $this->data([
                'photos' => [
                    UploadedFile::fake()->createWithContent(
                        'payload.jpg',
                        '<?php echo 1;',
                    ),
                ],
            ]),
        )->assertSessionHasErrors('photos.0');
        $this->post(
            '/found-items',
            $this->data([
                'photos' => [
                    UploadedFile::fake()->create(
                        'large.jpg',
                        5000,
                        'image/jpeg',
                    ),
                ],
            ]),
        )->assertSessionHasErrors('photos.0');
    }
    public function test_edit_updates_data_and_detects_stale_versions(): void
    {
        $item = app(FoundItemService::class)->find('demo-umbrella');
        $data = $this->data([
            'name' => 'Updated navy umbrella',
            'version' => $item['version'],
        ]);
        $this->put(
            '/found-items/demo-umbrella',
            $data,
        )->assertRedirect();
        $this->assertSame(
            'Updated navy umbrella',
            app(FoundItemService::class)->find('demo-umbrella')['name'],
        );
        $this->put('/found-items/demo-umbrella', $data)
            ->assertStatus(409)
            ->assertSee('Reload it before saving');
    }
    public function test_students_cannot_edit_others_or_archive_records(): void
    {
        $this->get('/found-items/demo-tote/edit')->assertForbidden();
        $this->put(
            '/found-items/demo-tote',
            $this->data(['version' => 1]),
        )->assertForbidden();
        $this->post('/found-items/demo-keys/archive', [
            'version' => 1,
            'reason' => 'Retention reviewed today.',
        ])->assertForbidden();
        $this->get('/unclaimed-items')->assertForbidden();
    }
    public function test_admin_can_archive_overdue_and_restore_without_resetting_retention(): void
    {
        $this->withSession(['found_actor' => 'demo-admin']);
        $before = app(FoundItemService::class)->find('demo-keys');
        $this->get('/unclaimed-items?status=overdue')
            ->assertOk()
            ->assertSee('Keys with a red fabric tag');
        $this->post('/found-items/demo-keys/archive', [
            'version' => 1,
            'reason' => 'Retention reviewed at the service desk.',
        ])->assertRedirect();
        $this->assertSame(
            'archived',
            app(FoundItemService::class)->find('demo-keys')['status'],
        );
        $this->post('/found-items/demo-keys/restore', [
            'version' => 2,
            'reason' => 'Restore for a new claim review.',
        ])->assertRedirect();
        $after = app(FoundItemService::class)->find('demo-keys');
        $this->assertSame('available', $after['status']);
        $this->assertSame(
            $before['retain_until'],
            $after['retain_until'],
        );
        $this->assertCount(3, $after['history']);
    }
    public function test_admin_cannot_archive_before_deadline_or_without_reason(): void
    {
        $this->withSession(['found_actor' => 'demo-admin']);
        $this->post('/found-items/demo-umbrella/archive', [
            'version' => 1,
            'reason' => 'Trying to archive too early.',
        ])->assertStatus(409);
        $this->post('/found-items/demo-keys/archive', [
            'version' => 1,
            'reason' => '',
        ])->assertSessionHasErrors('reason');
    }
    public function test_api_is_read_only_paginated_and_redacts_internal_fields(): void
    {
        $this->getJson('/api/found-items')
            ->assertOk()
            ->assertJsonPath('meta.total', 8)
            ->assertJsonPath('meta.demo', true);
        $response = $this->getJson('/api/found-items/demo-umbrella')
            ->assertOk()
            ->assertJsonPath('data.id', 'demo-umbrella');
        $this->assertArrayNotHasKey(
            'owner_id',
            $response->json('data'),
        );
        $this->assertArrayNotHasKey(
            'storage_location',
            $response->json('data'),
        );
        $this->postJson(
            '/api/found-items',
            $this->data(),
        )->assertStatus(405);
        $this->getJson(
            '/api/found-items/does-not-exist',
        )->assertNotFound();
        $this->getJson(
            '/api/found-items?category=bad',
        )->assertUnprocessable();
    }
    public function test_matching_switches_strategy_and_does_not_approve_ownership(): void
    {
        $this->get('/found-items/demo-umbrella/matches')
            ->assertOk()
            ->assertSee('Lost navy umbrella');
        $this->get('/found-items/demo-umbrella/matches?strategy=strict')
            ->assertOk()
            ->assertSee('Lost navy umbrella');
        $this->getJson('/api/found-items/demo-umbrella/matches')
            ->assertOk()
            ->assertJsonPath('meta.ownership_verified', false);
        $item = app(FoundItemService::class)->find('demo-umbrella');
        $report = [
            'id' => 'test',
            'name' => 'Umbrella',
            'category' => 'Accessories',
            'colour' => 'Blue',
            'location' => 'Cafeteria',
            'lost_date' => $item['found_date'],
            'description' => 'A blue umbrella.',
        ];
        $context = new ItemMatchingService(
            new AttributeMatchingStrategy(),
        );
        $this->assertCount(1, $context->match($item, [$report]));
        $context->setStrategy(new StrictMatchingStrategy());
        $this->assertCount(0, $context->match($item, [$report]));
        $context->setStrategy(new AttributeMatchingStrategy());
        $report['lost_date'] = now()->addDay()->toDateString();
        $this->assertSame([], $context->match($item, [$report]));
        $this->getJson(
            '/api/found-items/demo-calculator/matches',
        )->assertJsonPath('data', []);
    }
    public function test_remote_failure_is_reported_without_destroying_item(): void
    {
        $this->mock(LostItemApiClient::class, function ($mock) {
            $mock
                ->shouldReceive('getReports')
                ->andThrow(
                    new \RuntimeException(
                        'Lost reports are temporarily unavailable.',
                    ),
                );
            $mock->shouldReceive('source')->andReturn('Test service');
        });
        $this->get('/found-items/demo-umbrella/matches')
            ->assertOk()
            ->assertSee('temporarily unavailable')
            ->assertSee('Retry comparison');
        $this->getJson(
            '/api/found-items/demo-umbrella/matches',
        )->assertStatus(502);
        $this->assertSame(
            'available',
            app(FoundItemService::class)->find('demo-umbrella')[
                'status'
            ],
        );
    }
    public function test_demo_cannot_be_used_in_production_and_api_requires_configured_token(): void
    {
        config([
            'found.demo_mode' => false,
            'found.api_token' => 'test-token',
        ]);
        $this->getJson('/api/found-items')->assertUnauthorized();
        $this->withToken('wrong')
            ->getJson('/api/found-items')
            ->assertUnauthorized();
        $this->withToken('test-token')
            ->getJson('/api/found-items')
            ->assertOk();
        config(['found.demo_mode' => true]);
        app()->instance('env', 'production');
        $this->get('/found-items')->assertUnauthorized();
    }
    public function test_user_text_is_escaped_in_html(): void
    {
        $name = '<script>alert(1)</script>';
        $this->post(
            '/found-items',
            $this->data(['name' => $name]),
        )->assertRedirect();
        $item = collect(
            app(FoundItemService::class)->all(),
        )->firstWhere('name', $name);
        $this->get('/found-items/' . $item['id'])
            ->assertOk()
            ->assertDontSee($name, false)
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false);
    }
    public function test_photo_removal_is_authorized_and_other_item_photo_ids_are_rejected(): void
    {
        $this->post(
            '/found-items',
            $this->data([
                'photos' => [UploadedFile::fake()->image('photo.png')],
            ]),
        );
        $item = collect(
            app(FoundItemService::class)->all(),
        )->firstWhere('name', 'A navy umbrella');
        $this->put(
            '/found-items/' . $item['id'],
            $this->data([
                'version' => 1,
                'remove_photos' => ['not-this-photo'],
            ]),
        )->assertSessionHasErrors('remove_photos');
        $this->put(
            '/found-items/' . $item['id'],
            $this->data([
                'version' => 1,
                'remove_photos' => [$item['photos'][0]['id']],
            ]),
        )->assertRedirect();
        Storage::disk('local')->assertMissing(
            $item['photos'][0]['path'],
        );
        $this->assertSame(
            [],
            app(FoundItemService::class)->find($item['id'])['photos'],
        );
    }
    public function test_pagination_and_overdue_filter(): void
    {
        $this->post('/found-items', $this->data());
        $this->getJson('/api/found-items?page=2')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('meta.total', 9);
        $this->getJson('/api/found-items?status=overdue')
            ->assertOk()
            ->assertJsonCount(2, 'data');
        $this->get(
            '/found-items?from=2026-11-20&to=2026-11-01',
        )->assertSessionHasErrors('to');
    }
}
